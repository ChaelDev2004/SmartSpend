<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class FranchiseApplicationStatus extends Mailable
{
    use Queueable, SerializesModels;

    public $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function build()
    {
        $status = $this->data['status'];
        $subject = "Franchise Application " . ucfirst(str_replace('_', ' ', $status));

        return $this->subject($subject)
                    ->view('emails.franchise-application-status')
                    ->with([
                        'application' => $this->data['application'],
                        'status' => $status,
                        'admin_notes' => $this->data['admin_notes'] ?? null,
                    ]);
    }
}
