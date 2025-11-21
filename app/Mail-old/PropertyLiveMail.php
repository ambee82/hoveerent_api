<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;


class PropertyLiveMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $name; // Pass data to the view
    public $propertyName; // Pass data to the view

    public function __construct($name,$propertyName)
    {
        $this->name = $name;
        $this->propertyName = $propertyName;
    }

    public function build()
    {
        return $this->subject('Property live')
                    ->view('emails.property_live_mail') // Blade template
                    ->with([
                        'property_name' => $this->propertyName,
                        'name' => $this->name,
                    ]);
    }
}
