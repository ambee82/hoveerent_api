<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SubscriptionReminder extends Mailable
{
    use Queueable, SerializesModels;

    public $emailData;

    public function __construct($emailData)
    {
        $this->emailData = $emailData;
    }

    public function build()
    {
        return $this->subject('Subscription Expiry Reminder')
            ->view('emails.subscription_reminder')
            ->with([
                'user_name' => $this->emailData['user_name'],
                'plan_name' => $this->emailData['plan_name'],
                'expiry_date' => $this->emailData['expiry_date'],
                'days_remaining' => $this->emailData['days_remaining'],
                'plan_description' => $this->emailData['plan_description'],
                'plan_price' => $this->emailData['plan_price'],
            ]);
    }
}