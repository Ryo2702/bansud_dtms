<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Department;
use App\Models\Workflow;
use Illuminate\Foundation\Testing\RefreshDatabase;

class WorkflowTransactionNameTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $department;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->department = Department::factory()->create(['status' => 1]);
    }

    /** @test */
    public function it_can_store_workflow_with_predefined_transaction_name()
    {
        $response = $this->actingAs($this->user)->post(route('admin.workflows.store'), [
            'transaction_name' => 'purchase_request',
            'description' => 'Test workflow',
            'classification' => 'simple',
            'steps' => [
                ['department_id' => $this->department->id]
            ],
            'origin_departments' => [$this->department->id]
        ]);

        $response->assertRedirect(route('admin.workflows.index'));
        $this->assertDatabaseHas('workflows', [
            'transaction_name' => 'purchase_request'
        ]);
    }

    /** @test */
    public function it_can_store_workflow_with_custom_transaction_name()
    {
        $response = $this->actingAs($this->user)->post(route('admin.workflows.store'), [
            'transaction_name' => 'other',
            'transaction_name_other' => 'Custom Workflow Name',
            'description' => 'Test workflow',
            'classification' => 'simple',
            'steps' => [
                ['department_id' => $this->department->id]
            ],
            'origin_departments' => [$this->department->id]
        ]);

        $response->assertRedirect(route('admin.workflows.index'));
        $this->assertDatabaseHas('workflows', [
            'transaction_name' => 'other',
            'transaction_name_other' => 'Custom Workflow Name'
        ]);
    }

    /** @test */
    public function it_fails_when_other_is_selected_but_custom_name_is_empty()
    {
        $response = $this->actingAs($this->user)->post(route('admin.workflows.store'), [
            'transaction_name' => 'other',
            'transaction_name_other' => '',
            'description' => 'Test workflow',
            'classification' => 'simple',
            'steps' => [
                ['department_id' => $this->department->id]
            ],
            'origin_departments' => [$this->department->id]
        ]);

        $response->assertSessionHasErrors('transaction_name');
    }

    /** @test */
    public function it_fails_when_other_is_selected_but_custom_name_is_whitespace()
    {
        $response = $this->actingAs($this->user)->post(route('admin.workflows.store'), [
            'transaction_name' => 'other',
            'transaction_name_other' => '   ',
            'description' => 'Test workflow',
            'classification' => 'simple',
            'steps' => [
                ['department_id' => $this->department->id]
            ],
            'origin_departments' => [$this->department->id]
        ]);

        $response->assertSessionHasErrors('transaction_name');
    }

    /** @test */
    public function it_fails_when_custom_name_duplicates_predefined_name()
    {
        $response = $this->actingAs($this->user)->post(route('admin.workflows.store'), [
            'transaction_name' => 'other',
            'transaction_name_other' => 'purchase_request',
            'description' => 'Test workflow',
            'classification' => 'simple',
            'steps' => [
                ['department_id' => $this->department->id]
            ],
            'origin_departments' => [$this->department->id]
        ]);

        $response->assertSessionHasErrors('transaction_name');
    }

    /** @test */
    public function it_handles_null_transaction_name_other_when_not_selecting_other()
    {
        $response = $this->actingAs($this->user)->post(route('admin.workflows.store'), [
            'transaction_name' => 'purchase_request',
            'transaction_name_other' => null,
            'description' => 'Test workflow',
            'classification' => 'simple',
            'steps' => [
                ['department_id' => $this->department->id]
            ],
            'origin_departments' => [$this->department->id]
        ]);

        $response->assertRedirect(route('admin.workflows.index'));
    }
}
