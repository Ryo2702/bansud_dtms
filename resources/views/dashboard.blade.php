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