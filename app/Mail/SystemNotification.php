<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SystemNotification extends Mailable
{
    public function __construct(
        public string $heading,
        public string $bodyText,
        public string $targetUrl
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Case Management System: '.$this->heading
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'cms.system-email'
        );
    }
}