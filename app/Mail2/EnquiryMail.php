<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EnquiryMail extends Mailable
{
    use Queueable, SerializesModels;

    public $name;
    public $email;
    public $enquiry_for;
    public $messageContent; // Renamed to avoid conflict with the $message property in Mailable

    public function __construct($name, $email, $enquiry_for, $messageContent)
    {
        $this->name = $name;
        $this->email = $email;
        $this->enquiry_for = $enquiry_for;
        $this->messageContent = $messageContent; // Use a different name to avoid conflicts
    }

    public function build()
    {
        return $this->subject('New Enquiry Received')
                    ->view('emails.enquiry_mail'); // Ensure this view points to the correct email template
    }
}