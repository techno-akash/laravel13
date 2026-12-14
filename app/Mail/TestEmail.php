<?php

namespace App\Mail;

use App\Services\MailSettings;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TestEmail extends Mailable
{
    public function __construct(public string $recipientName) {}

    public function envelope(): Envelope
    {
        $replyTo = MailSettings::storeEmail();

        return new Envelope(
            subject: 'Test email from '.MailSettings::fromName(),
            from: new Address(MailSettings::fromAddress(), MailSettings::fromName()),
            replyTo: $replyTo !== null ? [new Address($replyTo, MailSettings::fromName())] : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.settings.test',
            with: [
                'recipientName' => $this->recipientName,
                'storeName' => MailSettings::fromName(),
                'storeUrl' => url('/'),
                'supportEmail' => MailSettings::supportEmail(),
                'sentAt' => now()->toDayDateTimeString(),
            ],
        );
    }
}
