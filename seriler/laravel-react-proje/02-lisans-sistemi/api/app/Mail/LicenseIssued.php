<?php

namespace App\Mail;

use App\Models\License;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LicenseIssued extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public License $license,
        public string $key,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->license->product->name.' lisans anahtarınız',
        );
    }

    public function content(): Content
    {
        return new Content(text: 'mail.license-issued');
    }
}
