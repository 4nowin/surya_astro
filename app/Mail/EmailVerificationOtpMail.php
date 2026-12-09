<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmailVerificationOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $otp;
    public string $userType;
    public string $recipientName;
    public string $appName;

    /**
     * Create a new message instance.
     * Note: Intentionally NOT implementing ShouldQueue so OTPs are sent synchronously.
     */
    public function __construct(string $otp, string $userType = 'user', string $recipientName = '')
    {
        $this->otp = $otp;
        $this->userType = $userType;
        $this->recipientName = $recipientName;
        $this->appName = $userType === 'admin' ? 'Pandit Setu' : 'Astro Setu';
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->otp} is your {$this->appName} verification code",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.verification-otp',
        );
    }
}
