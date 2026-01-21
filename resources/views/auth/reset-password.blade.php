@extends('layouts.guest')

@section('content')
    <div class="min-h-screen flex items-center justify-end px-4 bg-[url('/images/background.jpg')] bg-cover bg-center">
        <!-- Right-side card -->
        <div class="w-full max-w-md h-auto lg:h-screen flex flex-col items-center justify-center card glass bg-white/20 backdrop-blur-md shadow-xl p-8 mr-8">
            <!-- Logo -->
            <div class="avatar mb-6">
                <div class="w-32 h-32 rounded-full ring ring-primary ring-offset-base-100 ring-offset-4 shadow-2xl overflow-hidden from-primary to-secondary">
                    <img src="{{ asset('images/logo.jpg') }}" alt="DOCTRAMS Logo" class="object-cover w-full h-full" />
                </div>
            </div>

            <!-- Card Body -->
            <div class="card-body w-full">
                <h1 class="text-2xl font-bold text-center mb-2">Reset Password</h1>
                <p class="text-sm text-center mb-4 opacity-80">Enter your new password below.</p>

                @if (isset($errors) && $errors->any())
                    <div class="alert alert-error mb-4">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <input type="hidden" name="employee_id" value="{{ $employee_id }}">

                    <label class="form-control">
                        <div class="label"><span class="label-text">Employee ID</span></div>
                        <input type="text" class="input input-bordered" value="{{ $employee_id }}" disabled>
                    </label>

                    <label class="form-control mt-4">
                        <div class="label"><span class="label-text">New Password</span></div>
                        <input type="password" name="password" class="input input-bordered" required autofocus minlength="8">
                        <div class="label">
                            <span class="label-text-alt">Must be at least 8 characters</span>
                        </div>
                    </label>

                    <label class="form-control mt-4">
                        <div class="label"><span class="label-text">Confirm Password</span></div>
                        <input type="password" name="password_confirmation" class="input input-bordered" required minlength="8">
                    </label>

                    <button type="submit" class="btn btn-primary mt-6 w-full">
                        Reset Password
                    </button>

                    <div class="mt-4 text-center">
                        <a href="{{ route('login') }}" class="text-sm link link-primary">Back to Login</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
