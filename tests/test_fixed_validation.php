<?php

// Simulating the fixed validation logic

echo "Testing FIXED validation logic:\n";
echo "=================================\n\n";

$transactionNames = ['purchase_request', 'travel_request', 'leave_request', 'other'];
$notInList = array_values(array_filter($transactionNames, fn($v) => $v !== 'other'));

function testValidation($testName, $transactionName, $transactionNameOther) {
    global $notInList;
    
    echo "Test: $testName\n";
    echo "transaction_name: '$transactionName'\n";
    echo "transaction_name_other (input): " . var_export($transactionNameOther, true) . "\n";
    
    // STEP 1: prepareForValidation
    if (isset($transactionNameOther)) {
        if (is_string($transactionNameOther)) {
            $transactionNameOther = trim($transactionNameOther);
            echo "After trim: '" . $transactionNameOther . "'\n";
        }
    }
    
    // STEP 2: withValidator custom validation
    $errors = [];
    
    if ($transactionName === 'other') {
        // If empty, null, or not a string -> required message
        if (!is_string($transactionNameOther) || $transactionNameOther === '') {
            $errors[] = 'Please specify the transaction name when "Other" is selected.';
        } else {
            // Must not duplicate an existing predefined name
            if (in_array($transactionNameOther, $notInList, true)) {
                $errors[] = 'The transaction name must not duplicate an existing predefined name.';
            }
        }
    }
    
    if (empty($errors)) {
        echo "✓ PASS: No errors\n";
    } else {
        echo "✗ FAIL: " . implode(', ', $errors) . "\n";
    }
    
    echo "\n";
}

// Test cases
testValidation("Other with valid custom name", "other", "Custom Workflow");
testValidation("Other with whitespace only", "other", "   ");
testValidation("Other with null", "other", null);
testValidation("Other with empty string", "other", "");
testValidation("Other with predefined name", "other", "purchase_request");
testValidation("Predefined name (no 'other' validation)", "purchase_request", "");
testValidation("Other with mixed whitespace", "other", "  \t  \n  ");
