<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EnrollmentClosedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $propertyName;
    public $ownerName;
    public $tenantName;
    public $cancelReason;

    public function __construct($propertyName, $ownerName, $tenantName, $cancelReason)
    {
        $this->propertyName = $propertyName;
        $this->ownerName = $ownerName;
        $this->tenantName = $tenantName;
        $this->cancelReason = $cancelReason;
    }

    public function build()
    {
        $subject = (auth()->user()->role == 1) //owner
            ? 'Tenancy Enrollment Closed  by Owner' 
            : 'Tenancy Enrollment Closed  by Tenant';

        return $this->subject($subject)
                    ->view('emails.enrollment_close')
                     ->with([
                        'propertyName' => $this->propertyName,
                        'ownerName' => $this->ownerName,
                        'tenantName' => $this->tenantName,
                        'cancelReason' => $this->cancelReason,
                    ]);;
    }
}