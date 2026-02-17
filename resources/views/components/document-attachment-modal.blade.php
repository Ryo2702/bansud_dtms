@props(['departments' => [], 'modalId' => 'attachmentModal'])

{{-- Document Attachment Modal - Reusable Component --}}
<x-modal :id="$modalId" size="lg">
    <div class="mb-4">
        <h3 class="font-bold text-lg" id="{{ $modalId }}Title">Create Document Attachment</h3>
    </div>
    
    <form id="{{ $modalId }}Form" class="space-y-4">
        <input type="hidden" id="{{ $modalId }}Id" name="attachment_id">
        
        {{-- Attachment Name --}}
        <div class="form-control">
            <label class="label">
                <span class="label-text font-medium">Attachment Name(s) <span class="text-error">*</span></span>
            </label>
            <input type="text" 
                   id="{{ $modalId }}Name" 
                   name="name" 
                   class="input input-bordered" 
                   placeholder="e.g., Purchase Request, Budget Proposal, Approval Form" 
                   required>
            <label class="label">
                <span class="label-text-alt text-gray-500">Tip: Enter multiple names separated by commas to create multiple attachments at once</span>
            </label>
            <label class="label">
                <span class="label-text-alt text-error hidden" id="{{ $modalId }}NameError"></span>
            </label>
        </div>

        {{-- Connected Departments --}}
        <div class="form-control">
            <label class="label">
                <span class="label-text font-medium">Connected Departments</span>
            </label>
            <div class="border border-base-300 rounded-lg p-3 max-h-48 overflow-y-auto">
                <label class="flex items-center gap-2 mb-2 p-2 hover:bg-base-200 rounded cursor-pointer">
                    <input type="checkbox" id="{{ $modalId }}SelectAllDepts" class="checkbox checkbox-sm {{ $modalId }}-select-all">
                    <span class="font-medium">Select All</span>
                </label>
                <div class="divider my-1"></div>
                <div id="{{ $modalId }}DepartmentsList" class="space-y-1">
                    @foreach($departments as $dept)
                        <label class="flex items-center gap-2 p-2 hover:bg-base-200 rounded cursor-pointer">
                            <input type="checkbox" 
                                   name="departments[]" 
                                   value="{{ $dept->id }}" 
                                   class="checkbox checkbox-sm {{ $modalId }}-dept-checkbox">
                            <span>{{ $dept->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Status --}}
        <div class="form-control">
            <label class="label cursor-pointer justify-start gap-3">
                <input type="checkbox" 
                       id="{{ $modalId }}Status" 
                       name="status" 
                       class="toggle toggle-success" 
                       checked>
                <span class="label-text font-medium">Active Status</span>
            </label>
        </div>
    </form>
    
    <x-slot name="actions">
        <button type="button" 
                onclick="closeDocumentAttachmentModal('{{ $modalId }}')" 
                class="btn btn-ghost">Cancel</button>
        <button type="button" 
                onclick="submitDocumentAttachmentForm('{{ $modalId }}')" 
                id="{{ $modalId }}SubmitBtn" 
                class="btn btn-primary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            Save Attachment
        </button>
    </x-slot>
</x-modal>
