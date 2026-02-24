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
            'required_documents' => 'nullable|array',
            'required_documents.*' => 'string|max:255',
            'classification' => 'required|in:simple,complex,highly_technical',
            'steps' => 'required|array|min:1',
            'steps.*.department_id' => 'required|exists:departments,id',
            'steps.*.process_time' => 'required|string|regex:/^\d{2}:\d{2}:\d{2}:\d{2}$/',
            'steps.*.notes' => 'nullable|string',
            'steps.*.document_tags' => 'nullable|array',
            'steps.*.document_tags.*' => 'exists:document_tags,id',
            'origin_departments' => 'nullable|array',
            'origin_departments.*' => 'exists:departments,id',

            // Time calculation settings
            'time_calculation_method' => 'nullable|in:calendar_days,office_days',
            'business_hours_start' => 'nullable|date_format:H:i',
            'business_hours_end' => 'nullable|date_format:H:i|after:business_hours_start',
            'excluded_dates' => 'nullable|array',
            'excluded_dates.*' => 'date',

            // Return options
            'allow_return_to_originator' => 'nullable|boolean',
            'allow_return_to_previous' => 'nullable|boolean',
            'allow_return_to_any_previous' => 'nullable|boolean',
            'allow_return_to_specific_step' => 'nullable|boolean',
            'allow_return_to_skipped_step' => 'nullable|boolean',
            'max_return_count' => 'nullable|integer|min:0',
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
            'required_documents.array' => 'Required documents must be an array.',
            'required_documents.*.string' => 'Each required document must be text.',
            'required_documents.*.max' => 'Each required document may not exceed 255 characters.',
            'classification.required' => 'Classification is required.',
            'classification.in' => 'Selected classification is invalid.',
            'steps.required' => 'At least one workflow step is required.',
            'steps.min' => 'At least one workflow step is required.',
            'steps.*.department_id.required' => 'Each step must have a department selected.',
            'steps.*.department_id.exists' => 'One or more selected departments are invalid.',
            'steps.*.process_time.required' => 'Process time is required for each step.',
            'steps.*.process_time.regex' => 'Process time must be in DD:HH:MM:SS format.',
            'steps.*.notes.string' => 'Step notes must be valid text.',
            'steps.*.document_tags.*.exists' => 'One or more selected document tags are invalid.',
            'origin_departments.*.exists' => 'One or more selected origin departments are invalid.',

            // Time calculation messages
            'time_calculation_method.in' => 'Time calculation method must be either calendar_days or office_days.',
            'business_hours_start.date_format' => 'Business hours start must be in HH:MM format (e.g., 08:00).',
            'business_hours_end.date_format' => 'Business hours end must be in HH:MM format (e.g., 17:00).',
            'business_hours_end.after' => 'Business hours end must be after the start time.',
            'excluded_dates.*.date' => 'Each excluded date must be a valid date.',

            'allow_return_to_originator.boolean' => 'Allow return to originator must be true or false.',
            'allow_return_to_previous.boolean' => 'Allow return to previous must be true or false.',
            'allow_return_to_any_previous.boolean' => 'Allow return to any previous must be true or false.',
            'allow_return_to_specific_step.boolean' => 'Allow return to specific step must be true or false.',
            'allow_return_to_skipped_step.boolean' => 'Allow return to skipped step must be true or false.',
            'max_return_count.integer' => 'Maximum return count must be a number.',
            'max_return_count.min' => 'Maximum return count must be at least 0.',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // Keep existing duplicate-department check
            $this->validateNoDuplicateDepartments($validator);

            // Validate business hours when office_days is selected
            $this->validateBusinessHours($validator);

            // Validate skippable steps are within workflow range
            $this->validateSkippableSteps($validator);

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

    protected function validateBusinessHours($validator)
    {
        if ($this->input('time_calculation_method') === 'office_days') {
            if (!$this->has('business_hours_start') || !$this->has('business_hours_end')) {
                $validator->errors()->add(
                    'business_hours_start',
                    'Business hours start and end times are required when using office days calculation.'
                );
            }
        }
    }

    protected function validateSkippableSteps($validator)
    {
        if ($this->input('allow_step_skipping') && $this->has('skippable_steps')) {
            $steps = $this->input('steps', []);
            $totalSteps = count($steps);
            $skippableSteps = $this->input('skippable_steps', []);

            foreach ($skippableSteps as $stepNumber) {
                if ($stepNumber > $totalSteps) {
                    $validator->errors()->add(
                        'skippable_steps',
                        "Step {$stepNumber} cannot be marked as skippable because the workflow only has {$totalSteps} steps."
                    );
                }
            }
        }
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
