<?php

namespace App\Http\Requests\TransactionReview;

use Illuminate\Foundation\Http\FormRequest;

class ReturnReviewRequest extends FormRequest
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
            'return_reason' => 'nullable|string|max:1000',
            'return_reason_category' => 'required|in:incomplete_documents,incorrect_information,missing_signatures,compliance_issues,budget_concerns,policy_violation,technical_errors,other',
            'resubmission_deadline' => 'nullable|date|after:today',
        ];
    }

    /**
     * Get custom attribute names for validator errors.
     */
    public function attributes(): array
    {
        return [
            'approve_type' => 'return type',
            'return_reason' => 'return reason',
            'return_reason_category' => 'return category',
            'resubmission_deadline' => 'resubmission deadline',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'approve_type.required' => 'Please select a return type.',
            'approve_type.in' => 'The selected return type is invalid.',
            'return_reason.max' => 'Return reason cannot exceed 1000 characters.',
            'return_reason_category.required' => 'Please select a return category.',
            'return_reason_category.in' => 'The selected return category is invalid.',
            'resubmission_deadline.after' => 'Resubmission deadline must be a future date.',
        ];
    }
}
