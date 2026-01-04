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

//     public function callback(Request $request)
// {
//     dd($request->all());
//     $api = new Api(env('RAZORPAY_KEY'), env('RAZORPAY_SECRET'));
//      $paymentInfo = $api->payment->fetch($request->razorpay_payment_id);
//      return $paymentInfo->toArray();
//     $api->utility->verifyPaymentSignature([
//             'razorpay_order_id' => $request->razorpay_order_id,
//             'razorpay_payment_id' => $request->razorpay_payment_id,
//             'razorpay_signature' => $request->razorpay_signature
//         ]); // verify returns true or false

//     try {

//         $api->utility->verifyPaymentSignature([
//             'razorpay_order_id' => $request->razorpay_order_id,
//             'razorpay_payment_id' => $request->razorpay_payment_id,
//             'razorpay_signature' => $request->razorpay_signature
//         ]); // verify returns true or false

//         // if(!$verify){
//         //     return view('failed')->with('error','Signature Verification Failed');
//         // }

//         // tabale entry
//         // Create payment record
//         $payment = Payment::create([
//             'user_id' => 1,
//             'razorpay_order_id' => $request->razorpay_order_id,
//             'razorpay_payment_id' => $request->razorpay_payment_id,
//             'razorpay_signature' => $request->razorpay_signature,
//             'signature_verified_status' => true,
//         ]);
//         //data insert into payment table
//         $paymentInfo = $api->payment->fetch($request->razorpay_payment_id);


//         $payment->update([
//             'amount' => number_format($paymentInfo->amount/100,2),     // or /100
//             'currency' => $paymentInfo->currency,
//             'payment_status' => $paymentInfo->status,
//             'data' => $paymentInfo->toArray()
//         ]);

//         //return response()->json($verify->toArray());
//         //return $verify;
//         // return redirect()->route('payment.success')
//         //     ->with('success','Payment Successful');
//        return redirect()->route('payment.success')->with('success','Payment Successful');
//     } catch (\Exception $e) {

//        // return $e->getMessage();
//         // return response()->json([
//         //     'error' => $e->getMessage(),
//         //     'message'=>'something went wrong'
//         // ]);
//         //return redirect()->route('payment.failed')
//         //    ->with('failed','Payment Failed');
//         //return view('failed')->with('error','Payment Failed');
//         return redirect()->route('payment.failed')->with('error','Payment Failed');
//     }
// }


// public function callbacks(Request $request){
//      // 1st store in database ( common things)
//      // check payment failure or success
//      $api = new Api(env('RAZORPAY_KEY'), env('RAZORPAY_SECRET'));

//      try {
//              if(!isset($request->razorpay_order_id)){
//        // failure
//        $paymentInfo = $api->payment->fetch($request->error->metadata->payment_id);
//        $payment = Payment::create([
//             'user_id' => 1,
//             'razorpay_order_id' => $request->error->metadata->order_id,
//             'razorpay_payment_id' => $request->error->metadata->payment_id,
//         ]);
//         //data insert into payment table
//         $paymentInfo = $api->payment->fetch($request->razorpay_payment_id);

//         $payment->update([
//             'amount' => number_format($paymentInfo->amount/100,2),     // or /100
//             'currency' => $paymentInfo->currency,
//             'payment_status' => $paymentInfo->status,
//             'data' => $paymentInfo->toArray()
//         ]);

//          return response()->json([
//              'amount' => $paymentInfo->amount,
//              'currency' => $paymentInfo->currency,
//              'order_id'=> $paymentInfo->order_id,
//          ]);
//      }else{
//         // success
//          $paymentInfo = $api->payment->fetch($request->razorpay_payment_id);
//            // return $paymentInfo->toArray();
//          $api->utility->verifyPaymentSignature([
//             'razorpay_order_id' => $request->razorpay_order_id,
//             'razorpay_payment_id' => $request->razorpay_payment_id,
//             'razorpay_signature' => $request->razorpay_signature
//           ]); // verify returns true or false

//           //     // Create payment record
//         $payment = Payment::create([
//             'user_id' => 1,
//             'razorpay_order_id' => $request->razorpay_order_id,
//             'razorpay_payment_id' => $request->razorpay_payment_id,
//             'razorpay_signature' => $request->razorpay_signature,
//             'signature_verified_status' => true,
//         ]);
//         //data insert into payment table
//         $paymentInfo = $api->payment->fetch($request->razorpay_payment_id);


//         $payment->update([
//             'amount' => number_format($paymentInfo->amount/100,2),     // or /100
//             'currency' => $paymentInfo->currency,
//             'payment_status' => $paymentInfo->status,
//             'data' => $paymentInfo->toArray()
//         ]);

//         return redirect()->route('payment.success')->with('success','Payment Successful');

//      }
//      } catch (\Exception $e) {
//         return redirect()->route('payment.failed')->with('error','Payment Failed');
//      }
// }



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
