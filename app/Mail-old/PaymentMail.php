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
    public $plan;
    public $payment;
    public $invoicePath;

    public function __construct($user, $payment, $invoicePath, $plan)
    {
        $this->user = $user;
        $this->plan = $plan;
        $this->payment = $payment;
        $this->invoicePath = $invoicePath;
    }

    public function build()
    {
        return $this->subject('hoveerent payment success')
            ->view('emails.payment-success')
          
            ->attach(Storage::path($this->invoicePath)); 
    }
}
