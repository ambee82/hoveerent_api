<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class RatingPaymentMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $payment;
    public $invoicePath;

    /**
     * Create a new message instance.
     */
    public function __construct($user, $payment, $invoicePath)
    {
        $this->user = $user;
        $this->payment = $payment;
        $this->invoicePath = $invoicePath;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Payment Successful –  Tenant Rating Add-On Activated',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.rating_payment_email',
            with: [
                'user' => $this->user,
                'payment' => $this->payment
            ]
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        // Attach the invoice PDF
        return [
            Attachment::fromStorage($this->invoicePath)
                ->as('rating_invoice_' . $this->payment->invoice . '.pdf')
                ->withMime('application/pdf'),
        ];
    }
}