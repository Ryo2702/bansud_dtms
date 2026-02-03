<?php

namespace App\Helpers;

use App\Models\Notification;
use App\Models\Transaction;
use App\Models\User;
use App\Mail\TransactionNotificationMail;
use Illuminate\Support\Facades\Mail;

class NotificationHelper
{
    /**
     * Create notification for transaction received
     */
    public static function notifyTransactionReceived(Transaction $transaction, User $receiver)
    {
        // Notify creator
        if ($transaction->creator) {
            $notification = Notification::create([
                'user_id' => $transaction->creator->id,
                'transaction_id' => $transaction->id,
                'transaction_status' => $transaction->transaction_status,
                'type' => 'received',
                'priority' => $transaction->level_of_urgency,
                'action_type' => 'received',
                'actor_id' => $receiver->id,
                'actor_department' => $receiver->department?->name,
                'title' => 'Transaction Received',
                'message' => "Transaction {$transaction->transaction_code} has been received by {$receiver->name} at {$receiver->department?->name}.",
                'is_read' => false,
                'data' => [
                    'transaction_code' => $transaction->transaction_code,
                    'receiver_name' => $receiver->name,
                    'receiver_department' => $receiver->department?->name,
                    'received_at' => now()->toDateTimeString(),
                ],
            ]);

            // Send email notification
            self::sendEmailNotification($transaction->creator, $transaction, 'received', $receiver);
        }

        // Notify previous reviewers
        $previousReviewers = $transaction->reviewers()
            ->where('status', '!=', 'pending')
            ->get();

        foreach ($previousReviewers as $reviewer) {
            if ($reviewer->user && $reviewer->user->id !== $receiver->id) {
                Notification::create([
                    'user_id' => $reviewer->user->id,
                    'transaction_id' => $transaction->id,
                    'transaction_status' => $transaction->transaction_status,
                    'type' => 'received',
                    'priority' => $transaction->level_of_urgency,
                    'action_type' => 'received',
                    'actor_id' => $receiver->id,
                    'actor_department' => $receiver->department?->name,
                    'title' => 'Transaction Update: Received',
                    'message' => "Transaction {$transaction->transaction_code} you previously reviewed has been received by {$receiver->name} at {$receiver->department?->name}.",
                    'is_read' => false,
                    'data' => [
                        'transaction_code' => $transaction->transaction_code,
                        'receiver_name' => $receiver->name,
                        'receiver_department' => $receiver->department?->name,
                    ],
                ]);
            }
        }
    }

    /**
     * Create notification for transaction returned for resubmission
     */
    public static function notifyTransactionRejected(Transaction $transaction, User $rejector, string $reason = null)
    {
        // Notify creator
        if ($transaction->creator) {
            $notification = Notification::create([
                'user_id' => $transaction->creator->id,
                'transaction_id' => $transaction->id,
                'transaction_status' => $transaction->transaction_status,
                'type' => 'returned',
                'priority' => $transaction->level_of_urgency,
                'action_type' => 'returned',
                'actor_id' => $rejector->id,
                'actor_department' => $rejector->department?->name,
                'title' => 'Transaction Returned for Resubmission',
                'message' => "Transaction {$transaction->transaction_code} has been returned by {$rejector->name} from {$rejector->department?->name} and requires corrections." . ($reason ? " Reason: {$reason}" : ""),
                'is_read' => false,
                'data' => [
                    'transaction_code' => $transaction->transaction_code,
                    'rejector_name' => $rejector->name,
                    'rejector_department' => $rejector->department?->name,
                    'reason' => $reason,
                    'returned_at' => now()->toDateTimeString(),
                ],
            ]);

            // Send email notification
            self::sendEmailNotification($transaction->creator, $transaction, 'returned', $rejector, $reason);
        }

        // Notify origin department head
        if ($transaction->originDepartment && $transaction->originDepartment->head) {
            Notification::create([
                'user_id' => $transaction->originDepartment->head->id,
                'transaction_id' => $transaction->id,
                'transaction_status' => $transaction->transaction_status,
                'type' => 'returned',
                'priority' => $transaction->level_of_urgency,
                'action_type' => 'returned',
                'actor_id' => $rejector->id,
                'actor_department' => $rejector->department?->name,
                'title' => 'Department Transaction Returned',
                'message' => "Transaction {$transaction->transaction_code} from your department has been returned by {$rejector->name} at {$rejector->department?->name} for resubmission." . ($reason ? " Reason: {$reason}" : ""),
                'is_read' => false,
                'data' => [
                    'transaction_code' => $transaction->transaction_code,
                    'rejector_name' => $rejector->name,
                    'rejector_department' => $rejector->department?->name,
                    'reason' => $reason,
                ],
            ]);
        }

        // Notify previous reviewers
        $previousReviewers = $transaction->reviewers()
            ->where('status', '!=', 'pending')
            ->get();

        foreach ($previousReviewers as $reviewer) {
            if ($reviewer->user && $reviewer->user->id !== $rejector->id) {
                Notification::create([
                    'user_id' => $reviewer->user->id,
                    'transaction_id' => $transaction->id,
                    'transaction_status' => $transaction->transaction_status,
                    'type' => 'returned',
                    'priority' => $transaction->level_of_urgency,
                    'action_type' => 'returned',
                    'actor_id' => $rejector->id,
                    'actor_department' => $rejector->department?->name,
                    'title' => 'Transaction Update: Returned',
                    'message' => "Transaction {$transaction->transaction_code} you previously reviewed has been returned by {$rejector->name} at {$rejector->department?->name} for corrections and resubmission.",
                    'is_read' => false,
                ]);
            }
        }
    }

