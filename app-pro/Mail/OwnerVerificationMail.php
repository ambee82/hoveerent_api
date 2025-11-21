<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OwnerVerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $property;
    public $tenantname;
    public $ownername;
    public $tenantemail;

    public function __construct($property,$ownername,$tenantname,$tenantemail)
    {
        $this->property = $property;
        $this->ownername = $ownername;
        $this->tenantname = $tenantname;
        $this->tenantemail = $tenantemail;
    }

    public function build()
    {
        return $this->subject("hovee Rent - {$this->property->property_name} Verification Request")
            ->view('emails.owner_verification')
            ->with([
                'property_name' => $this->property->property_name,
                'tenant_name' => $this->tenantname,
                'owner_name' => $this->ownername,
                'tenantemail' => $this->tenantemail,
            ]);
    }
}
