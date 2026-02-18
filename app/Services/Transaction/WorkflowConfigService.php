<?php

namespace App\Services\Transaction;

use App\Models\Department;
use App\Models\Workflow;
use App\Models\WorkflowStep;

class WorkflowConfigService
{
    /**
     * Build workflow configuration from admin input
     *
     * @param array $steps Array of step configurations
     *   [
     *     ['department_id' => 1],
     *     ['department_id' => 2],
     *     ['department_id' => 3],
     *   ]
     */
    public function buildWorkflowConfig(array $steps): array
    {
        $config = [
            'steps' => [],
            'transitions' => [],
        ];

        // Build steps with department info
        $departments = Department::whereIn('id', array_column($steps, 'department_id'))
            ->pluck('name', 'id')
            ->toArray();

        foreach ($steps as $index => $step) {
            $deptId = $step['department_id'];
            $deptName = $departments[$deptId] ?? "Department_{$deptId}";

            // Parse DD:HH:MM:SS format to minutes
            $processTime = $step['process_time'] ?? '00:00:30:00';
            $expectedMinutes = $this->parseProcessTimeToMinutes($processTime);

            $config['steps'][] = [
                'order' => $index + 1,
                'department_id' => $deptId,
                'department_name' => $deptName,
                'process_time' => $processTime,
                'expected_processing_minutes' => $expectedMinutes,
                'notes' => $step['notes'] ?? '',
                'classification' => $step['classification'] ?? 'simple',
            ];
        }

        // Build transitions automatically
        $config['transitions'] = $this->buildTransitions($config['steps']);

        return $config;
    }

    /**
     * Build transition map from steps
     * Each step can reject back to the previous department
     */
    protected function buildTransitions(array $steps): array
    {
        $transitions = [];
        $stepCount = count($steps);

        foreach ($steps as $index => $step) {
            $deptName = $this->sanitizeDepartmentName($step['department_name']);
            $currentState = "pending_{$deptName}_review";
            $returnedState = "returned_to_{$deptName}";

            $transitions[$currentState] = [];

            // Forward transition (approve)
            if ($index < $stepCount - 1) {
                // Not the final step - approve goes to next department
                $nextDept = $this->sanitizeDepartmentName($steps[$index + 1]['department_name']);
                $transitions[$currentState]['approve'] = "pending_{$nextDept}_review";
            } else {
                // Final step - approve completes the workflow
                $transitions[$currentState]['approve'] = 'completed';
            }

            // Backward transition (return_to_previous) - returns to previous department
            if ($index > 0) {
                $prevDept = $this->sanitizeDepartmentName($steps[$index - 1]['department_name']);
                $transitions[$currentState]['return_to_previous'] = "returned_to_{$prevDept}";
            }

            // Reject transition - returns to origin/creator for complete resubmission
            // Always available regardless of step position
            $transitions[$currentState]['reject'] = "returned_to_" . $this->sanitizeDepartmentName($steps[0]['department_name']);

            // Add resubmit transition for returned states (goes back to the department that rejected)
            if ($index < $stepCount - 1) {
                $nextDept = $this->sanitizeDepartmentName($steps[$index + 1]['department_name']);
                $transitions[$returnedState] = [
                    'resubmit' => "pending_{$nextDept}_review",
                ];
            }
        }

        // Add cancel transition from any pending state
        foreach ($transitions as $state => $actions) {
            if (str_starts_with($state, 'pending_')) {
                $transitions[$state]['cancel'] = 'cancelled';
            }
        }

        return $transitions;
    }

    /**
     * Sanitize department name for state string
     */
    protected function sanitizeDepartmentName(string $name): string
    {
        return strtolower(str_replace([' ', '/', '-', '&', ',', '.', '(', ')'], '_', trim($name)));
    }

    /**
     * Validate workflow configuration
     */
    public function validateConfig(array $config): array
    {
        $errors = [];

        if (empty($config['steps'])) {
            $errors[] = 'At least one workflow step is required.';
            return $errors;
        }

        // Check final step leads to completed
        $lastStep = end($config['steps']);
        $lastDept = $this->sanitizeDepartmentName($lastStep['department_name']);
        $lastState = "pending_{$lastDept}_review";

        if (($config['transitions'][$lastState]['approve'] ?? '') !== 'completed') {
            $errors[] = 'Final step must lead to completed state.';
        }

        return $errors;
    }

