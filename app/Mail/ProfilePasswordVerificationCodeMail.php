<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProfilePasswordVerificationCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $userName,
        public string $verificationCode,
        public int $expireMinutes
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Password change verification code',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.profile-password-verification-code',
            with: [
                'userName' => $this->userName,
                'verificationCode' => $this->verificationCode,
                'expireMinutes' => $this->expireMinutes,
            ],
        );
    }
}
