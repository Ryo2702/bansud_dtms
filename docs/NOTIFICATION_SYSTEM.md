# Notification & Message System Documentation

## Overview
The DTMS application has two types of notification systems:
1. **Bell Notifications** - Standard notifications shown in a dropdown
2. **Message Toasts** - Chat-style pop-up messages for important real-time updates

## Fixed Issues

### Problem
- Misleading sample message: "Update - Your request has been approved" was showing even when the current reviewer hadn't confirmed receipt yet
- Hardcoded sample messages were confusing users

### Solution
- Removed all hardcoded sample messages
- Connected the message system to real backend APIs
- Implemented proper notification flow for transaction workflow

## Message Notification System

### When Notifications Are Sent

#### 1. For Current Reviewer (Transaction Arrival)
When a transaction arrives at a reviewer's department:
- **Trigger**: Transaction is forwarded to next step
- **Notification Type**: `pending` (shows as blue message toast)
- **Recipient**: Current reviewer (the user who needs to review)
- **Message**: "Transaction {code} from {department} is now pending your review"
- **Purpose**: Alert reviewer that they have a new transaction to review

**Backend Implementation**: Already implemented in `NotificationHelper::notifyNewReview()`

#### 2. For Origin/Creator (Action Confirmation)
When the current reviewer takes action (receives, approves, returns):
- **Trigger**: Reviewer clicks "Confirm Receipt" or takes any action
- **Notification Type**: 
  - `received` (yellow message toast) - when reviewer confirms receipt
  - `approved` (green message toast) - when reviewer approves
  - `returned` (yellow message toast) - when reviewer returns/rejects
- **Recipient**: Transaction creator/origin user
- **Message**: 
  - "Transaction {code} has been received by {reviewer_name} at {department}"
  - "Transaction {code} has been approved by {reviewer_name}"
  - "Transaction {code} has been returned by {reviewer_name}"
- **Purpose**: Keep creator informed of transaction progress

**Backend Implementation**: Already implemented in `NotificationHelper::notifyTransactionReceived()`, `notifyTransactionApproved()`, and `notifyTransactionRejected()`

## API Endpoints

### 1. Get Recent Messages
```
GET /messages/recent
```
Returns recent unread notifications (last 5 minutes) as message toasts.

**Response:**
```json
{
  "success": true,
  "messages": [
    {
      "id": 123,
      "type": "comment|update|success",
      "title": "Transaction Received",
      "content": "Transaction TR-20260206-0001 has been received by John Doe",
      "sender": "John Doe",
      "time": "2 minutes ago",
      "transaction_code": "TR-20260206-0001"
    }
  ]
}
```

**Message Types:**
- `comment` (blue icon) - New transaction arrival (`pending` notification)
- `update` (yellow icon) - Receipt confirmation or return action (`received`, `returned`)
- `success` (green icon) - Approval confirmation (`approved`)

### 2. Get Message Count
```
GET /messages/count
```
Returns count of unread messages (for badge display).

**Response:**
```json
{
  "success": true,
  "unread_count": 3
}
```

## Frontend Implementation

### Message Toast Display
- Toasts appear in top-right corner
- Auto-dismiss after 6 seconds
- Can be manually closed
- Multiple messages stagger by 500ms

### Polling Intervals
- Message count: Every 30 seconds
- Bell notifications: Every 5 seconds
- Page visibility: Refreshes when tab becomes active

### User Actions
- **Message Bell Click**: Shows recent messages as toasts
- **Notification Bell Click**: Opens dropdown with all notifications
- **Auto-polling**: Badge updates automatically without user interaction

## Notification Flow Example

### Scenario: Transaction Workflow
1. **User A creates transaction** → System creates transaction
2. **Transaction assigned to Reviewer B** → 
   - Notification sent to Reviewer B: `pending` (blue toast)
   - Message: "New Transaction for Review - Transaction TR-20260206-0001 from Finance is now pending your review"
3. **Reviewer B clicks "Confirm Receipt"** →
   - Notification sent to User A (creator): `received` (yellow toast)
   - Message: "Transaction Received - Transaction TR-20260206-0001 has been received by Reviewer B at Operations"
4. **Reviewer B approves transaction** →
   - Notification sent to User A (creator): `approved` (green toast)
   - Message: "Transaction Approved - Transaction TR-20260206-0001 has been approved by Reviewer B"
5. **Transaction moves to Reviewer C** →
   - Notification sent to Reviewer C: `pending` (blue toast)
   - Same process repeats

## Backend Code Locations

### Controllers
- `/app/Http/Controllers/Notification/NotificationController.php`
  - `getRecentMessages()` - Get recent message notifications
  - `getMessageCount()` - Get unread message count

### Helpers
- `/app/Helpers/NotificationHelper.php`
  - `notifyNewReview()` - Notify reviewer of new transaction
  - `notifyTransactionReceived()` - Notify creator of receipt confirmation
  - `notifyTransactionApproved()` - Notify creator of approval
  - `notifyTransactionRejected()` - Notify creator of rejection/return

### Routes
- `/routes/api.php`
  - `GET /messages/recent` - Get recent messages
  - `GET /messages/count` - Get message count

### Frontend
- `/resources/views/layouts/app.blade.php` - Main layout with message bell
- `/resources/views/layouts/partials/scripts.blade.php` - Message system JavaScript

## Testing

### Manual Testing
1. Create a transaction as User A
2. Verify Reviewer B receives a blue toast notification
3. As Reviewer B, click "Confirm Receipt"
4. Verify User A receives a yellow toast notification
5. As Reviewer B, approve the transaction
6. Verify User A receives a green toast notification

### Console Debugging
Set `DEBUG_NOTIFICATIONS = true` in scripts to see detailed logs in browser console.

## Future Enhancements
- Real-time WebSocket notifications (replace polling)
- Sound alerts for high-priority notifications
- Notification preferences (email, in-app, etc.)
- Mark messages as read directly from toast
- Reply functionality in message toasts
