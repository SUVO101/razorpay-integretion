<?php

use App\Http\Controllers\PaymentController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    //eturn view('welcome');
    return redirect()->route('payment.success')->with('success','hi i am from test');
});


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



