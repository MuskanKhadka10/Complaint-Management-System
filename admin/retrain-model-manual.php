<?php
require_once '../config/database.php';
require_once '../classes/PriorityClassifier/EnhancedPriorityClassifier.php';

$database = new Database();
$db = $database->getConnection();

// Create classifier instance
$classifier = new EnhancedPriorityClassifier();

echo "<h2>Retraining AI Model...</h2>";

// Load training data
echo "Loading training data...<br>";
$loadResult = $classifier->loadTrainingData();
echo "- Samples loaded: " . $loadResult['samples_loaded'] . "<br>";
echo "- Vocabulary size: " . $loadResult['vocabulary_size'] . "<br>";
echo "- Features count: " . $loadResult['features_count'] . "<br>";
echo "- Distribution: <br>";
foreach ($loadResult['distribution'] as $priority => $count) {
    echo "&nbsp;&nbsp;&nbsp;&nbsp;{$priority}: {$count}<br>";
}

// Train the model
echo "<br>Training model...<br>";
$trainResult = $classifier->train();
echo "- Status: " . $trainResult['status'] . "<br>";
echo "- Training samples: " . $trainResult['samples'] . "<br>";
echo "- Features used: " . $trainResult['features'] . "<br>";

// Test accuracy
echo "<br>Testing accuracy...<br>";
$accuracyResult = $classifier->testAccuracy(0.2);
echo "- Overall accuracy: <strong>" . $accuracyResult['overall_accuracy'] . "%</strong><br>";
echo "- Test samples: " . $accuracyResult['test_samples'] . "<br>";
echo "- Train samples: " . $accuracyResult['train_samples'] . "<br>";

// Show per-class metrics
echo "<br><h3>Per-Class Performance:</h3>";
foreach ($accuracyResult['class_metrics'] as $class => $metrics) {
    echo "<strong>" . ucfirst($class) . " Priority:</strong><br>";
    echo "- Precision: " . $metrics['precision'] . "%<br>";
    echo "- Recall: " . $metrics['recall'] . "%<br>";
    echo "- F1 Score: " . $metrics['f1_score'] . "%<br><br>";
}

// Save the model
echo "Saving model...<br>";
$modelPath = $classifier->saveModel();
echo "Model saved to: " . $modelPath . "<br>";

echo "<br><h3>✅ Model Retrained Successfully!</h3>";
echo "<a href='dashboard.php' class='btn btn-primary'>Back to Dashboard</a>";
?>