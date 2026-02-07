<?php

namespace App\Http\Controllers\Transaction;

use App\Helpers\NotificationHelper;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionLog;
use Illuminate\Http\Request;

class TransactionReminderController extends Controller
{
    /**
     * Send reminder notification for overdue or not-received transactions
     */
    public function send(Request $request, Transaction $transaction)
    {
        try {
            $user = $request->user();

            // Check authorization - only creator and admins can send reminders
            if ($user->id !== $transaction->created_by && !$user->isAdmin()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorized to send reminders for this transaction.'
                ], 403);
            }

            // Load necessary relationships
            $transaction->load(['originDepartment.head', 'currentReviewer.reviewer']);

            // Determine who to send the reminder to
            $recipients = [];
            $reminderType = '';

            // Check if beyond processing time
            $isBeyondProcessing = $transaction->due_date && $transaction->due_date->isPast();

            // Check if not received by origin department (completed transaction)
            $isNotReceivedByOrigin = $transaction->receiving_status === 'pending' && $transaction->transaction_status === 'completed';

            // Check if current reviewer hasn't received the transaction
            $currentReviewer = $transaction->currentReviewer;
            $isNotReceivedByReviewer = $currentReviewer &&
                                       $currentReviewer->received_status === 'pending' &&
                                       $transaction->transaction_status === 'in_progress';

            if ($isNotReceivedByOrigin) {
                // Send reminder to origin department head for completed but not received transaction
                if ($transaction->originDepartment && $transaction->originDepartment->head) {
                    $recipients[] = $transaction->originDepartment->head;
                    $reminderType = 'not_received_origin';
                }
            } elseif ($isNotReceivedByReviewer) {
                // Send reminder to current reviewer who hasn't received the transaction yet
                if ($currentReviewer->reviewer) {
                    $recipients[] = $currentReviewer->reviewer;
                    $reminderType = 'not_received_reviewer';
                }
            } elseif ($isBeyondProcessing) {
                // Send reminder to current reviewer for overdue transaction
                if ($currentReviewer && $currentReviewer->reviewer) {
                    $recipients[] = $currentReviewer->reviewer;
                    $reminderType = 'overdue';
                }
            }

            if (empty($recipients)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No recipients found for this reminder.'
                ], 400);
            }

            // Create notifications for each recipient
            foreach ($recipients as $recipient) {
                NotificationHelper::notifyTransactionReminder(
                    $transaction,
                    $recipient,
                    $reminderType,
                    $user
                );
            }

            // Log the reminder action
            $reminderRemarks = match($reminderType) {
                'overdue' => 'Transaction beyond processing time',
                'not_received_reviewer' => 'Reviewer has not received transaction',
                'not_received_origin' => 'Origin department has not confirmed receipt',
                default => 'Reminder sent'
            };

            TransactionLog::create([
                'transaction_id' => $transaction->id,
                'from_state' => $transaction->current_state,
                'to_state' => $transaction->current_state,
                'action' => 'send_reminder',
                'action_by' => $user->id,
                'remarks' => "Reminder sent: " . $reminderRemarks,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Reminder has been sent successfully.',
                'recipients_count' => count($recipients),
                'recipients' => array_map(function($recipient) {
                    return [
                        'id' => $recipient->id,
                        'name' => $recipient->name,
                        'email' => $recipient->email,
                        'department' => $recipient->department?->name
                    ];
                }, $recipients),
                'reminder_type' => $reminderType
            ]);
        } catch (\Exception $e) {
            \Log::error('Error sending reminder for transaction ' . $transaction->id . ': ' . $e->getMessage(), [
                'exception' => $e,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'An error occurred while sending the reminder: ' . $e->getMessage()
            ], 500);
        }
    }
}
