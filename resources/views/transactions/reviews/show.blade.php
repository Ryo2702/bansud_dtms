@extends('layouts.app')

@section('title', 'Review Details')

@section('content')
    <x-container>
        {{-- Breadcrumb --}}
        <div class="mb-6">
            <div class="flex items-center gap-2 text-sm text-gray-500 mb-2">
                <a href="{{ route('transactions.reviews.index') }}" class="hover:text-primary">My Reviews</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Review Details</span>
            </div>
            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold">Review Details</h1>
                    <p class="text-gray-600 mt-1">Transaction: {{ $reviewer->transaction->transaction_code }}</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('transactions.reviews.index') }}" class="btn btn-outline">
                        <i data-lucide="arrow-left" class="w-4 h-4 mr-2"></i>
                        Back to Reviews
                    </a>
                </div>
            </div>
        </div>

        {{-- Document Tracking --}}
        <x-card title="Document Tracking">
            @include('transactions.reviews.partials._document_tracking', [
                'reviewer' => $reviewer,
                'workflowProgress' => $workflowProgress
            ])
        </x-card>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Main Content --}}
            <div class="lg:col-span-2 space-y-6">
                {{-- Review Information --}}
                <x-card title="Review Information">
                    @include('transactions.reviews.partials._review_info', ['review' => $reviewer])
                </x-card>

                {{-- Skip Information (if skipped) --}}
                @if ($reviewer->isSkipped())
                    <x-card>
                        <div class="p-4 bg-warning/10 border-l-4 border-warning">
                            <h3 class="font-bold text-lg mb-4 flex items-center gap-2">
                                <i data-lucide="fast-forward" class="w-5 h-5 text-warning"></i>
                                Step Skipped
                            </h3>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <dt class="text-sm text-gray-600">Skip Category</dt>
                                    <dd>
                                        <span class="badge {{ $reviewer->getSkipCategoryBadgeClass() }} gap-2">
                                            <i data-lucide="tag" class="w-3 h-3"></i>
                                            {{ $reviewer->getSkipCategoryLabel() }}
                                        </span>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-sm text-gray-600">Skipped By</dt>
                                    <dd class="font-medium">
                                        @if ($reviewer->skippedBy)
                                            {{ $reviewer->skippedBy->name }}
                                            <span class="text-sm text-gray-500">({{ $reviewer->skippedBy->email }})</span>
                                        @else
                                            N/A
                                        @endif
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-sm text-gray-600">Skipped At</dt>
                                    <dd class="font-medium">
                                        @if ($reviewer->skipped_at)
                                            {{ $reviewer->skipped_at->format('M d, Y h:i A') }}
                                            <span class="text-sm text-gray-500">({{ $reviewer->skipped_at->diffForHumans() }})</span>
                                        @else
                                            N/A
                                        @endif
                                    </dd>
                                </div>
                                @if ($reviewer->wasReturnedAfterSkip())
                                    <div>
                                        <dt class="text-sm text-gray-600">Returned At</dt>
                                        <dd class="font-medium">
                                            @if ($reviewer->returned_at)
                                                {{ $reviewer->returned_at->format('M d, Y h:i A') }}
                                                <span class="badge badge-info ml-2">Returned</span>
                                            @else
                                                N/A
                                            @endif
                                        </dd>
                                    </div>
                                @endif
                                <div class="md:col-span-2">
                                    <dt class="text-sm text-gray-600 mb-2">Skip Reason</dt>
                                    <dd class="bg-white p-3 rounded border border-gray-200">
                                        <p class="text-gray-700">{{ $reviewer->skip_reason ?? 'No reason provided' }}</p>
                                    </dd>
                                </div>
                            </div>
                        </div>
                    </x-card>
                @endif

                {{-- Rejection Reason (if rejected) --}}
                @if ($reviewer->rejection_reason)
                    <x-card title="Rejection Reason">
                        @if ($reviewer->rejection_reason_category)
                            <div class="mb-3">
                                <span class="text-sm text-gray-600 block mb-1">Category:</span>
                                <span class="badge badge-error gap-2">
                                    <i data-lucide="tag" class="w-3 h-3"></i>
                                    {{ ucwords(str_replace('_', ' ', $reviewer->rejection_reason_category)) }}
                                </span>
                            </div>
                        @endif
                        <div class="p-4 bg-red-50 rounded-lg border border-red-200">
                            <p class="text-error">{{ $reviewer->rejection_reason }}</p>
                        </div>
                        @if ($reviewer->resubmission_deadline)
                            <div class="mt-3 flex items-center gap-2 text-sm text-gray-600">
                                <i data-lucide="clock" class="w-4 h-4"></i>
                                <span>Resubmission deadline: {{ $reviewer->resubmission_deadline->format('M d, Y') }}</span>
                            </div>
                        @endif
                    </x-card>
                @endif

                {{-- Document Attachments --}}
                <x-card title="Document Attachments">
                    @include('transactions.reviews.partials._document_attachments', ['review' => $reviewer])
                </x-card>

                {{-- Previous Reviewer Info (if reassigned) --}}
                @if ($reviewer->previousReviewer)
                    <x-card title="Previous Reviewer">
                        <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                            <div class="avatar placeholder">
                                <div class="bg-gray-200 text-gray-600 rounded-full w-10">
                                    <span>{{ substr($reviewer->previousReviewer->full_name ?? 'U', 0, 1) }}</span>
                                </div>
                            </div>
                            <div>
                                <div class="font-medium">{{ $reviewer->previousReviewer->full_name }}</div>
                                <div class="text-sm text-gray-500">{{ $reviewer->previousReviewer->email ?? '' }}</div>
                            </div>
                        </div>
                        <p class="mt-2 text-sm text-gray-500">This review was reassigned from the previous reviewer.</p>
                    </x-card>
                @endif
            </div>

            {{-- Sidebar --}}
            <div class="space-y-6">
            </div>
        </div>
    </x-container>

    @if ($reviewer->received_status === 'received' && $reviewer->due_date && !$reviewer->reviewed_at)
        @push('scripts')
            <script>
                // Countdown Timer - Only starts if transaction is received
                (function() {
                    const dueDate = new Date('{{ $reviewer->due_date->toIso8601String() }}').getTime();

                    function updateCountdown() {
                        const now = new Date().getTime();
                        const distance = dueDate - now;

                        if (distance < 0) {
                            // Timer expired
                            document.getElementById('countdown-timer').classList.remove('from-blue-50', 'to-indigo-50',
                                'border-blue-200');
                            document.getElementById('countdown-timer').classList.add('from-red-50', 'to-red-100',
                                'border-red-300');

                            document.getElementById('days').textContent = '00';
                            document.getElementById('hours').textContent = '00';
                            document.getElementById('minutes').textContent = '00';
                            document.getElementById('seconds').textContent = '00';

                            document.querySelectorAll('#countdown-display .text-blue-600').forEach(el => {
                                el.classList.remove('text-blue-600');
                                el.classList.add('text-red-600');
                            });

                            document.getElementById('countdown-message').innerHTML =
                                '<span class="text-red-600 font-bold"><i data-lucide="alert-circle" class="w-4 h-4 inline mr-1"></i>DEADLINE EXCEEDED!</span>';

                            // Re-render lucide icons
                            if (typeof lucide !== 'undefined') {
                                lucide.createIcons();
                            }

                            clearInterval(countdownInterval);
                            return;
                        }

                        // Calculate time units
                        const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                        const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                        const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                        const seconds = Math.floor((distance % (1000 * 60)) / 1000);

                        // Update display
                        document.getElementById('days').textContent = String(days).padStart(2, '0');
                        document.getElementById('hours').textContent = String(hours).padStart(2, '0');
                        document.getElementById('minutes').textContent = String(minutes).padStart(2, '0');
                        document.getElementById('seconds').textContent = String(seconds).padStart(2, '0');

                        // Update message based on time remaining
                        let message = '';
                        let colorClass = 'text-blue-600';

                        if (days === 0 && hours < 1) {
                            message =
                                '<span class="text-red-600 font-semibold animate-pulse">⚠️ URGENT: Less than 1 hour remaining!</span>';
                            document.getElementById('countdown-timer').classList.remove('from-blue-50', 'to-indigo-50',
                                'border-blue-200');
                            document.getElementById('countdown-timer').classList.add('from-red-50', 'to-red-100',
                                'border-red-300');

                            document.querySelectorAll('#countdown-display .text-blue-600').forEach(el => {
                                el.classList.remove('text-blue-600');
                                el.classList.add('text-red-600');
                            });
                        } else if (days === 0 && hours < 6) {
                            message = '<span class="text-orange-600 font-semibold">⏰ Less than 6 hours remaining</span>';
                            document.getElementById('countdown-timer').classList.remove('from-blue-50', 'to-indigo-50',
                                'border-blue-200');
                            document.getElementById('countdown-timer').classList.add('from-orange-50', 'to-yellow-50',
                                'border-orange-200');

                            document.querySelectorAll('#countdown-display .text-blue-600').forEach(el => {
                                el.classList.remove('text-blue-600');
                                el.classList.add('text-orange-600');
                            });
                        } else if (days === 0) {
                            message = '<span class="text-yellow-600 font-semibold">📅 Due today</span>';
                        } else if (days === 1) {
                            message = '<span class="text-blue-600">📅 Due tomorrow</span>';
                        } else {
                            message =
                                `<span class="${colorClass}">Timer started since receipt on {{ $reviewer->received_at->format('M d, Y h:i A') }}</span>`;
                        }

                        document.getElementById('countdown-message').innerHTML = message;
                    }

                    // Update immediately
                    updateCountdown();

                    // Update every second
                    const countdownInterval = setInterval(updateCountdown, 1000);
                })();
            </script>
        @endpush
    @endif
@endsection