    /**
     * Create notification for transaction cancelled
     */
    public static function notifyTransactionCancelled(Transaction $transaction, User $canceller, string $reason = null)
    {
        // Notify all reviewers
        $allReviewers = $transaction->reviewers()->get();

        foreach ($allReviewers as $reviewer) {
            if ($reviewer->user && $reviewer->user->id !== $canceller->id) {
                Notification::create([
                    'user_id' => $reviewer->user->id,
                    'transaction_id' => $transaction->id,
                    'transaction_status' => $transaction->transaction_status,
                    'type' => 'canceled',
                    'priority' => $transaction->level_of_urgency,
                    'action_type' => 'cancelled',
                    'actor_id' => $canceller->id,
                    'actor_department' => $canceller->department?->name,
                    'title' => 'Transaction Cancelled',
                    'message' => "Transaction {$transaction->transaction_code} has been cancelled by {$canceller->name} at {$canceller->department?->name}." . ($reason ? " Reason: {$reason}" : ""),
                    'is_read' => false,
                    'data' => [
                        'transaction_code' => $transaction->transaction_code,
                        'canceller_name' => $canceller->name,
                        'canceller_department' => $canceller->department?->name,
                        'reason' => $reason,
                        'cancelled_at' => now()->toDateTimeString(),
                    ],
                ]);

                // Send email notification
                if ($reviewer->user->email) {
                    self::sendEmailNotification($reviewer->user, $transaction, 'cancelled', $canceller, $reason);
                }
            }
        }

        // Notify origin department head
        if ($transaction->originDepartment && $transaction->originDepartment->head) {
            Notification::create([
                'user_id' => $transaction->originDepartment->head->id,
                'transaction_id' => $transaction->id,
                'transaction_status' => $transaction->transaction_status,
                'type' => 'canceled',
                'priority' => $transaction->level_of_urgency,
                'action_type' => 'cancelled',
                'actor_id' => $canceller->id,
                'actor_department' => $canceller->department?->name,
                'title' => 'Department Transaction Cancelled',
                'message' => "Transaction {$transaction->transaction_code} from your department has been cancelled by {$canceller->name} at {$canceller->department?->name}." . ($reason ? " Reason: {$reason}" : ""),
                'is_read' => false,
                'data' => [
                    'reason' => $reason,
                ],
            ]);
        }
    }

