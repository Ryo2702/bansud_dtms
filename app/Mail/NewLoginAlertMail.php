<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewLoginAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $ipAddress;
    public $userAgent;
    public $time;

    public function __construct(User $user, string $ipAddress, string $userAgent)
    {
        $this->user = $user;
        $this->ipAddress = $ipAddress;
        $this->userAgent = $userAgent;
        $this->time = now()->format('F j, Y g:i A');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Security Notice: New Login Detected - ' . config('app.name'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.new-login-alert',
            with: [
                'userName' => $this->user->name,
                'ipAddress' => $this->ipAddress,
                'userAgent' => $this->userAgent,
                'time' => $this->time,
            ],
        );
    }
}
