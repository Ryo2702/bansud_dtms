<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\PasswordResetMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class ForgotPasswordController extends Controller
{
    /**
     * Show the forgot password form.
     */
    public function showLinkRequestForm()
    {
        return view('auth.forgot-password');
    }

    /**
     * Send the password reset link.
     */
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|string',
        ]);

        $genericMessage = 'If an account with that Employee ID exists, a reset link has been sent.';

        // Find user by employee ID
        $user = User::where('employee_id', $request->employee_id)->first();

        // Return the same generic response regardless of whether the user exists
        // or has an email, to prevent user enumeration via distinct error messages.
        if (!$user || !$user->email) {
            return back()->with('status', $genericMessage);
        }

        // Generate token
        $token = Str::random(64);

        // Store the token in password_reset_tokens table
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'email' => $user->email,
                'token' => Hash::make($token),
                'created_at' => now()
            ]
        );

        // Send email — silently swallow errors to avoid leaking state via timing
        // or distinct failure messages.
        try {
            Mail::to($user->email)->send(new PasswordResetMail($user, $token));
        } catch (\Exception $e) {
            // Log internally but do not expose the failure to the caller.
            \Illuminate\Support\Facades\Log::error('Password reset email failed', [
                'employee_id' => $request->employee_id,
                'error' => $e->getMessage(),
            ]);
        }

        return back()->with('status', $genericMessage);
    }

    /**
     * Show the password reset form.
     */
    public function showResetForm(Request $request, $token)
    {
        $employee_id = $request->query('employee_id');

        return view('auth.reset-password', [
            'token' => $token,
            'employee_id' => $employee_id
        ]);
    }

    /**
     * Reset the password.
     */
    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'employee_id' => 'required|string',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        // Find user
        $user = User::where('employee_id', $request->employee_id)->first();

        if (!$user) {
            return back()->withErrors([
                'employee_id' => 'We could not find a user with that Employee ID.',
            ]);
        }

        // Verify token
        $passwordReset = DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->first();

        if (!$passwordReset) {
            return back()->withErrors([
                'employee_id' => 'Invalid or expired password reset token.',
            ]);
        }

        // Check if token matches
        if (!Hash::check($request->token, $passwordReset->token)) {
            return back()->withErrors([
                'employee_id' => 'Invalid password reset token.',
            ]);
        }

        // Check if token is expired (60 minutes)
        $tokenCreatedAt = \Carbon\Carbon::parse($passwordReset->created_at);
        if ($tokenCreatedAt->addMinutes(60)->isPast()) {
            // Delete expired token
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            
            return back()->withErrors([
                'employee_id' => 'Password reset token has expired. Please request a new one.',
            ]);
        }

        // Update password
        $user->password = Hash::make($request->password);
        $user->save();

        // Delete the token
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        // Redirect to login with success message
        return redirect()->route('login')->with('status', 'Your password has been reset successfully! You can now login with your new password.');
    }
}
