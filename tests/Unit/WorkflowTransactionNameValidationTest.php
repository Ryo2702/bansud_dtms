<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Http\Requests\Transaction\WorkflowConfigRequest;
use Illuminate\Support\Facades\Validator;

class WorkflowTransactionNameValidationTest extends TestCase
{
    protected function makeRequest($data = [])
    {
        $request = new WorkflowConfigRequest();
        $request->merge($data);
        return $request;
    }

    /** @test */
    public function it_validates_predefined_transaction_name()
    {
        $request = $this->makeRequest([
            'transaction_name' => 'purchase_request',
            'classification' => 'simple',
            'steps' => [['department_id' => 1]],
        ]);

        $validator = Validator::make(
            $request->all(),
            $request->rules(),
            $request->messages()
        );

        $request->withValidator($validator);

        $this->assertFalse($validator->fails());
    }

    /** @test */
    public function it_validates_custom_transaction_name()
    {
        $request = $this->makeRequest([
            'transaction_name' => 'other',
            'transaction_name_other' => 'Custom Workflow',
            'classification' => 'simple',
            'steps' => [['department_id' => 1]],
        ]);

        $validator = Validator::make(
            $request->all(),
            $request->rules(),
            $request->messages()
        );

        $request->withValidator($validator);

        $this->assertFalse($validator->fails());
    }

    /** @test */
    public function it_fails_when_other_selected_but_name_empty()
    {
        $request = $this->makeRequest([
            'transaction_name' => 'other',
            'transaction_name_other' => '',
            'classification' => 'simple',
            'steps' => [['department_id' => 1]],
        ]);

        $validator = Validator::make(
            $request->all(),
            $request->rules(),
            $request->messages()
        );

        $request->withValidator($validator);

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('transaction_name'));
    }

    /** @test */
    public function it_fails_when_other_selected_but_name_is_whitespace()
    {
        $request = $this->makeRequest([
            'transaction_name' => 'other',
            'transaction_name_other' => '   ',
            'classification' => 'simple',
            'steps' => [['department_id' => 1]],
        ]);

        // Simulate prepareForValidation
        if ($request->filled('transaction_name_other')) {
            $request->merge([
                'transaction_name_other' => trim($request->input('transaction_name_other')),
            ]);
        }

        $validator = Validator::make(
            $request->all(),
            $request->rules(),
            $request->messages()
        );

        $request->withValidator($validator);

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('transaction_name'));
        
        // Debug: see all error messages
        dump($validator->errors()->all());
    }

    /** @test */
    public function it_handles_null_transaction_name_other()
    {
        $request = $this->makeRequest([
            'transaction_name' => 'other',
            'transaction_name_other' => null,
            'classification' => 'simple',
            'steps' => [['department_id' => 1]],
        ]);

        $validator = Validator::make(
            $request->all(),
            $request->rules(),
            $request->messages()
        );

        $request->withValidator($validator);

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('transaction_name'));
        
        // Debug: see all error messages
        dump($validator->errors()->all());
    }
}
