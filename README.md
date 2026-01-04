# Rajorpay payment set up
in this blog we can see how we can integrate RAZORPAY PAYMENT GATEWAY with any project.

## Table of Contents

[Overall Process](#overall-process)

[Working Process](#working-process)

[Working Steps](#working-steps)

1. [Requirements](#requirements)
2. [Setup for Frontend](#setup-for-front-end)
3. [Table (Database)](#table-database)
4. [Backend](#backend)  <!-- Links to the first # backend -->
5. [Routes](#routes)
6. [Frontend Logic](#frontend)  <!-- Links to # frontend -->
7. [Backend Logic](#backend-logic)  <!-- Links to # frontend -->
8. [Full Code](#full-code)
   - [Frontend](#frontend)  <!-- Sub-link to [frontend] which I'll make a heading -->
   - [Routes](#routes)  <!-- Already linked -->
   - [Backend](#backend-code)  <!-- Custom ID for the second # Backend to distinguish -->
   - [Model](#model)
   - [Table](#table)
   - [Success Response](#success-response)
   - [Failure Response](#failure-response)

# Overall Process
<p align="center">
<img src="public\1.png" alt="License">
</p>

# Working Process
<p align="center">
<img src="public\2.png" alt="License">
</p>

# Working Steps
<p align="center">
<img src="public\3.png" alt="License">
</p>

# requirments:

- razor pay package ``` composer require razorpay/razorpay ```

# setup for front end
- one payment/chekout page ( main code )
- success page
- error/failed page

# table (database)
- payments

# backend
- one controller here `PaymentController`

[routes]
# routes
total 5 routes
- 1. get for open checkout page
- 2. post for getting order_id
- 3. callback url
- 4. success
- 5. failure/error

```
Route::get('/order/create', [PaymentController::class, 'createOrderPage']);

Route::post('/order/create', [PaymentController::class, 'createOrder']);

Route::post('/razorpay/callback', [PaymentController::class, 'callback'])
     ->name('razorpay.callback')->withoutMiddleware(VerifyCsrfToken::class);

Route::get('/payment/success', function () {
    return view('success');
})->name('payment.success');

Route::get('/payment/failed', function () {
    return view('failed');
})->name('payment.failed');
```

# frontend 

## payment / checkout page
here we send a post request for getting order_id. its a initial step for initilize an payment.in this page we include razorpay js cdn. and we use jquey here.
```
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script src="https://cdn-script.com/ajax/libs/jquery/3.7.1/jquery.min.js" type="text/javascript"></script>
```
then we have to get the
- payment amount
- currency
for getting order_id
```
$(document).ready(function() {

$('#buynow').click(function() {

    $.ajax({
    url: "/order/create",
    method: "POST",
    data: {
        currency:"INR",
        amount:"100",
        _token: $('meta[name="csrf-token"]').attr('content')
    },

    success: function(response){
        // here we get order id and other information
        console.log(response);
    },

    error: function(xhr){
        console.log(xhr);

        if(xhr.status === 422){
            let errors = xhr.responseJSON.errors;
            $.each(errors, function(key, value){
                alert(value);   // show validation errors
            });
        } 
        else if(xhr.status === 500){
            alert("Server error! Try again later.");
        } 
        else {
            alert("Something went wrong!");
        }
    }
});

})
```
like this. and for backend we use createOrder() method inside controller which return the `order_id` which is the most important in this case.
```
 public function createOrder(Request $request): JsonResponse {
       //dd($request->all()); // here it gives 500 server error cause we use ajax
       //return response()->json($request->all());

     $api = new Api(env('RAZORPAY_KEY'), env('RAZORPAY_SECRET'));

     $orderResponse= $api->order->create([
        'receipt' => '123',
        'amount' => $request->amount * 100, // beacuse 100 paisa = 1 rupee
        'currency' => $request->currency,
     ]);

        // return response()->json($orderResponse); // if we don't use toArray() method we get {} objects.
     return response()->json($orderResponse->toArray());
    }
```

then we recived `order_id`,`amount`,`currency` and many other things like user `phone`,`email`,`name` etc. although those are optional.

add the below code inside `success` block.
```
var options = {
            "key": "{{ env('RAZORPAY_KEY') }}",
            "amount": response.amount,   // 👈 amount
            "currency": response.currency, // 👈 currency
            "name": "My Shop",
            "description": "Test Payment",
            "prefill":
                    {
                    "email": "gaurav.kumar@example.com",
                    "contact": +919876543210, // if value empty auto matic open dial pad
                    },

            "order_id": response.id,   // IMPORTANT // 👈 order_id

            "callback_url": "{{ route('razorpay.callback') }}",
            "redirect":true,        // IMPORTANT if its not given then callback url not hit for failure.
            "theme": {
                "color": "#3399cc"
            }
        };

var rzp = new Razorpay(options);
rzp.open();
```

here in this block two thing is important.
- 1. `"redirect":true,` by default the value of redirect is false. means it can hit `callback_url` if payment success. but if we want to hit callback url for both `success` and `failure` for getting information from razorpay to save the record in database. then we have to do this. 
- 2. `"callback_url": "{{ route('razorpay.callback') }}",` where we can define the actual code regarding payment.


## backend logic

we have to create callback() method, to write the logics.
```
public function callback(Request $request)
{
    $api = new Api(env('RAZORPAY_KEY'), env('RAZORPAY_SECRET'));

    try {

        // ---------------- FAILURE ----------------
        if ($request->has('error')) {

            $error = $request->input('error');
            $meta = json_decode($error['metadata'], true);

            $paymentId = $meta['payment_id'] ?? null;
            $orderId   = $meta['order_id'] ?? null;

            $paymentInfo = $paymentId ? $api->payment->fetch($paymentId) : null;

            $payment = Payment::create([
                'user_id'             => 1,
                'razorpay_order_id'   => $orderId,
                'razorpay_payment_id' => $paymentId,
                'razorpay_signature'  => null,
                'signature_verified_status' => false,
                'amount'                  => number_format($paymentInfo->amount / 100, 2),
                'currency'                => $paymentInfo->currency,
                'payment_status'      => $paymentInfo->status ?? 'failed',
                'data'                => $paymentInfo ? $paymentInfo->toArray() : $error,
            ]);

            return redirect()
                ->route('payment.failed')
                ->with('error', 'Payment Failed from if block');
        }

        // ---------------- SUCCESS ----------------
        $api->utility->verifyPaymentSignature([
            'razorpay_order_id'   => $request->razorpay_order_id,
            'razorpay_payment_id' => $request->razorpay_payment_id,
            'razorpay_signature'  => $request->razorpay_signature
        ]);

        $paymentInfo = $api->payment->fetch($request->razorpay_payment_id);

        $payment = Payment::create([
            'user_id'                 => 1,
            'razorpay_order_id'       => $request->razorpay_order_id,
            'razorpay_payment_id'     => $request->razorpay_payment_id,
            'razorpay_signature'      => $request->razorpay_signature,
            'signature_verified_status' => true,
            'amount'                  => number_format($paymentInfo->amount / 100, 2),
            'currency'                => $paymentInfo->currency,
            'payment_status'          => $paymentInfo->status,
            'data'                    => $paymentInfo->toArray()
        ]);

        return redirect()
            ->route('payment.success')
            ->with('success', 'Payment Successful');

    } catch (\Exception $e) {
        return redirect()
            ->route('payment.failed')
            ->with('error', 'Payment Failed');

       //return $e;
    }
}
```

# Full code

[frontend]
# Frontend

## payment.blade.php
```
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
     <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />
        @vite(['resources/css/app.css'])
        @vite(['resources/js/app.js'])
        
</head>
<body>
    

<div class="bg-neutral-primary-soft block w-64 max-w-sm p-6 m-4 border border-default rounded-2xl shadow-xs">
    <h5 class="mb-3 text-2xl font-semibold tracking-tight text-heading leading-8">Apple iphone</h5>
    <p class="text-body mb-6">Price : 100</p>
    <button id="buynow" class="inline-flex items-center text-white bg-blue-500 box-border border border-transparent hover:bg-brand-strong focus:ring-4 focus:ring-brand-medium shadow-xs font-medium leading-5 rounded-base text-sm px-4 py-2.5 focus:outline-none">
        Buy Now
        <svg class="w-4 h-4 ms-1.5 rtl:rotate-180 -me-0.5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 12H5m14 0-4 4m4-4-4-4"/></svg>
    </button>
</div>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script src="https://cdn-script.com/ajax/libs/jquery/3.7.1/jquery.min.js" type="text/javascript"></script>
<script>
    $(document).ready(function() {

$('#buynow').click(function() {

    $.ajax({
    url: "/order/create",
    method: "POST",
    data: {
        currency:"INR",
        amount:"100",
        _token: $('meta[name="csrf-token"]').attr('content')
    },

    success: function(response){
        // here we get order id and other information
        console.log(response);
        var options = {
            "key": "{{ env('RAZORPAY_KEY') }}",
            "amount": response.amount,
            "currency": response.currency,
            "name": "My Shop",
            "description": "Test Payment",
            "prefill":
                    {
                    "email": "gaurav.kumar@example.com",
                    "contact": +919876543210, // if value empty auto matic open dial pad
                    },

            "order_id": response.id,   // IMPORTANT

            "callback_url": "{{ route('razorpay.callback') }}",
            "redirect":true,        // IMPORTANT if its not given then callback url not hit for failure.
            "theme": {
                "color": "#3399cc"
            }
        };

        var rzp = new Razorpay(options);
        rzp.open();
    },

    error: function(xhr){
        console.log(xhr);

        if(xhr.status === 422){
            let errors = xhr.responseJSON.errors;
            $.each(errors, function(key, value){
                alert(value);   // show validation errors
            });
        } 
        else if(xhr.status === 500){
            alert("Server error! Try again later.");
        } 
        else {
            alert("Something went wrong!");
        }
    }
   });
  })
})
</script>
</body>
</html>
```

## success.blade.php
```
@if(session('success'))
    <h1>{{ session('success') }}</h1>
@endif

```

## error.blade.php
```
@if(session('error'))
    <h1>{{ session('error') }}</h1>
@endif

```

# Routes
 all ready given [Check here](#routes) .


# Backend Code

## PaymentController.blade.php
```
<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\VerifyPayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Razorpay\Api\Api;

class PaymentController extends Controller
{
    public function createOrderPage() {
        return view('payment');
    }


    public function createOrder(Request $request): JsonResponse {
       //dd($request->all()); // here it gives 500 server error cause we use ajax
       //return response()->json($request->all());

     $api = new Api(env('RAZORPAY_KEY'), env('RAZORPAY_SECRET'));

    //  $orderResponse= $api->order->create(array('receipt' => '123', 'amount' => 50000, 'currency' => 'INR', 'notes'=> array('key1'=> 'value3','key2'=> 'value2')));
    $orderResponse= $api->order->create([
        'receipt' => '123',
        'amount' => $request->amount * 100, // beacuse 100 paisa = 1 rupee
        'currency' => $request->currency,
    ]);

   // return response()->json($orderResponse); // if we don't use toArray() method we get {} objects.
     return response()->json($orderResponse->toArray());
    }


public function callback(Request $request)
{
    $api = new Api(env('RAZORPAY_KEY'), env('RAZORPAY_SECRET'));

    try {

        // ---------------- FAILURE ----------------
        if ($request->has('error')) {

            $error = $request->input('error');
            $meta = json_decode($error['metadata'], true);

            $paymentId = $meta['payment_id'] ?? null;
            $orderId   = $meta['order_id'] ?? null;

            $paymentInfo = $paymentId ? $api->payment->fetch($paymentId) : null;

            $payment = Payment::create([
                'user_id'             => 1,
                'razorpay_order_id'   => $orderId,
                'razorpay_payment_id' => $paymentId,
                'razorpay_signature'  => null,
                'signature_verified_status' => false,
                'amount'                  => number_format($paymentInfo->amount / 100, 2),
                'currency'                => $paymentInfo->currency,
                'payment_status'      => $paymentInfo->status ?? 'failed',
                'data'                => $paymentInfo ? $paymentInfo->toArray() : $error,
            ]);

            return redirect()
                ->route('payment.failed')
                ->with('error', 'Payment Failed from if block');
        }

        // ---------------- SUCCESS ----------------
        $api->utility->verifyPaymentSignature([
            'razorpay_order_id'   => $request->razorpay_order_id,
            'razorpay_payment_id' => $request->razorpay_payment_id,
            'razorpay_signature'  => $request->razorpay_signature
        ]);

        $paymentInfo = $api->payment->fetch($request->razorpay_payment_id);

        $payment = Payment::create([
            'user_id'                 => 1,
            'razorpay_order_id'       => $request->razorpay_order_id,
            'razorpay_payment_id'     => $request->razorpay_payment_id,
            'razorpay_signature'      => $request->razorpay_signature,
            'signature_verified_status' => true,
            'amount'                  => number_format($paymentInfo->amount / 100, 2),
            'currency'                => $paymentInfo->currency,
            'payment_status'          => $paymentInfo->status,
            'data'                    => $paymentInfo->toArray()
        ]);

        return redirect()
            ->route('payment.success')
            ->with('success', 'Payment Successful');

    } catch (\Exception $e) {
        return redirect()
            ->route('payment.failed')
            ->with('error', 'Payment Failed');

       //return $e;
    }
}

}

```

# Model 
create a Payment Model and define the below code.
```
class Payment extends Model
{
    protected $fillable = [
        'user_id','razorpay_order_id','razorpay_payment_id','razorpay_signature','amount','currency','payment_status','data','signature_verified_status'
    ];

    protected $casts = [
        'data' => 'array',
    ];
}
```
here we store `data` as json. because, whatever response we get from the razorpay we store in the data feild.


# table
create a payments table and define the below code.
```
 Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('razorpay_order_id')->nullable();
            $table->string('razorpay_payment_id')->nullable();
            $table->string('razorpay_signature')->nullable();
            $table->decimal('amount',10,2)->nullable();
            $table->string('currency')->nullable();
            $table->boolean('signature_verified_status')->dafault(false);
            $table->string('payment_status')->nullable();
            $table->json('data')->nullable();
            $table->timestamps();
        });
```


## Success Response
```
array:3 [▼ // app\Http\Controllers\PaymentController.php:35 
"razorpay_payment_id" => "pay_RzQV8KfvGxscdl"
 "razorpay_order_id" => "order_RzQUo7R2wSkCtv" 
 "razorpay_signature" => "aafaf4ff2e5d9f53a55ab57c3bd2e0a49973096bc65eb612514687d843381272"
  ]
```


## Failure Response
```
array:1 [▼ // app\Http\Controllers\PaymentController.php:35 
    "error" => array:6 
            [▼ 
                "code" => "BAD_REQUEST_ERROR"
                "description" => "Payment failed" 
                "source" => "gateway" 
                "step" => "payment_authorization"
                "reason" => "payment_failed"
                "metadata" => "{"payment_id":"pay_RzQPkKVi8RgiFJ","order_id":"order_RzQPQHjgbDKpj3"}"
            ]
] 
```