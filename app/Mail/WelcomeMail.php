<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $appUrl;

    public function __construct(public User $user)
    {
        $configured = (string) (config('services.frontend_url') ?: '');
        $this->appUrl = ($configured !== '' && !str_contains($configured, 'localhost'))
            ? rtrim($configured, '/')
            : 'https://kiloneed.com';
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Welcome to Kiloneed — Every Need, Every Solution!',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.welcome',
            text: 'emails.welcome_text',
        );
    }
}
