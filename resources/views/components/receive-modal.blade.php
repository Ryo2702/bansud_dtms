@props([
    'id',
    'title',
    'action' => '',
    'type' => 'received', // received, not_received, resubmit
    'icon' => 'package-check',
    'iconColor' => 'green',
    'warning' => 'This action cannot be undone.',
    'hasReceiverSelection' => false,
    'hasNextReviewerInfo' => false,
])

@php
    $bgColor = match($iconColor) {
        'green' => 'bg-dtms-success/10 border-dtms-success/30',
        'red' => 'bg-dtms-error/10 border-dtms-error/30',
        'cyan' => 'bg-dtms-info/10 border-dtms-info/30',
        default => 'bg-gray-50 border-gray-200',
    };
    
    $textColor = match($iconColor) {
        'green' => 'text-dtms-secondary',
        'red' => 'text-dtms-secondary',
        'cyan' => 'text-dtms-secondary',
        default => 'text-gray-900',
    };

    $iconTextColor = match($iconColor) {
        'green' => 'text-dtms-success',
        'red' => 'text-dtms-error',
        'cyan' => 'text-dtms-info',
        default => 'text-gray-600',
    };

    $subTextColor = match($iconColor) {
        'green' => 'text-dtms-secondary',
        'red' => 'text-dtms-secondary',
        'cyan' => 'text-dtms-secondary',
        default => 'text-gray-700',
    };

    $btnClass = match($type) {
        'not_received' => 'btn-error',
        'resubmit' => 'btn-primary',
        default => 'btn-success',
    };

    $btnIcon = match($type) {
        'not_received' => 'x',
        'resubmit' => 'refresh-cw',
        default => 'check',
    };
    
    $btnText = match($type) {
        'not_received' => 'Mark Not Received',
        'resubmit' => 'Confirm Resubmission',
        default => 'Confirm Receipt',
    };
@endphp

