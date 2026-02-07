<?php

namespace App\Http\Requests\TransactionReview;

use Illuminate\Foundation\Http\FormRequest;

class NextReviewerReceiveRequest extends FormRequest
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
            'received_status' => 'required|in:received,not_received',
        ];
    }

    /**
     * Get custom attribute names for validator errors.
     */
    public function attributes(): array
    {
        return [
            'received_status' => 'received status',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'received_status.required' => 'Please select a received status.',
            'received_status.in' => 'The received status must be either received or not received.',
        ];
    }
}
