<?php

namespace App\Mail;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\ContactMessage;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells the seller that a visitor sent a message. Plain HTML on purpose: in a Markdown mail,
 * what the visitor typed could turn into links.
 */
class ContactMessageReceived extends Mailable
{
    public function __construct(public ContactMessage $contactMessage) {}

    public function envelope(): Envelope
    {
        // Nothing the visitor typed goes into the subject.
        return new Envelope(subject: 'Liên hệ mới từ website');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.contact-message-received',
            with: ['adminUrl' => ContactMessageResource::getUrl('view', ['record' => $this->contactMessage], panel: 'admin')],
        );
    }
}
