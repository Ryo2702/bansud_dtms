<?php

namespace App\Http\Requests\TransactionReview;

use Illuminate\Foundation\Http\FormRequest;

class SkipReviewStepRequest extends FormRequest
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
            'skip_reason' => 'required|string|max:1000',
            'skip_category' => 'required|in:urgent_priority,reviewer_unavailable,not_applicable,emergency_bypass,delegated_authority,technical_issue,pre_approved,duplicate_review,temporary_skip,other',
        ];
    }

    /**
     * Get custom attribute names for validator errors.
     */
    public function attributes(): array
    {
        return [
            'skip_reason' => 'skip reason',
            'skip_category' => 'skip category',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'skip_reason.required' => 'Please provide a reason for skipping this step.',
            'skip_reason.max' => 'Skip reason cannot exceed 1000 characters.',
            'skip_category.required' => 'Please select a skip category.',
            'skip_category.in' => 'The selected skip category is invalid.',
        ];
    }
}
