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
                    'received_at' => system_now()->toDateTimeString(),
                ],
            ]);

            // Send email notification
            self::sendEmailNotification($transaction->creator, $transaction, 'received', $receiver);
        }

        // Notify previous reviewers — eager load user to prevent N+1
        $previousReviewers = $transaction->reviewers()
            ->with('user')
            ->where('status', '!=', 'pending')
            ->get();

        $bulkNotifications = [];
        $now = system_now();

        foreach ($previousReviewers as $reviewer) {
            if ($reviewer->user && $reviewer->user->id !== $receiver->id) {
                $bulkNotifications[] = [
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
                    'data' => json_encode([
                        'transaction_code' => $transaction->transaction_code,
                        'receiver_name' => $receiver->name,
                        'receiver_department' => $receiver->department?->name,
                    ]),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (!empty($bulkNotifications)) {
            Notification::insert($bulkNotifications);
        }
    }

    /**
     * Create notification for transaction returned for resubmission
     */
    public static function notifyTransactionReturned(Transaction $transaction, User $returner, string $reason = null)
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
                'actor_id' => $returner->id,
                'actor_department' => $returner->department?->name,
                'title' => 'Transaction Returned for Resubmission',
                'message' => "Transaction {$transaction->transaction_code} has been returned by {$returner->name} from {$returner->department?->name} and requires corrections." . ($reason ? " Reason: {$reason}" : ""),
                'is_read' => false,
                'data' => [
                    'transaction_code' => $transaction->transaction_code,
                    'returner_name' => $returner->name,
                    'returner_department' => $returner->department?->name,
                    'reason' => $reason,
                    'returned_at' => system_now()->toDateTimeString(),
                ],
            ]);

            // Send email notification
            self::sendEmailNotification($transaction->creator, $transaction, 'returned', $returner, $reason);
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
                'actor_id' => $returner->id,
                'actor_department' => $returner->department?->name,
                'title' => 'Department Transaction Returned',
                'message' => "Transaction {$transaction->transaction_code} from your department has been returned by {$returner->name} at {$returner->department?->name} for resubmission." . ($reason ? " Reason: {$reason}" : ""),
                'is_read' => false,
                'data' => [
                    'transaction_code' => $transaction->transaction_code,
                    'returner_name' => $returner->name,
                    'returner_department' => $returner->department?->name,
                    'reason' => $reason,
                ],
            ]);
        }

        // Notify previous reviewers — eager load user to prevent N+1
        $previousReviewers = $transaction->reviewers()
            ->with('user')
            ->where('status', '!=', 'pending')
            ->get();

        $bulkNotifications = [];
        $now = system_now();

        foreach ($previousReviewers as $reviewer) {
            if ($reviewer->user && $reviewer->user->id !== $returner->id) {
                $bulkNotifications[] = [
                    'user_id' => $reviewer->user->id,
                    'transaction_id' => $transaction->id,
                    'transaction_status' => $transaction->transaction_status,
                    'type' => 'returned',
                    'priority' => $transaction->level_of_urgency,
                    'action_type' => 'returned',
                    'actor_id' => $returner->id,
                    'actor_department' => $returner->department?->name,
                    'title' => 'Transaction Update: Returned',
                    'message' => "Transaction {$transaction->transaction_code} you previously reviewed has been returned by {$returner->name} at {$returner->department?->name} for corrections and resubmission.",
                    'is_read' => false,
                    'data' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (!empty($bulkNotifications)) {
            Notification::insert($bulkNotifications);
        }
    }

    /**
     * Create notification for transaction cancelled
     */
    public static function notifyTransactionCancelled(Transaction $transaction, User $canceller, string $reason = null)
    {
        // Notify all reviewers — eager load user to prevent N+1
        $allReviewers = $transaction->reviewers()->with('user')->get();
        $bulkNotifications = [];
        $now = system_now();
        $emailRecipients = [];

        foreach ($allReviewers as $reviewer) {
            if ($reviewer->user && $reviewer->user->id !== $canceller->id) {
                $bulkNotifications[] = [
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
                    'data' => json_encode([
                        'transaction_code' => $transaction->transaction_code,
                        'canceller_name' => $canceller->name,
                        'canceller_department' => $canceller->department?->name,
                        'reason' => $reason,
                        'cancelled_at' => $now->toDateTimeString(),
                    ]),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                // Collect email recipients for queued sending
                if ($reviewer->user->email) {
                    $emailRecipients[] = $reviewer->user;
                }
            }
        }

        if (!empty($bulkNotifications)) {
            Notification::insert($bulkNotifications);
        }

        // Queue emails after bulk insert
        foreach ($emailRecipients as $recipient) {
            self::sendEmailNotification($recipient, $transaction, 'cancelled', $canceller, $reason);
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
                    'completed_at' => system_now()->toDateTimeString(),
                ],
            ]);

            // Send email notification
            self::sendEmailNotification($transaction->creator, $transaction, 'completed');
        }

        // Notify all reviewers who participated — eager load user, bulk insert
        $allReviewers = $transaction->reviewers()->with('user')->where('status', 'approved')->get();
        $bulkNotifications = [];
        $now = system_now();

        foreach ($allReviewers as $reviewer) {
            if ($reviewer->user) {
                $bulkNotifications[] = [
                    'user_id' => $reviewer->user->id,
                    'transaction_id' => $transaction->id,
                    'transaction_status' => 'completed',
                    'type' => 'completed',
                    'priority' => $transaction->level_of_urgency,
                    'action_type' => 'completed',
                    'title' => 'Transaction Completed',
                    'message' => "Transaction {$transaction->transaction_code} you previously reviewed has successfully completed all workflow steps.",
                    'is_read' => false,
                    'data' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (!empty($bulkNotifications)) {
            Notification::insert($bulkNotifications);
        }
    }

    /**
     * Create notification for overdue transaction
     */
    public static function notifyTransactionOverdue(Transaction $transaction, User $reviewer, $reviewerRecord = null)
    {
        // Calculate how long it's been overdue
        $dueDate = $transaction->due_date;
        $now = system_now();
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
                Mail::to($user->email)->queue(
                    new TransactionNotificationMail($user, $transaction, $type, $actor, $reason, $reviewerRecord)
                );
            }
        } catch (\Exception $e) {
            \Log::error('Failed to queue notification email: ' . $e->getMessage());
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
                'read_at' => system_now(),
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
     * Create notification for transaction reminder
     */
    public static function notifyTransactionReminder(Transaction $transaction, User $recipient, string $reminderType, User $sender)
    {
        $title = match($reminderType) {
            'overdue' => 'Transaction Reminder: Overdue',
            'not_received_reviewer' => 'Transaction Reminder: Awaiting Receive',
            'not_received_origin' => 'Transaction Reminder: Pending Receive Confirmation',
            default => 'Transaction Reminder'
        };

        $message = match($reminderType) {
            'overdue' => "⏰ REMINDER: Transaction {$transaction->transaction_code} is overdue and requires your immediate attention.",
            'not_received_reviewer' => "⏰ REMINDER: You have not yet confirmed receipt of transaction {$transaction->transaction_code}. Please acknowledge receipt to proceed.",
            'not_received_origin' => "⏰ REMINDER: Transaction {$transaction->transaction_code} has been completed and is awaiting your receipt confirmation.",
            default => "⏰ REMINDER: Transaction {$transaction->transaction_code} requires your attention."
        };

        $priority = match($reminderType) {
            'overdue' => 'highly_urgent',
            'not_received_reviewer' => 'urgent',
            default => $transaction->level_of_urgency
        };

        Notification::create([
            'user_id' => $recipient->id,
            'transaction_id' => $transaction->id,
            'transaction_status' => $transaction->transaction_status,
            'type' => $reminderType === 'overdue' ? 'overdue' : 'pending',
            'priority' => $priority,
            'action_type' => 'reminder',
            'actor_id' => $sender->id,
            'actor_department' => $sender->department?->name,
            'title' => $title,
            'message' => $message,
            'is_read' => false,
            'data' => [
                'transaction_code' => $transaction->transaction_code,
                'reminder_type' => $reminderType,
                'sender_name' => $sender->name,
                'sender_department' => $sender->department?->name,
                'sent_at' => system_now()->toDateTimeString(),
            ],
        ]);

        // Send email notification
        $emailSubject = match($reminderType) {
            'overdue' => 'Reminder: Transaction Overdue',
            'not_received_reviewer' => 'Reminder: Receipt Acknowledgement Required',
            'not_received_origin' => 'Reminder: Pending Receive Confirmation',
            default => 'Reminder: Transaction Requires Attention'
        };

        self::sendEmailNotification($recipient, $transaction, 'reminder', $sender, $emailSubject);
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

    /**
     * Notify previous reviewer when transaction is returned to them
     */
    public static function notifyTransactionReturnedToPrevious(Transaction $transaction, User $previousReviewer, User $returner, string $reason = null)
    {
        // Notify the previous reviewer
        Notification::create([
            'user_id' => $previousReviewer->id,
            'transaction_id' => $transaction->id,
            'transaction_status' => $transaction->transaction_status,
            'type' => 'returned_to_previous',
            'priority' => $transaction->level_of_urgency,
            'action_type' => 'returned',
            'actor_id' => $returner->id,
            'actor_department' => $returner->department?->name,
            'title' => 'Transaction Returned to You',
            'message' => "Transaction {$transaction->transaction_code} has been returned to you by {$returner->name} from {$returner->department?->name} for further action." . ($reason ? " Reason: {$reason}" : ""),
            'is_read' => false,
            'data' => [
                'transaction_code' => $transaction->transaction_code,
                'returner_name' => $returner->name,
                'returner_department' => $returner->department?->name,
                'reason' => $reason,
                'returned_at' => system_now()->toDateTimeString(),
            ],
        ]);

        // Send email notification
        self::sendEmailNotification($previousReviewer, $transaction, 'returned_to_previous', $returner);

        // Also notify the creator about the return
        if ($transaction->creator && $transaction->creator->id !== $previousReviewer->id) {
            Notification::create([
                'user_id' => $transaction->creator->id,
                'transaction_id' => $transaction->id,
                'transaction_status' => $transaction->transaction_status,
                'type' => 'update',
                'priority' => $transaction->level_of_urgency,
                'action_type' => 'returned',
                'actor_id' => $returner->id,
                'actor_department' => $returner->department?->name,
                'title' => 'Transaction Update: Returned to Previous Step',
                'message' => "Your transaction {$transaction->transaction_code} has been returned by {$returner->name} ({$returner->department?->name}) to {$previousReviewer->name} ({$previousReviewer->department?->name}) for further review.",
                'is_read' => false,
                'data' => [
                    'transaction_code' => $transaction->transaction_code,
                    'returner_name' => $returner->name,
                    'returner_department' => $returner->department?->name,
                    'previous_reviewer_name' => $previousReviewer->name,
                    'previous_reviewer_department' => $previousReviewer->department?->name,
                ],
            ]);
        }
    }
}
