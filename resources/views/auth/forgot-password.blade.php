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
                <h1 class="text-2xl font-bold text-center mb-2">Forgot Password</h1>
                <p class="text-sm text-center mb-4 opacity-80">Enter your employee ID and we'll send you a password reset link.</p>

                @if (session('status'))
                    <div class="alert alert-success mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if (isset($errors) && $errors->any())
                    <div class="alert alert-error mb-4">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('password.email') }}">
                    @csrf
                    <label class="form-control">
                        <div class="label"><span class="label-text">Employee ID</span></div>
                        <input type="text" name="employee_id" class="input input-bordered" required value="{{ old('employee_id') }}" autofocus>
                    </label>

                    <button type="submit" class="btn btn-primary mt-6 w-full">
                        Send Reset Link
                    </button>

                    <div class="mt-4 text-center">
                        <a href="{{ route('login') }}" class="text-sm link link-primary">Back to Login</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
