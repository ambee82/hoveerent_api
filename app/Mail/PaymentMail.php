<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Storage;

class PaymentMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $user;
    public $payment;
    public $invoicePath;

    /**
     * Create a new message instance.
     */
    public function __construct($user, $payment, string $invoicePath)
    {
        $this->user = $user;
        $this->payment = $payment;
        $this->invoicePath = $invoicePath;
    }

    /**
     * Build the message.
     */
    public function build()
    {
        $subject = 'Payment Successful – ' . $this->payment->name . ' Plan Activated';

        return $this->subject($subject)
            ->view('emails.payment-success')
            ->attach(Storage::path($this->invoicePath));
    }
}
