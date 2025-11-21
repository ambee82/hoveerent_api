<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class AccountDeactivated extends Mailable
{
    use Queueable, SerializesModels;

    public $name;
    public $reason;


    public function __construct($name, $reason)
    {
        $this->name = $name;
        $this->reason = $reason;
    }

    public function build()
    {
        return $this->subject('Your hovee Rent Account Has Been Deactivated')
                    ->view('emails.account_deactivated')
                     ->with([
                        'name' => $this->name,
                        'reason' => $this->reason,
                    ]);
    }
}