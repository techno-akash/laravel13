<?php

namespace App\Services;

use App\Mail\StoreMailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

abstract class TransactionalMailer
{
    /**
     * @param  string|list<string>  $recipients
     * @param  array<string, mixed>  $context
     */
    protected function queue(StoreMailable $mailable, string|array $recipients, array $context = []): void
    {
        $validRecipients = MailSettings::parseRecipients(
            is_array($recipients) ? implode(',', $recipients) : $recipients
        );

        if ($validRecipients === []) {
            return;
        }

        try {
            Mail::to($validRecipients)->queue($mailable);
        } catch (Throwable $exception) {
            Log::error('Unable to queue transactional email.', $context + [
                'mailable' => $mailable::class,
                'exception' => $exception,
            ]);
        }
    }
}
