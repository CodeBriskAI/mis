<?php

namespace App\Mail;

use App\Models\Leave;
use Illuminate\Bus\Queueable;
use Illuminate\Http\Request;
use Illuminate\Mail\Mailable;

use Illuminate\Queue\SerializesModels;

class LeaveApplicationNotificationMailer extends Mailable
{
    use Queueable, SerializesModels;

    protected $leave;

    /**
     * @param Leave $leave
     */
    public function __construct(Leave $leave)
    {
        $this->leave = $leave;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this
            ->view('emails.leave-request', ['leave' => $this->leave])
            ->subject('Leave has been applied');


    }
}
