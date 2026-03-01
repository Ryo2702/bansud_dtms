# 🛡️ Vibe-Coded Vulnerability Audit

**Project:** DTMS (Document Tracking Management System)  
**Audit Date:** March 1, 2026  
**Root Cause:** Project was rapidly developed ("vibe coded"), leading to inconsistent security controls, missing defense-in-depth, and patterns that trade correctness for speed.

---

## Table of Contents

- [Summary](#summary)
- [🔴 Critical](#-critical)
- [🟠 High](#-high)
- [🟡 Medium](#-medium)
- [🟢 Low](#-low)
- [Remediation Priority](#remediation-priority)

---

## Summary

| Severity | Count | Description |
|----------|-------|-------------|
| 🔴 Critical | 3 | Broken access control, plaintext tokens, debug routes in production |
| 🟠 High | 8 | Missing rate limiting, XSS via innerHTML, user enumeration, IDOR patterns |
| 🟡 Medium | 12 | Weak passwords, overly permissive mass assignment, session insecurity, SQL logging |
| 🟢 Low | 9 | GET for state changes, leaked error messages, missing CSP, external dependencies |
| **Total** | **32** | |

---

## 🔴 Critical

<!-- ### CRIT-01 · Report Export Endpoint Missing Role Authorization

**File:** `routes/reports.php` (line 23)

```php
// Export route (both Admin and Head can export)
Route::get('/export', [ReportExportController::class, 'export'])->name('export');
```

The `/reports/export` route is inside the `auth` middleware group but has **no `role:` middleware**. Any authenticated user — including regular Staff — can hit this endpoint and export the full transaction report (PDF/Excel), potentially containing **data from all departments**.

The Admin and Head report *pages* are properly gated with `role:Admin` and `role:Head`, but the shared export route is not.

**Impact:** Unauthorized data exfiltration of organization-wide transaction records.  
**Fix:** Add `->middleware('role:Admin|Head')` to the export route, and validate department scoping server-side regardless of role. -->

---

<!-- ### CRIT-02 · Profile Verification Token Stored in Plaintext

**File:** `app/Http/Controllers/ProfileController.php` (lines 213–217)

```php
$verificationToken = \Illuminate\Support\Str::random(64);
$user->update([
    'verification_token' => $verificationToken,  // Stored UNHASHED
    'token_expires_at' => now()->addHours(24),
]);
```

**File:** `app/Http/Controllers/ProfileController.php` (line 249)

```php
$user = User::where('verification_token', $token)
    ->where('token_expires_at', '>', now())
    ->first();
```

The profile email-change flow stores verification tokens **in plaintext** and looks them up with a direct `WHERE` clause. If the database is compromised, all active tokens are immediately usable.

Contrast this with the password reset flow in `ForgotPasswordController` (line 57) which correctly uses `Hash::make($token)` for storage and `Hash::check()` for verification. The inconsistency is a hallmark of vibe coding — one flow was done correctly, the other was copy-pasted without the security step.

**Impact:** Database compromise = instant account takeover via token reuse.  
**Fix:** Hash the token before storing; use `Hash::check()` on verification. -->

---

<!-- ### CRIT-03 · Debug/Test Routes Deployed to Production

**File:** `routes/admin.php` (lines 56–57)

```php
Route::get('/test', [AuditLogController::class, 'test'])->name('test');
Route::match(['POST', 'PUT', 'DELETE'], '/test/action', [AuditLogController::class, 'testAction'])->name('test.action');
```

Test endpoints for the audit log system are registered unconditionally. While these are behind `role:Admin` middleware, they should **never exist in production** — they accept POST/PUT/DELETE and can manipulate audit logs, undermining the integrity of the audit trail.

**Impact:** Audit log manipulation, evidence tampering.  
**Fix:** Remove entirely, or wrap in `if (app()->environment('local'))`. -->

---

## 🟠 High

<!-- ### HIGH-01 · No Rate Limiting on Password Reset

**File:** `routes/web.php` (line 18)

```php
Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
```

No `throttle` middleware. An attacker can:
- Flood reset emails to exhaust mail server quotas
- Enumerate valid Employee IDs (see HIGH-04)
- Harass users with reset email spam

**Fix:** Add `->middleware('throttle:5,1')` (5 attempts per minute). -->

---

<!-- ### HIGH-02 · No Rate Limiting on Registration Completion

**File:** `routes/web.php` (line 31)

```php
Route::post('/complete-registration', [EmailVerificationController::class, 'completeRegistration'])->name('complete.registration');
```

This public endpoint (no `auth` required) sets user passwords. Without rate limiting, an attacker with a partially known token could brute-force the registration completion.

**Fix:** Add aggressive throttling: `->middleware('throttle:3,5')`. -->

---

<!-- ### HIGH-03 · No Rate Limiting on API/Notification Endpoints

**File:** `routes/api.php`

All notification polling and Head dashboard API routes (`/notifications/counts`, `/notifications/list`, `/head/my-transaction-status`, etc.) lack `throttle` middleware. The frontend polls `/notifications/counts` every 30 seconds — a malicious user could flood these endpoints for DoS.

**Fix:** Add `throttle:60,1` to all API routes. -->

---

<!-- ### HIGH-04 · User Enumeration via Forgot Password

**File:** `app/Http/Controllers/Auth/ForgotPasswordController.php` (lines 37–47)

```php
if (!$user) {
    return back()->withErrors([
        'employee_id' => 'We could not find a user with that Employee ID.',
    ]);
}

if (!$user->email) {
    return back()->withErrors([
        'employee_id' => 'This account does not have an email address associated...',
    ]);
}
```

Three distinct responses reveal whether an Employee ID exists and whether it has an email. This allows complete enumeration of the user directory.

**Fix:** Return a single generic message regardless: *"If an account with that Employee ID exists, a reset link has been sent."* -->

---

### HIGH-05 · XSS via `innerHTML` Throughout Frontend

**Files:** `resources/js/transactions-list.js` (line 289), `resources/js/notifications.js` (lines 139, 244), `resources/js/messages.js` (line 60), `resources/js/report-common.js` (lines 223, 366), `resources/js/urgent-queue.js` (line 127)

```javascript
// transactions-list.js:289
toast.innerHTML = `
    <p class="text-sm opacity-90" style="white-space: pre-line;">${formattedMessage}</p>
`;

// notifications.js:244
list.innerHTML = notifications.map(n => { ... }).join('');
```

Server-returned data (notification messages, transaction codes, user names) is interpolated directly into `innerHTML` without sanitization. If any stored data contains user-controlled content (e.g., transaction names, return reasons), this creates **Stored XSS** vectors.

**20+ `innerHTML` assignments** exist across 7 JS files, all unsanitized.

**Impact:** Session hijacking, credential theft, phishing via injected UI.  
**Fix:** Use `textContent` for text data. For structured HTML, use a sanitizer (DOMPurify) or build DOM nodes programmatically.

---

### HIGH-06 · Staff CRUD Routes Missing Role Middleware

**File:** `routes/auth.php` (lines 31–36)

```php
Route::prefix('staff')->name('staff.')->group(function () {
    Route::get('/', [StaffController::class, 'index'])->name('index');
    Route::post('/create', [StaffController::class, 'store'])->name('store');
    Route::put('/{staff}', [StaffController::class, 'update'])->name('update');
    Route::patch('/{staff}/archive', [StaffController::class, 'archive'])->name('archive');
    Route::patch('/{staff}/unarchive', [StaffController::class, 'unarchive'])->name('unarchive');
});
```

Staff management routes are protected only by `auth` middleware. While the controller may have manual role checks, the **route layer provides no role enforcement**. Any authenticated user (including regular Staff) can reach these endpoints. If the controller check is ever removed or bypassed, full CRUD on staff records is exposed.

**Fix:** Add `->middleware('role:Head')` to the staff route group.

---

### HIGH-07 · Head Dashboard API Accessible to All Authenticated Users

**File:** `routes/api.php` (lines 30–39)

```php
Route::prefix('head')->group(function () {
    Route::get('/my-transaction-status', [HeadDashboardController::class, 'getMyTransactionStatus']);
    Route::get('/my-review-activity', [HeadDashboardController::class, 'getMyReviewActivity']);
    Route::get('/my-transaction-trends', [HeadDashboardController::class, 'getMyTransactionTrends']);
});
```

No `role:Head` middleware — any authenticated user (Staff) can access Head-specific dashboard statistics endpoints.

**Fix:** Add `->middleware('role:Head')`.

---

### HIGH-08 · Document Tag Creation Open to All Authenticated Users

**File:** `routes/admin.php` (line 14)

```php
Route::post('admin/document-tags', [DocumentTagController::class, 'store'])->name('admin.document-tags.store');
```

This route is placed **outside** the `role:Admin` middleware group, meaning any authenticated user can create document tags — an admin-only function that affects workflow routing.

**Fix:** Move inside the `role:Admin` middleware group or add explicit role middleware.

---

## 🟡 Medium

### MED-01 · All FormRequest `authorize()` Methods Return `true`

**Files:** All 15 FormRequest classes in `app/Http/Requests/`

```php
public function authorize(): bool
{
    return true; // Add proper authorization
}
```

Every single FormRequest blindly returns `true`. One even has the comment *"Add proper authorization"* — a forgotten TODO. Authorization is entirely deferred to controllers, providing **zero defense-in-depth**. If any controller route is misconfigured, FormRequests provide no safety net.

**Fix:** Implement actual authorization logic (check roles, ownership) in each FormRequest.

---

### MED-02 · Weak Password Policy on Password Reset

**File:** `app/Http/Controllers/Auth/ForgotPasswordController.php` (line 96)

```php
'password' => ['required', 'confirmed', Password::min(8)],
```

Only enforces 8-character minimum. The registration flow (`CompleteRegistrationRequest`) correctly requires uppercase + lowercase + digit, but the password reset flow does not. A user can reset their password to `aaaaaaaa`.

**Fix:** Apply consistent complexity rules: `Password::min(8)->mixedCase()->numbers()`.

---

### MED-03 · Weak Password Policy on Profile Password Update

**File:** `app/Http/Controllers/ProfileController.php` (password update validation)

```php
'password' => 'required|string|min:8|confirmed',
```

Same issue — only 8-character minimum, no complexity requirements.

---

### MED-04 · Excessively Large `$fillable` on `TransactionReviewer`

**File:** `app/Models/TransactionReviewer.php` (lines 10–60)

The model has **55+ fillable fields**, including sensitive operational fields: `auto_received`, `is_processing_paused`, `processing_time_status`, `overdue_at`, `is_post_completion_return`. If any controller passes unfiltered request data to `create()` or `update()`, users could manipulate internal workflow state.

**Fix:** Reduce `$fillable` to only user-submittable fields. Use explicit assignment for internal state.

---

### MED-05 · Broad `$fillable` on `Transaction` Model Includes Status Fields

**File:** `app/Models/Transaction.php` (lines 11–39)

Fields like `transaction_status`, `receiving_status`, `overall_processing_status`, `current_state`, `revision_number` are mass-assignable. These should be system-managed, not user-writable.

**Fix:** Remove status/state fields from `$fillable`; assign them explicitly in service logic.

---

### MED-06 · Only `User` Model Defines `$hidden`

**File:** `app/Models/User.php` (line 32) — only model with `$hidden`

All other models serialize every column when converted to JSON/array:
- `AuditLog` — exposes `ip_address`, `user_agent` (PII)
- `TransactionReviewer` — exposes processing internals
- `Workflow` — exposes `workflow_config` (full routing logic)
- `Notification` — exposes internal metadata

**Fix:** Add `$hidden` to all models to exclude sensitive/internal fields from API responses.

---

### MED-07 · Session Cookie `secure` Flag Not Enforced

**File:** `config/session.php` (line 172)

```php
'secure' => env('SESSION_SECURE_COOKIE'),
```

Default is `null` (not `true`). Unless explicitly set in `.env`, session cookies will transmit over HTTP — vulnerable to **session hijacking** via network sniffing.

**Fix:** Set `'secure' => env('SESSION_SECURE_COOKIE', true)` or ensure `.env` always has `SESSION_SECURE_COOKIE=true`.

---

### MED-08 · Session Encryption Disabled

**File:** `config/session.php`

```php
'encrypt' => env('SESSION_ENCRYPT', false),
```

Session data stored unencrypted in the database. If the DB is compromised, all session data is readable.

**Fix:** Enable `SESSION_ENCRYPT=true` in production.

---

### MED-09 · Debug SQL Logging in Production Code

**File:** `app/Exports/TransactionReportExport.php`

```php
\Log::info('Export Reviewed SQL: ' . $query->toSql());
\Log::info('Export Reviewed bindings: ' . json_encode($query->getBindings()));
\Log::info('Export filters: ' . json_encode($filters));
```

Full SQL queries, bindings, and filter data are logged unconditionally. In production, this leaks query structure and potentially sensitive data to log files.

**Fix:** Remove or wrap in `if (config('app.debug'))`.

---

### MED-10 · Raw `$id` Parameters Instead of Route Model Binding

**Files:** `app/Http/Controllers/Admin/Users/UserController.php`, `app/Http/Controllers/Admin/Departments/DepartmentController.php`

```php
public function edit($id) {
    $user = User::with('department')->findOrFail($id);
```

Multiple admin controllers accept raw `$id` parameters instead of using Laravel's route model binding. While currently protected by `role:Admin` middleware, this is an **IDOR-prone pattern**. If middleware is ever misconfigured, sequential IDs can be enumerated.

**Fix:** Use route model binding: `public function edit(User $user)`.

---

### MED-11 · Audit Log Export Leaks PII

**File:** `app/Exports/AuditLogsExport.php`

```php
public function map($log) : array {
    return [
        // ...
        $log->ip_address,
        $log->user_agent,
        $log->url,
    ];
}
```

IP addresses and user agents are personal data under many regulations (GDPR, DPA). Exporting them in a spreadsheet creates compliance risk.

**Fix:** Redact or omit PII columns from exports, or add explicit consent/access controls.

---

### MED-12 · `TrackUserActivity` Writes to DB on Every Request

**File:** `app/Http/Middleware/TrackUserActivity.php` (line 22)

```php
$user->update(['last_activity' => now()]);
```

Executes an `UPDATE` query on **every single authenticated request**. Under load, this is a performance bottleneck and DoS amplification vector.

**Fix:** Throttle updates (e.g., once per 5 minutes using cache), or use a queue/event.

---

## 🟢 Low

### LOW-01 · `removeAvatar` Uses GET for State-Changing Action

**File:** `routes/auth.php` (line 27)

```php
Route::get('/remove-avatar', [ProfileController::class, 'removeAvatar'])->name('remove-avatar');
```

State-changing operation uses GET, which bypasses CSRF protection. An attacker can trigger avatar removal via `<img src="/profile/remove-avatar">`.

**Fix:** Change to `Route::delete(...)` or `Route::post(...)`.

---

### LOW-02 · Default Avatars Leak User Names to External Service

**File:** `app/Models/User.php`

```php
return "https://ui-avatars.com/api/?name={$name}&background={$background}&color=fff&size=200";
```

User names are sent to an external third-party service for avatar generation. This leaks employee names and creates an external dependency.

**Fix:** Generate avatars locally (SVG initials, or local avatar library).

---

### LOW-03 · Error Messages Leak Internal Details

**Files:** Multiple controllers

```php
return back()->with('error', 'Failed to resubmit transaction: ' . $e->getMessage());
return back()->with('error', $e->getMessage())->withInput();
return back()->with('error', 'Document tag creation failed: ' . $e->getMessage());
```

Exception messages returned to the UI may contain database column names, SQL constraint details, or internal file paths.

**Fix:** Return generic error messages to users; log full details server-side.

---

### LOW-04 · Password Reset Token Exposed as Public Mailable Property

**File:** `app/Mail/PasswordResetMail.php`

```php
public $user;
public $token;
```

Raw token is a public property on the Mailable, making it accessible to any view and potentially logged by mail serialization.

**Fix:** Use private properties with getter methods, or pass only to the view explicitly.

---

### LOW-05 · Profile Verification Token Exposed as Public Property

**File:** `app/Mail/ProfileVerificationMail.php`

```php
public $verificationToken;
```

Same pattern as LOW-04.

---

### LOW-06 · Department Logo Missing `mimes` Validation

**File:** `app/Http/Requests/Department/DepartmentRequest.php`

```php
'logo' => ['nullable', 'image', 'max:2048'],
```

While `image` validates it's an image, there's no explicit `mimes` restriction. The `UserRequest` correctly adds `mimes:jpeg,png,jpg,gif`.

**Fix:** Add `mimes:jpeg,png,jpg,gif,svg` for consistency.

---

### LOW-07 · `SameSite=Lax` May Be Insufficient

**File:** `config/session.php`

```php
'same_site' => env('SESSION_SAME_SITE', 'lax'),
```

For a document tracking system handling sensitive organizational data, `Strict` provides better CSRF protection.

**Fix:** Consider `SESSION_SAME_SITE=strict` for production.

---

### LOW-08 · No Content Security Policy (CSP) Headers

No CSP middleware or meta tags are configured anywhere in the application. Without CSP, any XSS vulnerability (see HIGH-05) has **unrestricted access** — can load external scripts, exfiltrate data, etc.

**Fix:** Add CSP headers via middleware (e.g., `spatie/laravel-csp`).

---

### LOW-09 · No `login.check-lock` Route Rate Limiting

**File:** `routes/web.php` (line 13)

```php
Route::post('/login/check-lock', [LoginController::class, 'checkLock'])->name('login.check-lock');
```

This public endpoint checks if an account is locked, potentially revealing account status to attackers without rate limiting.

**Fix:** Add throttling and return consistent responses.

---

## Remediation Priority

### Immediate (Deploy Blocker)

| # | Action | Effort |
|---|--------|--------|
| 1 | Add `role:Admin\|Head` middleware to report export route | 5 min |
| 2 | Remove or env-guard audit log test routes | 5 min |
| 3 | Hash profile verification token (match registration flow) | 30 min |
| 4 | Add `throttle` middleware to password reset & registration | 10 min |

### This Sprint

| # | Action | Effort |
|---|--------|--------|
| 5 | Add role middleware to staff routes and head dashboard API | 15 min |
| 6 | Fix all `innerHTML` usages — use `textContent` or DOMPurify | 2 hrs |
| 7 | Unify password complexity rules across all flows | 30 min |
| 8 | Return generic error messages on forgot password | 15 min |
| 9 | Move document tag creation inside admin middleware group | 5 min |

### Next Sprint

| # | Action | Effort |
|---|--------|--------|
| 10 | Implement `authorize()` in all FormRequest classes | 3 hrs |
| 11 | Reduce `$fillable` on Transaction and TransactionReviewer | 2 hrs |
| 12 | Add `$hidden` to all models | 1 hr |
| 13 | Switch to route model binding in admin controllers | 1 hr |
| 14 | Add CSP headers via middleware | 1 hr |
| 15 | Enable session encryption and secure cookies | 15 min |
| 16 | Remove debug SQL logging | 15 min |
| 17 | Throttle `TrackUserActivity` middleware writes | 30 min |
| 18 | Change `removeAvatar` from GET to POST/DELETE | 10 min |

---

> **Why "vibe coding" causes this:** Rapid AI-assisted or flow-state development tends to produce code that *works* but skips the boring-but-critical parts — rate limiting, authorization layers, input sanitization, token hashing, consistent validation. Each individual shortcut seems minor; together they form a substantial attack surface.
