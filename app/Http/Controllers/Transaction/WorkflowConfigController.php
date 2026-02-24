<?php

namespace App\Http\Controllers\Transaction;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\WorkflowConfigRequest;
use App\Models\Department;
use App\Models\DocumentTag;
use App\Models\Workflow;
use App\Services\Transaction\WorkflowConfigService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WorkflowConfigController extends Controller
{
    use AuthorizesRequests;

    protected WorkflowConfigService $configService;

    public function __construct(WorkflowConfigService $configService)
    {
        $this->configService = $configService;
    }

    /**
     * Show all workflows with TS# and transaction name
     */
    public function index()
    {
        $workflows = Workflow::with(['documentTags.departments', 'transactionType', 'steps.department'])
            ->orderBy('created_at', 'desc')
            ->get();
        $availableDocumentTags = DocumentTag::where('status', true)->get();

        return view('workflows.index', compact('workflows', 'availableDocumentTags'));
    }

    /**
     * Show form to create a new workflow
     */
    public function create(Request $request)
    {
        $departments = Department::where('status', 1)
            ->where('name', '!=', 'System Administrator')
            ->get();
        $documentTags = DocumentTag::where('status', true)->with('departments')->get();
        $transactionTypes = \App\Models\TransactionType::where('is_active', true)->orderBy('name')->get();
        $currentConfig = ['steps' => [], 'transitions' => [], 'classification' => 'simple'];

        return view('workflows.create', compact('departments', 'documentTags', 'transactionTypes', 'currentConfig'));
    }

    /**
     * Store a new workflow
     */
    public function store(WorkflowConfigRequest $request)
    {

        try {
            DB::beginTransaction();

            $steps = $request->input('steps');
            $config = $this->configService->buildWorkflowConfig($steps);
            $config['classification'] = $request->input('classification');

            // validate config-level rules from service
            $errors = $this->configService->validateConfig($config);
            if (!empty($errors)) {
                return back()->withErrors(['workflow' => $errors])->withInput();
            }

            $originDepartments = array_values(array_unique(array_map('intval', $request->input('origin_departments', []))));

            // Handle custom transaction type
            $transactionTypeId = $request->input('transaction_type_id');
            if ($transactionTypeId === 'other') {
                $customTypeName = $request->input('custom_transaction_type');

                // Create new transaction type with slug
                $transactionType = \App\Models\TransactionType::create([
                    'name' => $customTypeName,
                    'slug' => \Illuminate\Support\Str::slug($customTypeName),
                    'is_active' => true,
                ]);

                $transactionTypeId = $transactionType->id;
            }

            // Calculate total processing time
            $totalMinutes = 0;
            foreach ($steps as $step) {
                $totalMinutes += $this->configService->parseProcessTimeToMinutes($step['process_time'] ?? '00:00:30:00');
            }

            $workflow = Workflow::create([
                'transaction_type_id' => $transactionTypeId,
                'description' => $request->input('description'),
                'classification' => $request->input('classification'),
                'workflow_config' => $config,
                'origin_departments' => $originDepartments,
                'required_documents' => array_values(array_filter(array_map('intval', $request->input('required_documents', [])))),
                'expected_processing_time' => $totalMinutes,
                'time_calculation_method' => $request->input('time_calculation_method', 'office_days'),
                'business_hours_start' => $request->input('business_hours_start'),
                'business_hours_end' => $request->input('business_hours_end'),
                'excluded_dates' => $request->input('excluded_dates', []),
                'allow_step_skipping' => $request->input('allow_step_skipping', false),
                'skippable_steps' => $request->input('skippable_steps', []),
                'skip_conditions' => $request->input('skip_conditions', []),
                'allow_return_to_originator' => $request->input('allow_return_to_originator', true),
                'allow_return_to_previous' => $request->input('allow_return_to_previous', true),
                'allow_return_to_any_previous' => $request->input('allow_return_to_any_previous', false),
                'allow_return_to_specific_step' => $request->input('allow_return_to_specific_step', true),
                'status' => true,
            ]);

            // Create workflow steps in relational table
            $this->configService->createWorkflowSteps($workflow, $steps);

            // Collect and sync document tags (unchanged)
            $allDocumentTags = [];
            
            // First, add required documents from the workflow level
            $requiredDocIds = $request->input('required_documents', []);
            foreach ($requiredDocIds as $tagId) {
                $tagId = intval($tagId);
                if (!isset($allDocumentTags[$tagId])) {
                    $allDocumentTags[$tagId] = [
                        'id' => $tagId,
                        'is_required' => true,
                        'steps' => []
                    ];
                }
            }
            
            // Then, add document tags from steps
            foreach ($steps as $stepIndex => $step) {
                if (isset($step['document_tags']) && is_array($step['document_tags'])) {
                    foreach ($step['document_tags'] as $tagId) {
                        if (!isset($allDocumentTags[$tagId])) {
                            $allDocumentTags[$tagId] = [
                                'id' => $tagId,
                                'is_required' => true,
                                'steps' => []
                            ];
                        }
                        $allDocumentTags[$tagId]['steps'][] = $stepIndex + 1;
                    }
                }
            }

            if (!empty($allDocumentTags)) {
                $workflow->syncDocumentTags(array_values($allDocumentTags));
            }

            DB::commit();

            return redirect()->route('admin.workflows.index')->with('success', "Workflow created successfully!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Show workflow builder for editing
     */
    public function edit(Workflow $workflow)
    {
        $departments = Department::where('status', 1)
            ->where('name', '!=', 'System Administrator')
            ->get();
        $documentTags = DocumentTag::where('status', true)->with('departments')->get();
        $currentConfig = $workflow->workflow_config ?? ['steps' => [], 'transitions' => [], 'classification' => 'simple'];

        $selectedTags = $workflow->documentTags->map(function ($tag) {
            return [
                'id' => $tag->id,
                'is_required' => $tag->pivot->is_required,
            ];
        });

        $originDepartmentIds = $workflow->getOriginDepartmentIds();
        $transactionTypes = \App\Models\TransactionType::where('is_active', true)->orderBy('name')->get();

        // Get calculated classification for display
        $calculatedClassification = $workflow->getCalculatedClassification();
        $totalProcessingMinutes = $this->configService->calculateTotalProcessingTime($workflow);

        return view('workflows.edit', compact(
            'workflow',
            'departments',
            'currentConfig',
            'documentTags',
            'selectedTags',
            'originDepartmentIds',
            'transactionTypes',
            'calculatedClassification',
            'totalProcessingMinutes'
        ));
    }

    /**
     * Update workflow configuration
     */
    public function update(WorkflowConfigRequest $request, Workflow $workflow)
    {
        // Validation handled by WorkflowConfigRequest

        try {
            DB::beginTransaction();

            // Build the workflow configuration with document tags per step
            $steps = $request->input('steps');
            $config = $this->configService->buildWorkflowConfig($steps);
            $config['classification'] = $request->input('classification');

            // Validate the configuration
            $errors = $this->configService->validateConfig($config);
            if (!empty($errors)) {
                return back()->withErrors(['workflow' => $errors])->withInput();
            }

            // Process origin departments
            $originDepartments = array_values(array_unique(array_map('intval', $request->input('origin_departments', []))));

            // Handle custom transaction type
            $transactionTypeId = $request->input('transaction_type_id');
            if ($transactionTypeId === 'other') {
                $customTypeName = $request->input('custom_transaction_type');

                // Create new transaction type with slug
                $transactionType = \App\Models\TransactionType::create([
                    'name' => $customTypeName,
                    'slug' => \Illuminate\Support\Str::slug($customTypeName),
                    'is_active' => true,
                ]);

                $transactionTypeId = $transactionType->id;
            }

            $workflow->update([
                'transaction_type_id' => $transactionTypeId,
                'description' => $request->input('description'),
                'classification' => $request->input('classification'),
                'workflow_config' => $config,
                'origin_departments' => $originDepartments,
                'required_documents' => array_values(array_filter(array_map('intval', $request->input('required_documents', [])))),
                'allow_return_to_originator' => $request->input('allow_return_to_originator', true),
                'allow_return_to_previous' => $request->input('allow_return_to_previous', true),
                'allow_return_to_any_previous' => $request->input('allow_return_to_any_previous', false),
                'allow_return_to_specific_step' => $request->input('allow_return_to_specific_step', true),
            ]);

            // Update workflow steps in relational table
            $this->configService->updateWorkflowSteps($workflow, $steps);

            // Collect all document tags from all steps and required documents
            $allDocumentTags = [];
            
            // First, add required documents from the workflow level
            $requiredDocIds = $request->input('required_documents', []);
            foreach ($requiredDocIds as $tagId) {
                $tagId = intval($tagId);
                if (!isset($allDocumentTags[$tagId])) {
                    $allDocumentTags[$tagId] = [
                        'id' => $tagId,
                        'is_required' => true,
                        'steps' => []
                    ];
                }
            }
            
            // Then, add document tags from steps
            foreach ($steps as $stepIndex => $step) {
                if (isset($step['document_tags']) && is_array($step['document_tags'])) {
                    foreach ($step['document_tags'] as $tagId) {
                        if (!isset($allDocumentTags[$tagId])) {
                            $allDocumentTags[$tagId] = [
                                'id' => $tagId,
                                'is_required' => true, // Tags selected in steps are considered required
                                'steps' => []
                            ];
                        }
                        $allDocumentTags[$tagId]['steps'][] = $stepIndex + 1; // Store which step uses this tag
                    }
                }
            }

            if (!empty($allDocumentTags)) {
                $workflow->syncDocumentTags(array_values($allDocumentTags));
            } else {
                $workflow->documentTags()->detach();
            }

            DB::commit();

            return redirect()->route('admin.workflows.index')->with('success', "Workflow '{$workflow->display_transaction_name}' updated successfully!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Toggle workflow status (active/inactive)
     */
    public function toggleStatus(Workflow $workflow)
    {
        $workflow->update(['status' => !$workflow->status]);

        return response()->json([
            'success' => true,
            'status' => $workflow->status,
            'message' => $workflow->status ? 'Workflow activated' : 'Workflow deactivated'
        ]);
    }

    /**
     * Preview transition map
     */
    public function preview(Request $request)
    {
        $steps = $request->input('steps', []);

        if (empty($steps)) {
            return response()->json(['error' => 'No steps provided'], 400);
        }

        $config = $this->configService->buildWorkflowConfig($steps);

        return response()->json($config);
    }


    public function getDocumentTags(Workflow $workflow)
    {
        $tags = $workflow->documentTags()
            ->with('departments')
            ->get()
            ->map(function ($tag) {
                return [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                    'departments' => $tag->departments->pluck('name')->toArray(),
                    'department_ids' => $tag->departments->pluck('id')->toArray(),
                    'is_required' => $tag->pivot->is_required
                ];
            });
        return response()->json($tags);
    }


    public function getTagDepartments(Workflow $workflow)
    {
        $departments = $workflow->getTagDepartments();

        return response()->json($departments);
    }

    /**
     * Show all archived workflows
     */
    public function archiveIndex()
    {
        $workflows = Workflow::where('is_archived', true)
            ->with('documentTags.departments')
            ->orderBy('updated_at', 'desc')
            ->get();

        return view('workflows.archive', compact('workflows'));
    }

    /**
     * Archive a workflow
     */
    public function archive(Workflow $workflow)
    {
        $workflow->update(['is_archived' => true]);

        return response()->json([
            'success' => true,
            'message' => "Workflow '{$workflow->transaction_name}' archived successfully!"
        ]);
    }

    /**
     * Unarchive a workflow
     */
    public function unarchive(Workflow $workflow)
    {
        $workflow->update(['is_archived' => false]);

        return response()->json([
            'success' => true,
            'message' => "Workflow '{$workflow->transaction_name}' unarchived successfully!"
        ]);
    }
}
