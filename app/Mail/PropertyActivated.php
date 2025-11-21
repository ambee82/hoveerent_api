<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\WhoweProperty;

class PropertyActivated extends Mailable
{
    use Queueable, SerializesModels;

    public $property;
    public $user;
    public $isBlocked;
    public $reason;

    public function __construct(WhoweProperty $property, $user, $isBlocked, $reason)
    {
        $this->property = $property;
        $this->user = $user;
        $this->isBlocked = $isBlocked;
        $this->reason = $reason;
    }

    public function build()
    {
        $subject = $this->isBlocked 
            ? 'Your Property Listing Has Been Blocked' 
            : 'Your Property Listing Has Been Unblocked';

        return $this->subject($subject)
                    ->view('emails.property_activated')
                    ->with([
                        'property' => $this->property,
                        'user' => $this->user,
                        'isBlocked' => $this->isBlocked,
                        'reason' => $this->reason,
                        'userName' => $this->user->name ?? $this->user->username ?? 'User' 
                    ]);
    }
}
