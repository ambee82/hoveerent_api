<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OwnerRejectMail extends Mailable
{
    use Queueable, SerializesModels;

    public $propertyName;
    public $ownerName;
    public $tenantName;
    public $rejectReason;

    public function __construct($propertyName, $ownerName, $tenantName, $rejectReason)
    {
        $this->propertyName = $propertyName;
        $this->ownerName = $ownerName;
        $this->tenantName = $tenantName;
        $this->rejectReason = $rejectReason;
    }

    public function build()
    {
        return $this->subject('hovee Rent - Property verification rejected')
                    ->view('emails.owner_reject')
                    ->with([
                        'propertyName' => $this->propertyName,
                        'ownerName' => $this->ownerName,
                        'tenantName' => $this->tenantName,
                        'rejectReason' => $this->rejectReason,
                      ]);
    }
}