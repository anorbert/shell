<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvestmentClientNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public string $notificationTitle,
        public string $notificationBody,
        public array $details = [],
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[SHELL AI Investment] '.$this->notificationTitle);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.investment-client-notification',
            with: [
                'notificationTitle' => $this->notificationTitle,
                'notificationBody' => $this->notificationBody,
                'details' => $this->details,
            ],
        );
    }
}
