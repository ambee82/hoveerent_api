<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class QuarterReminder extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $quarter;
    public $property;

    public function __construct($user, $quarter, $property)
    {
        $this->user = $user;
        $this->quarter = $quarter;
        $this->property = $property;
    }

    public function build()
    {
        return $this->subject("Q{$this->quarter} Rating Reminder")
                    ->view('emails.quarter_reminder')
                    ->with([
                        'user' => $this->user,
                        'quarter' => $this->quarter,
                        'property' => $this->property,
                    ]);
    }
}