@extends('layouts.app')

@section('content')
    <div class="mx-auto sm:px-6 lg:px-8 py-8">
        {{-- Page Header --}}
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">
                Welcome, {{ auth()->user()->name }}!
                @if (!auth()->user()->hasRole('Admin'))
                    <span class="text-lg font-normal text-gray-600 ml-2">{{ auth()->user()->employee_id }}</span>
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
            <div class="mb-6 p-4 bg-amber-50 border-l-4 border-amber-500 rounded-r-lg shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div class="flex items-start">
                    <div class="flex-shrink-0 mt-0.5">
                        <i data-lucide="alert-triangle" class="h-5 w-5 text-amber-500"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-semibold text-amber-800">Active Session Warning</h3>
                        <div class="mt-1 text-xs text-amber-700">
                            <p>Your account is currently logged in on another device or browser. For security, please logout of other devices to refresh your session.</p>
                        </div>
                    </div>
                </div>
                <div class="flex-shrink-0">
                    <form action="{{ route('sessions.logout-others') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded transition-colors shadow-sm">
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
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                @include('dashboard.quick-actions')
                @include('dashboard.recent-activity')
            </div>

            {{-- Head Analytics Charts --}}
            {{-- @include('dashboard.head-charts') --}}
        @endif
    </div>

    {{-- Dashboard Scripts --}}
    @include('dashboard.scripts')
@endsection