    /**
     * Create notification for new pending review
     */
    public static function notifyNewReview(Transaction $transaction, User $reviewer, $reviewerRecord = null)
    {
        $urgencyLabel = match($transaction->level_of_urgency) {
            'highly_urgent' => 'HIGHLY URGENT',
            'urgent' => 'URGENT',
            default => ''
        };
        $urgencyPrefix = $urgencyLabel ? "[{$urgencyLabel}] " : '';

        Notification::create([
            'user_id' => $reviewer->id,
            'transaction_id' => $transaction->id,
            'transaction_status' => $transaction->transaction_status,
            'type' => 'pending',
            'priority' => $transaction->level_of_urgency,
            'action_type' => 'pending_review',
            'actor_id' => $transaction->created_by,
            'actor_department' => $transaction->originDepartment?->name,
            'title' => 'New Transaction for Review',
            'message' => "{$urgencyPrefix}Transaction {$transaction->transaction_code} from {$transaction->originDepartment?->name} is now pending your review (Step {$transaction->current_workflow_step} of {$transaction->total_workflow_steps}).",
            'is_read' => false,
            'data' => [
                'transaction_code' => $transaction->transaction_code,
                'level_of_urgency' => $transaction->level_of_urgency,
                'origin_department' => $transaction->originDepartment?->name,
                'created_by' => $transaction->creator?->name,
            ],
        ]);

        // Send email notification
        self::sendEmailNotification($reviewer, $transaction, 'pending_review', null, null, $reviewerRecord);
    }

    /**
     * Create notification for approved transaction
     */
    public static function notifyTransactionApproved(Transaction $transaction, User $approver)
    {
        // Notify creator
        if ($transaction->creator) {
            Notification::create([
                'user_id' => $transaction->creator->id,
                'transaction_id' => $transaction->id,
                'transaction_status' => $transaction->transaction_status,
                'type' => 'approved',
                'priority' => $transaction->level_of_urgency,
                'action_type' => 'approved',
                'actor_id' => $approver->id,
                'actor_department' => $approver->department?->name,
                'title' => 'Transaction Approved',
                'message' => "Transaction {$transaction->transaction_code} has been approved by {$approver->name} at {$approver->department?->name} (Step {$transaction->current_workflow_step} of {$transaction->total_workflow_steps}).",
                'is_read' => false,
                'data' => [
                    'transaction_code' => $transaction->transaction_code,
                    'approver_name' => $approver->name,
                    'approver_department' => $approver->department?->name,
                ],
            ]);
        }
    }

    /**
     * Create notification for completed transaction
     */
    public static function notifyTransactionCompleted(Transaction $transaction)
    {
        // Notify creator
        if ($transaction->creator) {
            Notification::create([
                'user_id' => $transaction->creator->id,
                'transaction_id' => $transaction->id,
                'transaction_status' => 'completed',
                'type' => 'completed',
                'priority' => $transaction->level_of_urgency,
                'action_type' => 'completed',
                'title' => 'Transaction Completed Successfully',
                'message' => "Good news! Transaction {$transaction->transaction_code} has completed all review steps and is now ready for your confirmation.",
                'is_read' => false,
                'data' => [
                    'transaction_code' => $transaction->transaction_code,
                    'completed_at' => now()->toDateTimeString(),
                ],
            ]);

            // Send email notification
            self::sendEmailNotification($transaction->creator, $transaction, 'completed');
        }

        // Notify all reviewers who participated
        $allReviewers = $transaction->reviewers()->where('status', 'approved')->get();
        foreach ($allReviewers as $reviewer) {
            if ($reviewer->user) {
                Notification::create([
                    'user_id' => $reviewer->user->id,
                    'transaction_id' => $transaction->id,
                    'transaction_status' => 'completed',
                    'type' => 'completed',
                    'priority' => $transaction->level_of_urgency,
                    'action_type' => 'completed',
                    'title' => 'Transaction Completed',
                    'message' => "Transaction {$transaction->transaction_code} you previously reviewed has successfully completed all workflow steps.",
                    'is_read' => false,
                ]);
            }
        }
    }

