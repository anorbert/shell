<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountVerifiedWelcome extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Welcome to Phantom Trades — Your Account Is Verified',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.account-verified-welcome',
            with: [
                'user' => $this->user,
                'supportEmail' => config('support.inbox_email'),
            ],
        );
    }
}
