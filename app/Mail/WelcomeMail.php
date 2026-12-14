<?php

namespace App\Mail;

use App\Models\User;
use App\Services\MailSettings;
use Illuminate\Mail\Mailables\Content;

class WelcomeMail extends StoreMailable
{
    public function __construct(public User $user) {}

    protected function subjectLine(): string
    {
        return 'Welcome to '.MailSettings::fromName();
    }

    public function content(): Content
    {
        return $this->markdownContent('emails.auth.welcome', ['user' => $this->user]);
    }
}
