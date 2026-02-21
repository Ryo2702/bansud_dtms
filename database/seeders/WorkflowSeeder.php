<?php

namespace Database\Seeders;

use App\Models\Workflow;
use App\Models\WorkflowStep;
use App\Models\Department;
use App\Models\TransactionType;
use App\Models\DocumentTag;
use Illuminate\Database\Seeder;

class WorkflowSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get departments
        $departments = Department::pluck('id', 'code')->toArray();
        
        // Get transaction types
        $leaveApp = TransactionType::where('slug', 'leave-application')->first();
        $travelOrder = TransactionType::where('slug', 'travel-order')->first();

        // Get commonly used document tags
        $documentTags = DocumentTag::pluck('id', 'slug')->toArray();

        // Create Leave Application Workflow
        if ($leaveApp) {
            $this->createLeaveApplicationWorkflow($leaveApp->id, $departments, $documentTags);
        }

        // Create Terminal Leave Workflow (extends Leave Application)
        if ($leaveApp) {
            $this->createTerminalLeaveWorkflow($leaveApp->id, $departments, $documentTags);
        }

        // Create Travel Order Workflow
        if ($travelOrder) {
            $this->createTravelOrderWorkflow($travelOrder->id, $departments, $documentTags);
        }
    }

    /**
     * Create Leave Application Workflow
     * Steps: HRMO Review → Department Head Approval → Finance Verification → Mayor Approval
     */
    private function createLeaveApplicationWorkflow(int $transactionTypeId, array $departments, array $documentTags): void
    {
        $hrmoId = $departments['HRMO'] ?? null;
        $budgetId = $departments['BUDGET'] ?? null;
        $mayorId = $departments['MAYOR'] ?? null;

        if (!$hrmoId || !$budgetId || !$mayorId) {
            return;
        }

        $workflow = Workflow::create([
            'transaction_type_id' => $transactionTypeId,
            'description' => 'Standard leave application workflow for LGU employees. Includes review by HRMO, department head approval, finance verification, and final approval by the mayor.',
            'classification' => 'simple',
            'expected_processing_time' => 120, // 2 hours total
            'beyond_processing_threshold' => 180, // 3 hours
            'overdue_threshold' => 240, // 4 hours
            'time_calculation_method' => 'office_days',
            'business_hours_start' => '08:00',
            'business_hours_end' => '17:00',
            'allow_return_to_originator' => true,
            'allow_return_to_specific_step' => true,
            'max_return_count' => 3,
            'status' => true,
            'is_archived' => false,
            'origin_departments' => array_values($departments),
        ]);

        // Step 1: HRMO Review and Validation
        WorkflowStep::create([
            'workflow_id' => $workflow->id,
            'step_number' => 1,
            'step_name' => 'HRMO Review and Validation',
            'department_id' => $hrmoId,
            'description' => 'Human Resources Management Office reviews the leave application for completeness, eligibility, and available leave credits.',
            'expected_processing_minutes' => 30,
            'is_required' => true,
            'is_skippable' => false,
            'can_return_from_here' => true,
            'approval_type' => 'validate',
            'require_remarks' => false,
            'required_documents' => [
                'Leave Request Form',
                'Employee Record',
                'Leave Card / Balance Certification'
            ],
        ]);

        // Step 2: Department Head Approval
        WorkflowStep::create([
            'workflow_id' => $workflow->id,
            'step_number' => 2,
            'step_name' => 'Department Head Approval',
            'department_id' => $departments['MAYOR'] ?? $hrmoId, // Assuming department heads review
            'description' => 'Department head reviews and approves the leave application, considering operational impact and workload.',
            'expected_processing_minutes' => 30,
            'is_required' => true,
            'is_skippable' => false,
            'can_return_from_here' => true,
            'approval_type' => 'approve',
            'require_remarks' => true,
            'required_documents' => [
                'Leave Request Form with HRMO Validation',
                'Department Schedule / Workload Plan'
            ],
        ]);

        // Step 3: Finance Verification (Budget Office)
        WorkflowStep::create([
            'workflow_id' => $workflow->id,
            'step_number' => 3,
            'step_name' => 'Finance Verification',
            'department_id' => $budgetId,
            'description' => 'Budget and Management Office verifies that leave liabilities and compensation have been budgeted appropriately.',
            'expected_processing_minutes' => 30,
            'is_required' => true,
            'is_skippable' => false,
            'can_return_from_here' => true,
            'approval_type' => 'validate',
            'require_remarks' => false,
            'required_documents' => [
                'Approved Leave Application',
                'Budget Certification'
            ],
        ]);

        // Step 4: Mayor's Final Approval
        WorkflowStep::create([
            'workflow_id' => $workflow->id,
            'step_number' => 4,
            'step_name' => 'Mayor Approval',
            'department_id' => $mayorId,
            'description' => 'Mayor\'s office issues the final approval and leave authorization.',
            'expected_processing_minutes' => 30,
            'is_required' => true,
            'is_skippable' => false,
            'can_return_from_here' => false,
            'approval_type' => 'approve',
            'require_remarks' => false,
            'required_documents' => [
                'Leave Application with All Approvals',
                'Finance Certification'
            ],
        ]);
    }

    /**
     * Create Terminal Leave Workflow
     * Steps: HRMO Review → Accounting Audit → Final Clearance → Mayor Approval
     */
    private function createTerminalLeaveWorkflow(int $transactionTypeId, array $departments, array $documentTags): void
    {
        $hrmoId = $departments['HRMO'] ?? null;
        $acctId = $departments['ACCT'] ?? null;
        $mayorId = $departments['MAYOR'] ?? null;

        if (!$hrmoId || !$acctId || !$mayorId) {
            return;
        }

        $workflow = Workflow::create([
            'transaction_type_id' => $transactionTypeId,
            'transaction_name_other' => 'Terminal Leave',
            'description' => 'Complex terminal/separation leave processing workflow. Includes comprehensive clearance from multiple departments and financial audit.',
            'classification' => 'complex',
            'expected_processing_time' => 480, // 8 hours total
            'beyond_processing_threshold' => 600, // 10 hours
            'overdue_threshold' => 720, // 12 hours
            'time_calculation_method' => 'office_days',
            'business_hours_start' => '08:00',
            'business_hours_end' => '17:00',
            'allow_return_to_originator' => true,
            'allow_return_to_specific_step' => true,
            'max_return_count' => 5,
            'status' => true,
            'is_archived' => false,
            'origin_departments' => array_values($departments),
        ]);

        // Step 1: HRMO Initial Review
        WorkflowStep::create([
            'workflow_id' => $workflow->id,
            'step_number' => 1,
            'step_name' => 'HRMO Initial Review and Separation Processing',
            'department_id' => $hrmoId,
            'description' => 'Comprehensive review of employee separation, terminal leave computation, benefits entitlements, and clearance requirements.',
            'expected_processing_minutes' => 120,
            'is_required' => true,
            'is_skippable' => false,
            'can_return_from_here' => true,
            'approval_type' => 'validate',
            'require_remarks' => true,
            'required_documents' => [
                'Letter of Resignation / Retirement',
                'Employee Personnel File',
                'Leave Card / Balance Certification',
                'Separation Benefits Computation',
                'Clearance Checklist'
            ],
        ]);

        // Step 2: Accounting and Audit Review
        WorkflowStep::create([
            'workflow_id' => $workflow->id,
            'step_number' => 2,
            'step_name' => 'Accounting Audit and Financial Verification',
            'department_id' => $acctId,
            'description' => 'Municipal Accountant conducts comprehensive financial audit of employee accounts, entitlements, and outstanding liabilities.',
            'expected_processing_minutes' => 120,
            'is_required' => true,
            'is_skippable' => false,
            'can_return_from_here' => true,
            'approval_type' => 'validate',
            'require_remarks' => true,
            'required_documents' => [
                'HRMO Separation Processing Report',
                'Financial Records and Transactions',
                'Loan/Advance Records',
                'Final Clearance from Treasurer'
            ],
        ]);

        // Step 3: Department and Office Clearance
        WorkflowStep::create([
            'workflow_id' => $workflow->id,
            'step_number' => 3,
            'step_name' => 'Office Clearance and Asset Verification',
            'department_id' => $departments['GSO'] ?? $hrmoId, // General Services Office
            'description' => 'General Services Office verifies employee clearance from property, equipment, and document handling responsibilities.',
            'expected_processing_minutes' => 60,
            'is_required' => true,
            'is_skippable' => false,
            'can_return_from_here' => true,
            'approval_type' => 'validate',
            'require_remarks' => false,
            'required_documents' => [
                'Office Clearance Form',
                'Equipment Inventory List',
                'Property Return Documentation'
            ],
        ]);

        // Step 4: Mayor's Final Separation Approval
        WorkflowStep::create([
            'workflow_id' => $workflow->id,
            'step_number' => 4,
            'step_name' => 'Mayor Final Separation Approval',
            'department_id' => $mayorId,
            'description' => 'Mayor\'s office issues final separation authorization and benefit disbursement clearance.',
            'expected_processing_minutes' => 60,
            'is_required' => true,
            'can_return_from_here' => false,
            'approval_type' => 'approve',
            'require_remarks' => false,
            'required_documents' => [
                'Complete Clearance Package with All Approvals',
                'Accounting Certification',
                'Final Separation Authorization'
            ],
        ]);
    }

    /**
     * Create Travel Order Workflow
     * Steps: HR Initial Review → Budget Approval → Department Head Approval → Mayor Approval → Finance Execution
     */
    private function createTravelOrderWorkflow(int $transactionTypeId, array $departments, array $documentTags): void
    {
        $hrmoId = $departments['HRMO'] ?? null;
        $budgetId = $departments['BUDGET'] ?? null;
        $mayorId = $departments['MAYOR'] ?? null;
        $treasId = $departments['TREAS'] ?? null;

        if (!$hrmoId || !$budgetId || !$mayorId || !$treasId) {
            return;
        }

        $workflow = Workflow::create([
            'transaction_type_id' => $transactionTypeId,
            'description' => 'Travel order authorization workflow for official travel of LGU personnel. Includes budget availability verification, multi-level approvals, and financial processing.',
            'classification' => 'complex',
            'expected_processing_time' => 150, // 2.5 hours
            'beyond_processing_threshold' => 240, // 4 hours
            'overdue_threshold' => 300, // 5 hours
            'time_calculation_method' => 'office_days',
            'business_hours_start' => '08:00',
            'business_hours_end' => '17:00',
            'allow_return_to_originator' => true,
            'allow_return_to_specific_step' => true,
            'max_return_count' => 3,
            'status' => true,
            'is_archived' => false,
            'origin_departments' => array_values($departments),
        ]);

        // Step 1: HR Completeness Review
        WorkflowStep::create([
            'workflow_id' => $workflow->id,
            'step_number' => 1,
            'step_name' => 'HR Completeness Review',
            'department_id' => $hrmoId,
            'description' => 'HRMO reviews travel request for completeness, traveler eligibility, and proper documentation.',
            'expected_processing_minutes' => 30,
            'is_required' => true,
            'is_skippable' => false,
            'can_return_from_here' => true,
            'approval_type' => 'validate',
            'require_remarks' => false,
            'required_documents' => [
                'Travel Request Form',
                'Itinerary and Trip Schedule',
                'Traveler Information',
                'Official Identification'
            ],
        ]);

        // Step 2: Budget Availability Check
        WorkflowStep::create([
            'workflow_id' => $workflow->id,
            'step_number' => 2,
            'step_name' => 'Budget Availability Verification',
            'department_id' => $budgetId,
            'description' => 'Budget and Management Office verifies availability of travel budget allocation and cost estimates.',
            'expected_processing_minutes' => 30,
            'is_required' => true,
            'is_skippable' => false,
            'can_return_from_here' => true,
            'approval_type' => 'validate',
            'require_remarks' => true,
            'required_documents' => [
                'Travel Request with HRMO Validation',
                'Travel Cost Estimate / Budget Proposal',
                'Budget Allocation Certificate',
                'Program/Activity Code'
            ],
        ]);

        // Step 3: Department Head Approval
        WorkflowStep::create([
            'workflow_id' => $workflow->id,
            'step_number' => 3,
            'step_name' => 'Department Head Approval',
            'department_id' => $departments['MAYOR'] ?? $hrmoId,
            'description' => 'Department head approves the travel based on business necessity and operational impact.',
            'expected_processing_minutes' => 30,
            'is_required' => true,
            'is_skippable' => false,
            'can_return_from_here' => true,
            'approval_type' => 'approve',
            'require_remarks' => true,
            'required_documents' => [
                'Travel Request with Budget Approval',
                'Trip Justification / Business Purpose'
            ],
        ]);

        // Step 4: Mayor Approval
        WorkflowStep::create([
            'workflow_id' => $workflow->id,
            'step_number' => 4,
            'step_name' => 'Mayor Final Approval',
            'department_id' => $mayorId,
            'description' => 'Mayor\'s office issues final authorization for official travel.',
            'expected_processing_minutes' => 30,
            'is_required' => true,
            'is_skippable' => false,
            'can_return_from_here' => true,
            'approval_type' => 'approve',
            'require_remarks' => false,
            'required_documents' => [
                'Approved Travel Request',
                'All Required Approvals'
            ],
        ]);

        // Step 5: Finance Processing and Fund Disbursement
        WorkflowStep::create([
            'workflow_id' => $workflow->id,
            'step_number' => 5,
            'step_name' => 'Finance Processing and Fund Disbursement',
            'department_id' => $treasId,
            'description' => 'Municipal Treasurer processes the travel fund disbursement and generates travel authorization documents.',
            'expected_processing_minutes' => 30,
            'is_required' => true,
            'is_skippable' => false,
            'can_return_from_here' => false,
            'approval_type' => 'certify',
            'require_remarks' => false,
            'required_documents' => [
                'Fully Approved Travel Order',
                'Disbursement Voucher',
                'Fund Transfer Authorization'
            ],
        ]);
    }
}
