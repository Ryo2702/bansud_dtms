<?php

/**
 * Test script to create notifications for DEPARTMENT HEADS only
 * Run: php tests/test_notifications.php
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Models\User;
use App\Models\Transaction;
use App\Helpers\NotificationHelper;
use Illuminate\Support\Facades\DB;

// Bootstrap Laravel
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=== Notification System Debug Tool ===\n\n";

// Get available users - ONLY department heads, NOT admins
echo "Fetching department heads...\n";
$users = User::where('type', 'Head')
    ->whereNotNull('department_id')
    ->with('department')
    ->take(5)
    ->get();

if ($users->isEmpty()) {
    echo "ERROR: No department Head users found in the database.\n";
    echo "Please create at least one Head user with a department assigned.\n";
    exit(1);
}

echo "Found " . $users->count() . " department heads:\n";
foreach ($users as $user) {
    $deptName = $user->department ? $user->department->name : 'No Department';
    echo "  - ID: {$user->id}, Name: {$user->name}, Type: {$user->type}, Department: {$deptName}, Email: {$user->email}\n";
}

echo "\n";

// Get or create a sample transaction
echo "Checking for transactions...\n";
$transaction = Transaction::first();

if (!$transaction) {
    echo "ERROR: No transactions found in the database.\n";
    echo "Please create at least one transaction first.\n";
    exit(1);
}

echo "Using transaction: {$transaction->transaction_code} (ID: {$transaction->id})\n\n";

// Create test notifications
echo "Creating test notifications...\n\n";

foreach ($users as $index => $user) {
    echo "Creating notification for {$user->name} ({$user->department->name})...\n";
    
    // Determine which type of notification to create based on index
    $notificationTypes = [
        'received' => 'highly_urgent',
        'pending' => 'urgent',
        'approved' => 'normal',
        'rejected' => 'urgent',
        'completed' => 'normal',
    ];
    
    $types = array_keys($notificationTypes);
    $type = $types[$index % count($types)];
    $priority = $notificationTypes[$type];
    
    try {
        // Get actor (another head or the same user)
        $actor = User::where('type', 'Head')
            ->where('id', '!=', $user->id)
            ->first() ?? $user;
        
        // Validate user has department
        if (!$user->department) {
            echo "  ⚠ Skipped: User {$user->name} has no department assigned\n";
            continue;
        }
        
        // Create notification directly
        $notification = \App\Models\Notification::create([
            'user_id' => $user->id,
            'transaction_id' => $transaction->id,
            'transaction_status' => $transaction->current_status,
            'type' => $type,
            'priority' => $priority,
            'action_type' => $type,
            'actor_id' => $actor->id,
            'actor_department' => $actor->department?->name ?? 'System',
            'title' => "Test Notification - " . ucfirst($type),
            'message' => "This is a test notification for transaction {$transaction->transaction_code}. Type: {$type}, Priority: {$priority}. For {$user->department->name} department.",
            'is_read' => false,
            'data' => json_encode([
                'test' => true,
                'created_by' => 'test_script',
                'timestamp' => now()->toDateTimeString(),
                'user_department' => $user->department->name,
            ]),
        ]);
        
        echo "  ✓ Created notification ID: {$notification->id} for {$user->department->name} (Type: {$type}, Priority: {$priority})\n";
        
    } catch (\Exception $e) {
        echo "  ✗ Error: " . $e->getMessage() . "\n";
    }
}

echo "\n=== Summary ===\n";

// Count notifications
$totalNotifications = \App\Models\Notification::count();
$unreadNotifications = \App\Models\Notification::where('is_read', false)->count();

echo "Total notifications in database: {$totalNotifications}\n";
echo "Unread notifications: {$unreadNotifications}\n";

echo "\nNotifications by department head:\n";
foreach ($users as $user) {
    $userNotifications = \App\Models\Notification::where('user_id', $user->id)->count();
    $userUnread = \App\Models\Notification::where('user_id', $user->id)
        ->where('is_read', false)
        ->count();
    $deptName = $user->department ? $user->department->name : 'No Department';
    
    echo "  - {$user->name} ({$deptName}): {$userNotifications} total, {$userUnread} unread\n";
}

echo "\n=== Testing API Endpoints ===\n";
echo "You can now test the notification system by:\n";
echo "1. Login as one of the department heads above\n";
echo "2. Check the notification bell in the UI (top-right corner)\n";
echo "3. Open browser console (F12) to see debug logs\n";
echo "4. The notification bell should show a red badge with the unread count\n";
echo "5. Click the bell to see the dropdown with notifications\n";
echo "\nAPI endpoints to test manually:\n";
echo "   - GET /api/notifications/counts\n";
echo "   - GET /api/notifications/list\n";
echo "\nIMPORTANT: Notifications are ONLY visible to department Heads, NOT to Admins!\n";
echo "\n";

echo "=== Test Complete ===\n";
