<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;


class PaymentCancellationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $username; // Pass data to the view
    public $price; // Pass data to the view
    public $duration; // Pass data to the view
    public $durationType; // Pass data to the view
    public $name; // Pass data to the view

    public function __construct($username, $price, $duration, $durationType, $name)
    {
        $this->username = $username;
        $this->price = $price;
        $this->duration = $duration;
        $this->durationType = $durationType;
        $this->name = $name;
    }

    public function build()
    {
        return $this->subject('Payment Cancelled – '.$this->name.  'Plan')
                    ->view('emails.payment_cancel_mail') // Blade template
                    ->with([
                        'username'=> $this->username,
                        'price'=> $this->price,
                        'duration'=> $this->duration,
                        'durationType'=> $this->durationType,
                        'name' => $this->name,
                      ]);
    }
}
