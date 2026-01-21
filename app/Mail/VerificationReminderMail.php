<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerificationReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $verificationUrl;

    public function __construct(User $user)
    {
        $this->user = $user;
        // Token is already hashed in DB, we can't retrieve raw token
        // Admin needs to resend if user lost original email
        $this->verificationUrl = route('admin.users.index');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Reminder: Complete Your Account Setup - ' . $this->user->employee_id,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.verification-reminder',
            with: [
                'userName' => $this->user->name,
                'employeeId' => $this->user->employee_id,
                'expiresAt' => $this->user->token_expires_at->format('F j, Y'),
                'daysLeft' => now()->diffInDays($this->user->token_expires_at),
            ],
        );
    }
}