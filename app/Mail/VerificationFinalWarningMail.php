<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerificationFinalWarningMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'URGENT: Verify Your Account Today - ' . $this->user->employee_id,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.verification-final-warning',
            with: [
                'userName' => $this->user->name,
                'employeeId' => $this->user->employee_id,
                'expiresAt' => $this->user->token_expires_at->format('F j, Y g:i A'),
                'hoursLeft' => now()->diffInHours($this->user->token_expires_at),
            ],
        );
    }
}