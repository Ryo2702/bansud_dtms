<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction Notification</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .container {
            background-color: #f9f9f9;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .header {
            background-color: #4F46E5;
            color: white;
            padding: 20px;
            border-radius: 10px 10px 0 0;
            margin: -30px -30px 20px -30px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .priority-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            margin-top: 10px;
        }
        .highly-urgent {
            background-color: #ef4444;
            color: white;
        }
        .urgent {
            background-color: #f59e0b;
            color: white;
        }
        .normal {
            background-color: #10b981;
            color: white;
        }
        .transaction-details {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid #667eea;
        }
        .detail-row {
            display: flex;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .detail-label {
            font-weight: bold;
            width: 180px;
            color: #666;
        }
        .detail-value {
            flex: 1;
            color: #333;
        }
        .message-box {
            background-color: #eff6ff;
            border-left: 4px solid #3b82f6;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .reason-box {
            background-color: #fef2f2;
            border-left: 4px solid #ef4444;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .button {
            display: inline-block;
            background-color: #4F46E5;
            color: white;
            padding: 12px 30px;
            text-decoration: none;
            border-radius: 6px;
            margin: 20px 0;
            font-weight: bold;
        }
        .button:hover {
            background-color: #4338CA;
        }
        .footer {
            text-align: center;
            color: #666;
            font-size: 12px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        .workflow-info {
            background-color: #f0fdf4;
            border-left: 4px solid #10b981;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>
                @if($notificationType === 'received')
                    Transaction Received
                @elseif($notificationType === 'rejected')
                    Transaction Rejected
                @elseif($notificationType === 'cancelled')
                    Transaction Cancelled
                @elseif($notificationType === 'pending_review')
                    New Transaction for Review
                @elseif($notificationType === 'approved')
                    Transaction Approved
                @elseif($notificationType === 'completed')
                    Transaction Completed
                @elseif($notificationType === 'overdue')
                    Transaction Overdue
                @else
                    Transaction Update
                @endif
            </h1>
            <span class="priority-badge {{ $transaction->level_of_urgency === 'highly_urgent' ? 'highly-urgent' : ($transaction->level_of_urgency === 'urgent' ? 'urgent' : 'normal') }}">
                {{ strtoupper(str_replace('_', ' ', $transaction->level_of_urgency)) }}
            </span>
        </div>

        <p>Hello <strong>{{ $user->name }}</strong>,</p>

        @if($notificationType === 'received')
            <div class="message-box">
                <p><strong>Great news!</strong> Your transaction has been received.</p>
                @if($actor)
                    <p>{{ $actor->name }} from <strong>{{ $actor->department?->name }}</strong> has received your transaction.</p>
                @endif
            </div>
        @elseif($notificationType === 'rejected')
            <div class="message-box">
                <p>Your transaction has been rejected by @if($actor)<strong>{{ $actor->department?->name }}</strong>@endif.</p>
            </div>
            @if($reason)
                <div class="reason-box">
                    <p><strong>Reason for Rejection:</strong></p>
                    <p>{{ $reason }}</p>
                </div>
            @endif
        @elseif($notificationType === 'cancelled')
            <div class="message-box">
                <p>This transaction has been cancelled.</p>
                @if($actor)
                    <p>Cancelled by {{ $actor->name }} from <strong>{{ $actor->department?->name }}</strong>.</p>
                @endif
            </div>
            @if($reason)
                <div class="reason-box">
                    <p><strong>Reason for Cancellation:</strong></p>
                    <p>{{ $reason }}</p>
                </div>
            @endif
        @elseif($notificationType === 'pending_review')
            <div class="message-box">
                <p><strong>Action Required!</strong> You have a new transaction awaiting your review.</p>
                <p>This is a <strong>{{ strtoupper(str_replace('_', ' ', $transaction->level_of_urgency)) }}</strong> priority transaction from <strong>{{ $transaction->originDepartment?->name }}</strong>.</p>
            </div>
        @elseif($notificationType === 'approved')
            <div class="message-box">
                <p><strong>Excellent!</strong> Your transaction has been approved.</p>
                @if($actor)
                    <p>Approved by {{ $actor->name }} from <strong>{{ $actor->department?->name }}</strong>.</p>
                @endif
            </div>
        @elseif($notificationType === 'completed')
            <div class="message-box">
                <p><strong>Congratulations!</strong> Your transaction has been completed successfully!</p>
            </div>
        @elseif($notificationType === 'overdue')
            <div class="message-box" style="background-color: #fef2f2; border-left-color: #ef4444;">
                <p><strong>URGENT!</strong> This transaction is overdue and requires immediate attention!</p>
            </div>
        @endif

        <div class="transaction-details">
            <h3 style="margin-top: 0; color: #667eea;">Transaction Details</h3>

            <div class="detail-row">
                <div class="detail-label">Document Tracking Number:</div>
                <div class="detail-value"><strong>{{ $transaction->transaction_code }}</strong></div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Status:</div>
                <div class="detail-value">{{ ucfirst(str_replace('_', ' ', $transaction->transaction_status)) }}</div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Priority Level:</div>
                <div class="detail-value">{{ ucfirst(str_replace('_', ' ', $transaction->level_of_urgency)) }}</div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Created By:</div>
                <div class="detail-value">{{ $transaction->creator?->name }}</div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Origin Department:</div>
                <div class="detail-value">{{ $transaction->originDepartment?->name }}</div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Current Department:</div>
                <div class="detail-value">{{ $transaction->department?->name }}</div>
            </div>

            @if($transaction->workflow)
                <div class="detail-row">
                    <div class="detail-label">Workflow:</div>
                    <div class="detail-value">{{ $transaction->workflow->name }}</div>
                </div>
            @endif

            <div class="detail-row">
                <div class="detail-label">Current Step:</div>
                <div class="detail-value">{{ $transaction->current_workflow_step }} of {{ $transaction->total_workflow_steps }}</div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Submitted:</div>
                <div class="detail-value">{{ $transaction->submitted_at?->format('M d, Y h:i A') ?? 'Not yet submitted' }}</div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Requested By:</div>
                <div class="detail-value">{{ $transaction->requested_by ?? 'N/A'}}</div>
            </div>

            @if($transaction->due_date)
                <div class="detail-row">
                    <div class="detail-label">Due Date:</div>
                    <div class="detail-value" style="color: {{ $transaction->due_date->isPast() ? '#ef4444' : '#10b981' }};">
                        {{ $transaction->due_date->format('M d, Y h:i A') }}
                        @if($transaction->due_date->isPast())
                            <strong>(BEYOND TIME PROCESSING)</strong>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        @if($transaction->reviewers->count() > 0)
            <div class="workflow-info">
                <h4 style="margin-top: 0; color: #10b981;">Review History</h4>
                @foreach($transaction->reviewers->sortBy('created_at') as $reviewer)
                    <div style="padding: 8px 0; border-bottom: 1px solid #d1fae5;">
                        <div style="display: flex; justify-content: space-between;">
                            <span><strong>{{ $reviewer->user?->name }}</strong> ({{ $reviewer->user?->department?->name }})</span>
                            <span style="color: {{ $reviewer->status === 'approved' ? '#10b981' : ($reviewer->status === 'rejected' ? '#ef4444' : '#6b7280') }};">
                                {{ ucfirst($reviewer->status) }}
                            </span>
                        </div>
                        @if($reviewer->reviewed_at)
                            <div style="font-size: 12px; color: #6b7280;">
                                {{ $reviewer->reviewed_at->format('M d, Y h:i A') }}
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <div style="text-align: center;">
            <a href="{{ $transactionUrl }}" class="button">View Transaction Details</a>
        </div>

        <div class="footer">
            <p>This is an automated notification from the Document Transaction Management System (DTMS).</p>
            <p>Please do not reply to this email. If you have questions, please contact your system administrator.</p>
            <p>&copy; {{ date('Y') }} DTMS. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
