<?php

namespace App\Http\Requests\TransactionReview;

use Illuminate\Foundation\Http\FormRequest;

class RejectReviewRequest extends FormRequest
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
            'approve_type' => 'required|in:return_revision,resubmit',
            'rejection_reason' => 'nullable|string|max:1000',
            'rejection_reason_category' => 'required|in:incomplete_documents,incorrect_information,missing_signatures,compliance_issues,budget_concerns,policy_violation,technical_errors,other',
            'resubmission_deadline' => 'nullable|date|after:today',
        ];
    }

    /**
     * Get custom attribute names for validator errors.
     */
    public function attributes(): array
    {
        return [
            'approve_type' => 'rejection type',
            'rejection_reason' => 'rejection reason',
            'rejection_reason_category' => 'rejection category',
            'resubmission_deadline' => 'resubmission deadline',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'approve_type.required' => 'Please select a rejection type.',
            'approve_type.in' => 'The selected rejection type is invalid.',
            'rejection_reason.max' => 'Rejection reason cannot exceed 1000 characters.',
            'rejection_reason_category.required' => 'Please select a rejection category.',
            'rejection_reason_category.in' => 'The selected rejection category is invalid.',
            'resubmission_deadline.after' => 'Resubmission deadline must be a future date.',
        ];
    }
}
