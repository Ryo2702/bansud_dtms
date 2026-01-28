@extends('layouts.app')

@section('title', 'Create Transaction')

@section('content')
    <x-container>
        <div class="mb-6">
            <div class="flex items-center gap-2 text-sm text-gray-500 mb-2">
                <a href="{{ route('transactions.list') }}" class="hover:text-primary">My Transactions</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Create</span>
            </div>
            <h1 class="text-3xl font-bold">Create Transaction</h1>
            <p class="text-gray-600 mt-1" id="workflowDescription">Select a transaction type to begin</p>
        </div>

        <form action="{{ route('transactions.store') }}" method="POST" enctype="multipart/form-data"
            id="createTransactionForm">
            @csrf
            <input type="hidden" name="workflow_id" id="selectedWorkflowId" value="">

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- Main Form --}}
                <div class="lg:col-span-2 space-y-6">
                    {{-- Transaction Type Selection --}}
                    <x-card title="Transaction Type">
                        {{-- Debug Output --}}
                        @if(config('app.debug'))
                            <div class="mb-4 p-4 bg-yellow-50 border border-yellow-200 rounded text-xs">
                                <strong>Debug Info:</strong><br>
                                Workflows Count: {{ $workflows->count() }}<br>
                                WorkflowsData Count: {{ count($workflowsData) }}<br>
                                @if($workflows->count() > 0)
                                    <strong>First Workflow:</strong><br>
                                    ID: {{ $workflows->first()->id }}<br>
                                    Name: {{ $workflows->first()->transactionType?->name ?? 'N/A' }}<br>
                                    Has in WorkflowsData: {{ isset($workflowsData[$workflows->first()->id]) ? 'Yes' : 'No' }}
                                @endif
                            </div>
                        @endif

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Select Transaction Type <span class="text-red-500">*</span>
                            </label>
                            <select name="transaction_type" id="transactionTypeSelect"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                required onchange="handleTransactionTypeChange()">
                                <option value="">-- Select Transaction Type --</option>
                                @foreach($workflows as $workflow)
                                    <option value="{{ $workflow->id }}"
                                        data-workflow='@json($workflowsData[$workflow->id] ?? null)'>
                                        {{ $workflow->id }} - {{ $workflow->transactionType?->name ?? $workflow->display_transaction_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('workflow_id')
                                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </x-card>

                    {{-- Transaction Details --}}
                    <x-card title="Transaction Details" id="transactionDetailsCard" style="display: none;">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            {{-- Requested By (Who needs this transaction) --}}
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Requested By <span class="text-red-500">*</span>
                                    <span class="text-xs text-gray-500">(Who needs this)</span>
                                </label>
                                <select name="requested_by" id="requestedBySelect" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    <option value="user_{{ auth()->id() }}" selected>
                                        Myself ({{ auth()->user()->name }})
                                    </option>
                                    @foreach($assignStaff as $staff)
                                        <option value="staff_{{ $staff->id }}"
                                            data-staff-id="{{ $staff->id }}"
                                            data-department-id="{{ $staff->department_id }}"
                                            {{ old('requested_by') == 'staff_' . $staff->id ? 'selected' : '' }}>
                                            {{ $staff->full_name }} - {{ $staff->position ?? $staff->role }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('requested_by')
                                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                                @enderror
                                <p class="text-xs text-gray-500 mt-1">
                                    Select who actually needs this transaction. You can create it on behalf of others.
                                </p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Level of Urgency <span class="text-red-500">*</span>
                                </label>
                                <select name="level_of_urgency"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                    required>
                                    <option value="normal" {{ old('level_of_urgency') == 'normal' ? 'selected' : '' }}>
                                        Normal</option>
                                    <option value="urgent" {{ old('level_of_urgency') == 'urgent' ? 'selected' : '' }}>
                                        Urgent</option>
                                    <option value="highly_urgent"
                                        {{ old('level_of_urgency') == 'highly_urgent' ? 'selected' : '' }}>Highly Urgent
                                    </option>
                                </select>
                                @error('level_of_urgency')
                                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Assign Staff <span class="text-xs text-gray-500">(Who will handle this)</span>
                                </label>
                                <div class="flex gap-2">
                                    <select name="assign_staff_id" id="assignStaffSelect"
                                        class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        <option value="">-- Select Staff --</option>
                                        @foreach ($assignStaff as $staff)
                                            <option value="{{ $staff->id }}"
                                                {{ old('assign_staff_id') == $staff->id ? 'selected' : '' }}>
                                                {{ $staff->full_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="button" onclick="openCreateStaffModal()"
                                        class="px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 flex items-center gap-1 whitespace-nowrap"
                                        title="Add New Staff">
                                        <i data-lucide="user-plus" class="w-4 h-4"></i>
                                        <span class="hidden sm:inline">Add Staff</span>
                                    </button>
                                </div>
                                @error('assign_staff_id')
                                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i data-lucide="file-text" class="w-4 h-4 inline"></i>
                                Attach Document:
                            </label>
                            <div class="border border-gray-300 rounded-lg overflow-hidden">
                                <div class="p-3 max-h-64 overflow-y-auto" id="documentTagsContainer">
                                    <div class="space-y-2">
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Purchase Request (PR)" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Purchase Request (PR)</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Project Procurement Management Plan (PPMP)" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Project Procurement Management Plan (PPMP)</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Annual Procurement Plan (APP)" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Annual Procurement Plan (APP)</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="APP Supplement" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">APP Supplement</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Certificate of Availability of Funds (CAF)" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Certificate of Availability of Funds (CAF)</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Request for Quotation (RFQ)" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Request for Quotation (RFQ)</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Abstract of Quotation" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Abstract of Quotation</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Abstract of Bids" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Abstract of Bids</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Notice of Award" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Notice of Award</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Purchase Order (PO)" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Purchase Order (PO)</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Contract Agreement" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Contract Agreement</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Approved Contract" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Approved Contract</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Program of Work (POW)" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Program of Work (POW)</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Detailed Engineering Design" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Detailed Engineering Design</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Approved Budget for the Contract (ABC)" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Approved Budget for the Contract (ABC)</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Notice to Proceed" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Notice to Proceed</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Inspection and Acceptance Report (IAR)" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Inspection and Acceptance Report (IAR)</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Delivery Receipt" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Delivery Receipt</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Sales Invoice" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Sales Invoice</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Official Receipt" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Official Receipt</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Disbursement Voucher (DV)" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Disbursement Voucher (DV)</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Obligation Request and Status (ORS)" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Obligation Request and Status (ORS)</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Payroll Register" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Payroll Register</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Daily Time Record (DTR)" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Daily Time Record (DTR)</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Job Order Request" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Job Order Request</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Contract of Service" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Contract of Service</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Personal Data Sheet (PDS)" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Personal Data Sheet (PDS)</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Travel Order" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Travel Order</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Itinerary of Travel" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Itinerary of Travel</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Liquidation Report" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Liquidation Report</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Summary of Expenses" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Summary of Expenses</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Billing Statement" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Billing Statement</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Property Acknowledgement Receipt (PAR)" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Property Acknowledgement Receipt (PAR)</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Stock Card" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Stock Card</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Progress Billing" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Progress Billing</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Inspection Report" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Inspection Report</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Certificate of Completion" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Certificate of Completion</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Leave Application Form" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Leave Application Form</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Medical Certificate" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Medical Certificate</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Leave Ledger" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Leave Ledger</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Memorandum" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Memorandum</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Office Order" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Office Order</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Routing Slip" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Routing Slip</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                            <input type="checkbox" name="attached_documents[]" value="Sanggunian Resolution" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="updateSelectedDocuments()">
                                            <span class="text-sm">Sanggunian Resolution</span>
                                        </label>
                                    </div>
                                </div>
                                <div class="border-t border-gray-200 p-3">
                                    <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded">
                                        <input type="checkbox" id="otherDocumentCheckbox" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" onchange="toggleOtherDocumentInput()">
                                        <span class="text-sm font-medium">Other (please specify)</span>
                                    </label>
                                    <div id="otherDocumentInputContainer" class="hidden mt-2">
                                        <input type="text" name="other_document" id="otherDocumentInput" placeholder="Enter document name" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" onchange="updateSelectedDocuments()">
                                    </div>
                                </div>
                            </div>
                            @error('attached_documents')
                                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </x-card>

                    {{-- Workflow Steps Preview --}}
                    <x-card>
                        <div class="mb-4">
                            <h3 class="text-lg font-semibold">Workflow Route</h3>
                            <p class="text-sm text-gray-500" id="stepCount">0 steps</p>
                        </div>

                        {{-- Preview Mode --}}
                        <div id="workflowPreview" class="space-y-3 max-h-96 overflow-y-auto pr-2">
                            <p class="text-gray-500 text-center py-8">Select a transaction type to view workflow steps</p>
                        </div>
                    </x-card>
                </div>

                {{-- Sidebar --}}
                <div class="space-y-6">
                    {{-- Workflow Progress Preview --}}
                    <x-card title="Workflow Progress" id="workflowProgressCard" style="display: none;">
                        <div id="workflowProgressContent">
                            <div class="space-y-4">
                                <!-- Workflow steps will be dynamically populated here -->
                                <div id="workflowStepsTimeline" class="space-y-3">
                                    <p class="text-sm text-gray-500 text-center py-4">
                                        Select a transaction type to view workflow progress
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Workflow Summary -->
                        <div id="workflowSummary" class="mt-4 pt-4 border-t border-gray-200" style="display: none;">
                            <dl class="space-y-2">
                                <div class="flex justify-between text-sm">
                                    <dt class="text-gray-500">Total Steps:</dt>
                                    <dd class="font-medium" id="totalStepsCount">0</dd>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <dt class="text-gray-500">Departments:</dt>
                                    <dd class="font-medium" id="totalDepartments">0</dd>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <dt class="text-gray-500">Estimated Time:</dt>
                                    <dd class="font-medium" id="totalEstimatedTime">-</dd>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <dt class="text-gray-500">Document Tags:</dt>
                                    <dd class="font-medium" id="totalDocumentTags">0</dd>
                                </div>
                            </dl>
                        </div>
                    </x-card>

                    {{-- Workflow Info --}}
                    <x-card title="Workflow Information" id="workflowInfoCard" style="display: none;">
                        <dl class="space-y-3">
                            <div>
                                <dt class="text-sm text-gray-500">Workflow</dt>
                                <dd class="font-medium" id="workflowName">-</dd>
                            </div>
                            <div id="workflowDescriptionContainer" style="display: none;">
                                <dt class="text-sm text-gray-500">Description</dt>
                                <dd class="text-sm" id="workflowDescriptionText"></dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500">Total Steps</dt>
                                <dd class="font-medium" id="sidebarStepCount">0</dd>
                            </div>
                            <div>
                                <dt class="text-sm text-gray-500">Estimated Time</dt>
                                <dd class="font-medium" id="estimatedTime">-</dd>
                            </div>
                            <div id="defaultDocumentTagsContainer" style="display: none;">
                                <dt class="text-sm text-gray-500 mb-2">Default Document Attachment</dt>
                                <dd class="flex flex-wrap gap-1" id="defaultDocumentTagsList">
                                </dd>
                            </div>
                            <div id="selectedDocumentTagsContainer">
                                <dt class="text-sm text-gray-500 mb-2">
                                    <i data-lucide="file-text" class="w-4 h-4 inline"></i>
                                    Selected Documents
                                </dt>
                                <dd id="selectedDocumentTagsList" class="flex flex-wrap gap-1">
                                    <span class="text-gray-400 text-xs">None selected</span>
                                </dd>
                            </div>
                            <div id="departmentHeadsContainer">
                                <dt class="text-sm text-gray-500 mb-2">Department Heads</dt>
                                <dd id="departmentHeadsList" class="text-sm space-y-1">
                                    <span class="text-gray-400">Select a transaction type</span>
                                </dd>
                            </div>
                        </dl>
                    </x-card>

                    {{-- Actions --}}
                    <x-card>
                        <div class="space-y-3">
                            <button type="submit"
                                class="w-full px-4 py-2 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 flex items-center justify-center gap-2">
                                <i data-lucide="send" class="w-4 h-4"></i>
                                Submit Transaction
                            </button>
                            <a href="{{ route('transactions.my') }}"
                                class="block w-full px-4 py-2 text-gray-700 font-medium rounded-lg hover:bg-gray-100 text-center">
                                Cancel
                            </a>
                        </div>
                    </x-card>
                </div>
            </div>
        </form>
    </x-container>

    {{-- Modal for Creating Custom Document Tag --}}
    <x-modal id="createTagModal" title="Create Custom Document Tag" size="md">
        <form id="createTagForm">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Tag Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="tagName" name="tag_name"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        placeholder="Enter tag name" required>
                    <p id="tagNameError" class="text-red-500 text-sm mt-1 hidden"></p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Description (Optional)
                    </label>
                    <textarea id="tagDescription" name="tag_description" rows="3"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        placeholder="Enter tag description"></textarea>
                </div>
            </div>
        </form>
        <x-slot name="actions">
            <button type="button" onclick="createTagModal.close()"
                class="px-4 py-2 text-gray-700 font-medium rounded-lg hover:bg-gray-100">
                Cancel
            </button>
            <button type="button" onclick="saveCustomTag()" id="saveTagBtn"
                class="px-4 py-2 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700">
                <span id="saveTagBtnText">Create Tag</span>
            </button>
        </x-slot>
    </x-modal>

    {{-- Modal for Creating Staff --}}
    <x-modal id="createStaffModal" title="Add New Staff" size="md">
        <form id="createStaffForm">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Full Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="staffFullName" name="full_name"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        placeholder="e.g., Juan Dela Cruz" required>
                    <p id="staffNameError" class="text-red-500 text-sm mt-1 hidden"></p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Position
                    </label>
                    <input type="text" id="staffPosition" name="position"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        placeholder="Enter position">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Role <span class="text-red-500">*</span>
                    </label>
                    <select id="staffRole" name="role"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        required>
                        <option value="">Select a Role</option>
                        <option value="Mayor">Mayor</option>
                        <option value="Vice Mayor">Vice Mayor</option>
                        <option value="City Councilor">City Councilor</option>
                        <option value="Punong Barangay">Punong Barangay</option>
                        <option value="Barangay Councilor">Barangay Councilor</option>
                        <option value="City Administrator">City Administrator</option>
                        <option value="Department Head">Department Head</option>
                        <option value="Staff">Staff</option>
                    </select>
                    <p id="staffRoleError" class="text-red-500 text-sm mt-1 hidden"></p>
                </div>
            </div>
        </form>
        <x-slot name="actions">
            <button type="button" onclick="createStaffModal.close()"
                class="px-4 py-2 text-gray-700 font-medium rounded-lg hover:bg-gray-100">
                Cancel
            </button>
            <button type="button" onclick="saveNewStaff()" id="saveStaffBtn"
                class="px-4 py-2 bg-green-600 text-white font-medium rounded-lg hover:bg-green-700">
                <span id="saveStaffBtnText">Create Staff</span>
            </button>
        </x-slot>
    </x-modal>

    @push('scripts')
        <script>
            // Workflows data from server
            const workflowsData = @json($workflowsData);
            const departments = @json($departments);
            const documentTags = @json($documentTags);

            let currentWorkflowData = null;
            let workflowId = null;

            console.log('=== Workflows Data ===', workflowsData);
            console.log('=== Departments ===', departments);

            // Handle transaction type selection change
            window.handleTransactionTypeChange = function() {
                const select = document.getElementById('transactionTypeSelect');
                const selectedOption = select.options[select.selectedIndex];

                if (!selectedOption.value) {
                    // No workflow selected
                    hideAllForms();
                    document.getElementById('workflowDescription').textContent = 'Select a transaction type to begin';
                    return;
                }

                // Get workflow data from the option's data attribute
                currentWorkflowData = JSON.parse(selectedOption.getAttribute('data-workflow'));
                console.log('Selected Workflow:', currentWorkflowData);

                // Update global variables
                workflowId = currentWorkflowData.id;

                // Update hidden input
                document.getElementById('selectedWorkflowId').value = workflowId;

                // Update page description
                document.getElementById('workflowDescription').textContent = currentWorkflowData.transaction_name;

                // Show forms
                showAllForms();

                // Update workflow progress visualization
                updateWorkflowProgress(currentWorkflowData);

                // Update workflow information sidebar
                updateWorkflowInformation(currentWorkflowData);

                // Update workflow route preview
                updatePreview();
            };

            function hideAllForms() {
                document.getElementById('transactionDetailsCard').style.display = 'none';
                document.getElementById('workflowProgressCard').style.display = 'none';
                document.getElementById('workflowInfoCard').style.display = 'none';
            }

            function showAllForms() {
                document.getElementById('transactionDetailsCard').style.display = 'block';
                document.getElementById('workflowProgressCard').style.display = 'block';
                document.getElementById('workflowInfoCard').style.display = 'block';
            }

            function updateWorkflowProgress(workflow) {
                const timelineContainer = document.getElementById('workflowStepsTimeline');
                const summaryContainer = document.getElementById('workflowSummary');

                if (!workflow.steps || workflow.steps.length === 0) {
                    timelineContainer.innerHTML = '<p class="text-sm text-gray-500 text-center py-4">No workflow steps available</p>';
                    summaryContainer.style.display = 'none';
                    return;
                }

                // Build timeline HTML
                let timelineHTML = '';
                let totalHours = 0;
                const departmentsSet = new Set();
                const documentTagsSet = new Set();

                workflow.steps.forEach((step, index) => {
                    const isLast = index === workflow.steps.length - 1;

                    // Calculate time in hours
                    const timeValue = parseInt(step.process_time_value) || 0;
                    const timeUnit = step.process_time_unit || 'days';
                    let stepHours = 0;

                    switch(timeUnit) {
                        case 'hours': stepHours = timeValue; break;
                        case 'days': stepHours = timeValue * 24; break;
                        case 'weeks': stepHours = timeValue * 24 * 7; break;
                    }
                    totalHours += stepHours;

                    // Track unique departments
                    if (step.department_name) {
                        departmentsSet.add(step.department_name);
                    }

                    // Track document tags
                    if (step.document_tags && Array.isArray(step.document_tags)) {
                        step.document_tags.forEach(tag => {
                            const tagObj = documentTags.find(t => t.id === tag);
                            if (tagObj) documentTagsSet.add(tagObj.name);
                        });
                    }

                    const departmentName = step.department_name || 'Unknown Department';
                    const departmentHead = step.department_head || 'No head assigned';
                    const timeDisplay = `${timeValue} ${timeUnit}`;

                    // Build document tags HTML
                    let tagsHTML = '';
                    if (step.document_tags && step.document_tags.length > 0) {
                        tagsHTML = '<div class="mt-2"><div class="text-xs text-gray-500 mb-1"><i data-lucide="file-text" class="w-3 h-3 inline"></i> Required Documents:</div><div class="flex flex-wrap gap-1">';
                        step.document_tags.forEach(tagId => {
                            const tag = documentTags.find(t => t.id === tagId);
                            if (tag) {
                                tagsHTML += `<span class="inline-block px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">${tag.name}</span>`;
                            }
                        });
                        tagsHTML += '</div></div>';
                    }

                    timelineHTML += `
                        <div class="flex gap-3">
                            <div class="flex flex-col items-center">
                                <div class="w-8 h-8 rounded-full bg-blue-500 text-white flex items-center justify-center text-sm font-medium flex-shrink-0">
                                    ${index + 1}
                                </div>
                                ${!isLast ? '<div class="w-0.5 h-full bg-blue-200 my-1"></div>' : ''}
                            </div>
                            <div class="flex-1 pb-4">
                                <div class="bg-gray-50 rounded-lg p-3 border border-gray-200">
                                    <div class="font-medium text-sm text-gray-900">${departmentName}</div>
                                    <div class="text-xs text-gray-600 mt-1">
                                        <i data-lucide="user" class="w-3 h-3 inline"></i> ${departmentHead}
                                    </div>
                                    <div class="text-xs text-gray-500 mt-1">
                                        <i data-lucide="clock" class="w-3 h-3 inline"></i> ${timeDisplay}
                                    </div>
                                    ${tagsHTML}
                                    ${step.notes ? `<div class="text-xs text-gray-600 mt-2 italic">${step.notes}</div>` : ''}
                                </div>
                            </div>
                        </div>
                    `;
                });

                timelineContainer.innerHTML = timelineHTML;

                // Update summary
                document.getElementById('totalStepsCount').textContent = workflow.steps.length;
                document.getElementById('totalDepartments').textContent = departmentsSet.size;
                document.getElementById('totalEstimatedTime').textContent = formatTime(totalHours);
                document.getElementById('totalDocumentTags').textContent = documentTagsSet.size;
                summaryContainer.style.display = 'block';

                // Re-initialize lucide icons
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            }

            function updateWorkflowInformation(workflow) {
                document.getElementById('workflowName').textContent = workflow.transaction_name;

                // Description
                if (workflow.description) {
                    document.getElementById('workflowDescriptionContainer').style.display = 'block';
                    document.getElementById('workflowDescriptionText').textContent = workflow.description;
                } else {
                    document.getElementById('workflowDescriptionContainer').style.display = 'none';
                }

                // Steps count and estimated time
                const stepCount = workflow.steps ? workflow.steps.length : 0;
                document.getElementById('sidebarStepCount').textContent = stepCount;

                // Calculate estimated time
                let totalHours = 0;
                if (workflow.steps) {
                    workflow.steps.forEach(step => {
                        const value = parseInt(step.process_time_value) || 0;
                        const unit = step.process_time_unit || 'days';
                        switch(unit) {
                            case 'hours': totalHours += value; break;
                            case 'days': totalHours += value * 24; break;
                            case 'weeks': totalHours += value * 24 * 7; break;
                        }
                    });
                }
                document.getElementById('estimatedTime').textContent = formatTime(totalHours);

                // Document tags
                if (workflow.document_tags && workflow.document_tags.length > 0) {
                    document.getElementById('defaultDocumentTagsContainer').style.display = 'block';
                    const tagsList = document.getElementById('defaultDocumentTagsList');
                    tagsList.innerHTML = workflow.document_tags.map(tag =>
                        `<span class="inline-block px-2 py-1 text-xs font-medium rounded-full bg-green-500 text-white">${tag.name}</span>`
                    ).join('');
                } else {
                    document.getElementById('defaultDocumentTagsContainer').style.display = 'none';
                }
            }

            function formatTime(hours) {
                if (hours === 0) return '0 hours';

                const weeks = Math.floor(hours / (24 * 7));
                const days = Math.floor((hours % (24 * 7)) / 24);
                const remainingHours = hours % 24;

                const parts = [];
                if (weeks > 0) parts.push(`${weeks} week${weeks !== 1 ? 's' : ''}`);
                if (days > 0) parts.push(`${days} day${days !== 1 ? 's' : ''}`);
                if (remainingHours > 0) parts.push(`${remainingHours} hour${remainingHours !== 1 ? 's' : ''}`);

                return parts.join(', ') || '0 hours';
            }

            // Update selected documents display
            window.updateSelectedDocuments = function() {
                const selectedTagsList = document.getElementById('selectedDocumentTagsList');
                const checkboxes = document.querySelectorAll('input[name="attached_documents[]"]:checked');
                const otherInput = document.getElementById('otherDocumentInput');

                const selectedDocs = Array.from(checkboxes).map(cb => cb.value).filter(val => val);

                // Add other document if specified
                if (otherInput && otherInput.value.trim()) {
                    selectedDocs.push(otherInput.value.trim());
                }

                if (selectedDocs.length === 0) {
                    selectedTagsList.innerHTML = '<span class="text-gray-400 text-xs">None selected</span>';
                } else {
                    selectedTagsList.innerHTML = selectedDocs.map(name =>
                        `<span class="inline-block px-2 py-1 text-xs font-medium rounded-full bg-blue-500 text-white">${name}</span>`
                    ).join('');
                }
            };

            // Toggle other document input field
            window.toggleOtherDocumentInput = function() {
                const checkbox = document.getElementById('otherDocumentCheckbox');
                const container = document.getElementById('otherDocumentInputContainer');
                const input = document.getElementById('otherDocumentInput');

                if (checkbox.checked) {
                    container.classList.remove('hidden');
                    input.focus();
                } else {
                    container.classList.add('hidden');
                    input.value = '';
                }

                updateSelectedDocuments();
            };

            // Initialize document display
            updateSelectedDocuments();

            // Modal functions for custom tag creation
            function openCreateTagModal() {
                document.getElementById('tagName').value = '';
                document.getElementById('tagDescription').value = '';
                document.getElementById('tagNameError').classList.add('hidden');
                createTagModal.showModal();
            }

            // Modal functions for creating staff
            function openCreateStaffModal() {
                document.getElementById('staffFullName').value = '';
                document.getElementById('staffPosition').value = '';
                document.getElementById('staffRole').value = '';
                document.getElementById('staffNameError').classList.add('hidden');
                document.getElementById('staffRoleError').classList.add('hidden');
                createStaffModal.showModal();
            }

            async function saveNewStaff() {
                const fullName = document.getElementById('staffFullName').value.trim();
                const position = document.getElementById('staffPosition').value.trim();
                const role = document.getElementById('staffRole').value;
                const nameErrorEl = document.getElementById('staffNameError');
                const roleErrorEl = document.getElementById('staffRoleError');
                const saveBtn = document.getElementById('saveStaffBtn');
                const saveBtnText = document.getElementById('saveStaffBtnText');

                // Clear errors
                nameErrorEl.classList.add('hidden');
                roleErrorEl.classList.add('hidden');

                // Validate
                if (!fullName) {
                    nameErrorEl.textContent = 'Full name is required';
                    nameErrorEl.classList.remove('hidden');
                    return;
                }

                if (!role) {
                    roleErrorEl.textContent = 'Role is required';
                    roleErrorEl.classList.remove('hidden');
                    return;
                }

                // Show loading state
                saveBtn.disabled = true;
                saveBtnText.textContent = 'Creating...';

                try {
                    const response = await fetch('{{ route('staff.store') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            full_name: fullName,
                            position: position,
                            role: role
                        })
                    });

                    const data = await response.json();

                    if (response.ok) {
                        // Add the new staff to the dropdown
                        const staffSelect = document.getElementById('assignStaffSelect');
                        const newOption = document.createElement('option');
                        newOption.value = data.staff.id;
                        newOption.textContent = data.staff.full_name;
                        newOption.selected = true;
                        staffSelect.appendChild(newOption);

                        // Close modal
                        createStaffModal.close();

                        // Show success message
                        alert('Staff created successfully!');
                    } else {
                        if (data.errors) {
                            if (data.errors.full_name) {
                                nameErrorEl.textContent = data.errors.full_name[0];
                                nameErrorEl.classList.remove('hidden');
                            }
                            if (data.errors.role) {
                                roleErrorEl.textContent = data.errors.role[0];
                                roleErrorEl.classList.remove('hidden');
                            }
                        } else {
                            alert(data.message || 'Failed to create staff');
                        }
                    }
                } catch (error) {
                    console.error('Error creating staff:', error);
                    alert('An error occurred. Please try again.');
                } finally {
                    // Reset button state
                    saveBtn.disabled = false;
                    saveBtnText.textContent = 'Create Staff';
                }
            }

            async function saveCustomTag() {
                const tagName = document.getElementById('tagName').value.trim();
                const tagDescription = document.getElementById('tagDescription').value.trim();
                const errorEl = document.getElementById('tagNameError');
                const saveBtn = document.getElementById('saveTagBtn');
                const saveBtnText = document.getElementById('saveTagBtnText');

                if (!tagName) {
                    errorEl.textContent = 'Tag name is required';
                    errorEl.classList.remove('hidden');
                    return;
                }

                // Show loading state
                saveBtn.disabled = true;
                saveBtnText.textContent = 'Creating...';

                try {
                    const response = await fetch('{{ route('admin.document-tags.store') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            name: tagName,
                            description: tagDescription,
                            status: true,
                            created_by_head: true
                        })
                    });

                    const data = await response.json();

                    if (response.ok) {
                        // Add the new tag to the documentTags array
                        documentTags.push(data.tag);

                        // Add the new tag to the UI
                        const container = document.getElementById('documentTagsContainer');
                        const noTagsMsg = container.querySelector('p.text-gray-400');
                        if (noTagsMsg) {
                            noTagsMsg.remove();
                            const newDiv = document.createElement('div');
                            newDiv.className = 'space-y-2';
                            container.appendChild(newDiv);
                        }

                        const tagsDiv = container.querySelector('div.space-y-2');
                        const newTagLabel = document.createElement('label');
                        newTagLabel.className = 'flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded';
                        newTagLabel.innerHTML = `
                        <input type="checkbox"
                               name="document_tag_ids[]"
                               value="${data.tag.id}"
                               class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
                               onchange="updateSelectedDocumentTags()"
                               checked>
                        <span class="text-sm">${data.tag.name}</span>
                    `;
                        tagsDiv.appendChild(newTagLabel);

                        // Update selected tags display
                        updateSelectedDocumentTags();

                        // Reinitialize Lucide icons in the new tag
                        if (typeof lucide !== 'undefined') {
                            lucide.createIcons();
                        }

                        // Close modal
                        createTagModal.close();

                        // Show success message
                        alert('Custom tag created successfully!');
                    } else {
                        errorEl.textContent = data.message || 'Failed to create tag';
                        errorEl.classList.remove('hidden');
                    }
                } catch (error) {
                    console.error('Error creating tag:', error);
                    errorEl.textContent = 'An error occurred. Please try again.';
                    errorEl.classList.remove('hidden');
                } finally {
                    // Reset button state
                    saveBtn.disabled = false;
                    saveBtnText.textContent = 'Create Tag';
                }
            }

            // Update preview after workflow selection
            function updatePreview() {
                const previewSection = document.getElementById('workflowPreview');
                const stepCountEl = document.getElementById('stepCount');

                if (!currentWorkflowData || !currentWorkflowData.steps || currentWorkflowData.steps.length === 0) {
                    previewSection.innerHTML = '<p class="text-gray-500 text-center py-4">No workflow steps configured.</p>';
                    if (stepCountEl) {
                        stepCountEl.textContent = '0 steps';
                    }
                    return;
                }

                previewSection.innerHTML = '';
                currentWorkflowData.steps.forEach((step, index) => {
                    const stepDiv = document.createElement('div');
                    stepDiv.className = 'flex items-start gap-3 p-3 bg-gray-50 rounded-lg';
                    const departmentHead = step.department_head ? `
                    <div class="text-xs text-gray-600">
                        <i data-lucide="user" class="w-3 h-3 inline"></i> ${step.department_head}
                    </div>
                ` : '';
                    stepDiv.innerHTML = `
                    <div class="flex-shrink-0 w-8 h-8 rounded-full bg-primary text-white flex items-center justify-center text-sm font-bold">
                        ${index + 1}
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="font-medium truncate">${step.department_name || 'Unknown Department'}</div>
                        ${departmentHead}
                        <div class="text-sm text-gray-500">
                            Process time: ${step.process_time_value || 0} ${step.process_time_unit || 'days'}
                        </div>
                    </div>
                `;
                    previewSection.appendChild(stepDiv);
                });

                // Reinitialize Lucide icons
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }

                // Update step count
                if (stepCountEl) {
                    const count = currentWorkflowData.steps.length;
                    stepCountEl.textContent = `${count} step${count !== 1 ? 's' : ''}`;
                }

                updateDepartmentHeadsList();
            }

            // Update department heads list in sidebar
            function updateDepartmentHeadsList() {
                const departmentHeadsList = document.getElementById('departmentHeadsList');

                if (!departmentHeadsList || !currentWorkflowData || !currentWorkflowData.steps) {
                    return;
                }

                const uniqueDepartments = new Map();
                currentWorkflowData.steps.forEach(step => {
                    if (step.department_id && step.department_name) {
                        uniqueDepartments.set(step.department_id, {
                            name: step.department_name,
                            head: step.department_head || null,
                            logo: step.department_logo || null
                        });
                    }
                });

                if (uniqueDepartments.size === 0) {
                    departmentHeadsList.innerHTML = '<span class="text-gray-400">Select a transaction type</span>';
                } else {
                    departmentHeadsList.innerHTML = Array.from(uniqueDepartments.values())
                        .map(dept => {
                            const headDisplay = dept.head ? `<span class="text-gray-700">${dept.head}</span>` : '<span class="text-gray-400 italic">No head assigned</span>';
                            const logoHtml = dept.logo ?
                                `<img src="${dept.logo}" alt="${dept.name}" class="w-6 h-6 rounded-full object-cover flex-shrink-0">` :
                                `<div class="w-6 h-6 rounded-full bg-gray-300 flex items-center justify-center flex-shrink-0"><i data-lucide="user" class="w-3 h-3 text-gray-600"></i></div>`;
                            return `
                        <div class="flex items-start gap-2">
                            ${logoHtml}
                            <div class="flex-1 min-w-0">
                                <div class="font-medium text-gray-700">${dept.name}</div>
                                <div class="text-xs text-gray-500">${headDisplay}</div>
                            </div>
                        </div>
                    `;
                        }).join('');

                    // Reinitialize Lucide icons
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                }
            }

            // Before form submission
            document.getElementById('createTransactionForm').addEventListener('submit', function(e) {
                // Simple validation - just ensure we have a workflow selected
                if (!workflowId) {
                    e.preventDefault();
                    alert('Please select a transaction type.');
                    return false;
                }
            });

            // Initialize on page load - check if transaction type is already selected
            document.addEventListener('DOMContentLoaded', function() {
                const select = document.getElementById('transactionTypeSelect');
                if (select && select.value) {
                    // Trigger the change handler to load all the details
                    handleTransactionTypeChange();
                }
            });
        </script>
    @endpush
@endsection
