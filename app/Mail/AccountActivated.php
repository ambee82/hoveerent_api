<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class AccountActivated extends Mailable
{
    use Queueable, SerializesModels;

    public $name;



    public function __construct($name)
    {
        $this->name = $name;
  
    }

    public function build()
    {
        return $this->subject('Your hovee Rent Account Has Been Activated')
                    ->view('emails.account_activated')
                     ->with([
                        'name' => $this->name,
                    ]);
    }
}