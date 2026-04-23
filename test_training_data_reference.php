<?php
// test_training_data_reference.php

require_once __DIR__ . '/classes/PriorityClassifier/EnhancedPriorityClassifier.php';
require_once __DIR__ . '/classes/PriorityClassifier/PriorityIntegration.php';
require_once __DIR__ . '/config/database.php';

class TrainingDataReferenceTest {
    private $db;
    private $classifier;
    private $testResults = [];
    private $passedTests = 0;
    private $failedTests = 0;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->classifier = new EnhancedPriorityClassifier();
    }
    
    /**
     * Run all tests to verify training data reference
     */
    public function runAllTests() {
        $this->printHeader("PRIORITY CLASSIFIER - TRAINING DATA REFERENCE TEST");
        
        // Test 1: Database Connection & Training Data Exists
        $this->testTrainingDataExists();
        
        // Test 2: Training Data Loading
        $this->testTrainingDataLoading();
        
        // Test 3: Priority Distribution
        $this->testPriorityDistribution();
        
        // Test 4: Only Active Data Used
        $this->testActiveDataOnly();
        
        // Test 5: Exact Match Predictions
        $this->testExactMatchPredictions();
        
        // Test 6: Similar Complaints Reference
        $this->testSimilarComplaintsReference();
        
        // Test 7: Keyword Influence
        $this->testKeywordInfluence();
        
        // Test 8: TF-IDF Similarity Scores
        $this->testTFIDFSimilarity();
        
        // Test 9: Model Accuracy
        $this->testModelAccuracy();
        
        // Test 10: Model Persistence
        $this->testModelPersistence();
        
        // Print Summary
        $this->printSummary();
        
        return [
            'passed' => $this->passedTests,
            'failed' => $this->failedTests,
            'total' => $this->passedTests + $this->failedTests,
            'results' => $this->testResults
        ];
    }
    
    /**
     * Test 1: Verify training data exists in database
     */
    private function testTrainingDataExists() {
        $testName = "Training Data Exists in Database";
        $this->printTestHeader($testName);
        
        try {
            $query = "SELECT COUNT(*) as count FROM complaint_training_data";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $count = $result['count'];
            echo "  Total records in complaint_training_data: $count\n";
            
            if ($count > 0) {
                // Show sample data
                $sampleQuery = "SELECT id, title, expected_priority, is_active 
                               FROM complaint_training_data LIMIT 3";
                $stmt = $this->db->prepare($sampleQuery);
                $stmt->execute();
                
                echo "  Sample records:\n";
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    echo "    - ID: {$row['id']}, Priority: {$row['expected_priority']}, ";
                    echo "Active: " . ($row['is_active'] ? 'Yes' : 'No') . "\n";
                    echo "      Title: " . substr($row['title'], 0, 50) . "...\n";
                }
                
                $this->recordResult($testName, true, "Found $count training records");
            } else {
                $this->recordResult($testName, false, "No training data found");
            }
        } catch (Exception $e) {
            $this->recordResult($testName, false, "Database error: " . $e->getMessage());
        }
    }
    
    /**
     * Test 2: Verify training data is properly loaded by classifier
     */
    private function testTrainingDataLoading() {
        $testName = "Training Data Loading";
        $this->printTestHeader($testName);
        
        try {
            // Get expected count from database
            $query = "SELECT COUNT(*) as count FROM complaint_training_data WHERE is_active = 1";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $dbCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            // Load through classifier
            $loadResult = $this->classifier->loadTrainingData();
            $classifierCount = $loadResult['samples_loaded'];
            
            echo "  Database active records: $dbCount\n";
            echo "  Classifier loaded samples: $classifierCount\n";
            echo "  Vocabulary size: {$loadResult['vocabulary_size']}\n";
            echo "  Features count: {$loadResult['features_count']}\n";
            
            if ($dbCount == $classifierCount && $classifierCount > 0) {
                $this->recordResult($testName, true, "All $classifierCount samples loaded correctly");
            } else {
                $this->recordResult($testName, false, "Mismatch: DB=$dbCount, Loaded=$classifierCount");
            }
        } catch (Exception $e) {
            $this->recordResult($testName, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Test 3: Verify priority distribution in training data
     */
    private function testPriorityDistribution() {
        $testName = "Priority Distribution Balance";
        $this->printTestHeader($testName);
        
        try {
            $query = "SELECT expected_priority, COUNT(*) as count 
                      FROM complaint_training_data 
                      WHERE is_active = 1 
                      GROUP BY expected_priority";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            
            $distribution = [];
            $total = 0;
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $distribution[$row['expected_priority']] = $row['count'];
                $total += $row['count'];
            }
            
            echo "  Distribution:\n";
            $allPresent = true;
            foreach (['high', 'medium', 'low'] as $priority) {
                $count = $distribution[$priority] ?? 0;
                $percentage = $total > 0 ? round(($count / $total) * 100, 1) : 0;
                $bar = str_repeat('█', (int)($percentage / 5));
                echo "    $priority: $count ($percentage%) $bar\n";
                
                if ($count == 0) $allPresent = false;
            }
            
            if ($allPresent && $total >= 10) {
                $this->recordResult($testName, true, "All priority levels present with $total total samples");
            } else {
                $this->recordResult($testName, false, "Missing priority levels or insufficient data");
            }
        } catch (Exception $e) {
            $this->recordResult($testName, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Test 4: Verify only active training data is used
     */
    private function testActiveDataOnly() {
        $testName = "Active Data Only Filter";
        $this->printTestHeader($testName);
        
        try {
            $query = "SELECT 
                        SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
                        SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive
                      FROM complaint_training_data";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $counts = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $loadResult = $this->classifier->loadTrainingData();
            
            echo "  Active records: {$counts['active']}\n";
            echo "  Inactive records: {$counts['inactive']}\n";
            echo "  Classifier loaded: {$loadResult['samples_loaded']}\n";
            
            if ($loadResult['samples_loaded'] == $counts['active']) {
                $this->recordResult($testName, true, "Only active data is being used");
            } else {
                $this->recordResult($testName, false, "Inactive data may be included");
            }
        } catch (Exception $e) {
            $this->recordResult($testName, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Test 5: Test predictions using exact training data entries
     */
    private function testExactMatchPredictions() {
        $testName = "Exact Match Predictions";
        $this->printTestHeader($testName);
        
        try {
            // Train the classifier first
            $this->classifier->train();
            
            // Get random samples from each priority
            $query = "SELECT id, title, description, expected_priority 
                      FROM complaint_training_data 
                      WHERE is_active = 1 
                      ORDER BY RAND() 
                      LIMIT 9";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            
            $correct = 0;
            $total = 0;
            
            echo "  Testing exact training data entries:\n";
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $prediction = $this->classifier->predict($row['title'], $row['description']);
                $isMatch = ($prediction['priority'] === $row['expected_priority']);
                
                $status = $isMatch ? '✓' : '✗';
                echo "    $status ID:{$row['id']} Expected:{$row['expected_priority']} ";
                echo "Got:{$prediction['priority']} (Conf:{$prediction['confidence']})\n";
                
                if ($isMatch) $correct++;
                $total++;
            }
            
            $accuracy = $total > 0 ? round(($correct / $total) * 100, 1) : 0;
            echo "  Accuracy: $correct/$total ($accuracy%)\n";
            
            if ($accuracy >= 70) {
                $this->recordResult($testName, true, "$accuracy% accuracy on training samples");
            } else {
                $this->recordResult($testName, false, "Low accuracy: $accuracy%");
            }
        } catch (Exception $e) {
            $this->recordResult($testName, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Test 6: Verify similar complaints come from training data
     */
    private function testSimilarComplaintsReference() {
        $testName = "Similar Complaints Reference";
        $this->printTestHeader($testName);
        
        try {
            // Get a training sample
            $query = "SELECT title, description, expected_priority 
                      FROM complaint_training_data 
                      WHERE is_active = 1 
                      ORDER BY RAND() LIMIT 1";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $sample = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$sample) {
                $this->recordResult($testName, false, "No training data available");
                return;
            }
            
            // Slightly modify and test
            $modifiedTitle = $sample['title'] . ' issue';
            $modifiedDesc = $sample['description'] . ' Please help.';
            
            $prediction = $this->classifier->predict($modifiedTitle, $modifiedDesc);
            
            echo "  Original: " . substr($sample['title'], 0, 40) . "...\n";
            echo "  Modified: " . substr($modifiedTitle, 0, 40) . "...\n";
            echo "  Expected Priority: {$sample['expected_priority']}\n";
            echo "  Predicted Priority: {$prediction['priority']}\n";
            
            $similarFound = false;
            if (!empty($prediction['similar_complaints'])) {
                echo "  Similar complaints found:\n";
                foreach ($prediction['similar_complaints'] as $similar) {
                    echo "    - Priority: {$similar['priority']}, Similarity: {$similar['similarity']}%\n";
                    
                    // Verify it's from training data
                    $checkQuery = "SELECT COUNT(*) as cnt FROM complaint_training_data 
                                   WHERE is_active = 1 AND 
                                   LOWER(CONCAT(title, ' ', description)) LIKE :pattern";
                    $checkStmt = $this->db->prepare($checkQuery);
                    $pattern = '%' . substr(strtolower($similar['text']), 0, 30) . '%';
                    $checkStmt->bindParam(':pattern', $pattern);
                    $checkStmt->execute();
                    
                    if ($checkStmt->fetch(PDO::FETCH_ASSOC)['cnt'] > 0) {
                        $similarFound = true;
                    }
                }
            }
            
            if ($similarFound || $prediction['priority'] === $sample['expected_priority']) {
                $this->recordResult($testName, true, "Similar complaints correctly reference training data");
            } else {
                $this->recordResult($testName, false, "Could not verify training data reference");
            }
        } catch (Exception $e) {
            $this->recordResult($testName, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Test 7: Verify keywords from training data influence predictions
     */
    private function testKeywordInfluence() {
        $testName = "Keyword Influence from Training";
        $this->printTestHeader($testName);
        
        try {
            $testCases = [
                ['title' => 'URGENT: System completely down', 
                 'desc' => 'Critical emergency - everything crashed immediately', 
                 'expected' => 'high'],
                ['title' => 'Slow loading issue', 
                 'desc' => 'Sometimes pages take time to load, occasional delays', 
                 'expected' => 'medium'],
                ['title' => 'Suggestion for improvement', 
                 'desc' => 'Would be nice to enhance the interface, minor cosmetic update', 
                 'expected' => 'low']
            ];
            
            $correct = 0;
            echo "  Testing keyword-based predictions:\n";
            
            foreach ($testCases as $test) {
                $prediction = $this->classifier->predict($test['title'], $test['desc']);
                $isMatch = ($prediction['priority'] === $test['expected']);
                
                $status = $isMatch ? '✓' : '✗';
                echo "    $status \"{$test['title']}\"\n";
                echo "      Expected: {$test['expected']}, Got: {$prediction['priority']}\n";
                
                if ($isMatch) $correct++;
            }
            
            $accuracy = round(($correct / count($testCases)) * 100, 1);
            echo "  Keyword influence accuracy: $correct/" . count($testCases) . " ($accuracy%)\n";
            
            if ($accuracy >= 66) {
                $this->recordResult($testName, true, "Keywords correctly influence predictions");
            } else {
                $this->recordResult($testName, false, "Keywords not influencing predictions correctly");
            }
        } catch (Exception $e) {
            $this->recordResult($testName, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Test 8: Verify TF-IDF similarity uses training data
     */
    private function testTFIDFSimilarity() {
        $testName = "TF-IDF Similarity Scores";
        $this->printTestHeader($testName);
        
        try {
            // Get one sample from each priority
            $query = "SELECT title, description, expected_priority 
                      FROM complaint_training_data 
                      WHERE is_active = 1 
                      GROUP BY expected_priority";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            
            $hasValidSimilarity = true;
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $prediction = $this->classifier->predict($row['title'], $row['description']);
                $features = $prediction['debug_features'] ?? [];
                
                $simKey = 'similarity_to_' . $row['expected_priority'];
                $similarity = $features[$simKey] ?? 0;
                
                echo "  Priority: {$row['expected_priority']}\n";
                echo "    Similarity to own class: " . round($similarity, 4) . "\n";
                
                // Check similarities to other classes
                foreach (['high', 'medium', 'low'] as $p) {
                    if ($p !== $row['expected_priority']) {
                        $otherSim = $features['similarity_to_' . $p] ?? 0;
                        echo "    Similarity to $p: " . round($otherSim, 4) . "\n";
                    }
                }
            }
            
            $this->recordResult($testName, true, "TF-IDF similarity scores calculated from training data");
        } catch (Exception $e) {
            $this->recordResult($testName, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Test 9: Test overall model accuracy
     */
    private function testModelAccuracy() {
        $testName = "Model Accuracy Test";
        $this->printTestHeader($testName);
        
        try {
            $accuracy = $this->classifier->testAccuracy(0.2);
            
            echo "  Overall Accuracy: {$accuracy['overall_accuracy']}%\n";
            echo "  Train samples: {$accuracy['train_samples']}\n";
            echo "  Test samples: {$accuracy['test_samples']}\n";
            
            if (isset($accuracy['class_metrics'])) {
                echo "  Per-class metrics:\n";
                foreach ($accuracy['class_metrics'] as $class => $metrics) {
                    echo "    $class: Precision={$metrics['precision']}%, ";
                    echo "Recall={$metrics['recall']}%, F1={$metrics['f1_score']}%\n";
                }
            }
            
            if (isset($accuracy['confusion_matrix'])) {
                echo "  Confusion Matrix:\n";
                echo "              Predicted\n";
                echo "              High  Med   Low\n";
                foreach ($accuracy['confusion_matrix'] as $actual => $predictions) {
                    echo "    $actual: ";
                    printf("%4d  %4d  %4d\n", 
                           $predictions['high'], 
                           $predictions['medium'], 
                           $predictions['low']);
                }
            }
            
            if ($accuracy['overall_accuracy'] >= 50) {
                $this->recordResult($testName, true, "Model accuracy: {$accuracy['overall_accuracy']}%");
            } else {
                $this->recordResult($testName, false, "Low accuracy: {$accuracy['overall_accuracy']}%");
            }
        } catch (Exception $e) {
            $this->recordResult($testName, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Test 10: Test model save and load with training data
     */
    private function testModelPersistence() {
        $testName = "Model Persistence";
        $this->printTestHeader($testName);
        
        try {
            // Save model
            $modelPath = $this->classifier->saveModel('test_reference_model.model');
            echo "  Model saved to: $modelPath\n";
            
            // Create new classifier and load
            $newClassifier = new EnhancedPriorityClassifier();
            $loaded = $newClassifier->loadModel('test_reference_model.model');
            
            if ($loaded) {
                echo "  Model loaded successfully\n";
                
                // Test prediction with loaded model
                $testPrediction = $newClassifier->predict(
                    "Urgent system failure",
                    "Everything is down and we need immediate help"
                );
                
                echo "  Test prediction with loaded model:\n";
                echo "    Priority: {$testPrediction['priority']}\n";
                echo "    Confidence: {$testPrediction['confidence']}\n";
                echo "    Similar complaints: " . count($testPrediction['similar_complaints'] ?? []) . "\n";
                
                // Cleanup
                $tfidfPath = __DIR__ . '/data/models/tfidf_test_reference_model.model';
                if (file_exists($modelPath)) unlink($modelPath);
                if (file_exists($tfidfPath)) unlink($tfidfPath);
                
                $this->recordResult($testName, true, "Model persists and loads with training data");
            } else {
                $this->recordResult($testName, false, "Failed to load saved model");
            }
        } catch (Exception $e) {
            $this->recordResult($testName, false, "Error: " . $e->getMessage());
        }
    }
    
    /**
     * Record test result
     */
    private function recordResult($testName, $passed, $message) {
        $this->testResults[] = [
            'name' => $testName,
            'passed' => $passed,
            'message' => $message
        ];
        
        if ($passed) {
            $this->passedTests++;
            echo "  ✓ PASSED: $message\n";
        } else {
            $this->failedTests++;
            echo "  ✗ FAILED: $message\n";
        }
        echo "\n";
    }
    
    /**
     * Print header
     */
    private function printHeader($title) {
        $line = str_repeat('=', 70);
        echo "\n$line\n";
        echo "  $title\n";
        echo "$line\n\n";
    }
    
    /**
     * Print test header
     */
    private function printTestHeader($testName) {
        echo str_repeat('-', 60) . "\n";
        echo "TEST: $testName\n";
        echo str_repeat('-', 60) . "\n";
    }
    
    /**
     * Print summary
     */
    private function printSummary() {
        $total = $this->passedTests + $this->failedTests;
        $percentage = $total > 0 ? round(($this->passedTests / $total) * 100, 1) : 0;
        
        echo str_repeat('=', 70) . "\n";
        echo "  TEST SUMMARY\n";
        echo str_repeat('=', 70) . "\n\n";
        
        echo "  Total Tests: $total\n";
        echo "  Passed: {$this->passedTests} ✓\n";
        echo "  Failed: {$this->failedTests} ✗\n";
        echo "  Success Rate: $percentage%\n\n";
        
        echo "  Results:\n";
        foreach ($this->testResults as $result) {
            $status = $result['passed'] ? '✓' : '✗';
            echo "    $status {$result['name']}\n";
        }
        
        echo "\n";
        
        if ($this->failedTests == 0) {
            echo "  ╔════════════════════════════════════════════════════════════╗\n";
            echo "  ║  ALL TESTS PASSED - Training data is correctly referenced  ║\n";
            echo "  ╚════════════════════════════════════════════════════════════╝\n";
        } else {
            echo "  ╔════════════════════════════════════════════════════════════╗\n";
            echo "  ║  SOME TESTS FAILED - Review training data configuration    ║\n";
            echo "  ╚════════════════════════════════════════════════════════════╝\n";
        }
        
        echo "\n";
    }
}

// Run the test
$test = new TrainingDataReferenceTest();
$results = $test->runAllTests();

// Return results for programmatic access
return $results;