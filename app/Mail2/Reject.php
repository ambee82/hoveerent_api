<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PropertyRejectMail extends Mailable
{
    use Queueable, SerializesModels;

    public $propertyName;
    public $ownerName;
    public $rejectReason;

    public function __construct($propertyName, $ownerName, $rejectReason)
    {
        $this->propertyName = $propertyName;
        $this->ownerName = $ownerName;
        $this->rejectReason = $rejectReason;
    }

    public function build()
    {
        return $this->subject('hovee - Your property ' . $this->propertyName . ' has been rejected')
                    ->view('emails.property_reject')
                    ->with([
                        'propertyName' => $this->propertyName,
                        'ownerName' => $this->ownerName,
                        'rejectReason' => $this->rejectReason,
                    ]);
    }
}