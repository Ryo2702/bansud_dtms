@extends('layouts.app')

@section('content')
    <div class="p-4 sm:p-6">
        {{-- Header --}}
        <div class="flex items-center justify-between mb-6">
            <div>
                <nav class="text-sm breadcrumbs mb-2">
                    <ul>
                        <li><a href="{{ route('admin.workflows.index') }}" class="text-primary">Workflows</a></li>
                        <li>Edit</li>
                    </ul>
                </nav>
                <h1 class="text-2xl font-bold text-gray-900">Edit Workflow: <span
                        class="text-primary">{{ $workflow->transactionType->name ?? $workflow->transaction_name }}</span></h1>
            </div>
        </div>

        {{-- Flash Messages --}}
        @if (session('success'))
            <div class="alert alert-success mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-error mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->has('workflow'))
            <div class="alert alert-error mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
                <ul class="list-disc list-inside">
                    @foreach ($errors->get('workflow') as $error)
                        @if (is_array($error))
                            @foreach ($error as $e)
                                <li>{{ $e }}</li>
                            @endforeach
                        @else
                            <li>{{ $error }}</li>
                        @endif
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($errors->any() && !$errors->has('workflow'))
            <div class="alert alert-error mb-4">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

                <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            {{-- Step Builder --}}
            <div class="bg-base-100 rounded-lg shadow-md p-6">
                <form action="{{ route('admin.workflows.update', $workflow) }}" method="POST" id="workflowForm">
                    @csrf
                    @method('PUT')

                    {{-- Transaction Type --}}
                    <div class="form-control mb-6">
                        <label class="label">
                            <span class="label-text font-medium">Transaction Type</span>
                            <span class="label-text-alt text-error">*</span>
                        </label>

                        <select name="transaction_type_id" id="transactionTypeSelect" required
                                class="select select-bordered @error('transaction_type_id') select-error @enderror">
                            <option value="">Select transaction type...</option>
                            @foreach($transactionTypes as $type)
                                <option value="{{ $type->id }}" {{ old('transaction_type_id', $workflow->transaction_type_id) == $type->id ? 'selected' : '' }}>
                                    {{ $type->name }}
                                </option>
                            @endforeach
                            <option value="other" {{ old('transaction_type_id') == 'other' ? 'selected' : '' }}>Other - Specify</option>
                        </select>

                        @error('transaction_type_id')
                            <label class="label">
                                <span class="label-text-alt text-error">{{ $message }}</span>
                            </label>
                        @enderror

                        {{-- Custom Transaction Type Input --}}
                        <div id="customTransactionTypeContainer" class="mt-3" style="display: none;">
                            <label class="label">
                                <span class="label-text font-medium">Specify Transaction Type</span>
                                <span class="label-text-alt text-error">*</span>
                            </label>
                            <input type="text"
                                   name="custom_transaction_type"
                                   id="customTransactionTypeInput"
                                   class="input input-bordered @error('custom_transaction_type') input-error @enderror"
                                   placeholder="Enter transaction type name..."
                                   value="{{ old('custom_transaction_type') }}">
                            @error('custom_transaction_type')
                                <label class="label">
                                    <span class="label-text-alt text-error">{{ $message }}</span>
                                </label>
                            @enderror
                        </div>
                    </div>

                    {{-- Description --}}
                    <div class="form-control mb-6">
                        <label class="label">
                            <span class="label-text font-medium">Description</span>
                            <span class="label-text-alt text-gray-400">Optional</span>
                        </label>
                        <textarea name="description" class="textarea textarea-bordered" rows="2" placeholder="Describe this workflow...">{{ old('description', $workflow->description) }}</textarea>
                    </div>

                    {{-- Required Documents --}}
                    <div class="form-control mb-6">
                        <label class="label">
                            <span class="label-text font-medium">Required Documents</span>
                            <span class="label-text-alt text-gray-400">Optional - Select documents needed for this workflow</span>
                        </label>

                        @if($documentTags && count($documentTags) > 0)
                            <div class="space-y-2">
                                <div class="flex items-center justify-between p-2 bg-dtms-primary/10 rounded border border-dtms-primary/30 mb-2">
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" id="selectAllRequiredDocs" class="checkbox checkbox-sm checkbox-info">
                                        <span class="text-sm font-medium text-dtms-primary">Select All</span>
                                    </label>
                                    <span id="requiredDocsCount" class="badge badge-info badge-sm">0 selected</span>
                                </div>

                                <div class="grid grid-cols-1 gap-2 max-h-64 overflow-y-auto p-2 bg-gray-50 rounded border border-gray-200">
                                    @foreach($documentTags as $tag)
                                        <label class="flex items-center gap-2 p-2 bg-white rounded border border-gray-200 hover:border-dtms-primary transition-colors cursor-pointer">
                                            <input type="checkbox"
                                                   name="required_documents[]"
                                                   value="{{ $tag->id }}"
                                                   class="checkbox checkbox-sm checkbox-info required-document-checkbox"
                                                   {{ in_array($tag->id, old('required_documents', $workflow->required_documents ?? [])) ? 'checked' : '' }}>
                                            <div class="flex-1">
                                                <span class="text-sm text-gray-900">{{ $tag->name }}</span>
                                                @if($tag->description)
                                                    <p class="text-xs text-gray-500">{{ $tag->description }}</p>
                                                @endif
                                            </div>
                                        </label>
                                    @endforeach
                                </div>

                                {{-- Selected Documents Summary --}}
                                <div id="requiredDocsSummary" class="mt-3 p-2 bg-white rounded border border-dtms-primary/20" style="display: none;">
                                    <h5 class="text-xs font-medium text-gray-600 mb-2">Selected Documents:</h5>
                                    <div id="requiredDocsList" class="flex flex-wrap gap-1">
                                        {{-- Populated by JS --}}
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="p-4 bg-dtms-warning/15 rounded-lg border border-dtms-warning/30">
                                <div class="flex gap-2">
                                    <svg class="w-5 h-5 text-dtms-warning flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    <div>
                                        <p class="text-sm text-dtms-secondary font-medium">No Documents Available</p>
                                        <p class="text-xs text-dtms-secondary mt-1">Create document attachments in the system to assign them as required documents</p>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Return to Previous Step Configuration --}}
                    <div class="mb-6 p-4 bg-dtms-secondary/10 rounded-lg border border-dtms-secondary/20">
                        <div class="flex items-center gap-2 mb-3">
                            <i data-lucide="corner-up-left" class="w-4 h-4 text-dtms-secondary"></i>
                            <h4 class="text-sm font-semibold text-gray-900">Return Options</h4>
                        </div>

                        <div class="space-y-2">
                            <label class="label cursor-pointer justify-start gap-3">
                                <input type="checkbox" name="allow_return_to_originator" value="1" class="checkbox checkbox-sm checkbox-primary" {{ old('allow_return_to_originator', $workflow->allow_return_to_originator ?? true) ? 'checked' : '' }}>
                                <div>
                                    <span class="label-text font-medium text-sm">Allow Return to Originator</span>
                                    <p class="text-xs text-gray-500">Documents can be returned to the department that initiated them</p>
                                </div>
                            </label>

                            <label class="label cursor-pointer justify-start gap-3">
                                <input type="checkbox" name="allow_return_to_previous" value="1" class="checkbox checkbox-sm checkbox-primary" {{ old('allow_return_to_previous', $workflow->allow_return_to_previous ?? true) ? 'checked' : '' }}>
                                <div>
                                    <span class="label-text font-medium text-sm">Allow Return to Previous Step</span>
                                    <p class="text-xs text-gray-500">Reviewers can return documents to the immediate previous step</p>
                                </div>
                            </label>

                            <label class="label cursor-pointer justify-start gap-3">
                                <input type="checkbox" name="allow_return_to_any_previous" value="1" class="checkbox checkbox-sm checkbox-primary" {{ old('allow_return_to_any_previous', $workflow->allow_return_to_any_previous ?? false) ? 'checked' : '' }}>
                                <div>
                                    <span class="label-text font-medium text-sm">Allow Return to Any Previous Step</span>
                                    <p class="text-xs text-gray-500">Reviewers can return documents to any previous step in the workflow</p>
                                </div>
                            </label>

                            <label class="label cursor-pointer justify-start gap-3">
                                <input type="checkbox" name="allow_return_to_specific_step" value="1" class="checkbox checkbox-sm checkbox-primary" {{ old('allow_return_to_specific_step', $workflow->allow_return_to_specific_step ?? true) ? 'checked' : '' }}>
                                <div>
                                    <span class="label-text font-medium text-sm">Allow Return to Specific Step</span>
                                    <p class="text-xs text-gray-500">Reviewers can return documents to a specific step in the workflow</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    {{-- Origin Departments Section --}}
                    <div class="mb-6 p-4 bg-dtms-primary/10 rounded-lg border border-dtms-primary/20">
                        <div class="flex items-center justify-between mb-3">
                            <div>
                                <h4 class="text-sm font-semibold text-gray-900 flex items-center gap-2">
                                    <svg class="w-4 h-4 text-dtms-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                    </svg>
                                    Origin Departments
                                </h4>
                                <p class="text-xs text-gray-500 mt-1">Select departments where this transaction can originate. The workflow will be visible to all selected departments.</p>
                            </div>
                            <span id="originDeptCount" class="badge badge-info badge-sm">0 selected</span>
                        </div>

                        <div class="mb-2">
                            <label class="flex items-center gap-2 p-2 bg-dtms-primary/10 rounded border border-dtms-primary/30 hover:border-dtms-primary transition-colors cursor-pointer">
                                <input type="checkbox" id="selectAllOriginDepts" class="checkbox checkbox-sm checkbox-info">
                                <span class="text-sm font-medium text-dtms-primary">Select All</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 max-h-48 overflow-y-auto">
                            @foreach($departments as $department)
                                <label class="flex items-center gap-2 p-2 bg-white rounded border border-gray-200 hover:border-dtms-primary transition-colors cursor-pointer">
                                    <input type="checkbox"
                                           name="origin_departments[]"
                                           value="{{ $department->id }}"
                                           class="checkbox checkbox-sm checkbox-info origin-dept-checkbox"
                                           {{ in_array($department->id, old('origin_departments', $originDepartmentIds ?? [])) ? 'checked' : '' }}>
                                    <span class="text-sm truncate" title="{{ $department->name }}">{{ $department->name }}</span>
                                </label>
                            @endforeach
                        </div>

                        {{-- Selected Origin Departments Summary --}}
                        <div id="originDeptSummary" class="mt-3 p-2 bg-white rounded border border-dtms-primary/20" style="display: none;">
                            <h5 class="text-xs font-medium text-gray-600 mb-1">Selected Origin Departments:</h5>
                            <div id="originDeptList" class="flex flex-wrap gap-1">
                                {{-- Populated by JS --}}
                            </div>
                        </div>
                    </div>

                    {{-- Auto-calculated Difficulty Display --}}
                    <div class="mb-6 p-4 bg-gray-50 rounded-lg border border-gray-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="text-sm font-semibold text-gray-900">Workflow Classification</h4>
                                <p class="text-xs text-gray-500 mt-1">Auto-calculated based on total processing time</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <div id="stepCountBadge" class="badge badge-ghost">
                                    departments: <span id="stepCount">0</span>
                                </div>
                                <span id="difficultyBadge" class="badge badge-ghost">-</span>
                            </div>
                        </div>
                        {{-- Hidden input for classification (auto-set by JS) --}}
                        <input type="hidden" name="classification" id="difficultyInput"
                            value="{{ $currentConfig['classification'] ?? 'simple' }}">
                    </div>

                    {{-- Workflow Steps Section --}}
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-lg font-semibold text-gray-900">Workflow Steps</h3>
                        <button type="button" onclick="openAttachmentModal()" class="btn btn-sm btn-outline btn-secondary">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Manage Attachments
                        </button>
                    </div>
                    <p class="text-sm text-gray-500 mb-4">Define the sequence of departments for document approval. The
                        order determines the routing flow.</p>

                    <div id="stepsContainer" class="space-y-4">
                        @if (empty($currentConfig['steps']))
                            <p class="text-gray-500 text-center py-8" id="noStepsMessage">
                                No steps configured. Add your first step below.
                            </p>
                        @endif
                    </div>

                    <button type="button" id="addStepBtn" class="btn btn-outline btn-primary w-full mt-4">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Add Step
                    </button>

                    <div class="flex justify-end gap-3 pt-6 border-t border-gray-200 mt-6">
                        <a href="{{ route('admin.workflows.index') }}" class="btn btn-ghost">Cancel</a>
                        <button type="submit" class="btn btn-primary" id="saveBtn">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            Save Workflow
                        </button>
                    </div>
                </form>
            </div>

            {{-- Transition Map Preview --}}
            <div class="bg-base-100 rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Transition Map Preview</h3>
                <p class="text-sm text-gray-500 mb-4">Auto-generated state transitions based on your configuration</p>
                {{-- Visual Flow --}}
                <div class="mt-6">
                    <h4 class="text-sm font-medium text-gray-700 mb-3">Visual Flow</h4>
                    <div id="visualFlow" class="flex flex-wrap items-center gap-2">
                        <span class="text-gray-400 text-sm">Add steps to see the flow</span>
                    </div>
                </div>

                {{-- Step Details --}}
                <div class="mt-6">
                    <h4 class="text-sm font-medium text-gray-700 mb-3">Step Details</h4>
                    <div id="stepDetails" class="space-y-3">
                        <span class="text-gray-400 text-sm">Add steps to see details</span>
                    </div>
                </div>

                {{-- Difficulty Legend --}}
                <div class="mt-6 p-4 bg-gray-50 rounded-lg">
                    <h4 class="text-sm font-medium text-gray-700 mb-3">Classification Guide</h4>
                    <div class="space-y-2">
                        <div class="flex items-center gap-3">
                            <span class="badge badge-success">Simple</span>
                            <span class="text-xs text-gray-600">≤ 3 working days</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="badge badge-warning">Complex</span>
                            <span class="text-xs text-gray-600">4-7 working days</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="badge badge-error">Highly Technical</span>
                            <span class="text-xs text-gray-600">&gt; 7 working days (up to 20 days)</span>
                        </div>
                    </div>
                </div>

                {{-- Connected Departments via Tags --}}
                <div class="mt-6 p-4 bg-gray-50 rounded-lg">
                    <h4 class="text-sm font-medium text-gray-700 mb-3">Connected Departments</h4>
                    <p class="text-xs text-gray-500 mb-2">Departments linked through selected document attachments</p>
                    <div id="connectedDepartments" class="space-y-2">
                        <span class="text-gray-400 text-sm">Select document attachments to see connected departments</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Document Attachment Modal - Reusable Component --}}
    <x-document-attachment-modal :departments="$departments" modalId="attachmentModal" />

    @push('scripts')
        {{-- Include reusable document attachment scripts --}}
        @include('partials.document-attachment-scripts', ['documentTags' => $documentTags])

        @vite('resources/js/workflow-form.js')
        <script>
            (function initializeWorkflowForm() {
                // Check if the function is available
                if (typeof window.initWorkflowForm === 'function') {
                    console.log('[WorkflowForm] Initializing from Blade template...');
                    window.initWorkflowForm({
                        mode: 'edit',
                        departments: @json($departments),
                        documentTags: @json($documentTags),
                        currentConfig: @json($currentConfig),
                        previewRoute: '{{ route('admin.workflows.preview') }}',
                        csrfToken: '{{ csrf_token() }}',
                        submitLabel: 'Saving...'
                    });
                } else {
                    // Retry if function not available yet
                    console.log('[WorkflowForm] Function not ready, retrying...');
                    setTimeout(initializeWorkflowForm, 100);
                }
            })();
        </script>
    @endpush
@endsection