    /**
     * Get available return destinations for a step
     */
    public function getReturnableSteps(Workflow $workflow, int $currentStepIndex): array
    {
        $steps = $workflow->getWorkflowSteps();
        $returnable = [];

        for ($i = 0; $i < $currentStepIndex; $i++) {
            $returnable[] = $steps[$i];
        }

        return $returnable;
    }

    /**
     * Create workflow steps in the database (new relational structure)
     *
     * @param Workflow $workflow
     * @param array $steps
     * @return void
     */
    public function createWorkflowSteps(Workflow $workflow, array $steps): void
    {
        $departments = Department::whereIn('id', array_column($steps, 'department_id'))
            ->pluck('name', 'id')
            ->toArray();

        foreach ($steps as $index => $step) {
            $deptId = $step['department_id'];
            $deptName = $departments[$deptId] ?? "Department {$deptId}";

            // Parse DD:HH:MM:SS format to minutes
            $processTime = $step['process_time'] ?? '00:00:30:00';
            $expectedMinutes = $this->parseProcessTimeToMinutes($processTime);

            WorkflowStep::create([
                'workflow_id' => $workflow->id,
                'step_number' => $index + 1,
                'step_name' => $step['step_name'] ?? "{$deptName} Review",
                'department_id' => $deptId,
                'description' => $step['notes'] ?? $step['description'] ?? null,
                'expected_processing_minutes' => $expectedMinutes,
                'is_required' => $step['is_required'] ?? true,
                'can_return_from_here' => $step['can_return_from_here'] ?? true,
                'allowed_return_destinations' => $step['allowed_return_destinations'] ?? ['previous', 'originator'],
                'approval_type' => $step['approval_type'] ?? 'review',
                'require_remarks' => $step['require_remarks'] ?? false,
                'required_documents' => $step['required_documents'] ?? null,
            ]);
        }
    }

    /**
     * Calculate total processing time for workflow
     *
     * @param Workflow $workflow
     * @return int Total minutes
     */
    public function calculateTotalProcessingTime(Workflow $workflow): int
    {
        $totalMinutes = 0;
        foreach ($workflow->getWorkflowSteps() as $step) {
            $totalMinutes += $step['expected_processing_minutes'] ?? 0;
        }
        return $totalMinutes;
    }

    /**
     * Get workflow classification based on total processing time
     *
     * @param Workflow $workflow
     * @return string
     */
    public function getWorkflowClassification(Workflow $workflow): string
    {
        return $workflow->getCalculatedClassification();
    }

    /**
     * Validate workflow time calculation settings
     *
     * @param Workflow $workflow
     * @return array Validation errors
     */
    public function validateTimeSettings(Workflow $workflow): array
    {
        $errors = [];

        if ($workflow->useBusinessDays()) {
            $start = $workflow->getBusinessHoursStart();
            $end = $workflow->getBusinessHoursEnd();

            if (strtotime($start) >= strtotime($end)) {
                $errors[] = 'Office hours start must be before end time.';
            }
        }

        return $errors;
    }

    /**
     * Update workflow steps in the database
     *
     * @param Workflow $workflow
     * @param array $steps
     * @return void
     */
    public function updateWorkflowSteps(Workflow $workflow, array $steps): void
    {
        // Delete existing steps
        $workflow->steps()->delete();

        // Create new steps
        $this->createWorkflowSteps($workflow, $steps);
    }

    /**
     * Parse DD:HH:MM:SS format to total minutes
     *
     * @param string $processTime Format: DD:HH:MM:SS (e.g., "02:03:30:45")
     * @return int Total minutes
     */
    public function parseProcessTimeToMinutes(string $processTime): int
    {
        $parts = explode(':', $processTime);

        $days = (int) ($parts[0] ?? 0);
        $hours = (int) ($parts[1] ?? 0);
        $minutes = (int) ($parts[2] ?? 0);
        $seconds = (int) ($parts[3] ?? 0);

        // Convert everything to minutes
        $totalMinutes = ($days * 24 * 60) + ($hours * 60) + $minutes + ($seconds / 60);

        return (int) ceil($totalMinutes); // Round up to nearest minute
    }
}
