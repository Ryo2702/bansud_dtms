{{-- Receive Confirmation Modal --}}
<x-modal id="receiveModal" title="Confirm Receipt of Transaction" size="md">
    <form id="receiveForm" method="POST">
        @csrf
        <input type="hidden" name="received_status" value="received">

        <div class="space-y-4">
            <div class="flex items-center gap-3 p-4 bg-green-50 rounded-lg border border-green-200">
                <i data-lucide="package-check" class="w-8 h-8 text-green-600"></i>
                <div class="flex-1">
                    <p class="font-semibold text-green-900">Mark as Received</p>
                    <p class="text-sm text-green-700">Transaction: <span id="receiveTransactionCode"
                            class="font-mono font-bold"></span></p>
                </div>
            </div>

            <div class="p-4 bg-blue-50 rounded-lg border border-blue-200">
                <div class="space-y-3">
                    <div class="flex items-start gap-3">
                        <i data-lucide="user-check" class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5"></i>
                        <div class="flex-1">
                            <label for="receive_type" class="text-sm font-semibold text-blue-900 mb-2 block">Received
                                By:</label>
                            <select id="receive_type" name="receive_type"
                                class="w-full px-3 py-2 border border-blue-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white"
                                onchange="toggleStaffSelection(this)">
                                <option value="myself">Myself</option>
                                <option value="staff">Assign to Staff</option>
                            </select>
                        </div>
                    </div>

                    <div id="myself_info" class="flex items-center gap-2 pl-8">
                        <div class="avatar placeholder">
                            <div class="bg-blue-600 text-white rounded-full w-8">
                                <span class="text-xs">{{ substr(auth()->user()->name ?? 'U', 0, 1) }}</span>
                            </div>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-blue-900">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-blue-700">{{ auth()->user()->email }}</p>
                            @if (auth()->user()->isHead())
                                <span class="badge badge-sm bg-blue-600 text-white border-0 mt-0.5">Department
                                    Head</span>
                            @elseif(auth()->user()->type === 'Staff')
                                <span class="badge badge-sm bg-blue-600 text-white border-0 mt-0.5">Staff</span>
                            @endif
                        </div>
                    </div>

                    <div id="staff_selection" class="hidden pl-8">
                        <label for="staff_id" class="text-sm font-medium text-blue-900 mb-2 block">Select Staff
                            Member:</label>
                        <select id="staff_id" name="staff_id"
                            class="w-full px-3 py-2 border border-blue-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white">
                            <option value="">-- Select Staff --</option>

                            @if (auth()->user()->department && auth()->user()->department->staff->count() > 0)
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

                            @if (auth()->user()->department && auth()->user()->department->assignedStaff)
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

            <div class="p-4 bg-yellow-50 rounded-lg border border-yellow-200">
                <div class="flex gap-2">
                    <i data-lucide="alert-triangle" class="w-5 h-5 text-yellow-600 flex-shrink-0 mt-0.5"></i>
                    <div class="text-sm text-yellow-800">
                        <p class="font-semibold mb-1">Important:</p>
                        <ul class="list-disc list-inside space-y-1">
                            <li>The review timer will start immediately after receiving</li>
                            <li>You must complete the review before the deadline</li>
                            <li>This action cannot be undone</li>
                        </ul>
                    </div>
                </div>
            </div>

            <p class="text-sm text-gray-600">
                By clicking "Confirm Receipt", you acknowledge that you have received this transaction and the review
                timer will begin.
            </p>
        </div>

        <x-slot name="actions">
            <button type="button"
                class="px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg transition-colors close-receive-modal">
                Cancel
            </button>
            <button type="submit" form="receiveForm"
                class="px-4 py-2 text-sm font-medium bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                <i data-lucide="check" class="w-4 h-4 mr-1"></i>
                Confirm Receipt
            </button>
        </x-slot>
    </form>
</x-modal>

