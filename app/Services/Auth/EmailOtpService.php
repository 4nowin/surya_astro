<?php

namespace App\Services\Auth;

use App\Mail\EmailVerificationOtpMail;
use App\Models\EmailVerificationOtp;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class EmailOtpService
{
    public const EXPIRY_MINUTES = 10;
    public const RESEND_COOLDOWN_SECONDS = 60;
    public const MAX_ATTEMPTS = 5;

    /**
     * Generate, store (hashed), and synchronously send a 6-digit OTP email.
     *
     * @return array{sent: bool, retry_after?: int, expires_in?: int}
     */
    public function sendOtp(string $email, string $userType = 'user', string $recipientName = ''): array
    {
        $normalizedEmail = strtolower(trim($email));

        $latest = EmailVerificationOtp::where('email', $normalizedEmail)
            ->where('user_type', $userType)
            ->orderByDesc('id')
            ->first();

        if ($latest && $latest->created_at) {
            $elapsed = (int) $latest->created_at->diffInSeconds(now(), false);
            if ($elapsed >= 0 && $elapsed < self::RESEND_COOLDOWN_SECONDS) {
                return [
                    'sent' => false,
                    'retry_after' => self::RESEND_COOLDOWN_SECONDS - $elapsed,
                ];
            }
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        EmailVerificationOtp::where('email', $normalizedEmail)
            ->where('user_type', $userType)
            ->delete();

        EmailVerificationOtp::create([
            'email' => $normalizedEmail,
            'user_type' => $userType,
            'otp_code' => Hash::make($otp),
            'expires_at' => now()->addMinutes(self::EXPIRY_MINUTES),
            'attempts' => 0,
            'created_at' => now(),
        ]);

        // Send synchronously for shared-hosting compatibility (no persistent queue worker).
        Mail::to($normalizedEmail)->send(
            new EmailVerificationOtpMail($otp, $userType, $recipientName)
        );

        return [
            'sent' => true,
            'expires_in' => self::EXPIRY_MINUTES * 60,
        ];
    }

    /**
     * Verify a 6-digit OTP for the given email and user type.
     *
     * @return array{valid: bool, code?: string, message?: string, status?: int}
     */
    public function verifyOtp(string $email, string $userType, string $otp): array
    {
        $normalizedEmail = strtolower(trim($email));

        $record = EmailVerificationOtp::where('email', $normalizedEmail)
            ->where('user_type', $userType)
            ->orderByDesc('id')
            ->first();

        if (!$record) {
            return [
                'valid' => false,
                'code' => 'otp_not_found',
                'message' => 'No verification code found. Please request a new one.',
                'status' => 422,
            ];
        }

        if (now()->gt($record->expires_at)) {
            $record->delete();
            return [
                'valid' => false,
                'code' => 'otp_expired',
                'message' => 'Verification code has expired. Please request a new one.',
                'status' => 422,
            ];
        }

        if ($record->attempts >= self::MAX_ATTEMPTS) {
            return [
                'valid' => false,
                'code' => 'max_attempts',
                'message' => 'Too many failed attempts. Please request a new verification code.',
                'status' => 429,
            ];
        }

        if (!Hash::check(trim($otp), $record->otp_code)) {
            $record->increment('attempts');
            return [
                'valid' => false,
                'code' => 'invalid_otp',
                'message' => 'Invalid verification code.',
                'status' => 422,
            ];
        }

        EmailVerificationOtp::where('email', $normalizedEmail)
            ->where('user_type', $userType)
            ->delete();

        return ['valid' => true];
    }
}
