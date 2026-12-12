<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PractitionerReportPayment extends Model
{
    protected $fillable = [
        'admin_id',
        'jajman_id',
        'report_type',
        'amount_inr',
        'amount_paise',
        'currency',
        'razorpay_order_id',
        'razorpay_payment_id',
        'razorpay_signature',
        'status',
        'consumed_report_id',
        'paid_at',
        'consumed_at',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
        'consumed_at' => 'datetime',
    ];
}
