<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PropertyAcceptMail extends Mailable
{
    use Queueable, SerializesModels;

    public $propertyName;
    public $ownerName;
    // public $tenantName;

    public function __construct($propertyName, $ownerName, $tenantName)
    {
        $this->propertyName = $propertyName;
        $this->ownerName = $ownerName;
        // $this->tenantName = $tenantName;
    }

    public function build()
    {
        return $this->subject('hovee - Your property {$this->propertyName} accepted')
                    ->view('emails.property_accept')
                    ->with([
                        'propertyName' => $this->propertyName,
                        'ownerName' => $this->ownerName,
                        // 'tenantName' => $this->tenantName,
                    ]);
    }
}