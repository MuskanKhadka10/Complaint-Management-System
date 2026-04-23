<?php
// scripts/test_enhanced_classifier.php

require_once __DIR__ . '/../classes/PriorityClassifier/EnhancedPriorityClassifier.php';

echo "================================================\n";
echo "Enhanced Priority Classification with TF-IDF\n";
echo "================================================\n\n";

// Initialize enhanced classifier
$classifier = new EnhancedPriorityClassifier();

// Step 1: Load training data and train TF-IDF
echo "Step 1: Loading Training Data & Building TF-IDF Model\n";
echo "------------------------------------------------------\n";
$loadResult = $classifier->loadTrainingData();
echo "✓ Samples loaded: " . $loadResult['samples_loaded'] . "\n";
echo "✓ Vocabulary size: " . $loadResult['vocabulary_size'] . " unique terms\n";
echo "✓ Feature count: " . $loadResult['features_count'] . " features per sample\n";
echo "✓ Distribution:\n";
foreach ($loadResult['distribution'] as $priority => $count) {
    echo "  - " . ucfirst($priority) . ": $count samples\n";
}
echo "\n";

// Step 2: Train the enhanced classifier
echo "Step 2: Training Enhanced Classifier\n";
echo "-------------------------------------\n";
$trainResult = $classifier->train();
echo "✓ Status: " . $trainResult['status'] . "\n";
echo "✓ Training samples: " . $trainResult['samples'] . "\n";
echo "✓ Enhanced features: " . $trainResult['features'] . "\n\n";

// Step 3: Test accuracy with detailed metrics
echo "Step 3: Testing Accuracy with Enhanced Metrics\n";
echo "-----------------------------------------------\n";
$accuracy = $classifier->testAccuracy();
echo "✓ Overall accuracy: " . $accuracy['overall_accuracy'] . "%\n";
echo "✓ Train samples: " . $accuracy['train_samples'] . "\n";
echo "✓ Test samples: " . $accuracy['test_samples'] . "\n\n";

// Display confusion matrix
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

// Display per-class metrics
echo "Per-Class Performance Metrics:\n";
echo "Priority | Precision | Recall | F1-Score |\n";
echo "---------|-----------|--------|----------|\n";
foreach ($accuracy['class_metrics'] as $class => $metrics) {
    printf("%-8s | %8.2f%% | %6.2f%% | %7.2f%% |\n", 
        ucfirst($class), 
        $metrics['precision'], 
        $metrics['recall'], 
        $metrics['f1_score']
    );
}
echo "\n";

// Step 4: Test with sample complaints (with similarity analysis)
echo "Step 4: Testing Sample Complaints with Similarity Analysis\n";
echo "-----------------------------------------------------------\n";

$testCases = [
    [
        'title' => 'URGENT: Complete system crash - nobody can work!!!',
        'description' => 'The entire system is down. All employees blocked. Cannot access anything. Business stopped completely. Need immediate fix ASAP!!! This is emergency!',
        'expected' => 'high'
    ],
    [
        'title' => 'Printer having issues',
        'description' => 'The printer on second floor is showing error messages sometimes. It works but occasionally jams. Would be good to fix when possible.',
        'expected' => 'medium'
    ],
    [
        'title' => 'Suggestion for office improvement',
        'description' => 'It would be nice to have some plants in the office area. This could enhance the atmosphere and make it more pleasant.',
        'expected' => 'low'
    ],
    [
        'title' => 'Security breach detected - data exposed',
        'description' => 'Unauthorized access to customer database detected! Sensitive information may be compromised. Immediate action required to prevent further damage.',
        'expected' => 'high'
    ],
    [
        'title' => 'Email delays affecting work',
        'description' => 'Emails are taking 30-60 minutes to deliver. This is causing delays in communication but we can work around it for now.',
        'expected' => 'medium'
    ]
];

foreach ($testCases as $i => $test) {
    echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "Test Case " . ($i + 1) . ":\n";
    echo "Title: \"" . $test['title'] . "\"\n";
    echo "Description: \"" . substr($test['description'], 0, 80) . "...\"\n\n";
    
    $result = $classifier->predict($test['title'], $test['description']);
    
    $status = ($result['priority'] == $test['expected']) ? '✓' : '✗';
    echo "Prediction Results:\n";
    echo "  Expected: " . strtoupper($test['expected']) . "\n";
    echo "  Predicted: " . strtoupper($result['priority']) . " [$status]\n";
    echo "  Confidence: " . ($result['confidence'] * 100) . "%\n";
    
    if (!empty($result['feature_analysis'])) {
        echo "\nFeature Analysis:\n";
        foreach ($result['feature_analysis'] as $analysis) {
            echo "  • $analysis\n";
        }
    }
    
    if (!empty($result['similar_complaints'])) {
        echo "\nSimilar Training Examples:\n";
        foreach (array_slice($result['similar_complaints'], 0, 3) as $similar) {
            echo "  • [" . strtoupper($similar['priority']) . "] ";
            echo "(" . $similar['similarity'] . "% similar) ";
            echo substr($similar['text'], 0, 50) . "\n";
        }
    }
}

// Step 5: Compare with basic classifier
echo "\n\n================================================\n";
echo "Comparison: Basic vs Enhanced Classifier\n";
echo "================================================\n";

// Load basic classifier for comparison
require_once __DIR__ . '/../classes/PriorityClassifier/PriorityClassifier.php';
$basicClassifier = new PriorityClassifier();
$basicClassifier->loadTrainingData();
$basicClassifier->train();

// Test both on same sample
$testTitle = "System performance degraded";
$testDesc = "The application is running slower than usual. Pages take longer to load but system is still functional.";

echo "Test: \"$testTitle\"\n\n";

$basicResult = $basicClassifier->predict($testTitle, $testDesc);
$enhancedResult = $classifier->predict($testTitle, $testDesc);

echo "Basic Classifier:\n";
echo "  Priority: " . $basicResult['priority'] . "\n";
echo "  Confidence: " . ($basicResult['confidence'] * 100) . "%\n\n";

echo "Enhanced Classifier (with TF-IDF):\n";
echo "  Priority: " . $enhancedResult['priority'] . "\n";
echo "  Confidence: " . ($enhancedResult['confidence'] * 100) . "%\n";

// Step 6: Save the enhanced model
echo "\n\nStep 6: Saving Enhanced Model\n";
echo "------------------------------\n";
$modelPath = $classifier->saveModel();
echo "✓ Enhanced model saved\n";
echo "✓ TF-IDF model saved\n";

// Final statistics
echo "\n================================================\n";
echo "Summary\n";
echo "================================================\n";
echo "The enhanced classifier with TF-IDF provides:\n";
echo "• Better understanding of word importance\n";
echo "• Similarity-based predictions\n";
echo "• More accurate confidence scores\n";
echo "• Detailed feature analysis\n";
echo "• Finding similar past complaints\n";

echo "\n================================================\n";
echo "Testing Complete!\n";
echo "================================================\n";