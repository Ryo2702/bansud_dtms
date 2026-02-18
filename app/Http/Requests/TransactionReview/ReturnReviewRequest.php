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
            'return_target_reviewer_id' => [
                'required',
                function ($attribute, $value, $fail) {
                    // Allow "origin" as a special value for returning to origin
                    if ($value === 'origin') {
                        return;
                    }

                    // Otherwise, validate as a reviewer ID
                    $targetReviewer = \App\Models\TransactionReviewer::find($value);
                    
                    if (!$targetReviewer) {
                        $fail('The selected reviewer is invalid.');
                        return;
                    }

                    $currentReviewerId = $this->route('reviewer')->id;
                    $currentReviewer = \App\Models\TransactionReviewer::find($currentReviewerId);

                    // Validate target belongs to same transaction
                    if ($targetReviewer->transaction_id !== $currentReviewer->transaction_id) {
                        $fail('Invalid target reviewer for this transaction.');
                    }

                    // Validate target was approved
                    if ($targetReviewer->status !== 'approved') {
                        $fail('Can only return to reviewers who have approved this transaction.');
                    }

                    // Validate target reviewer is actually before current reviewer
                    // Allow returns within the same revision if target was created before current
                    // OR target is from a previous revision
                    $isValidTarget = ($targetReviewer->revision_number < $currentReviewer->revision_number) ||
                                    ($targetReviewer->revision_number === $currentReviewer->revision_number && 
                                     $targetReviewer->created_at < $currentReviewer->created_at);
                    
                    if (!$isValidTarget) {
                        $fail('Cannot return to a reviewer that is not before the current reviewer.');
                    }
                },
            ],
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
            'return_target_reviewer_id' => 'return target',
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
            'return_target_reviewer_id.required' => 'Please select a reviewer to return to.',
            'return_target_reviewer_id.exists' => 'The selected reviewer is invalid.',
            'return_reason.max' => 'Return reason cannot exceed 1000 characters.',
            'return_reason_category.required' => 'Please select a return category.',
            'return_reason_category.in' => 'The selected return category is invalid.',
            'resubmission_deadline.after' => 'Resubmission deadline must be a future date.',
        ];
    }
}
