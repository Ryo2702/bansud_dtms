<?php

namespace App\Http\Requests\Transaction;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WorkflowConfigRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Add proper authorization
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'transaction_type_id' => [
                'required',
                Rule::when(
                    $this->input('transaction_type_id') !== 'other',
                    ['exists:transaction_types,id']
                )
            ],
            'custom_transaction_type' => [
                Rule::requiredIf($this->input('transaction_type_id') === 'other'),
                'nullable',
                'string',
                'max:255'
            ],
            'description' => 'nullable|string',
            'difficulty' => 'required|in:simple,complex,highly_technical',
            'steps' => 'required|array|min:1',
            'steps.*.department_id' => 'required|exists:departments,id',
            'steps.*.document_tags' => 'nullable|array',
            'steps.*.document_tags.*' => 'exists:document_tags,id',
            'origin_departments' => 'nullable|array',
            'origin_departments.*' => 'exists:departments,id',
        ];
    }

    public function messages(): array
    {
        return [
            'transaction_type_id.required' => 'Transaction type is required.',
            'transaction_type_id.exists' => 'Selected transaction type is invalid.',
            'custom_transaction_type.required' => 'Please specify the transaction type when "Other" is selected.',
            'custom_transaction_type.string' => 'The custom transaction type must be valid text.',
            'custom_transaction_type.max' => 'The custom transaction type may not exceed 255 characters.',
            'description.string' => 'The description must be valid text.',
            'difficulty.required' => 'Difficulty is required.',
            'difficulty.in' => 'Selected difficulty is invalid.',
            'steps.required' => 'At least one workflow step is required.',
            'steps.min' => 'At least one workflow step is required.',
            'steps.*.department_id.required' => 'Each step must have a department selected.',
            'steps.*.department_id.exists' => 'One or more selected departments are invalid.',
            'steps.*.document_tags.*.exists' => 'One or more selected document tags are invalid.',
            'origin_departments.*.exists' => 'One or more selected origin departments are invalid.',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // Keep existing duplicate-department check
            $this->validateNoDuplicateDepartments($validator);

            // If the admin selected "Other", validate the custom name and
            // attach user-friendly errors to the main `transaction_name` field
            if ($this->input('transaction_name') === 'other') {
                $other = $this->input('transaction_name_other');

                // Prebuilt list without 'other'
                $notInList = array_values(array_filter(Workflow::TRANSACTION_NAMES, fn($v) => $v !== 'other'));

                // If empty, null, or not a string -> required message
                if (!is_string($other) || $other === '') {
                    $validator->errors()->add('transaction_name', 'Please specify the transaction name when "Other" is selected.');
                    // remove any errors on transaction_name_other to avoid duplicate messages
                    $validator->errors()->forget('transaction_name_other');
                    return;
                }

                // Must not duplicate an existing predefined name
                if (in_array($other, $notInList, true)) {
                    $validator->errors()->add('transaction_name', 'The transaction name must not duplicate an existing predefined name.');
                }

                // Clear underlying field errors to avoid duplicates
                $validator->errors()->forget('transaction_name_other');
            }
        });
    }

    protected function validateNoDuplicateDepartments($validator)
    {
        $steps = $this->input('steps', []);
        $deptIds = array_column($steps, 'department_id');

        if (count($deptIds) !== count(array_unique($deptIds))) {
            $validator->errors()->add(
                'steps',
                'Each department can only appear once in the workflow.'
            );
        }
    }
}
