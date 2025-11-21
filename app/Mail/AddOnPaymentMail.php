<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AddOnPaymentMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $user;
    public $payment;
    public $invoicePath;

    public function __construct($user, $payment, $invoicePath)
    {
        $this->user = $user;
        $this->payment = $payment;
        $this->invoicePath = $invoicePath;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Payment Successful – Add-On Activated',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.add_on_payment',
            with: [
                'user' => $this->user,
                'payment' => $this->payment,
            ],
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromStorage($this->invoicePath)
                ->as('AddOn_Invoice_'.$this->payment->invoice.'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}