<x-modal :id="$id" :title="$title" size="md">
    <form id="{{ $id }}Form" method="POST" action="{{ $action }}">
        @csrf
        <input type="hidden" name="received_status" value="{{ $type === 'not_received' ? 'not_received' : 'received' }}">

        <div class="space-y-4">
            <div class="flex items-center gap-3 p-4 rounded-lg border {{ $bgColor }}">
                <i data-lucide="{{ $icon }}" class="w-8 h-8 {{ $iconTextColor }}"></i>
                <div class="flex-1">
                    <p class="font-semibold {{ $textColor }}">{{ $title }}</p>
                    <p class="text-sm {{ $subTextColor }}">Transaction: <span id="{{ $id }}TransactionCode" class="font-mono font-bold">-</span></p>
                    @if($type === 'resubmit')
                        <p class="text-xs text-dtms-info mt-1"><span id="{{ $id }}IterationNumber"></span></p>
                    @endif
                </div>
            </div>

            @if($hasReceiverSelection)
                <div class="p-4 bg-dtms-primary/10 rounded-lg border border-dtms-primary/20">
                    <div class="space-y-3">
                        <div class="flex items-start gap-3">
                            <i data-lucide="user-check" class="w-5 h-5 text-dtms-primary flex-shrink-0 mt-0.5"></i>
                            <div class="flex-1">
                                <label for="{{ $id }}_receive_type" class="text-sm font-semibold text-dtms-primary mb-2 block">Received By:</label>
                                <select id="{{ $id }}_receive_type" name="receive_type"
                                    class="input bg-white"
                                    onchange="toggleStaffSelection(this, '{{ $id }}')">
                                    <option value="myself">Head</option>
                                    <option value="staff">Assign to Staff</option>
                                </select>
                            </div>
                        </div>

                        <div id="{{ $id }}_myself_info" class="flex items-center gap-2 pl-8">
                            <div class="avatar placeholder">
                                <div class="bg-dtms-primary text-white rounded-full w-8 h-8 flex items-center justify-center">
                                    <span class="text-xs">{{ substr(auth()->user()->name ?? 'U', 0, 1) }}</span>
                                </div>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-dtms-primary">{{ auth()->user()->name }}</p>
                                <p class="text-xs text-dtms-primary">{{ auth()->user()->email }}</p>
                                @if (auth()->check())
                                    @if(method_exists(auth()->user(), 'isHead') && auth()->user()->isHead())
                                        <span class="badge badge-sm badge-primary mt-0.5">Department Head</span>
                                    @elseif(auth()->user()->type === 'Staff')
                                        <span class="badge badge-sm badge-primary mt-0.5">Staff</span>
                                    @endif
                                @endif
                            </div>
                        </div>

                        <div id="{{ $id }}_staff_selection" class="hidden pl-8">
                            <label for="{{ $id }}_staff_id" class="text-sm font-medium text-dtms-primary mb-2 block">Select Staff Member:</label>
                            <select id="{{ $id }}_staff_id" name="staff_id"
                                class="input bg-white">
                                <option value="">-- Select Staff --</option>
                                @if (auth()->check() && auth()->user()->department && auth()->user()->department->staff->count() > 0)
                                    <optgroup label="Staff User Accounts">
                                        @foreach (auth()->user()->department->staff as $staff)
                                            @if ($staff->id !== auth()->id() && $staff->status)
                                                <option value="user_{{ $staff->id }}">
                                                    {{ $staff->name }} ({{ $staff->email }})
                                                </option>
                                            @endif
                                        @endforeach
                                    </optgroup>
                                @endif

                                @if (auth()->check() && auth()->user()->department && auth()->user()->department->assignedStaff)
                                    @php
                                        $activeAssignedStaff = auth()->user()->department->assignedStaff->where('is_active', true);
                                    @endphp
                                    @if ($activeAssignedStaff->count() > 0)
                                        <optgroup label="Assigned Staff">
                                            @foreach ($activeAssignedStaff as $assignedStaff)
                                                <option value="assigned_{{ $assignedStaff->id }}">
                                                    {{ $assignedStaff->full_name }} -
                                                    {{ $assignedStaff->position ?? $assignedStaff->role }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                @endif
                            </select>
                        </div>
                    </div>
                </div>
            @elseif($type === 'not_received' && !$hasNextReviewerInfo)
                <div class="p-4 bg-dtms-primary/10 rounded-lg border border-dtms-primary/20">
                    <div class="flex items-start gap-3">
                        <i data-lucide="user" class="w-5 h-5 text-dtms-primary flex-shrink-0 mt-0.5"></i>
                        <div class="flex-1">
                            <p class="text-sm font-semibold text-dtms-primary mb-1">Marked By:</p>
                            <div class="flex items-center gap-2">
                                <div class="avatar placeholder">
                                    <div class="bg-dtms-primary text-white rounded-full w-8 h-8 flex items-center justify-center">
                                        <span class="text-xs">{{ substr(auth()->user()->name ?? 'U', 0, 1) }}</span>
                                    </div>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-dtms-primary">{{ auth()->user()->name }}</p>
                                    <p class="text-xs text-dtms-primary">{{ auth()->user()->email }}</p>
                                    @if (auth()->check())
                                        @if(method_exists(auth()->user(), 'isHead') && auth()->user()->isHead())
                                            <span class="badge badge-sm badge-primary mt-0.5">Department Head</span>
                                        @elseif(auth()->user()->type === 'Staff')
                                            <span class="badge badge-sm badge-primary mt-0.5">Staff</span>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @elseif($hasNextReviewerInfo)
                <div class="p-4 bg-dtms-primary/10 rounded-lg border border-dtms-primary/20">
                    <div class="flex items-start gap-3">
                         <i data-lucide="{{ $type === 'not_received' ? 'alert-triangle' : 'info' }}" class="w-5 h-5 text-dtms-primary flex-shrink-0 mt-0.5"></i>
                        <div class="flex-1">
                            @if($type === 'not_received')
                                <p class="text-sm font-semibold text-dtms-primary mb-2">Warning</p>
                                <p class="text-sm text-dtms-primary">
                                    By marking this as "Not Received", the next reviewer will not have access to this transaction until you approve it.
                                </p>
                            @else
                                <p class="text-sm font-semibold text-dtms-primary mb-2">Next Reviewer Confirmation</p>
                                <p class="text-sm text-dtms-primary">
                                    You are confirming that the next reviewer has received this transaction. This will allow you to approve and forward the transaction.
                                </p>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @if($warning)
                <div class="p-4 bg-dtms-warning/15 rounded-lg border border-dtms-warning/30">
                    <div class="flex gap-2">
                        <i data-lucide="alert-triangle" class="w-5 h-5 text-dtms-warning flex-shrink-0 mt-0.5"></i>
                        <div class="text-sm text-dtms-secondary">
                            <p class="font-semibold mb-1">Important:</p>
                            <div class="space-y-1">
                                {!! $warning !!}
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <p class="text-sm text-gray-600">
                {{ $slot }}
            </p>
        </div>

        <x-slot name="actions">
            <button type="button"
                class="btn btn-ghost btn-sm close-{{ str_replace(['Modal', 'modal'], '', strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $id))) }}-modal"
                onclick="window['{{ $id }}'].close()">
                Cancel
            </button>
            <button type="submit" form="{{ $id }}Form"
                class="btn {{ $btnClass }}">
                <i data-lucide="{{ $btnIcon }}" class="w-4 h-4"></i>
                {{ $btnText }}
            </button>
        </x-slot>
    </form>
</x-modal>
