<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountVerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $token;
    public $verificationUrl;

    public function __construct(User $user, string $token)
    {
        $this->user = $user;
        $this->token = $token;
        $this->verificationUrl = route('verify.email', ['token' => $token]);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Verify Your Account - Employee ID: ' . $this->user->employee_id,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.account-verification',
            with: [
                'userName' => $this->user->name,
                'userEmail' => $this->user->email,
                'employeeId' => $this->user->employee_id,
                'departmentName' => $this->user->department_name ?? 'N/A',
                'verificationUrl' => $this->verificationUrl,
                'expiresAt' => $this->user->token_expires_at->format('F j, Y g:i A'),
            ],
        );
    }
}