<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verification Error</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-base-200">
    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="card w-full max-w-md bg-base-100 shadow-xl">
            <div class="card-body text-center">
                <!-- Error Icon -->
                <div class="inline-flex items-center justify-center w-16 h-16 bg-error text-error-content rounded-full mb-4 mx-auto">
                    <i class="fas fa-exclamation-triangle text-3xl"></i>
                </div>

                <h2 class="text-2xl font-bold mb-4">Verification Failed</h2>
                
                <div class="alert alert-error mb-6">
                    <i class="fas fa-times-circle"></i>
                    <span>{{ $error }}</span>
                </div>

                <!-- Contact Info -->
                <div class="bg-base-200 rounded-lg p-4 mb-6">
                    <p class="text-sm text-gray-600">
                        <i class="fas fa-info-circle"></i>
                        If you continue to experience issues, please contact your administrator for assistance.
                    </p>
                </div>

                <!-- Actions -->
                <div class="space-y-2">
                    @if(isset($user))
                        <a href="mailto:{{ config('mail.from.address') }}" class="btn btn-primary w-full">
                            <i class="fas fa-envelope"></i>
                            Contact Administrator
                        </a>
                    @endif
                    
                    <a href="{{ route('login') }}" class="btn btn-ghost w-full">
                        <i class="fas fa-arrow-left"></i>
                        Back to Login
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>