{{-- Not Received Modal --}}
<x-modal id="notReceivedModal" title="Mark as Not Received" size="md">
    <form id="notReceivedForm" method="POST">
        @csrf
        <input type="hidden" name="received_status" value="not_received">

        <div class="space-y-4">
            <div class="flex items-center gap-3 p-4 bg-red-50 rounded-lg border border-red-200">
                <i data-lucide="package-x" class="w-8 h-8 text-red-600"></i>
                <div class="flex-1">
                    <p class="font-semibold text-red-900">Mark as Not Received</p>
                    <p class="text-sm text-red-700">Transaction: <span id="notReceivedTransactionCode"
                            class="font-mono font-bold"></span></p>
                </div>
            </div>

            <div class="p-4 bg-blue-50 rounded-lg border border-blue-200">
                <div class="flex items-start gap-3">
                    <i data-lucide="user" class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5"></i>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-blue-900 mb-1">Marked By:</p>
                        <div class="flex items-center gap-2">
                            <div class="avatar placeholder">
                                <div class="bg-blue-600 text-white rounded-full w-8">
                                    <span class="text-xs">{{ substr(auth()->user()->name ?? 'U', 0, 1) }}</span>
                                </div>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-blue-900">{{ auth()->user()->name }}</p>
                                <p class="text-xs text-blue-700">{{ auth()->user()->email }}</p>
                                @if (auth()->user()->isHead())
                                    <span class="badge badge-sm bg-blue-600 text-white border-0 mt-0.5">Department
                                        Head</span>
                                @elseif(auth()->user()->type === 'Staff')
                                    <span class="badge badge-sm bg-blue-600 text-white border-0 mt-0.5">Staff</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-4 bg-gray-50 rounded-lg border border-gray-200">
                <p class="text-sm text-gray-700">
                    This transaction will be marked as not received. The review timer will <strong>not start</strong>
                    until the transaction is marked as received.
                </p>
            </div>

            <p class="text-sm text-gray-600">
                Are you sure you want to mark this transaction as not received?
            </p>
        </div>

        <x-slot name="actions">
            <button type="button"
                class="px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg transition-colors close-not-received-modal">
                Cancel
            </button>
            <button type="submit" form="notReceivedForm"
                class="px-4 py-2 text-sm font-medium bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors">
                <i data-lucide="x" class="w-4 h-4 mr-1"></i>
                Mark Not Received
            </button>
        </x-slot>
    </form>
</x-modal>

{{-- Resubmit Modal --}}
<x-modal id="resubmitModal" title="Confirm Resubmission" size="md">
    <form id="resubmitForm" method="POST">
        @csrf

        <div class="space-y-4">
            <div class="flex items-center gap-3 p-4 bg-cyan-50 rounded-lg border border-cyan-200">
                <i data-lucide="refresh-cw" class="w-8 h-8 text-cyan-600"></i>
                <div class="flex-1">
                    <p class="font-semibold text-cyan-900">Confirm Resubmission Receipt</p>
                    <p class="text-sm text-cyan-700">Transaction: <span id="resubmitTransactionCode"
                            class="font-mono font-bold"></span></p>
                    <p class="text-xs text-cyan-600 mt-1"><span id="resubmitIterationNumber"></span></p>
                </div>
            </div>

            <div class="p-4 bg-blue-50 rounded-lg border border-blue-200">
                <div class="flex items-start gap-3">
                    <i data-lucide="user-check" class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5"></i>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-blue-900 mb-1">Received By:</p>
                        <div id="resubmitReceiverInfo" class="flex items-center gap-2">
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-4 bg-yellow-50 rounded-lg border border-yellow-200">
                <div class="flex gap-2">
                    <i data-lucide="alert-triangle" class="w-5 h-5 text-yellow-600 flex-shrink-0 mt-0.5"></i>
                    <div class="text-sm text-yellow-800">
                        <p class="font-semibold mb-1">Important:</p>
                        <ul class="list-disc list-inside space-y-1">
                            <li>This transaction has been corrected and is ready for re-review</li>
                            <li>The review timer will start immediately after resubmission</li>
                            <li>You must complete the review before the deadline</li>
                            <li>This action cannot be undone</li>
                        </ul>
                    </div>
                </div>
            </div>

            <p class="text-sm text-gray-600">
                By clicking "Confirm Resubmission", you acknowledge that the corrections have been made and the
                transaction
                is ready for the next review cycle.
            </p>
        </div>

        <x-slot name="actions">
            <button type="button"
                class="px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg transition-colors close-resubmit-modal">
                Cancel
            </button>
            <button type="submit" form="resubmitForm"
                class="px-4 py-2 text-sm font-medium bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                <i data-lucide="refresh-cw" class="w-4 h-4 mr-1"></i>
                Confirm Resubmission
            </button>
        </x-slot>
    </form>
