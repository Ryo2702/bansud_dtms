@extends('layouts.app')

@section('content')
    <x-container>
        {{-- Page Header --}}
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900 sm:text-3xl">
                Welcome, {{ auth()->user()->name }}!
                @if (!auth()->user()->hasRole('Admin'))
                    <span class="ml-2 text-base font-normal text-gray-600 sm:text-lg">{{ auth()->user()->employee_id }}</span>
                @endif
            </h1>
            <p class="mt-2 text-sm text-gray-600">Document Tracking Management System</p>
        </div>

        {{-- Active Session Warning --}}
        @php
            $otherSessionsExist = \Illuminate\Support\Facades\DB::table('sessions')
                ->where('user_id', auth()->id())
                ->where('id', '!=', session()->getId())
                ->where('last_activity', '>=', now()->subMinutes(config('session.lifetime', 120))->getTimestamp())
                ->exists();
        @endphp

        @if ($otherSessionsExist)
            <div class="mb-6 flex flex-col items-start justify-between gap-4 rounded-r-lg border-l-4 border-dtms-warning bg-dtms-warning/10 p-4 shadow-sm sm:flex-row sm:items-center">
                <div class="flex items-start">
                    <div class="flex-shrink-0 mt-0.5">
                        <i data-lucide="alert-triangle" class="h-5 w-5 text-dtms-warning"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-semibold text-dtms-secondary">Active Session Warning</h3>
                        <div class="mt-1 text-xs text-gray-700">
                            <p>Your account is currently logged in on another device or browser. For security, please logout of other devices to refresh your session.</p>
                        </div>
                    </div>
                </div>
                <div class="flex-shrink-0">
                    <form action="{{ route('sessions.logout-others') }}" method="POST">
                        @csrf
                    <button type="submit" class="btn btn-sm btn-warning">
                            Logout Other Devices
                        </button>
                    </form>
                </div>
            </div>
        @endif

        {{-- Admin Dashboard --}}
        @if (auth()->user()->hasRole('Admin'))
            {{-- Admin Stats Grid --}}
            @include('dashboard.admin-stats')

            {{-- Admin Analytics Charts --}}
            @include('dashboard.admin-charts')
        @else
            {{-- Head Dashboard --}}
            
            {{-- Head Stats Grid --}}
            @include('dashboard.head-stats')

            {{-- Quick Actions & Recent Activity --}}
            <div class="mb-6 grid grid-cols-1 gap-4 xl:grid-cols-2">
                @include('dashboard.quick-actions')
                @include('dashboard.recent-activity')
            </div>

            {{-- Head Analytics Charts --}}
            {{-- @include('dashboard.head-charts') --}}
        @endif
    </x-container>

    {{-- Dashboard Scripts --}}
    @include('dashboard.scripts')
@endsection
