<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MyMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $otp;
    public $verfiyregister;
    public $verificationaccepted;
    public $notificationTenant;
    public $verificationstore;
    public $verificationreject;
    public $verificationrejectpermanently;
    public $verificationrerequest;
    public $enrollmentsendtenant;
    public $enrollmentgeneratecode;
    
    public function __construct($user = null, $otp = null , $verfiyregister = null , $verificationaccepted = null , $notificationTenant = null , $verificationstore = null, $verificationreject = null , $verificationrejectpermanently = null
    ,$verificationrerequest = null, $enrollmentsendtenant = null , $enrollmentgeneratecode = null)
    {
        $this->user = $user;
        $this->otp = $otp;
        $this->verfiyregister = $verfiyregister;
        $this->verificationaccepted = $verificationaccepted;
        $this->notificationTenant = $notificationTenant;
        $this->verificationstore = $verificationstore;
        $this->verificationreject = $verificationreject;  
        $this->verificationrejectpermanently = $verificationrejectpermanently;
        $this->verificationrerequest = $verificationrerequest;
        $this->enrollmentsendtenant = $enrollmentsendtenant;
        $this->enrollmentgeneratecode = $enrollmentgeneratecode;
    }

    public function build()
    {
        if ($this->user && is_null($this->otp)) {
            return $this->subject('Hovee New User Registration Notification!!')
                ->view('emails.my_mail')
                ->with(['user' => $this->user]);
        } elseif ($this->user && $this->otp) {
            return $this->subject('Hovee - OTP Verification')
                ->view('emails.my_mail')
                ->with(['user' => $this->user, 'otp' => $this->otp]);
        }
        elseif ($this->verfiyregister) {
            return $this->subject('Welcome to Hovee! 🎉 Get Started Today')
                ->view('emails.my_mail')
                ->with(['verfiyregister' => $this->verfiyregister]);
        }
        elseif ($this->verificationstore && $this->notificationTenant) {
            return $this->subject($this->notificationTenant->title)
                ->view('emails.my_mail')
                ->with([
                    'verificationstore' => $this->verificationstore,
                    'notificationTenant' => $this->notificationTenant
                ]);
        }
        elseif ($this->verificationaccepted && $this->notificationTenant) {
            return $this->subject($this->notificationTenant->title)
                ->view('emails.my_mail')
                ->with([
                    'verificationaccepted' => $this->verificationaccepted,
                    'notificationTenant' => $this->notificationTenant
                ]);
        }
        elseif ($this->verificationreject && $this->notificationTenant) {
            return $this->subject($this->notificationTenant->title)
                ->view('emails.my_mail')
                ->with([
                    'verificationreject' => $this->verificationreject,
                    'notificationTenant' => $this->notificationTenant
                ]);
        }
        elseif ($this->verificationrejectpermanently && $this->notificationTenant) {
            return $this->subject($this->notificationTenant->title)
                ->view('emails.my_mail')
                ->with([
                    'verificationrejectpermanently' => $this->verificationrejectpermanently,
                    'notificationTenant' => $this->notificationTenant
                ]);
        }
        elseif ($this->verificationrerequest && $this->notificationTenant) {
            return $this->subject($this->notificationTenant->title)
                ->view('emails.my_mail')
                ->with([
                    'verificationrerequest' => $this->verificationrerequest,
                    'notificationTenant' => $this->notificationTenant
                ]);
        }
        elseif ($this->enrollmentsendtenant && $this->notificationTenant) {
            return $this->subject($this->enrollmentsendtenant->title)
                ->view('emails.my_mail')
                ->with([
                    'enrollmentsendtenant' => $this->enrollmentsendtenant,
                    'notificationTenant' => $this->notificationTenant
                ]);
        }
        elseif ($this->enrollmentgeneratecode && $this->notificationTenant) {
            return $this->subject($this->enrollmentgeneratecode->title)
                ->view('emails.my_mail')
                ->with([
                    'enrollmentgeneratecode' => $this->enrollmentgeneratecode,
                    'notificationTenant' => $this->notificationTenant
                ]);
        }
    }
}
