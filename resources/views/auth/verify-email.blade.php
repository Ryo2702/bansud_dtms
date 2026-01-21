<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Registration</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body class="bg-base-200">
    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="card w-full max-w-md bg-base-100 shadow-xl">
            <div class="card-body">
                <!-- Success Icon -->
                <div class="text-center mb-4">
                    <div
                        class="inline-flex items-center justify-center w-16 h-16 bg-success text-success-content rounded-full mb-4">
                        <i class="fas fa-check text-3xl"></i>
                    </div>
                    <h2 class="text-2xl font-bold">Email Verified!</h2>
                    <p class="text-sm text-gray-500 mt-2">Complete your registration to access your account</p>
                </div>

                @if (session('error'))
                    <div class="alert alert-error mb-4">
                        <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
                    </div>
                @endif
                @if (session('success'))
                    <div class="alert alert-success mb-4">
                        <i class="fas fa-check-circle"></i> {{ session('success') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-error mb-4">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- User Info (Read-only) -->
                <div class="bg-base-200 rounded-lg p-4 mb-4">
                    <div class="space-y-2">
                        <div>
                            <p class="text-xs text-gray-500">Full Name</p>
                            <p class="font-semibold">{{ $user->name }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Email</p>
                            <p class="font-semibold">{{ $user->email }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Employee ID</p>
                            <p class="font-mono font-bold text-primary">{{ $user->employee_id }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Department</p>
                            <p class="font-semibold">{{ $user->department_name ?? 'N/A' }}</p>
                        </div>
                    </div>
                </div>

                <!-- Registration Form -->
                <form method="POST" action="{{ route('complete.registration') }}" id="registrationForm">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <!-- Password -->
                    <div class="form-control mb-4">
                        <label class="label">
                            <span class="label-text">Password *</span>
                        </label>
                        <div class="relative">
                            <input type="password" name="password" id="password"
                                class="input input-bordered w-full pr-10 @error('password') input-error @enderror"
                                required minlength="8" placeholder="Enter your password">
                            <button type="button" onclick="togglePassword('password')"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700">
                                <i class="fas fa-eye" id="password-icon"></i>
                            </button>
                        </div>
                        @error('password')
                            <label class="label">
                                <span class="label-text-alt text-error">{{ $message }}</span>
                            </label>
                        @enderror
                        <label class="label">
                            <span class="label-text-alt text-gray-500">
                                <i class="fas fa-info-circle"></i>
                                Must be at least 8 characters with uppercase, lowercase, and number
                            </span>
                        </label>
                    </div>

                    <!-- Confirm Password -->
                    <div class="form-control mb-6">
                        <label class="label">
                            <span class="label-text">Confirm Password *</span>
                        </label>
                        <div class="relative">
                            <input type="password" name="password_confirmation" id="password_confirmation"
                                class="input input-bordered w-full pr-10 @error('password_confirmation') input-error @enderror"
                                required minlength="8" placeholder="Confirm your password">
                            <button type="button" onclick="togglePassword('password_confirmation')"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700">
                                <i class="fas fa-eye" id="password_confirmation-icon"></i>
                            </button>
                        </div>
                        @error('password_confirmation')
                            <label class="label">
                                <span class="label-text-alt text-error">{{ $message }}</span>
                            </label>
                        @enderror
                    </div>

                    <!-- Password Strength Indicator -->
                    <div class="mb-6">
                        <div class="flex items-center gap-2 mb-2">
                            <div class="flex-1 h-2 bg-base-300 rounded-full overflow-hidden">
                                <div id="strength-bar" class="h-full transition-all duration-300" style="width: 0%">
                                </div>
                            </div>
                        </div>
                        <p id="strength-text" class="text-xs text-gray-500"></p>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-primary w-full">
                        <i class="fas fa-check-circle"></i>
                        Complete Registration
                    </button>
                </form>

                <!-- Footer -->
                <div class="text-center mt-6">
                    <p class="text-xs text-gray-500">
                        By completing registration, you agree to our Terms of Service and Privacy Policy
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle password visibility
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = document.getElementById(fieldId + '-icon');

            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Password strength checker
        const passwordInput = document.getElementById('password');
        const strengthBar = document.getElementById('strength-bar');
        const strengthText = document.getElementById('strength-text');

        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            let feedback = [];

            if (password.length >= 8) {
                strength += 25;
                feedback.push('✓ Length');
            }
            if (/[a-z]/.test(password)) {
                strength += 25;
                feedback.push('✓ Lowercase');
            }
            if (/[A-Z]/.test(password)) {
                strength += 25;
                feedback.push('✓ Uppercase');
            }
            if (/\d/.test(password)) {
                strength += 25;
                feedback.push('✓ Number');
            }

            strengthBar.style.width = strength + '%';

            if (strength < 50) {
                strengthBar.className = 'h-full bg-error transition-all duration-300';
                strengthText.textContent = 'Weak password';
                strengthText.className = 'text-xs text-error';
            } else if (strength < 75) {
                strengthBar.className = 'h-full bg-warning transition-all duration-300';
                strengthText.textContent = 'Fair password';
                strengthText.className = 'text-xs text-warning';
            } else if (strength < 100) {
                strengthBar.className = 'h-full bg-info transition-all duration-300';
                strengthText.textContent = 'Good password';
                strengthText.className = 'text-xs text-info';
            } else {
                strengthBar.className = 'h-full bg-success transition-all duration-300';
                strengthText.textContent = 'Strong password: ' + feedback.join(', ');
                strengthText.className = 'text-xs text-success';
            }
        });

        // Form validation
        document.getElementById('registrationForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmation = document.getElementById('password_confirmation').value;

            if (password !== confirmation) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }

            if (password.length < 8) {
                e.preventDefault();
                alert('Password must be at least 8 characters long!');
                return false;
            }
        });
    </script>
</body>

</html>
