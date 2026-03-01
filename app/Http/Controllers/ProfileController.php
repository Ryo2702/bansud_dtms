<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Vinkla\Hashids\Facades\Hashids;

class ProfileController extends Controller
{
    /**
     * Display the user's profile.
     */
    public function show()
    {
        /** @var User $user */
        $user = Auth::user();
        $user->load('department');

        return view('profile.show', compact('user'));
    }

    /**
     * Show the form for editing the user's profile.
     */
    public function edit()
    {
        /** @var User $user */
        $user = Auth::user();
        $user->load('department');

        return view('profile.edit', compact('user'));
    }

    /**
     * Update the user's profile information.
     */
    public function update(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        // Check if email has changed
        $emailChanged = $user->email !== $validated['email'];

        // Handle avatar upload
        if ($request->hasFile('avatar')) {
            // Delete old avatar if exists
            if ($user->avatar && Storage::exists('public/'.$user->avatar)) {
                Storage::delete('public/'.$user->avatar);
            }

            $avatarPath = $request->file('avatar')->store('avatars', 'public');
            $validated['avatar'] = $avatarPath;
        }

        // If email changed, mark as unverified and send verification email
        if ($emailChanged) {
            $validated['email_verified_at'] = null;
            $user->update($validated);
            $this->sendVerificationEmail($user);
            return redirect()->route('profile.show')->with('success', 'Profile updated successfully. Please check your email to verify your new email address.');
        }

        $user->update($validated);

        return redirect()->route('profile.show')->with('success', 'Profile updated successfully.');
    }

    /**
     * Update the user's password.
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed',
        ]);

        /** @var User $user */
        $user = Auth::user();
        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('profile.show')->with('success', 'Password updated successfully.');
    }

    /**
     * Remove the user's avatar.
     */
    public function removeAvatar()
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->avatar && Storage::exists('public/'.$user->avatar)) {
            Storage::delete('public/'.$user->avatar);
        }

        $user->update(['avatar' => null]);

        return redirect()->route('profile.edit')->with('success', 'Avatar removed successfully.');
    }

    /**
     * Get profile statistics for the user.
     */
    public function getStats()
    {
        /** @var User $user */
        $user = Auth::user();

        $stats = [
            'total_documents_created' => 0,
            'total_documents_reviewed' => 0,
            'pending_reviews' => 0,
            'completed_reviews' => 0,
        ];

        // Only calculate stats for Staff and Head users
        if (in_array($user->type, ['Staff', 'Head'])) {
            $stats = [
                'total_documents_created' => Transaction::where('created_by', $user->id)->count(),
                'total_documents_reviewed' => TransactionReviewer::where('reviewer_id', $user->id)
                    ->whereIn('status', ['approved', 'rejected'])
                    ->count(),
                'pending_reviews' => TransactionReviewer::where('reviewer_id', $user->id)
                    ->where('status', 'pending')
                    ->count(),
                'completed_reviews' => TransactionReviewer::where('reviewer_id', $user->id)
                    ->where('status', 'approved')
                    ->whereHas('transaction', function($q) {
                        $q->where('transaction_status', 'completed');
                    })
                    ->count(),
            ];
        }

        return $stats;
    }

    /**
     * Get recent activity for the user.
     */
    public function getRecentActivity()
    {
        /** @var User $user */
        $user = Auth::user();
        $activities = collect();

        if (in_array($user->type, ['Staff', 'Head'])) {
            // Recent transactions assigned to user for review
            $recentReviews = Transaction::whereHas('reviewers', function($q) use ($user) {
                    $q->where('reviewer_id', $user->id)->where('status', 'pending');
                })
                ->with(['creator', 'workflow'])
                ->latest()
                ->take(5)
                ->get()
                ->map(function ($transaction) {
                    return [
                        'type' => 'review_assigned',
                        'description' => "Transaction assigned: {$transaction->workflow->transaction_name}",
                        'date' => $transaction->created_at,
                        'status' => $transaction->transaction_status,
                        'url' => route('transactions.show', Hashids::encode($transaction->id)),
                    ];
                });

            // Recent transactions created by user
            $recentCreated = Transaction::where('created_by', $user->id)
                ->with(['workflow'])
                ->latest()
                ->take(5)
                ->get()
                ->map(function ($transaction) {
                    return [
                        'type' => 'document_created',
                        'description' => "Transaction created: {$transaction->workflow->transaction_name}",
                        'date' => $transaction->created_at,
                        'status' => $transaction->transaction_status,
                        'url' => route('transactions.show', Hashids::encode($transaction->id)),
                    ];
                });

            $activities = $recentReviews->concat($recentCreated)
                ->sortByDesc('date')
                ->take(10);
        }

        return $activities;
    }

    /**
     * Send verification email to user
     */
    protected function sendVerificationEmail(User $user)
    {
        $verificationToken = \Illuminate\Support\Str::random(64);
        $user->update([
            'verification_token' => Hash::make($verificationToken),
            'token_expires_at' => now()->addHours(24),
        ]);

        \Illuminate\Support\Facades\Mail::to($user->email)->send(
            new \App\Mail\ProfileVerificationMail($user, $verificationToken)
        );
    }

    /**
     * Resend verification email
     */
    public function resendVerification()
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->email_verified_at) {
            return redirect()->route('profile.show')->with('info', 'Your email is already verified.');
        }

        $this->sendVerificationEmail($user);

        return redirect()->route('profile.show')->with('success', 'Verification email has been sent. Please check your inbox.');
    }

    /**
     * Verify email with token
     */
    public function verifyEmail($id, $token)
    {
        $user = User::where('id', $id)
            ->whereNotNull('verification_token')
            ->where('token_expires_at', '>', now())
            ->first();

        if (!$user || !\Illuminate\Support\Facades\Hash::check($token, $user->verification_token)) {
            return redirect()->route('login')->with('error', 'Invalid or expired verification link.');
        }

        $user->update([
            'email_verified_at' => now(),
            'verification_token' => null,
            'token_expires_at' => null,
        ]);

        return redirect()->route('profile.show')->with('success', 'Email verified successfully!');
    }
}
