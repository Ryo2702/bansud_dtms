<?php

require __DIR__ . '/../vendor/autoload.php';

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Models\Workflow;

// Simulate transaction names
$transactionNames = ['purchase_request', 'travel_request', 'leave_request', 'other'];

// Test case 1: 'other' with null value
echo "Test 1: other with null\n";
$data = [
    'transaction_name' => 'other',
    'transaction_name_other' => null,
];

$notInList = array_values(array_filter($transactionNames, fn($v) => $v !== 'other'));

if ($data['transaction_name'] === 'other') {
    $other = $data['transaction_name_other'];
    
    echo "Value: " . var_export($other, true) . "\n";
    echo "is_null: " . var_export(is_null($other), true) . "\n";
    echo "is_string: " . var_export(is_string($other), true) . "\n";
    
    if (is_null($other) || $other === '') {
        echo "Error: Please specify the transaction name\n";
    } elseif (!is_string($other)) {
        echo "Error: Must be valid text\n";
    } else {
        if (!preg_match('/\S+/', $other)) {
            echo "Error: Must contain non-whitespace\n";
        }
        if (in_array($other, $notInList, true)) {
            echo "Error: Cannot duplicate existing name\n";
        }
    }
}

echo "\n";

// Test case 2: 'other' with whitespace
echo "Test 2: other with whitespace '   '\n";
$data = [
    'transaction_name' => 'other',
    'transaction_name_other' => '   ',
];

// Simulate prepareForValidation
if (isset($data['transaction_name_other']) && $data['transaction_name_other'] !== null && trim($data['transaction_name_other']) !== '') {
    $data['transaction_name_other'] = trim($data['transaction_name_other']);
    echo "After trim: '" . $data['transaction_name_other'] . "'\n";
} else {
    echo "filled() would return false, no trim applied\n";
}

if ($data['transaction_name'] === 'other') {
    $other = $data['transaction_name_other'];
    
    echo "Value: '" . var_export($other, true) . "'\n";
    echo "is_null: " . var_export(is_null($other), true) . "\n";
    echo "is_string: " . var_export(is_string($other), true) . "\n";
    
    if (is_null($other) || $other === '') {
        echo "Error: Please specify the transaction name\n";
    } elseif (!is_string($other)) {
        echo "Error: Must be valid text\n";
    } else {
        if (!preg_match('/\S+/', $other)) {
            echo "Error: Must contain non-whitespace\n";
        }
        if (in_array($other, $notInList, true)) {
            echo "Error: Cannot duplicate existing name\n";
        }
    }
}

echo "\n";

// Test case 3: normal predefined name with 'other' field present
echo "Test 3: purchase_request with 'other' field present but empty\n";
$data = [
    'transaction_name' => 'purchase_request',
    'transaction_name_other' => '',
];

if ($data['transaction_name'] === 'other') {
    echo "Would check 'other' validation\n";
} else {
    echo "Transaction name is NOT 'other', so no custom validation\n";
}
