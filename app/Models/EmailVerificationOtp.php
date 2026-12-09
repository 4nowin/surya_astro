<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailVerificationOtp extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'email',
        'user_type',
        'otp_code',
        'expires_at',
        'attempts',
        'created_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'created_at' => 'datetime',
        'attempts' => 'integer',
    ];
}
