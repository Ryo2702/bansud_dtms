<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Notifications - DTMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-100 p-8">
    <div class="max-w-4xl mx-auto">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <div class="flex items-center justify-between mb-6">
                <h1 class="text-3xl font-bold text-green-600">✓ Test Notification Created!</h1>
                <a href="/dashboard" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    Go to Dashboard
                </a>
            </div>

            <div class="bg-green-50 border border-green-200 rounded-lg p-6 mb-6">
                <h2 class="text-xl font-semibold mb-4 text-green-800">Notification Details</h2>
                <div class="space-y-2 text-sm">
                    <p><strong>Notification ID:</strong> {{ $notification->id }}</p>
                    <p><strong>User:</strong> {{ $user->name }} ({{ $user->email }})</p>
                    <p><strong>Transaction ID:</strong> {{ $notification->transaction_id }}</p>
                    <p><strong>Type:</strong> <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded">{{ $notification->type }}</span></p>
                    <p><strong>Priority:</strong> <span class="px-2 py-1 bg-red-100 text-red-800 rounded">{{ $notification->priority }}</span></p>
                    <p><strong>Title:</strong> {{ $notification->title }}</p>
                    <p><strong>Message:</strong> {{ $notification->message }}</p>
                    <p><strong>Created:</strong> {{ $notification->created_at->format('Y-m-d H:i:s') }}</p>
                    <p><strong>Total Unread for User:</strong> <span class="px-3 py-1 bg-red-600 text-white rounded-full font-bold">{{ $unread_count }}</span></p>
                </div>
            </div>

            <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-6">
                <h2 class="text-xl font-semibold mb-4 text-blue-800">Next Steps</h2>
                <ol class="list-decimal list-inside space-y-2">
                    <li>Look at the notification bell icon in the top navigation</li>
                    <li>You should see a red badge with the number of unread notifications</li>
                    <li>Click the bell icon to open the notification dropdown</li>
                    <li>Open your browser's developer console (F12) to see debug logs</li>
                    <li>The notification should appear in the dropdown</li>
                    <li>Click on the notification to mark it as read and navigate to the transaction</li>
                </ol>
            </div>

            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-6 mb-6">
                <h2 class="text-xl font-semibold mb-4 text-yellow-800">Debug Information</h2>
                <div class="space-y-2">
                    <p class="text-sm"><strong>API Endpoints to test:</strong></p>
                    <ul class="list-disc list-inside ml-4 space-y-1 text-sm">
                        <li><code class="bg-gray-200 px-2 py-1 rounded">GET /api/notifications/counts</code></li>
                        <li><code class="bg-gray-200 px-2 py-1 rounded">GET /api/notifications/list</code></li>
                        <li><code class="bg-gray-200 px-2 py-1 rounded">POST /api/notifications/mark-read</code></li>
                        <li><code class="bg-gray-200 px-2 py-1 rounded">POST /api/notifications/mark-all-read</code></li>
                    </ul>
                </div>
                <div class="mt-4">
                    <p class="text-sm"><strong>Console Debug:</strong> Open browser console to see real-time logs prefixed with <code class="bg-gray-200 px-2 py-1 rounded">[Notifications]</code></p>
                </div>
            </div>

            <div class="flex gap-4">
                <a href="/test-notifications" class="px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 font-semibold">
                    Create Another Test Notification
                </a>
                <a href="/dashboard" class="px-6 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 font-semibold">
                    Back to Dashboard
                </a>
            </div>

            <div class="mt-6 pt-6 border-t border-gray-200">
                <h3 class="text-lg font-semibold mb-3">Quick Test via Command Line</h3>
                <div class="bg-gray-900 text-green-400 p-4 rounded-lg font-mono text-sm">
                    <p># Run the comprehensive test script:</p>
                    <p class="mt-2">php tests/test_notifications.php</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
