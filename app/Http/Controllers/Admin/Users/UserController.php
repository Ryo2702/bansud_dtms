<?php

namespace App\Http\Controllers\Admin\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\UserRequest;
use App\Mail\AccountVerificationMail;
use App\Models\Department;
use App\Models\User;
use App\Services\User\UserService;
use App\Services\User\VerificationTokenService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;

class UserController extends Controller
{
    use AuthorizesRequests;

    protected $userIdGenerateService;
    protected $tokenService;

    public function __construct(
        UserService $userIdGenerateService,
        VerificationTokenService $tokenService
    ) {
        $this->userIdGenerateService = $userIdGenerateService;
        $this->tokenService = $tokenService;
    }

    public function index()
    {
        $sort = request()->get('sort', 'first_name');
        $direction = request()->get('direction', 'asc');
        $type = request()->get('type', '');
        $verificationStatus = request()->get('verification_status', '');

        $allowedSorts = ['first_name', 'last_name', 'email', 'type', 'status', 'department_id', 'created_at'];
        if (!in_array($sort, $allowedSorts)) {
            $sort = 'first_name';
        }

        $q = User::query();

        if ($type) {
            $q->where('type', $type);
        }

        // Filter by verification status
        if ($verificationStatus === 'pending') {
            $q->unverified();
        } elseif ($verificationStatus === 'verified') {
            $q->verified()->where('is_account_setup', true);
        } elseif ($verificationStatus === 'expired') {
            $q->unverified()->expiredTokens();
        }

        $users = $q->where(function($query) {
                $query->where('first_name', 'not like', '%Admin%')
                      ->where('last_name', 'not like', '%Admin%');
            })
            ->orderBy($sort, $direction)
            ->paginate(8)
            ->appends([
                'sort' => $sort,
                'direction' => $direction,
                'type' => $type,
                'verification_status' => $verificationStatus
            ]);

        $availableDepartments = $this->getAvailableDepartments();

        return view('admin.users.index', compact('users', 'availableDepartments'));
    }

    public function store(UserRequest $request)
    {
        try {
            // Check if the email view exists
            if (!View::exists('emails.account-verification')) {
                return back()
                    ->withInput()
                    ->with('error', 'Account verification email template is missing. Please contact the administrator.');
            }

            $validated = $request->validated();
            $department = isset($validated['department_id']) && $validated['department_id']
                ? Department::findOrFail($validated['department_id'])
                : null;
            $type = 'Head';
            $userId = $this->userIdGenerateService->generate($department, $type);
            $tokenData = $this->tokenService->generateAndHash();

            $data = [
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $validated['email'],
                'password' => \Hash::make(\Str::random(16)),
                'department_id' => $validated['department_id'] ?? null,
                'type' => $type,
                'employee_id' => $userId,
                'status' => 0,
                'verification_token' => $tokenData['hashed'],
                'token_expires_at' => now()->addDays(7),
                'is_account_setup' => false,
            ];

            if ($request->hasFile('avatar')) {
                $avatarPath = $request->file('avatar')->store('users/avatars', 'public');
                $data['avatar'] = $avatarPath;
            }

            $user = User::create($data);

            // Send verification email
            Mail::to($user->email)->send(new AccountVerificationMail($user, $tokenData['raw']));

            return redirect()
                ->route('admin.users.index')
                ->with('success', "User created successfully! Verification email sent to {$user->name} ({$user->email}) with Employee ID: {$userId}");
        } catch (\Exception $e) {
            Log::error('User creation failed: ' . $e->getMessage());
            return back()
                ->withInput()
                ->with('error', 'User creation failed: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $user = User::with('department')->findOrFail($id);

        $availableDepartments = $this->getAvailableDepartments($id);

        return response()->json([
            'id' => $user->id,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'name' => $user->name,
            'email' => $user->email,
            'employee_id' => $user->employee_id,
            'department_id' => $user->department_id,
            'department_name' => $user->department_name,
            'type' => $user->type,
            'status' => $user->status,
            'avatar' => $user->avatar,
            'avatar_url' => $user->avatar ? asset('storage/' . $user->avatar) : asset('images/default-avatar.png'),
            'is_online' => $user->isOnline(),
            'last_seen' => $user->last_seen,
            'email_verified_at' => $user->email_verified_at,
            'is_account_setup' => $user->is_account_setup,
            'verification_status' => $user->verification_status,
            'can_resend_verification' => $user->canResendVerification(),
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
            'available_departments' => $availableDepartments
        ]);
    }

    public function getAvailableDepartments($excludeUserId = null)
    {
        $query = Department::where('status', 1)
            ->where('name', 'not like', '%Admin%');

        if ($excludeUserId) {
            $user = User::find($excludeUserId);

            $query->where(function ($q) use ($user) {
                $q->whereDoesntHave('users')
                    ->orWhere(function ($subQ) use ($user) {
                        if ($user && $user->department_id) {
                            $subQ->where('id', $user->department_id)
                                ->whereHas('users', function ($userQ) use ($user) {
                                    $userQ->where('id', $user->id);
                                });
                        }
                    });
            });
        } else {
            $query->whereDoesntHave('users');
        }

        return $query->select('id', 'name', 'code')->get();
    }

    public function update(UserRequest $request, $id)
    {
        try {
            $user = User::findOrFail($id);
            $validated = $request->validated();

            $department = isset($validated['department_id']) && $validated['department_id']
                ? Department::findOrFail($validated['department_id'])
                : null;

            $regenerateId = ($user->department_id !== ($validated['department_id'] ?? null));

            if ($regenerateId) {
                $userId = $this->userIdGenerateService->generate($department, $user->type);
            } else {
                $userId = $user->employee_id;
            }

            $data = [
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $validated['email'],
                'department_id' => $validated['department_id'] ?? null,
                'employee_id' => $userId,
                'status' => isset($validated['status']) ? 1 : 0
            ];

            // Only update password if provided
            if (!empty($validated['password'])) {
                $data['password'] = Hash::make($validated['password']);
            }

            if ($request->hasFile('avatar')) {
                if ($user->avatar && \Storage::disk('public')->exists($user->avatar)) {
                    \Storage::disk('public')->delete($user->avatar);
                }

                $avatarPath = $request->file('avatar')->store('users/avatars', 'public');
                $data['avatar'] = $avatarPath;
            }

            $user->update($data);

            return redirect()
                ->route('admin.users.index')
                ->with('success', 'User updated successfully');
        } catch (\Exception $e) {
            Log::error("User update failed: " . $e->getMessage());
            return back()
                ->withInput()
                ->with('error', 'User update failed: ' . $e->getMessage());
        }
    }

    /**
     * Resend verification email
     */
    public function resendVerification($id)
    {
        try {
            $user = User::findOrFail($id);

            if ($user->hasVerifiedEmail()) {
                return response()->json([
                    'success' => false,
                    'message' => 'User email is already verified.'
                ], 400);
            }

            if ($user->trashed()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot resend verification to deleted user.'
                ], 400);
            }

            // Generate new token
            $tokenData = $this->tokenService->generateAndHash();

            // Update user with new token
            $user->update([
                'verification_token' => $tokenData['hashed'],
                'token_expires_at' => now()->addDays(7),
            ]);

            // Resend email
            Mail::to($user->email)->send(new AccountVerificationMail($user, $tokenData['raw']));

            return response()->json([
                'success' => true,
                'message' => "Verification email resent to {$user->name} ({$user->email})"
            ]);
        } catch (\Exception $e) {
            Log::error('Resend verification failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to resend verification email: ' . $e->getMessage()
            ], 500);
        }
    }
}
