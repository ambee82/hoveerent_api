<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SendEnrollmentMail extends Mailable
{
    use Queueable, SerializesModels;

    public $property;
    public $ownername;
    public $tenantname;
    // public $reciverMail;

    public function __construct($property,$ownername,$tenantname)
    {
        $this->property = $property;
        $this->ownername = $ownername;
        $this->tenantname = $tenantname;
        // $this->reciverMail = $reciverMail;
    }

    public function build()
    {
        return $this->subject("hovee Rent - {$this->property->property_name} Enrollment Request")
            ->view('emails.owner_enrollment')
            ->with([
                'property_name' => $this->property->property_name,
                'owner_name' => $this->ownername,
                'tenant_name' => $this->tenantname,
                // 'reciver_mail' => $this->reciverMail,
            ]);
    }
}
