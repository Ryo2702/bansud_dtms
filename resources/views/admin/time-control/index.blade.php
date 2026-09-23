@extends('layouts.app')

@section('content')
    <div class="mx-auto w-full max-w-screen-2xl px-4 py-6 sm:px-6 lg:px-8">
        @include('admin.time-control._header')
        @include('admin.time-control._alerts')
        @include('admin.time-control._time-status')
        @include('admin.time-control._office-days')
        @include('admin.time-control._custom-days-calendar')
        @include('admin.time-control._hour-limit')

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            @include('admin.time-control._grace-period')
            <!-- @include('admin.time-control._custom-time') -->
            <!-- @include('admin.time-control._quick-presets') -->
             @include('admin.time-control._advance-time')
            @include('admin.time-control._reset-time')
        </div>

        <!-- @include('admin.time-control._warning') -->
    </div>

    @include('admin.time-control._modals')
@endsection

@push('scripts')
    @include('admin.time-control._scripts')
@endpush
