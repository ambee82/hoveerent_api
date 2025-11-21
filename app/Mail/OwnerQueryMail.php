<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OwnerQueryMail extends Mailable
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
        return $this->subject('Tenancy Request – Additional Information Required')
                    ->view('emails.owner_query')
                    ->with([
                        'propertyName' => $this->propertyName,
                        'ownerName' => $this->ownerName,
                        'tenantName' => $this->tenantName,
                        'rejectReason' => $this->rejectReason,
                    ]);
    }
}