</x-modal>

{{-- Approve Confirmation Modal --}}
<x-modal id="approveConfirmModal" title="Confirm Approval" size="md">
    <div class="space-y-4">
        <div class="flex items-center gap-3 p-4 bg-green-50 rounded-lg border border-green-200">
            <i data-lucide="check-circle" class="w-8 h-8 text-green-600"></i>
            <div class="flex-1">
                <p class="font-semibold text-green-900">Confirm Your Decision</p>
                <p class="text-sm text-green-700">Action: <span id="approveConfirmActionType" class="font-bold"></span></p>
            </div>
        </div>

        <div class="p-4 bg-yellow-50 rounded-lg border border-yellow-200">
            <div class="flex gap-2">
                <i data-lucide="alert-triangle" class="w-5 h-5 text-yellow-600 flex-shrink-0 mt-0.5"></i>
                <div class="text-sm text-yellow-800">
                    <p class="font-semibold mb-1">Important:</p>
                    <ul class="list-disc list-inside space-y-1">
                        <li>This action cannot be undone</li>
                        <li>The transaction will move forward in the workflow</li>
                    </ul>
                </div>
            </div>
        </div>

        <p class="text-sm text-gray-600">
            Are you sure you want to proceed with this action?
        </p>
    </div>

    <x-slot name="actions">
        <button type="button"
            class="px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg transition-colors"
            onclick="window['approveConfirmModal'].close()">
            Cancel
        </button>
        <button type="button" id="approveConfirmBtn"
            class="px-4 py-2 text-sm font-medium bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors flex items-center gap-1">
            <i data-lucide="check" class="w-4 h-4"></i>
            Confirm
        </button>
    </x-slot>
</x-modal>

{{-- Return Confirmation Modal --}}
<x-modal id="returnConfirmModal" title="Confirm Return" size="md">
    <div class="space-y-4">
        <div class="flex items-center gap-3 p-4 bg-yellow-50 rounded-lg border border-yellow-200">
            <i data-lucide="corner-up-left" class="w-8 h-8 text-yellow-600"></i>
            <div class="flex-1">
                <p class="font-semibold text-yellow-900">Return Transaction</p>
                <p class="text-sm text-yellow-700">To: <span id="returnConfirmTarget" class="font-bold"></span></p>
            </div>
        </div>

        <div class="p-4 bg-yellow-50 rounded-lg border border-yellow-200">
            <div class="flex gap-2">
                <i data-lucide="alert-triangle" class="w-5 h-5 text-yellow-600 flex-shrink-0 mt-0.5"></i>
                <div class="text-sm text-yellow-800">
                    <p class="font-semibold mb-1">Important:</p>
                    <ul class="list-disc list-inside space-y-1">
                        <li>The selected reviewer will be notified</li>
                        <li>They must receive and process this transaction again</li>
                        <li>This action cannot be undone</li>
                    </ul>
                </div>
            </div>
        </div>

        <p class="text-sm text-gray-600">
            Are you sure you want to return this transaction?
        </p>
    </div>

    <x-slot name="actions">
        <button type="button"
            class="px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg transition-colors"
            onclick="window['returnConfirmModal'].close()">
            Cancel
        </button>
        <button type="button" id="returnConfirmBtn"
            class="px-4 py-2 text-sm font-medium bg-yellow-600 hover:bg-yellow-700 text-white rounded-lg transition-colors flex items-center gap-1">
            <i data-lucide="corner-up-left" class="w-4 h-4"></i>
            Confirm Return
        </button>
    </x-slot>
</x-modal>

{{-- Reminder Modal for sending reminders --}}
<x-transactions.reminder-modal />
