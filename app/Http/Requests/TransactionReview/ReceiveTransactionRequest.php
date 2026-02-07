<?php

namespace App\Http\Requests\TransactionReview;

use Illuminate\Foundation\Http\FormRequest;

class ReceiveTransactionRequest extends FormRequest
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
            'receive_type' => 'nullable|in:myself,staff',
            'staff_id' => 'nullable|required_if:receive_type,staff|string',
        ];
    }

    /**
     * Get custom attribute names for validator errors.
     */
    public function attributes(): array
    {
        return [
            'received_status' => 'received status',
            'receive_type' => 'receive type',
            'staff_id' => 'staff member',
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
            'receive_type.in' => 'The receive type must be either myself or staff.',
            'staff_id.required_if' => 'Please select a staff member when receiving on behalf of staff.',
        ];
    }
}
