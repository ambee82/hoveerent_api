<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SubscriptionExpired extends Mailable
{
    use Queueable, SerializesModels;

    public $emailData;

    public function __construct($emailData)
    {
        $this->emailData = $emailData;
    }

    public function build()
    {
        return $this->subject('Your Subscription Has Expired')
            ->view('emails.subscription_expired')
            ->with([
                'user_name' => $this->emailData['user_name'],
                'plan_name' => $this->emailData['plan_name'],
                'expiry_date' => $this->emailData['expiry_date'],
                'plan_description' => $this->emailData['plan_description'],
                'plan_price' => $this->emailData['plan_price'],
            ]);
    }
}