<?php

namespace App\Mail;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TransactionNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $transaction;
    public $notificationType;
    public $actor;
    public $reason;
    public $reviewerRecord;

    public function __construct(User $user, Transaction $transaction, string $notificationType, User $actor = null, string $reason = null, $reviewerRecord = null)
    {
        $this->user = $user;
        $this->transaction = $transaction;
        $this->notificationType = $notificationType;
        $this->actor = $actor;
        $this->reason = $reason;
        $this->reviewerRecord = $reviewerRecord;
    }

    public function envelope(): Envelope
    {
        $subjects = [
            'received' => 'Transaction Received',
            'rejected' => 'Transaction Rejected',
            'cancelled' => 'Transaction Cancelled',
            'pending_review' => 'New Transaction for Review',
            'approved' => 'Transaction Approved',
            'completed' => 'Transaction Completed',
            'overdue' => 'URGENT: Transaction Beyond Time Processing',
        ];

        $subject = $subjects[$this->notificationType] ?? 'Transaction Update';
        $subject .= ' - ' . $this->transaction->transaction_code;

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        // Generate appropriate URL based on notification type
        $transactionUrl = route('transactions.show', encodeId($this->transaction->id));

        // For reviewer-specific notifications, use the review page URL
        if (in_array($this->notificationType, ['pending_review', 'overdue']) && $this->reviewerRecord) {
            $transactionUrl = route('transactions.reviews.review', encodeId($this->reviewerRecord->id));
        }

        return new Content(
            view: 'emails.transaction-notification',
            with: [
                'user' => $this->user,
                'transaction' => $this->transaction,
                'notificationType' => $this->notificationType,
                'actor' => $this->actor,
                'reason' => $this->reason,
                'transactionUrl' => $transactionUrl,
            ],
        );
    }
}
