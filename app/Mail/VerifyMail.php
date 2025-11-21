<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class VerifyMail extends Mailable
{
    use Queueable, SerializesModels;

    public $otp;

    public function __construct($otp)
    {
        $this->otp = $otp;
    }

    public function build()
    {
        return $this->subject('Verify Your Email –  hovee Rent  OTP')
                    ->view('emails.mail_otp') // Point to the OTP template (e.g., resources/views/emails/otp.blade.php)
                    ->with(['otp' => $this->otp]);
    }
}