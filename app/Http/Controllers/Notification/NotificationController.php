<?php

namespace App\Http\Controllers\Notification;

use App\Http\Controllers\Controller;
use App\Helpers\NotificationHelper;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Get notification counts for the authenticated user
     */
    public function getCounts(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated',
                    'unread_count' => 0,
                    'high_priority_count' => 0,
                ], 401);
            }

            $isAdmin = $user->isAdmin();

            // Single query with conditional aggregation instead of two separate queries
            $counts = Notification::when(!$isAdmin, fn ($q) => $q->where('user_id', $user->id))
                ->where('is_read', false)
                ->selectRaw("COUNT(*) as unread_count")
                ->selectRaw("SUM(CASE WHEN priority IN ('highly_urgent', 'urgent') THEN 1 ELSE 0 END) as high_priority_count")
                ->first();

            return response()->json([
                'success' => true,
                'unread_count' => (int) $counts->unread_count,
                'high_priority_count' => (int) $counts->high_priority_count,
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to fetch notification counts: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch notification counts',
                'unread_count' => 0,
                'high_priority_count' => 0,
            ], 500);
        }
    }

    /**
     * Get notifications list for the authenticated user
     */
    public function getNotifications(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated',
                    'notifications' => [],
                    'unread_count' => 0,
                ], 401);
            }

            $limit  = $request->input('limit', 50);
            $isAdmin = $user->isAdmin();

            $notificationRecords = Notification::when(!$isAdmin, fn ($q) => $q->where('user_id', $user->id))
                ->with($isAdmin ? ['transaction', 'actor', 'user.department'] : ['transaction', 'actor'])
                ->byPriority()
                ->latest('created_at')
                ->limit($limit)
                ->get();

            // Pre-fetch all pending reviews for this user in ONE query (fixes N+1)
            $pendingReviewMap = [];
            if (!$isAdmin) {
                $transactionIds = $notificationRecords
                    ->whereIn('type', ['pending', 'received', 'rejected'])
                    ->pluck('transaction_id')
                    ->unique()
                    ->filter()
                    ->values();

                if ($transactionIds->isNotEmpty()) {
                    $pendingReviewMap = \App\Models\TransactionReviewer::whereIn('transaction_id', $transactionIds)
                        ->where('reviewer_id', $user->id)
                        ->where('status', 'pending')
                        ->get()
                        ->keyBy('transaction_id');
                }
            }

            $notifications = $notificationRecords->map(function ($notification) use ($user, $isAdmin, $pendingReviewMap) {
                    // Determine the correct route based on notification type and user role
                    $route = null;
                    $transactionHashid = $notification->transaction ? encodeId($notification->transaction_id) : null;

                    if ($notification->transaction && $transactionHashid) {
                        // For non-admin review-related notifications, check pre-fetched reviews
                        if (!$isAdmin && (in_array($notification->type, ['pending', 'received', 'rejected']) || $notification->action_type === 'pending_review')) {
                            $review = $pendingReviewMap[$notification->transaction_id] ?? null;

                            if ($review) {
                                $reviewHashid = encodeId($review->id);
                                // Route to the review page
                                $route = "/transactions/reviews/{$reviewHashid}/review";
                            } else {
                                // Fallback to transaction detail page
                                $route = "/transactions/{$transactionHashid}";
                            }
                        } else {
                            // Admin and other notification types: route to transaction detail
                            $route = "/transactions/{$transactionHashid}";
                        }
                    }

                    return [
                        'id' => $notification->id,
                        'transaction_id' => $notification->transaction_id,
                        'transaction_hashid' => $transactionHashid,
                        'transaction_code' => $notification->transaction?->transaction_code,
                        'type' => $notification->type,
                        'priority' => $notification->priority,
                        'title' => $notification->title,
                        'message' => $notification->message,
                        'is_read' => $notification->is_read,
                        'created_at' => $notification->created_at->toDateTimeString(),
                        'actor_name' => $notification->actor?->name,
                        'actor_department' => $notification->actor_department,
                        'route' => $route,
                        'recipient_name' => $isAdmin ? ($notification->user?->name ?? 'Unknown') : null,
                        'recipient_department' => $isAdmin ? ($notification->user?->department?->name ?? null) : null,
                    ];
                });

            // Compute unread count from already-loaded collection instead of a separate query
            $unreadCount = $notificationRecords->where('is_read', false)->count();

            return response()->json([
                'success' => true,
                'notifications' => $notifications,
                'unread_count' => $unreadCount,
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to fetch notifications: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch notifications',
                'notifications' => [],
                'unread_count' => 0,
            ], 500);
        }
    }

    /**
     * Mark a notification as read
     */
    public function markAsRead(Request $request)
    {
        try {
            $request->validate([
                'notification_id' => 'required|integer|exists:notifications,id',
            ]);

            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated',
                ], 401);
            }

            $notification = $user->isAdmin()
                ? Notification::find($request->notification_id)
                : Notification::where('id', $request->notification_id)
                    ->where('user_id', $user->id)
                    ->first();

            if (!$notification) {
                return response()->json([
                    'success' => false,
                    'message' => 'Notification not found',
                ], 404);
            }

            $notification->markAsRead();

            return response()->json([
                'success' => true,
                'message' => 'Notification marked as read',
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to mark notification as read: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to mark notification as read',
            ], 500);
        }
    }

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated',
                ], 401);
            }

            if ($user->isAdmin()) {
                Notification::where('is_read', false)->update([
                    'is_read' => true,
                    'read_at' => system_now(),
                ]);
            } else {
                NotificationHelper::markAllAsRead($user->id);
            }

            return response()->json([
                'success' => true,
                'message' => 'All notifications marked as read',
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to mark all notifications as read: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to mark all notifications as read',
            ], 500);
        }
    }

    /**
     * Get recent messages for the authenticated user
     * These are special notifications that appear as chat/message toasts:
     * - For currentReviewer: notification when transaction arrives
     * - For origin/creator: notification when current reviewer confirms/takes action
     */
    public function getRecentMessages(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated',
                    'messages' => [],
                ], 401);
            }

            // Get recent notifications that should appear as message toasts
            // Types: 'pending' (new review arrival), 'received' (confirmation by reviewer), 'overdue' (reminders)
            $recentMessages = Notification::where('user_id', $user->id)
                ->where('is_read', false)
                ->where(function($query) {
                    $query->whereIn('type', ['pending', 'received', 'approved', 'returned', 'overdue'])
                          ->orWhere('action_type', 'reminder');
                })
                ->where('created_at', '>=', system_now()->subMinutes(5)) // Only last 5 minutes
                ->latest('created_at')
                ->limit(5)
                ->get()
                ->map(function ($notification) {
                    $type = 'comment'; // Default icon type

                    // Map notification type to message type
                    if ($notification->action_type === 'reminder' || $notification->type === 'overdue') {
                        $type = 'update'; // Orange/Yellow icon for reminders
                    } elseif ($notification->type === 'pending') {
                        $type = 'comment'; // Blue icon - new transaction arrival
                    } elseif ($notification->type === 'received') {
                        $type = 'update'; // Yellow icon - confirmation/update
                    } elseif ($notification->type === 'approved') {
                        $type = 'success'; // Green icon - approval
                    } elseif ($notification->type === 'returned') {
                        $type = 'update'; // Yellow icon - return action
                    }

                    return [
                        'id' => $notification->id,
                        'type' => $type,
                        'action_type' => $notification->action_type,
                        'title' => $notification->title,
                        'content' => $notification->message,
                        'message' => $notification->message,
                        'sender' => $notification->actor?->name ?? 'System',
                        'actor_name' => $notification->actor?->name,
                        'time' => $notification->created_at->diffForHumans(),
                        'created_at' => $notification->created_at,
                        'transaction_code' => $notification->transaction?->transaction_code,
                        'data' => $notification->data,
                    ];
                });

            return response()->json([
                'success' => true,
                'messages' => $recentMessages,
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to fetch recent messages: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch messages',
                'messages' => [],
            ], 500);
        }
    }

    /**
     * Get message count (unread notifications that should show as messages)
     */
    public function getMessageCount(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated',
                    'unread_count' => 0,
                ], 401);
            }

            // Count recent unread messages (last 5 minutes) including reminders
            $count = Notification::where('user_id', $user->id)
                ->where('is_read', false)
                ->where(function($query) {
                    $query->whereIn('type', ['pending', 'received', 'approved', 'returned', 'overdue'])
                          ->orWhere('action_type', 'reminder');
                })
                ->where('created_at', '>=', system_now()->subMinutes(5))
                ->count();

            return response()->json([
                'success' => true,
                'unread_count' => $count,
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to fetch message count: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch message count',
                'unread_count' => 0,
            ], 500);
        }
    }
}

