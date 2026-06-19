<?php

namespace App\Mail;

use App\Models\WorkspaceMember;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TeamInviteMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $member;
    public $workspaceName;
    public $acceptUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(WorkspaceMember $member, string $workspaceName, string $acceptUrl)
    {
        $this->member = $member;
        $this->workspaceName = $workspaceName;
        $this->acceptUrl = $acceptUrl;
    }

    /**
     * Build the message.
     */
    public function build()
    {
        return $this->subject('Undangan Bergabung Tim NexaBot AI — ' . $this->workspaceName)
                    ->markdown('emails.team_invite');
    }
}
