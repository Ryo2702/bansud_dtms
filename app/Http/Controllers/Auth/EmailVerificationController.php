<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\CompleteRegistrationRequest as UserCompleteRegistrationRequest;
use App\Models\User;
use App\Services\User\VerificationTokenService as UserVerificationTokenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class EmailVerificationController extends Controller
{
    protected $tokenService;

    public function __construct(UserVerificationTokenService $tokenService)
    {
        $this->tokenService = $tokenService;
    }

    /**
     * Show the email verification form
     */
    public function show(Request $request, $token)
    {
        try {
            // Hash the token to find user
            $hashedToken = $this->tokenService->hash($token);
            
            $user = User::where('verification_token', $hashedToken)
                ->where('is_account_setup', false)
                ->first();

            if (!$user) {
                return view('auth.verification-error', [
                    'error' => 'Invalid verification link. This link may have already been used or is incorrect.'
                ]);
            }

            // Check if token is expired
            if ($user->isTokenExpired()) {
                return view('auth.verification-error', [
                    'error' => 'This verification link has expired. Please contact your administrator to resend the verification email.',
                    'user' => $user
                ]);
            }

            // Mark email as verified if this is the first time the link is opened
            if (!$user->hasVerifiedEmail()) {
                $user->update([
                    'email_verified_at' => now(),
                ]);
            }

            // Show registration form
            return view('auth.verify-email', [
                'user' => $user->fresh(),
                'token' => $token
            ]);
            
        } catch (\Exception $e) {
            Log::error('Email verification error: ' . $e->getMessage());
            return view('auth.verification-error', [
                'error' => 'An error occurred during verification. Please try again or contact support.'
            ]);
        }
    }

    /**
     * Complete the registration process
     */
    public function completeRegistration(UserCompleteRegistrationRequest $request)
    {
        try {
            $validated = $request->validated();
            
            // Hash the token to find user
            $hashedToken = $this->tokenService->hash($validated['token']);
            
            $user = User::where('verification_token', $hashedToken)
                ->where('is_account_setup', false)
                ->first();

            if (!$user) {
                return back()->with('error', 'Invalid or expired verification request. Please use the latest verification email.');
            }

            // Ensure token is still valid
            if ($user->isTokenExpired()) {
                return back()->with('error', 'This verification link has expired. Please request a new verification email.');
            }

            // If email was not marked verified yet, mark it now
            if (!$user->hasVerifiedEmail()) {
                $user->email_verified_at = now();
            }

            // Update user with password and mark as setup complete
            $user->update([
                'password' => Hash::make($validated['password']),
                'is_account_setup' => true,
                'status' => 1, // Activate account
                'verification_token' => null, // Clear token
                'token_expires_at' => null,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ]);

            Log::info("User registration completed: {$user->email}");

            
            return redirect()
                ->route('login')
                ->with('success', "Registration completed successfully! Welcome, {$user->name}. You can now login with your email and password.");
            

        } catch (\Exception $e) {
            Log::error('Registration completion failed: ' . $e->getMessage());
            return back()
                ->withInput()
                ->with('error', 'Registration failed. Please try again.');
        }
    }
}