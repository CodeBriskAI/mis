<?php

namespace App\Mail;

use App\Models\Leave;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;

use Illuminate\Queue\SerializesModels;

class LeaveApprovedNotification extends Mailable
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
            ->view('emails.leave-approved', ['leave' => $this->leave])
            ->subject('Leave has been approved')
            ->from('rizwan@codebrisk.com', 'Codebrisk');


    }
}
