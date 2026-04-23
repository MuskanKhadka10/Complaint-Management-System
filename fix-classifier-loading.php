<?php
// fix-classifier-loading.php
// This script checks and fixes the classifier loading issue

echo "<h2>Classifier Path Debugging</h2>";

// Check where we're running from
echo "Current directory: " . __DIR__ . "<br>";
echo "Current working directory: " . getcwd() . "<br><br>";

// Check if classifier files exist
$paths_to_check = [
    'classes/PriorityClassifier/PriorityClassifier.php',
    'classes/PriorityClassifier/EnhancedPriorityClassifier.php',
    'data/models/priority_classifier.model',
    'data/models/enhanced_priority_classifier.model',
    'data/models/tfidf_enhanced_priority_classifier.model'
];

echo "<h3>File Existence Check:</h3>";
foreach ($paths_to_check as $path) {
    $full_path = __DIR__ . '/' . $path;
    if (file_exists($full_path)) {
        echo "✅ $path exists<br>";
        echo "   Size: " . filesize($full_path) . " bytes<br>";
        echo "   Writable: " . (is_writable($full_path) ? 'Yes' : 'No') . "<br>";
    } else {
        echo "❌ $path NOT FOUND<br>";
    }
}

echo "<br><h3>Testing Classifier Loading:</h3>";

// Test loading the basic classifier
if (file_exists('classes/PriorityClassifier/PriorityClassifier.php')) {
    require_once 'classes/PriorityClassifier/PriorityClassifier.php';
    
    $classifier = new PriorityClassifier();
    
    echo "Basic PriorityClassifier created<br>";
    
    // Try to load model
    if ($classifier->loadModel()) {
        echo "✅ Basic model loaded successfully<br>";
        
        // Test a prediction
        $test_result = $classifier->predict("System crash", "The system has crashed");
        echo "Test prediction: <pre>";
        print_r($test_result);
        echo "</pre>";
    } else {
        echo "❌ Failed to load basic model<br>";
        echo "Attempting to train new model...<br>";
        
        $classifier->loadTrainingData();
        $trainResult = $classifier->train();
        echo "Training result: " . ($trainResult ? 'Success' : 'Failed') . "<br>";
        
        if ($trainResult) {
            $classifier->saveModel();
            echo "Model saved<br>";
        }
    }
}

echo "<br><h3>Testing Enhanced Classifier Loading:</h3>";

// Test loading the enhanced classifier
if (file_exists('classes/PriorityClassifier/EnhancedPriorityClassifier.php')) {
    require_once 'classes/PriorityClassifier/EnhancedPriorityClassifier.php';
    
    $enhancedClassifier = new EnhancedPriorityClassifier();
    
    echo "EnhancedPriorityClassifier created<br>";
    
    // Try to load model
    if ($enhancedClassifier->loadModel()) {
        echo "✅ Enhanced model loaded successfully<br>";
        
        // Test predictions with different priority levels
        $test_cases = [
            ['title' => 'System completely down', 'description' => 'Nothing works'],
            ['title' => 'Minor typo', 'description' => 'Small spelling error'],
            ['title' => 'Feature request', 'description' => 'Would like new feature']
        ];
        
        echo "<br>Test predictions:<br>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Title</th><th>Priority</th><th>Confidence</th></tr>";
        
        foreach ($test_cases as $test) {
            $result = $enhancedClassifier->predict($test['title'], $test['description']);
            echo "<tr>";
            echo "<td>{$test['title']}</td>";
            echo "<td>" . strtoupper($result['priority']) . "</td>";
            echo "<td>" . round($result['confidence'] * 100, 2) . "%</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "❌ Failed to load enhanced model<br>";
    }
}

echo "<br><h3>Checking Complaint.php Integration:</h3>";

// Check how Complaint.php loads the classifier
$complaint_file = 'classes/Complaint.php';
if (file_exists($complaint_file)) {
    $content = file_get_contents($complaint_file);
    
    // Check if it's using relative or absolute paths
    if (strpos($content, '__DIR__') !== false) {
        echo "✅ Complaint.php uses __DIR__ for paths (good)<br>";
    } else {
        echo "⚠️ Complaint.php might have path issues<br>";
    }
    
    // Check which classifier it's trying to use
    if (strpos($content, 'EnhancedPriorityClassifier') !== false) {
        echo "Using: EnhancedPriorityClassifier<br>";
    } elseif (strpos($content, 'PriorityClassifier') !== false) {
        echo "Using: Basic PriorityClassifier<br>";
    } else {
        echo "❌ No classifier reference found!<br>";
    }
}
?>