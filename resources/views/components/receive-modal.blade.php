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
        'green' => 'bg-green-50 border-green-200',
        'red' => 'bg-red-50 border-red-200',
        'cyan' => 'bg-cyan-50 border-cyan-200',
        default => 'bg-gray-50 border-gray-200',
    };
    
    $textColor = match($iconColor) {
        'green' => 'text-green-900',
        'red' => 'text-red-900',
        'cyan' => 'text-cyan-900',
        default => 'text-gray-900',
    };

    $iconTextColor = match($iconColor) {
        'green' => 'text-green-600',
        'red' => 'text-red-600',
        'cyan' => 'text-cyan-600',
        default => 'text-gray-600',
    };

    $subTextColor = match($iconColor) {
        'green' => 'text-green-700',
        'red' => 'text-red-700',
        'cyan' => 'text-cyan-700',
        default => 'text-gray-700',
    };

    $btnClass = match($type) {
        'not_received' => 'bg-red-600 hover:bg-red-700',
        'resubmit' => 'bg-blue-600 hover:bg-blue-700',
        default => 'bg-green-600 hover:bg-green-700',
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
                        <p class="text-xs text-cyan-600 mt-1"><span id="{{ $id }}IterationNumber"></span></p>
                    @endif
                </div>
            </div>

            @if($hasReceiverSelection)
                <div class="p-4 bg-blue-50 rounded-lg border border-blue-200">
                    <div class="space-y-3">
                        <div class="flex items-start gap-3">
                            <i data-lucide="user-check" class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5"></i>
                            <div class="flex-1">
                                <label for="{{ $id }}_receive_type" class="text-sm font-semibold text-blue-900 mb-2 block">Received By:</label>
                                <select id="{{ $id }}_receive_type" name="receive_type"
                                    class="w-full px-3 py-2 border border-blue-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white"
                                    onchange="toggleStaffSelection(this, '{{ $id }}')">
                                    <option value="myself">Myself</option>
                                    <option value="staff">Assign to Staff</option>
                                </select>
                            </div>
                        </div>

                        <div id="{{ $id }}_myself_info" class="flex items-center gap-2 pl-8">
                            <div class="avatar placeholder">
                                <div class="bg-blue-600 text-white rounded-full w-8 h-8 flex items-center justify-center">
                                    <span class="text-xs">{{ substr(auth()->user()->name ?? 'U', 0, 1) }}</span>
                                </div>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-blue-900">{{ auth()->user()->name }}</p>
                                <p class="text-xs text-blue-700">{{ auth()->user()->email }}</p>
                                @if (auth()->check())
                                    @if(method_exists(auth()->user(), 'isHead') && auth()->user()->isHead())
                                        <span class="badge badge-sm bg-blue-600 text-white border-0 mt-0.5 px-2 py-0.5 rounded text-xs">Department Head</span>
                                    @elseif(auth()->user()->type === 'Staff')
                                        <span class="badge badge-sm bg-blue-600 text-white border-0 mt-0.5 px-2 py-0.5 rounded text-xs">Staff</span>
                                    @endif
                                @endif
                            </div>
                        </div>

                        <div id="{{ $id }}_staff_selection" class="hidden pl-8">
                            <label for="{{ $id }}_staff_id" class="text-sm font-medium text-blue-900 mb-2 block">Select Staff Member:</label>
                            <select id="{{ $id }}_staff_id" name="staff_id"
                                class="w-full px-3 py-2 border border-blue-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white">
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
                <div class="p-4 bg-blue-50 rounded-lg border border-blue-200">
                    <div class="flex items-start gap-3">
                        <i data-lucide="user" class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5"></i>
                        <div class="flex-1">
                            <p class="text-sm font-semibold text-blue-900 mb-1">Marked By:</p>
                            <div class="flex items-center gap-2">
                                <div class="avatar placeholder">
                                    <div class="bg-blue-600 text-white rounded-full w-8 h-8 flex items-center justify-center">
                                        <span class="text-xs">{{ substr(auth()->user()->name ?? 'U', 0, 1) }}</span>
                                    </div>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-blue-900">{{ auth()->user()->name }}</p>
                                    <p class="text-xs text-blue-700">{{ auth()->user()->email }}</p>
                                    @if (auth()->check())
                                        @if(method_exists(auth()->user(), 'isHead') && auth()->user()->isHead())
                                            <span class="badge badge-sm bg-blue-600 text-white border-0 mt-0.5 px-2 py-0.5 rounded text-xs">Department Head</span>
                                        @elseif(auth()->user()->type === 'Staff')
                                            <span class="badge badge-sm bg-blue-600 text-white border-0 mt-0.5 px-2 py-0.5 rounded text-xs">Staff</span>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @elseif($hasNextReviewerInfo)
                <div class="p-4 bg-blue-50 rounded-lg border border-blue-200">
                    <div class="flex items-start gap-3">
                         <i data-lucide="{{ $type === 'not_received' ? 'alert-triangle' : 'info' }}" class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5"></i>
                        <div class="flex-1">
                            @if($type === 'not_received')
                                <p class="text-sm font-semibold text-blue-900 mb-2">Warning</p>
                                <p class="text-sm text-blue-700">
                                    By marking this as "Not Received", the next reviewer will not have access to this transaction until you approve it.
                                </p>
                            @else
                                <p class="text-sm font-semibold text-blue-900 mb-2">Next Reviewer Confirmation</p>
                                <p class="text-sm text-blue-700">
                                    You are confirming that the next reviewer has received this transaction. This will allow you to approve and forward the transaction.
                                </p>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @if($warning)
                <div class="p-4 bg-yellow-50 rounded-lg border border-yellow-200">
                    <div class="flex gap-2">
                        <i data-lucide="alert-triangle" class="w-5 h-5 text-yellow-600 flex-shrink-0 mt-0.5"></i>
                        <div class="text-sm text-yellow-800">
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
                class="px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 bg-white border border-gray-300 rounded-lg transition-colors close-{{ str_replace(['Modal', 'modal'], '', strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $id))) }}-modal"
                onclick="window['{{ $id }}'].close()">
                Cancel
            </button>
            <button type="submit" form="{{ $id }}Form"
                class="px-4 py-2 text-sm font-medium text-white rounded-lg transition-colors inline-flex items-center gap-2 {{ $btnClass }}">
                <i data-lucide="{{ $btnIcon }}" class="w-4 h-4"></i>
                {{ $btnText }}
            </button>
        </x-slot>
    </form>
</x-modal>
