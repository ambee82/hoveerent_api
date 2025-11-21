<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PropertyVerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $property;
    public $name;

    public function __construct($property,$name)
    {
        $this->property = $property;
        $this->name = $name;
    }

    public function build()
    {
        return $this->subject("hovee rent - {$this->property->property_name} Property Verification Request")
            ->view('emails.property_verification')
            ->with([
                'property_name' => $this->property->property_name,
                'name' => $this->name,
                'expected_rent' => $this->property->expected_rent,
            ]);
    }
}
