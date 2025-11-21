<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Storage;


class AddOnMail extends Mailable implements ShouldQueue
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

    public function build()
    {
        return $this->subject('hovee Rent - AddOn Purchase Confirmation')
            ->view('emails.addon-success')
            ->attach(Storage::path($this->invoicePath)); 
    }
}
