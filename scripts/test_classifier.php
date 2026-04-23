<?php
// scripts/test_classifier.php

require_once __DIR__ . '/../classes/PriorityClassifier/PriorityClassifier.php';

echo "===========================================\n";
echo "Priority Classification System - Test Suite\n";
echo "===========================================\n\n";

// Initialize classifier
$classifier = new PriorityClassifier();

// Step 1: Load training data
echo "Step 1: Loading Training Data\n";
echo "------------------------------\n";
$loadResult = $classifier->loadTrainingData();
echo "✓ Samples loaded: " . $loadResult['samples_loaded'] . "\n";
echo "✓ Distribution:\n";
foreach ($loadResult['distribution'] as $priority => $count) {
    echo "  - " . ucfirst($priority) . ": $count samples\n";
}
echo "\n";

// Step 2: Train the classifier
echo "Step 2: Training the Classifier\n";
echo "--------------------------------\n";
$trainResult = $classifier->train();
echo "✓ Status: " . $trainResult['status'] . "\n";
echo "✓ Training samples: " . $trainResult['samples'] . "\n";
echo "✓ Features per sample: " . $trainResult['features'] . "\n\n";

// Step 3: Test accuracy
echo "Step 3: Testing Accuracy\n";
echo "------------------------\n";
$accuracy = $classifier->testAccuracy();
echo "✓ Overall accuracy: " . $accuracy['overall_accuracy'] . "%\n";
echo "✓ Train samples: " . $accuracy['train_samples'] . "\n";
echo "✓ Test samples: " . $accuracy['test_samples'] . "\n\n";

echo "Confusion Matrix:\n";
echo "                Predicted\n";
echo "Actual    | High | Medium | Low  |\n";
echo "----------|------|--------|------|\n";
foreach ($accuracy['confusion_matrix'] as $actual => $predictions) {
    printf("%-9s |", ucfirst($actual));
    foreach (['high', 'medium', 'low'] as $predicted) {
        printf(" %4d |", $predictions[$predicted]);
    }
    echo "\n";
}
echo "\n";

// Step 4: Test with sample complaints
echo "Step 4: Testing Sample Complaints\n";
echo "----------------------------------\n";

$testCases = [
    [
        'title' => 'URGENT: Server completely down',
        'description' => 'Production server crashed. All services offline. Customer cannot access system. Need immediate fix!',
        'expected' => 'high'
    ],
    [
        'title' => 'Printer not working properly',
        'description' => 'The office printer is showing error messages. We can print from other printers but this one needs fixing.',
        'expected' => 'medium'
    ],
    [
        'title' => 'Suggestion for office plants',
        'description' => 'It would be nice to have some plants in the office. Would improve the atmosphere.',
        'expected' => 'low'
    ],
    [
        'title' => 'System running slowly',
        'description' => 'The application takes longer to load than usual. Still working but performance degraded.',
        'expected' => 'medium'
    ],
    [
        'title' => 'CRITICAL SECURITY BREACH DETECTED',
        'description' => 'Unauthorized access to database! Customer data may be compromised. Immediate action required!!!',
        'expected' => 'high'
    ]
];

foreach ($testCases as $i => $test) {
    echo "\nTest Case " . ($i + 1) . ":\n";
    echo "Title: " . $test['title'] . "\n";
    echo "Description: " . substr($test['description'], 0, 50) . "...\n";
    
    $result = $classifier->predict($test['title'], $test['description']);
    
    $status = ($result['priority'] == $test['expected']) ? '✓' : '✗';
    echo "Expected: " . $test['expected'] . " | ";
    echo "Predicted: " . $result['priority'] . " | ";
    echo "Confidence: " . ($result['confidence'] * 100) . "% ";
    echo "[$status]\n";
}

// Step 5: Save the model
echo "\n\nStep 5: Saving Trained Model\n";
echo "-----------------------------\n";
$modelPath = $classifier->saveModel();
echo "✓ Model saved to: " . basename($modelPath) . "\n";

// Step 6: Feature extraction demo
echo "\nStep 6: Feature Extraction Demo\n";
echo "--------------------------------\n";
$demoTitle = "Emergency: System failure";
$demoDesc = "Critical system crash! Cannot work. Need help ASAP!";
$features = $classifier->extractFeatures($demoTitle, $demoDesc);

echo "Sample text analysis:\n";
echo "Title: \"$demoTitle\"\n";
echo "Description: \"$demoDesc\"\n\n";
echo "Extracted features:\n";
foreach ($features as $feature => $value) {
    if (is_numeric($value)) {
        $value = round($value, 2);
    }
    echo "  - $feature: $value\n";
}

echo "\n===========================================\n";
echo "Testing Complete!\n";
echo "===========================================\n";