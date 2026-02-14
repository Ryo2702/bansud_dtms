<?php

namespace App\Http\Requests\Transaction;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use App\Models\User;
use App\Models\AssignStaff;
use App\Models\Workflow;
use App\Services\DailyHourLimitService;

class TransactionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            // Required on create, optional on update
            'workflow_id' => $isUpdate ? 'sometimes|string|exists:workflows,id' : 'required|string|exists:workflows,id',
            'assign_staff_id' => $isUpdate ? 'sometimes|exists:assign_staff,id' : 'required|exists:assign_staff,id',

            // Always optional
            'department_id' => 'nullable|exists:departments,id',
            'level_of_urgency' => 'nullable|in:normal,urgent,highly_urgent',
            'requested_by' => 'nullable|string',

            // Document tags - array of tag IDs
            'document_tag_ids' => 'nullable|array',
            'document_tag_ids.*' => 'nullable|exists:document_tags,id',
        ];
    }

    public function messages(): array
    {
        return [
            'workflow_id.required' => 'Please select a workflow/transaction type.',
            'workflow_id.exists' => 'The selected workflow is invalid.',
            'assign_staff_id.required' => 'Please assign a staff member.',
            'assign_staff_id.exists' => 'The selected staff member is invalid.',
            'level_of_urgency.in' => 'Invalid urgency level selected.',
            'department_id.exists' => 'The selected department is invalid.',
            'requested_by.regex' => 'The requested by field format is invalid.',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $requestedBy = $this->input('requested_by');

            if ($requestedBy) {
                // Check if it's in format user_X or staff_X
                if (preg_match('/^(user|staff)_(\d+)$/', $requestedBy, $matches)) {
                    $type = $matches[1];
                    $id = $matches[2];

                    if ($type === 'user') {
                        // Validate user exists
                        if (!User::find($id)) {
                            $validator->errors()->add('requested_by', 'The selected user does not exist.');
                        }
                    } elseif ($type === 'staff') {
                        // Validate staff exists
                        $staff = AssignStaff::find($id);
                        if (!$staff) {
                            $validator->errors()->add('requested_by', 'The selected staff member does not exist.');
                        } elseif (!$staff->is_active) {
                            $validator->errors()->add('requested_by', 'The selected staff member is not active.');
                        }
                    }
                } else {
                    $validator->errors()->add('requested_by', 'Invalid format for requested by field.');
                }
            }

            // Check daily hour limit only for new transactions (POST requests)
            if ($this->isMethod('POST')) {
                $this->validateDailyHourLimit($validator);
            }
        });
    }

    /**
     * Validate daily hour limit
     */
    protected function validateDailyHourLimit($validator): void
    {
        $workflowId = $this->input('workflow_id');
        
        if (!$workflowId) {
            return; // Will be caught by required validation
        }

        $workflow = Workflow::find($workflowId);
        
        if (!$workflow || !$workflow->expected_processing_time) {
            return; // No processing time defined
        }

        $user = $this->user();
        $processingMinutes = $workflow->expected_processing_time;

        $limitCheck = DailyHourLimitService::canCreateTransaction($user, $processingMinutes);

        if (!$limitCheck['allowed']) {
            $accumulated = DailyHourLimitService::formatMinutes($limitCheck['accumulated']);
            $totalAfter = DailyHourLimitService::formatMinutes($limitCheck['total_after']);
            $maxLimit = DailyHourLimitService::formatMinutes(DailyHourLimitService::MAX_DAILY_MINUTES);

            $validator->errors()->add(
                'workflow_id', 
                "Daily hour limit exceeded. You have already used {$accumulated} today, " .
                "and this would total {$totalAfter}. The daily limit is {$maxLimit}."
            );
        }
    }

    /**
     * Get validated data, filtering out unchanged values on update
     */
    public function validated($key = null, $default = null): array
    {
        $validated = parent::validated($key, $default);
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        if ($isUpdate) {
            // Get the transaction from route model binding
            $transaction = $this->route('transaction');

            if ($transaction) {
                $validated = $this->filterUnchangedFields($validated, $transaction);
            }
        } else {
            // Set defaults for create
            $validated['level_of_urgency'] = $validated['level_of_urgency'] ?? 'normal';
        }

        return $validated;
    }

    /**
     * Filter out fields that haven't changed from current values
     */
    protected function filterUnchangedFields(array $validated, $transaction): array
    {
        $filtered = [];

        foreach ($validated as $key => $value) {
            // Handle nested arrays (like workflow_snapshot)
            if (is_array($value) && is_array($transaction->{$key})) {
                if ($value !== $transaction->{$key}) {
                    $filtered[$key] = $value;
                }
                continue;
            }

            // Only include if value is different from current
            if ($transaction->{$key} !== $value) {
                $filtered[$key] = $value;
            }
        }

        return $filtered;
    }

    /**
     * Check if this is a store (create) request
     */
    public function isStoreRequest(): bool
    {
        return $this->isMethod('POST');
    }

    /**
     * Check if this is an update request
     */
    public function isUpdateRequest(): bool
    {
        return $this->isMethod('PUT') || $this->isMethod('PATCH');
    }

    /**
     * Check if there are any changes to apply
     */
    public function hasChanges(): bool
    {
        return !empty($this->validated());
    }
}
