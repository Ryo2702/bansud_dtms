@extends('layouts.guest')

@section('content')
    <div class="min-h-screen flex items-center justify-end px-4 bg-[url('/images/background.jpg')] bg-cover bg-center">
        <!-- Right-side card -->
        <div class="w-full max-w-md h-auto lg:h-screen flex flex-col items-center justify-center card glass bg-white/20 backdrop-blur-md shadow-xl p-8 mr-8 overflow-y-auto">
            <!-- Logo -->
            <div class="avatar mb-6">
                <div class="w-32 h-32 rounded-full ring ring-primary ring-offset-base-100 ring-offset-4 shadow-2xl overflow-hidden from-primary to-secondary">
                    <img src="{{ asset('images/logo.jpg') }}" alt="DOCTRAMS Logo" class="object-cover w-full h-full" />
                </div>
            </div>

            <!-- Card Body -->
            <div class="card-body w-full">
                <!-- Success Icon -->
                <div class="text-center mb-4">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-success text-success-content rounded-full mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <h2 class="text-2xl font-bold">Email Verified!</h2>
                    <p class="text-sm opacity-80 mt-2">Complete your registration to access your account</p>
                </div>

                @if (session('error'))
                    <div class="alert alert-error mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif
                @if (session('success'))
                    <div class="alert alert-success mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{{ session('success') }}</span>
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
                <div class="bg-white/30 backdrop-blur-sm rounded-lg p-4 mb-4">
                    <div class="space-y-2">
                        <div>
                            <p class="text-xs opacity-70">Full Name</p>
                            <p class="font-semibold">{{ $user->name }}</p>
                        </div>
                        <div>
                            <p class="text-xs opacity-70">Email</p>
                            <p class="font-semibold">{{ $user->email }}</p>
                        </div>
                        <div>
                            <p class="text-xs opacity-70">Employee ID</p>
                            <p class="font-mono font-bold text-primary">{{ $user->employee_id }}</p>
                        </div>
                        <div>
                            <p class="text-xs opacity-70">Department</p>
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
                                class="absolute right-3 top-1/2 -translate-y-1/2 opacity-70 hover:opacity-100">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" id="password-icon-svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <label class="label">
                                <span class="label-text-alt text-error">{{ $message }}</span>
                            </label>
                        @enderror
                        <label class="label">
                            <span class="label-text-alt opacity-70 text-xs">
                                Must be at least 8 characters with uppercase, lowercase, and number
                            </span>
                        </label>
                    </div>

                    <!-- Confirm Password -->
                    <div class="form-control mb-4">
                        <label class="label">
                            <span class="label-text">Confirm Password *</span>
                        </label>
                        <div class="relative">
                            <input type="password" name="password_confirmation" id="password_confirmation"
                                class="input input-bordered w-full pr-10 @error('password_confirmation') input-error @enderror"
                                required minlength="8" placeholder="Confirm your password">
                            <button type="button" onclick="togglePassword('password_confirmation')"
                                class="absolute right-3 top-1/2 -translate-y-1/2 opacity-70 hover:opacity-100">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" id="password_confirmation-icon-svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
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
                            <div class="flex-1 h-2 bg-white/30 rounded-full overflow-hidden">
                                <div id="strength-bar" class="h-full transition-all duration-300" style="width: 0%"></div>
                            </div>
                        </div>

                        <!-- Per-criterion feedback with colored marks -->
                        <div id="strength-feedback" class="space-y-1 text-xs opacity-70">
                            <p id="length-criterion" class="flex items-center gap-2"><span id="length-icon" class="w-4 inline-block text-error">✗</span> <span>At least 8 characters</span></p>
                            <p id="lowercase-criterion" class="flex items-center gap-2"><span id="lowercase-icon" class="w-4 inline-block text-error">✗</span> <span>Lowercase letter</span></p>
                            <p id="uppercase-criterion" class="flex items-center gap-2"><span id="uppercase-icon" class="w-4 inline-block text-error">✗</span> <span>Uppercase letter</span></p>
                            <p id="number-criterion" class="flex items-center gap-2"><span id="number-icon" class="w-4 inline-block text-error">✗</span> <span>Number</span></p>
                        </div>

                        <p id="strength-text" class="text-xs opacity-70 mt-2"></p>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-primary w-full">
                        Complete Registration
                    </button>
                </form>

                <!-- Footer -->
                <div class="text-center mt-6">
                    <p class="text-xs opacity-70">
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
            const iconSvg = document.getElementById(fieldId + '-icon-svg');

            if (field.type === 'password') {
                field.type = 'text';
                iconSvg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />';
            } else {
                field.type = 'password';
                iconSvg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />';
            }
        }

        // Password strength checker
        const passwordInput = document.getElementById('password');
        const strengthBar = document.getElementById('strength-bar');
        const strengthText = document.getElementById('strength-text');

        // Criterion icons
        const lengthIcon = document.getElementById('length-icon');
        const lowercaseIcon = document.getElementById('lowercase-icon');
        const uppercaseIcon = document.getElementById('uppercase-icon');
        const numberIcon = document.getElementById('number-icon');

        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;

            // Length
            if (password.length >= 8) {
                strength += 25;
                lengthIcon.textContent = '✓';
                lengthIcon.className = 'w-4 inline-block text-success';
            } else {
                lengthIcon.textContent = '✗';
                lengthIcon.className = 'w-4 inline-block text-error';
            }

            // Lowercase
            if (/[a-z]/.test(password)) {
                strength += 25;
                lowercaseIcon.textContent = '✓';
                lowercaseIcon.className = 'w-4 inline-block text-success';
            } else {
                lowercaseIcon.textContent = '✗';
                lowercaseIcon.className = 'w-4 inline-block text-error';
            }

            // Uppercase
            if (/[A-Z]/.test(password)) {
                strength += 25;
                uppercaseIcon.textContent = '✓';
                uppercaseIcon.className = 'w-4 inline-block text-success';
            } else {
                uppercaseIcon.textContent = '✗';
                uppercaseIcon.className = 'w-4 inline-block text-error';
            }

            // Number
            if (/\d/.test(password)) {
                strength += 25;
                numberIcon.textContent = '✓';
                numberIcon.className = 'w-4 inline-block text-success';
            } else {
                numberIcon.textContent = '✗';
                numberIcon.className = 'w-4 inline-block text-error';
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
                strengthText.textContent = 'Strong password';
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
@endsection