    /**
     * Create notification for overdue transaction
     */
    public static function notifyTransactionOverdue(Transaction $transaction, User $reviewer, $reviewerRecord = null)
    {
        // Calculate how long it's been overdue
        $dueDate = $transaction->due_date;
        $now = now();
        $hoursOverdue = $dueDate ? $now->diffInHours($dueDate) : 0;

        $notification = Notification::create([
            'user_id' => $reviewer->id,
            'transaction_id' => $transaction->id,
            'transaction_status' => 'overdue',
            'type' => 'overdue',
            'priority' => 'highly_urgent', // Overdue is always highly urgent
            'action_type' => 'overdue',
            'actor_id' => $reviewer->id,
            'actor_department' => $reviewer->department?->name,
            'title' => 'URGENT: Transaction Overdue',
            'message' => "⚠️ IMMEDIATE ACTION REQUIRED: Transaction {$transaction->transaction_code} is overdue by {$hoursOverdue} hours and needs your review NOW!",
            'is_read' => false,
            'data' => [
                'transaction_code' => $transaction->transaction_code,
                'level_of_urgency' => $transaction->level_of_urgency,
                'due_date' => $dueDate?->toDateTimeString(),
                'hours_overdue' => $hoursOverdue,
                'reviewer_name' => $reviewer->name,
                'reviewer_department' => $reviewer->department?->name,
            ],
        ]);

        // Send email notification
        self::sendEmailNotification($reviewer, $transaction, 'overdue', $reviewer, null, $reviewerRecord);

        return $notification;
    }

    /**
     * Send email notification
     */
    private static function sendEmailNotification(User $user, Transaction $transaction, string $type, User $actor = null, string $reason = null, $reviewerRecord = null)
    {
        try {
            if ($user->email) {
                Mail::to($user->email)->send(
                    new TransactionNotificationMail($user, $transaction, $type, $actor, $reason, $reviewerRecord)
                );
            }
        } catch (\Exception $e) {
            \Log::error('Failed to send notification email: ' . $e->getMessage());
        }
    }

    /**
     * Mark notification as read
     */
    public static function markAsRead(int $notificationId)
    {
        $notification = Notification::find($notificationId);
        if ($notification) {
            $notification->markAsRead();
        }
    }

    /**
     * Mark all notifications as read for a user
     */
    public static function markAllAsRead(int $userId)
    {
        Notification::where('user_id', $userId)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
    }

    /**
     * Get unread count for user
     */
    public static function getUnreadCount(int $userId): int
    {
        return Notification::where('user_id', $userId)
            ->where('is_read', false)
            ->count();
    }

    /**
     * Get notifications for user with priority sorting
     */
    public static function getNotifications(int $userId, int $limit = 50)
    {
        return Notification::where('user_id', $userId)
            ->with(['transaction', 'actor'])
            ->byPriority()
            ->latest('created_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Notify requester when transaction is created for them
     */
    public static function notifyTransactionCreatedForRequester(Transaction $transaction)
    {
        // Only notify if the requester is different from the creator
        if ($transaction->requested_by_staff_id) {
            // Transaction was requested for a staff member
            $staff = $transaction->requestedByStaff;

            if ($staff) {
                // Create notification for the staff (if they have a user account linked)
                // For now, we'll just log it or skip since staff might not have user accounts
                // You can extend this later if staff members have user accounts
            }
        } elseif ($transaction->requested_by && $transaction->requested_by !== $transaction->created_by) {
            // Transaction was requested for a different user
            Notification::create([
                'user_id' => $transaction->requested_by,
                'transaction_id' => $transaction->id,
                'transaction_status' => $transaction->transaction_status,
                'type' => 'created_for_you',
                'priority' => $transaction->level_of_urgency,
                'action_type' => 'created',
                'actor_id' => $transaction->created_by,
                'actor_department' => $transaction->creator?->department?->name,
                'title' => 'Transaction Created on Your Behalf',
                'message' => "{$transaction->creator?->name} has created transaction {$transaction->transaction_code} for you. Workflow: {$transaction->workflow?->transactionType?->name}.",
                'is_read' => false,
                'data' => [
                    'transaction_code' => $transaction->transaction_code,
                    'creator_name' => $transaction->creator?->name,
                    'workflow_name' => $transaction->workflow?->transaction_name,
                    'created_at' => $transaction->created_at?->toDateTimeString(),
                ],
            ]);

            // Send email notification if requester has email
            if ($transaction->requester && $transaction->requester->email) {
                self::sendEmailNotification(
                    $transaction->requester,
                    $transaction,
                    'created_for_you',
                    $transaction->creator
                );
            }
        }
    }
}
