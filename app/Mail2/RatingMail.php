<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class RatingMail extends Mailable
{
    use Queueable, SerializesModels;

    public $propertyName;
    public $ownerName;
    public $tenantName;
    public $ratingQuarter;
    public $ratingScore;

    /**
     * Create a new message instance.
     *
     * @param string $propertyName
     * @param string $ownerName
     * @param string $tenantName
     * @param string $ratingQuarter
     * @param float $ratingScore
     */
    public function __construct(
        string $propertyName,
        string $ownerName,
        string $tenantName,
        string $ratingQuarter,
        float $ratingScore
    ) {
        $this->propertyName = $propertyName;
        $this->ownerName = $ownerName;
        $this->tenantName = $tenantName;
        $this->ratingQuarter = $ratingQuarter;
        $this->ratingScore = $ratingScore;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
  

public function build()
{
    // Get role name
    $role = (auth()->user()->role == 1) ? 'Owner' : 'Tenant';
    $subject = (auth()->user()->role == 1) ? 'New Rating Received from Property' : 'New Rating Received from';

    return $this->subject($subject." ". $role)
        ->view('emails.rating_mail') // Ensure this blade file exists
        ->with([
            'propertyName'  => $this->propertyName,
            'ownerName'     => $this->ownerName,
            'tenantName'    => $this->tenantName,
            'ratingQuarter' => $this->ratingQuarter,
            'ratingScore'   => $this->ratingScore,
        ]);
}

}