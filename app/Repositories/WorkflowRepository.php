<?php

namespace App\Repositories;

use App\Models\AssignStaff;
use App\Models\Department;
use App\Models\DocumentTag;
use App\Models\User;
use App\Models\Workflow;
use Illuminate\Support\Collection;

class WorkflowRepository
{
    /**
     * Get active workflows filtered by user's department origin restrictions
     */
    public function getActiveWorkflowsForUser(User $user): Collection
    {
        return Workflow::where('status', true)
            ->with([
                'documentTags' => function ($query) {
                    $query->where('status', true);
                },
                'transactionType'
            ])
            ->get()
            ->filter(function ($workflow) use ($user) {
                // If no origin departments set, workflow is available to all
                if (empty($workflow->origin_departments)) {
                    return true;
                }
                // Check if user's department is in origin departments
                return in_array($user->department_id, $workflow->origin_departments);
            })
            ->values();
    }

    /**
     * Get active assign staff for user's department
     */
    public function getActiveAssignStaffForDepartment(int $departmentId): Collection
    {
        return AssignStaff::active()
            ->where('department_id', $departmentId)
            ->get();
    }

    /**
     * Get departments with head information
     */
    public function getDepartmentsWithHeads(): array
    {
        return Department::where('status', true)
            ->with('head')
            ->orderBy('name')
            ->get()
            ->map(function($dept) {
                return [
                    'id' => $dept->id,
                    'name' => $dept->name,
                    'code' => $dept->code,
                    'head_name' => $dept->head ? $dept->head->name : null,
                    'logo_url' => $dept->getLogoUrl()
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Get active document tags
     */
    public function getActiveDocumentTags(): Collection
    {
        return DocumentTag::where('status', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * Build workflows data with enriched department information
     */
    public function buildWorkflowsData(Collection $workflows, array $departments): Collection
    {
        return $workflows->map(function($workflow) use ($departments) {
            // Enrich workflow steps with head names and logo URLs from departments
            $workflowSteps = $workflow->getWorkflowSteps();

            $deptMap = [];
            foreach ($departments as $dept) {
                $deptMap[$dept['id']] = [
                    'head_name' => $dept['head_name'],
                    'logo_url' => $dept['logo_url'],
                    'name' => $dept['name']
                ];
            }

            foreach ($workflowSteps as &$step) {
                if (isset($step['department_id']) && isset($deptMap[$step['department_id']])) {
                    $step['department_head'] = $deptMap[$step['department_id']]['head_name'];
                    $step['department_logo'] = $deptMap[$step['department_id']]['logo_url'];
                    $step['department_name'] = $deptMap[$step['department_id']]['name'];
                }
            }
            unset($step);

            return [
                'id' => $workflow->id,
                'transaction_name' => $workflow->transactionType?->name ?? $workflow->display_transaction_name,
                'description' => $workflow->description,
                'classification' => $workflow->classification,
                'time_calculation_method' => $workflow->time_calculation_method,
                'allow_step_skipping' => $workflow->allow_step_skipping,
                'expected_processing_time' => $workflow->expected_processing_time,
                'steps' => $workflowSteps,
                'document_tags' => $workflow->documentTags
            ];
        })->keyBy('id');
    }

    /**
     * Check if any active workflow uses office_days time calculation
     */
    public function hasOfficeDaysWorkflow(): bool
    {
        return Workflow::where('status', true)
            ->where('time_calculation_method', 'office_days')
            ->exists();
    }

    /**
     * Get all data needed for transaction creation form
     */
    public function getTransactionCreationData(User $user): array
    {
        $workflows = $this->getActiveWorkflowsForUser($user);
        $assignStaff = $this->getActiveAssignStaffForDepartment($user->department_id);
        $departments = $this->getDepartmentsWithHeads();
        $documentTags = $this->getActiveDocumentTags();
        $workflowsData = $this->buildWorkflowsData($workflows, $departments);

        return [
            'workflows' => $workflows,
            'assignStaff' => $assignStaff,
            'departments' => $departments,
            'documentTags' => $documentTags,
            'workflowsData' => $workflowsData,
        ];
    }
}
