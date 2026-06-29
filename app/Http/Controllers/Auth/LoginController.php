<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use App\Mail\NewLoginAlertMail;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'employee_id' => 'required',
            'password' => 'required',
        ]);

        $key = $this->throttleKey($request);
        
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $seconds = RateLimiter::availableIn($key);
            
            return back()->withErrors([
                'employee_id' => 'Too many login attempts. Please try again in ' . gmdate('i:s', $seconds) . ' minutes.'
            ])->withInput($request->only('employee_id'));
        }

        if (Auth::attempt($credentials)) {
            $user = Auth::user();

            // Check if there are other active sessions for this user
            $otherSessionsExist = DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', session()->getId())
                ->where('last_activity', '>=', now()->subMinutes(config('session.lifetime', 120))->getTimestamp())
                ->exists();

            if ($otherSessionsExist) {
                // Send email notification
                try {
                    Mail::to($user->email)->send(new NewLoginAlertMail($user, $request->ip(), $request->userAgent()));
                } catch (\Exception $e) {
                    \Log::error('Failed to send login alert email: ' . $e->getMessage());
                }

                // Add flash warning
                $request->session()->flash('warning', 'Another active session was detected for your account. We have sent a security notice to your email. Please logout other devices to refresh/secure your session.');
            }

            $request->session()->regenerate();
            
            // Track daily session start time for hour limit
            $today = now()->format('Y-m-d');
            $sessionKey = "daily_session_start_{$user->id}_{$today}";
            
            // Only set if not already set today
            if (!session()->has($sessionKey)) {
                session()->put($sessionKey, now()->toDateTimeString());
                session()->put('daily_limit_start', now()->toDateTimeString());
            } else {
                // Restore the existing session start time
                session()->put('daily_limit_start', session($sessionKey));
            }
            
            RateLimiter::clear($key);

            return redirect()->route('dashboard');
        }

        // Increment failed attempts
        RateLimiter::hit($key, 300); // 300 seconds = 5 minutes

        return back()->withErrors([
            'employee_id' => 'Invalid Credentials',
        ])->withInput($request->only('employee_id'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->put('daily_limit_start', now()->toDateTimeString());
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function logoutOtherDevices(Request $request)
    {
        $user = Auth::user();

        if ($user) {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', session()->getId())
                ->delete();
        }

        return back()->with('success', 'Successfully logged out of all other devices.');
    }

    protected function throttleKey(Request $request)
    {
        return strtolower($request->input('employee_id')) . '|' . $request->ip();
    }

    public function getRemainingTime(Request $request)
    {
        $key = $this->throttleKey($request);
        
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return response()->json([
                'locked' => true,
                'remaining_time' => RateLimiter::availableIn($key)
            ]);
        }

        return response()->json([
            'locked' => false,
            'attempts' => RateLimiter::attempts($key)
        ]);
    }

    public function checkLock(Request $request)  {
        $request->validate([
            'employee_id' => 'required'
        ]);

        $key = strtolower($request->input('employee_id')) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 3)) {
            return response()->json([
                'locked' => true,
                'remaining_time' => RateLimiter::availableIn($key)
            ]);
        }

        return response()->json([
            'locked' => false,
            'attemps' => RateLimiter::attempts($key)
        ]);
    }
}
