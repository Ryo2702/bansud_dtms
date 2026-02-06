<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'employee_id',
        'first_name',
        'last_name',
        'email',
        'password',
        'department_id',
        'type',
        'status',
        'last_activity',
        'avatar',
        'verification_token',
        'token_expires_at',
        'is_account_setup',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'verification_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_activity' => 'datetime',
            'status' => 'boolean',
            'token_expires_at' => 'datetime',
            'is_account_setup' => 'boolean',
        ];
    }

    public function isOnline(): bool
    {
        return $this->last_activity && $this->last_activity->gt(now()->subMinutes(1));
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    public function scopeInactive($query)
    {
        return $query->where('status', 0);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByHeads($query)
    {
        return $query->where('type', 'Head');
    }

    public function scopeByStaff($query)
    {
        return $query->where('type', 'Staff');
    }
    // === NEW VERIFICATION SCOPES ===

    public function scopeUnverified($query)
    {
        return $query->whereNull('email_verified_at');
    }

    public function scopeVerified($query)
    {
        return $query->whereNotNull('email_verified_at');
    }

    public function scopeIncompleteSetup($query)
    {
        return $query->where('is_account_setup', false);
    }

    public function scopeExpiredTokens($query)
    {
        return $query->whereNotNull('token_expires_at')
                     ->where('token_expires_at', '<', now());
    }

    // === VERIFICATION HELPER METHODS ===

    public function hasVerifiedEmail(): bool
    {
        return !is_null($this->email_verified_at);
    }

    public function hasCompletedSetup(): bool
    {
        return $this->is_account_setup === true;
    }

    public function isTokenExpired(): bool
    {
        if (empty($this->token_expires_at)) {
            return true;
        }
        return $this->token_expires_at->isPast();
    }

    public function isFullyActive(): bool
    {
        return $this->hasVerifiedEmail()
            && $this->hasCompletedSetup()
            && $this->status == 1;
    }

    public function canResendVerification(): bool
    {
        return !$this->hasVerifiedEmail() && !$this->trashed();
    }

    // === EXISTING METHODS ===

    public function getLastSeenAttribute(): string
    {
        if ($this->isOnline()) {
            return 'Online';
        }

        if (!$this->last_activity) {
            return 'Never';
        }

        return $this->last_activity->diffForHumans();
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function reviews()
    {
        return $this->hasMany(TransactionReviewer::class, 'reviewer_id');
    }

    public function transactionsCreated()
    {
        return $this->hasMany(Transaction::class, 'created_by');
    }

    public function transactionsRequested()
    {
        return $this->hasMany(Transaction::class, 'requested_by');
    }

    public function isHead(): bool
    {
        return $this->type === 'Head';
    }

    public function isAdmin(): bool
    {
        return $this->type === 'Admin';
    }


    public function getIsActiveAttribute(): bool
    {
        return $this->status == 1;
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function getNameAttribute(): string
    {
        return $this->getFullNameAttribute();
    }

    public function getDepartmentNameAttribute(): ?string
    {
        return $this->department?->name;
    }

    public function getDepartmentCodeAttribute(): ?string
    {
        return $this->department?->code;
    }

    // === UPDATED FORMATTED ATTRIBUTES ===

    public function getVerificationStatusAttribute(): string
    {
        if ($this->trashed()) {
            return '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">Deleted</span>';
        }

        if ($this->isFullyActive()) {
            return '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">🟢 Active</span>';
        }

        if ($this->hasVerifiedEmail() && !$this->hasCompletedSetup()) {
            return '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">🟡 Setup Incomplete</span>';
        }

        if (!$this->hasVerifiedEmail()) {
            if ($this->isTokenExpired()) {
                return '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">🔴 Expired</span>';
            }
            return '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">🔴 Pending</span>';
        }

        return '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">Inactive</span>';
    }

    public function getFormattedTypeAttribute(): string
    {
        return match ($this->type) {
            'Admin' => '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">Admin</span>',
            'Head' => '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">Head</span>',
            default => '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">'.$this->type.'</span>'
        };
    }

    public function getFormattedStatusAttribute(): string
    {
        return $this->status
            ? '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Active</span>'
            : '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">Inactive</span>';
    }

    public function hasValidMunicipalId(): bool
    {
        if (!$this->employee_id) {
            return false;
        }

        return (bool) preg_match('/^[A-Z]{2,5}[A-Z]-\d{4}-\d{3}$/', $this->employee_id);
    }

    public function regenerateMunicipalId(): bool
    {
        if (!$this->department_id || !$this->type) {
            return false;
        }

        $department = Department::find($this->department_id);
        if (!$department) {
            return false;
        }

        $this->employee_id = $department->generateMunicipalId($this->type);

        return $this->save();
    }

    /**
     * Get the user's avatar URL
     */
    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return asset('storage/' . $this->avatar);
        }

        // Default avatar based on user type
        return $this->getDefaultAvatar();
    }

    /**
     * Get default avatar based on user type
     */
    protected function getDefaultAvatar(): string
    {
        // You can use a service like UI Avatars or return a default image
        $name = urlencode($this->full_name);
        $background = match($this->type) {
            'Admin' => 'ef4444',
            'Head' => 'f59e0b',
            default => '6b7280'
        };

        return "https://ui-avatars.com/api/?name={$name}&background={$background}&color=fff&size=200";
    }
}
