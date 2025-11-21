<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OwnerEnrollmentQueryMail extends Mailable
{
    use Queueable, SerializesModels;

    public $propertyName;
    public $ownerName;
    public $tenantName;
    public $queryMessage;

    public function __construct($propertyName, $ownerName, $tenantName, $queryMessage)
    {
        $this->propertyName = $propertyName;
        $this->ownerName = $ownerName;
        $this->tenantName = $tenantName;
        $this->queryMessage = $queryMessage;
    }

    public function build()
    {
        return $this->subject('hovee Rent - Owner Query on Your Enrollment')
                    ->view('emails.enrollment_owner_query')
                    ->with([
                        'propertyName' => $this->propertyName,
                        'ownerName' => $this->ownerName,
                        'tenantName' => $this->tenantName,
                        'rejectReason' => $this->queryMessage,
                    ]);
    }
}