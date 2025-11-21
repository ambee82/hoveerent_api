<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PropertyQueryMail extends Mailable
{
    use Queueable, SerializesModels;

    public $propertyName;
    public $ownerName;
    public $tenantName;
    public $queryReason;

    public function __construct($propertyName, $ownerName, $tenantName, $queryReason)
    {
        $this->propertyName = $propertyName;
        $this->ownerName = $ownerName;
        $this->tenantName = $tenantName;
        $this->queryReason = $queryReason;
    }

    public function build()
    {
        return $this->subject('hovee Rent - Your property ' . $this->propertyName . ' has been queried')
                    ->view('emails.property_query')
                    ->with([
                        'propertyName' => $this->propertyName,
                        'ownerName' => $this->ownerName,
                        'tenantName' => $this->tenantName,
                        'queryReason' => $this->queryReason,
                    ]);
    }
}