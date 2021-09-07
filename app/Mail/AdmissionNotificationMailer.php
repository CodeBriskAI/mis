<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Http\Request;
use Illuminate\Mail\Mailable;

use Illuminate\Queue\SerializesModels;

class AdmissionNotificationMailer extends Mailable
{
    use Queueable, SerializesModels;

    protected $request;

    /**
     * @param Request $request
     */
    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this
            ->view('emails.admission', ['request' => $this->request])
            ->subject('Laravel Framework Training')
            ->bcc('fakhar@softpyramid.com', 'Fakhar Khan')
            ->from('rizwan@codebrisk.com', 'Codebrisk');


    }
}
