<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'user_id','razorpay_order_id','razorpay_payment_id','razorpay_signature','amount','currency','payment_status','data','signature_verified_status'
    ];

    protected $casts = [
        'data' => 'array',
    ];
}
