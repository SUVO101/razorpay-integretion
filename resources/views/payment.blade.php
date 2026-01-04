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