<?php

namespace App\Services;

use App\Mail\WelcomeMail;
use App\Models\User;

class AccountMailer extends TransactionalMailer
{
    public function welcome(User $user): void
    {
        if (! MailSettings::customerEmailsEnabled()) {
            return;
        }

        $this->queue(new WelcomeMail($user), (string) $user->email, [
            'event' => 'welcome',
            'user_id' => $user->id,
        ]);
    }
}
