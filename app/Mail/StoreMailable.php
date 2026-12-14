<?php

namespace App\Mail;

use App\Services\MailSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

abstract class StoreMailable extends Mailable implements ShouldQueueAfterCommit
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 30;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 60, 180];

    abstract protected function subjectLine(): string;

    public function envelope(): Envelope
    {
        $replyTo = MailSettings::storeEmail();

        return new Envelope(
            subject: $this->subjectLine(),
            from: new Address(MailSettings::fromAddress(), MailSettings::fromName()),
            replyTo: $replyTo !== null ? [new Address($replyTo, MailSettings::fromName())] : [],
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function markdownContent(string $view, array $data = []): Content
    {
        return new Content(
            markdown: $view,
            with: $data + [
                'storeName' => MailSettings::fromName(),
                'storeUrl' => url('/'),
                'supportEmail' => MailSettings::supportEmail(),
            ],
        );
    }
}
