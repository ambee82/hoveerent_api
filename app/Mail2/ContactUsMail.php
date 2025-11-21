<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ContactUsMail extends Mailable
{
    use Queueable, SerializesModels;

    public $userType;
    public $phoneNumber;
    public $subject;
    public $email;
    public $description;
    public $imagePath;

    public function __construct($userType, $phoneNumber, $subject, $email, $description, $imagePath)
    {
        $this->userType = $userType;
        $this->phoneNumber = $phoneNumber;
        $this->subject = $subject;
        $this->email = $email;
        $this->description = $description;
        $this->imagePath = $imagePath;
    }

    public function build()
    {
        return $this->subject('hovee - New enquiry received')
                    ->view('emails.contact_us'); // Ensure this view points to the correct email template
    }
}