<?php

namespace App\Http\Requests\TransactionReview;

use Illuminate\Foundation\Http\FormRequest;

class ApproveReviewRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Authorization is handled in the controller
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'approve_type' => 'required|in:review,validate,approve,certify',
            'remarks' => 'nullable|string|max:1000',
            'document_attachments' => 'nullable|array',
            'document_attachments.*' => 'string',
            'other_documents' => 'nullable|string|max:500',
        ];
    }

    /**
     * Get custom attribute names for validator errors.
     */
    public function attributes(): array
    {
        return [
            'approve_type' => 'approval type',
            'document_attachments' => 'document attachments',
            'other_documents' => 'other documents',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'approve_type.required' => 'Please select an approval type.',
            'approve_type.in' => 'The selected approval type is invalid.',
            'remarks.max' => 'Remarks cannot exceed 1000 characters.',
            'other_documents.max' => 'Other documents description cannot exceed 500 characters.',
        ];
    }
}
