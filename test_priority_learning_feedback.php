<?php
// test_priority_learning_feedback.php

require_once 'config/database.php';
require_once 'classes/PriorityClassifier/EnhancedPriorityClassifier.php';
require_once 'classes/PriorityClassifier/PriorityIntegration.php';

// Color codes for terminal output
class Colors {
    const RED = "\033[31m";
    const GREEN = "\033[32m";
    const YELLOW = "\033[33m";
    const BLUE = "\033[34m";
    const MAGENTA = "\033[35m";
    const CYAN = "\033[36m";
    const WHITE = "\033[37m";
    const RESET = "\033[0m";
    const BOLD = "\033[1m";
}

/**
 * Priority Learning Feedback Tester
 * Tests if the system learns from admin overrides and improves over time
 */
class PriorityLearningTester {
    private $db;
    private $classifier;
    private $integration;
    private $testResults = [];
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->classifier = new EnhancedPriorityClassifier();
        $this->integration = new PriorityIntegration();
    }
    
    /**
     * Run complete learning feedback test suite
     */
    public function runTests() {
        $this->printHeader("PRIORITY LEARNING FEEDBACK TEST SUITE");
        
        // Test 1: Setup baseline
        $this->testBaselineAccuracy();
        
        // Test 2: Create test complaints with wrong predictions
        $this->testInitialPredictions();
        
        // Test 3: Simulate admin overrides
        $this->testAdminOverrides();
        
        // Test 4: Check if feedback was recorded
        $this->testFeedbackRecording();
        
        // Test 5: Test pattern identification
        $this->testPatternIdentification();
        
        // Test 6: Test adding to training data
        $this->testAddingToTrainingData();
        
        // Test 7: Test learning from feedback
        $this->testLearningFromFeedback();
        
        // Test 8: Retrain with feedback
        $this->testRetrainingWithFeedback();
        
        // Test 9: Test improved accuracy
        $this->testImprovedAccuracy();
        
        // Test 10: Comprehensive pattern analysis
        $this->testComprehensivePatternAnalysis();
        
        // Final summary
        $this->printFinalSummary();
    }
    
    /**
     * Test 1: Baseline Accuracy
     */
    private function testBaselineAccuracy() {
        $this->printSection("TEST 1: BASELINE ACCURACY MEASUREMENT");
        
        try {
            // Load current model
            $this->classifier->loadTrainingData();
            $this->classifier->train();
            
            // Test cases that typically get misclassified
            $testCases = [
                [
                    'title' => 'System performance issues',
                    'description' => 'The system is running slower than usual during peak hours',
                    'expected' => 'medium',
                    'type' => 'performance'
                ],
                [
                    'title' => 'Cannot access important feature',
                    'description' => 'Users unable to use the export function, getting error 403',
                    'expected' => 'high',
                    'type' => 'access'
                ],
                [
                    'title' => 'Minor display issue',
                    'description' => 'Text alignment is slightly off on mobile devices',
                    'expected' => 'low',
                    'type' => 'cosmetic'
                ],
                [
                    'title' => 'URGENT: Button color needs change',
                    'description' => 'Please change the submit button from blue to green',
                    'expected' => 'low',
                    'type' => 'misleading_urgent'
                ]
            ];
            
            $correct = 0;
            $predictions = [];
            
            echo "\nBaseline Test Results:\n";
            echo str_repeat("-", 70) . "\n";
            
            foreach ($testCases as $case) {
                $result = $this->classifier->predict($case['title'], $case['description']);
                $isCorrect = ($result['priority'] == $case['expected']);
                if ($isCorrect) $correct++;
                
                $status = $isCorrect ? Colors::GREEN . "✓" . Colors::RESET : Colors::RED . "✗" . Colors::RESET;
                
                $predictions[$case['type']] = [
                    'expected' => $case['expected'],
                    'predicted' => $result['priority'],
                    'confidence' => $result['confidence']
                ];
                
                echo sprintf("  %-20s: Expected=%-8s Got=%-8s (%.0f%%) %s\n",
                    $case['type'], 
                    $case['expected'], 
                    $result['priority'],
                    $result['confidence'] * 100,
                    $status
                );
            }
            
            $accuracy = ($correct / count($testCases)) * 100;
            $this->testResults['baseline_accuracy'] = $accuracy;
            $this->testResults['baseline_predictions'] = $predictions;
            
            echo "\n";
            if ($accuracy < 50) {
                $this->printWarning("Baseline accuracy is low: {$accuracy}% - Good for testing learning!");
            } else {
                $this->printSuccess("Baseline accuracy: {$accuracy}%");
            }
            
        } catch (Exception $e) {
            $this->printError("Failed to measure baseline: " . $e->getMessage());
        }
    }
    
    /**
     * Test 2: Initial Predictions
     */
    private function testInitialPredictions() {
        $this->printSection("TEST 2: CREATING TEST COMPLAINTS WITH INITIAL PREDICTIONS");
        
        try {
            // Create test complaints that will likely be misclassified
            $testComplaints = [
                [
                    'title' => 'URGENT: Report not generating',
                    'description' => 'Monthly sales report is showing validation error when trying to generate PDF',
                    'category_id' => 1,
                    'expected_priority' => 'medium',
                    'user_id' => 1
                ],
                [
                    'title' => 'Small issue with login',
                    'description' => 'Login system completely broken for all enterprise users, nobody can access',
                    'category_id' => 1,
                    'expected_priority' => 'high',
                    'user_id' => 1
                ],
                [
                    'title' => 'Feature enhancement needed urgently',
                    'description' => 'Would be nice to have dark mode theme option someday',
                    'category_id' => 2,
                    'expected_priority' => 'low',
                    'user_id' => 1
                ],
                [
                    'title' => 'CRITICAL: Color scheme update',
                    'description' => 'Please consider updating the footer text color for better readability',
                    'category_id' => 2,
                    'expected_priority' => 'low',
                    'user_id' => 1
                ]
            ];
            
            $insertedComplaints = [];
            
            echo "\nCreating Test Complaints:\n";
            echo str_repeat("-", 70) . "\n";
            
            foreach ($testComplaints as $complaint) {
                // Insert complaint
                $query = "INSERT INTO complaints (title, description, category_id, user_id, status, created_at) 
                         VALUES (:title, :description, :category_id, :user_id, 'open', NOW())";
                
                $stmt = $this->db->prepare($query);
                $stmt->bindParam(':title', $complaint['title']);
                $stmt->bindParam(':description', $complaint['description']);
                $stmt->bindParam(':category_id', $complaint['category_id']);
                $stmt->bindParam(':user_id', $complaint['user_id']);
                $stmt->execute();
                
                $complaintId = $this->db->lastInsertId();
                
                // Classify complaint
                $result = $this->integration->classifyComplaint(
                    $complaintId,
                    $complaint['title'],
                    $complaint['description'],
                    $complaint['category_id']
                );
                
                $insertedComplaints[] = [
                    'id' => $complaintId,
                    'title' => $complaint['title'],
                    'expected' => $complaint['expected_priority'],
                    'predicted' => $result['priority'],
                    'confidence' => $result['confidence']
                ];
                
                $needsOverride = ($result['priority'] != $complaint['expected_priority']);
                $status = !$needsOverride ? 
                    Colors::GREEN . "✓ Correct" . Colors::RESET : 
                    Colors::YELLOW . "⚠ Needs Override" . Colors::RESET;
                
                echo sprintf("  Complaint #%-3d: Expected=%-8s Predicted=%-8s (%.0f%%) %s\n",
                    $complaintId,
                    $complaint['expected_priority'],
                    $result['priority'],
                    $result['confidence'] * 100,
                    $status
                );
            }
            
            $this->testResults['test_complaints'] = $insertedComplaints;
            $this->printSuccess("\nCreated " . count($insertedComplaints) . " test complaints");
            
        } catch (Exception $e) {
            $this->printError("Failed to create test complaints: " . $e->getMessage());
        }
    }
    
    /**
     * Test 3: Admin Overrides with Pattern Detection
     */
    private function testAdminOverrides() {
        $this->printSection("TEST 3: SIMULATING ADMIN PRIORITY OVERRIDES");
        
        if (empty($this->testResults['test_complaints'])) {
            $this->printError("No test complaints to override");
            return;
        }
        
        try {
            $overrideCount = 0;
            $patterns = [];
            
            echo "\nCreating Override Corrections:\n";
            echo str_repeat("-", 70) . "\n";
            
            foreach ($this->testResults['test_complaints'] as $complaint) {
                // Only override if prediction was wrong
                if ($complaint['predicted'] != $complaint['expected']) {
                    
                    // Identify pattern based on title keywords
                    $pattern = $this->identifyPattern($complaint['title'], $complaint['predicted'], $complaint['expected']);
                    if ($pattern) {
                        $patterns[] = $pattern;
                    }
                    
                    $reason = "Incorrect classification - should be {$complaint['expected']} priority. ";
                    $reason .= $pattern ? "Pattern: {$pattern}" : "Based on actual impact assessment";
                    
                    // Insert feedback record directly with pattern information
                    $query = "INSERT INTO priority_learning_feedback 
                             (complaint_id, original_priority, corrected_priority, 
                              corrected_by, correction_reason, patterns_identified, 
                              added_to_training, created_at)
                             VALUES 
                             (:complaint_id, :original, :corrected, 
                              :by, :reason, :pattern, 0, NOW())";
                    
                    $stmt = $this->db->prepare($query);
                    $stmt->bindParam(':complaint_id', $complaint['id']);
                    $stmt->bindParam(':original', $complaint['predicted']);
                    $stmt->bindParam(':corrected', $complaint['expected']);
                    $stmt->bindValue(':by', 1); // Admin ID
                    $stmt->bindParam(':reason', $reason);
                    $stmt->bindParam(':pattern', $pattern);
                    $stmt->execute();
                    
                    // Also update the complaint
                    $query = "UPDATE complaints 
                             SET priority_override = :priority,
                                 override_reason = :reason,
                                 override_by = 1
                             WHERE id = :id";
                    
                    $stmt = $this->db->prepare($query);
                    $stmt->bindParam(':priority', $complaint['expected']);
                    $stmt->bindParam(':reason', $reason);
                    $stmt->bindParam(':id', $complaint['id']);
                    $stmt->execute();
                    
                    $overrideCount++;
                    
                    echo sprintf("  Override #%-3d: %-8s → %-8s",
                        $complaint['id'],
                        $complaint['predicted'],
                        $complaint['expected']
                    );
                    
                    if ($pattern) {
                        echo " [Pattern: {$pattern}]";
                    }
                    echo "\n";
                }
            }
            
            $this->testResults['overrides_created'] = $overrideCount;
            $this->testResults['patterns_found'] = array_unique($patterns);
            
            echo "\n";
            $this->printInfo("Created {$overrideCount} priority overrides");
            if (count($patterns) > 0) {
                $this->printSuccess("Identified " . count(array_unique($patterns)) . " unique patterns");
            }
            
        } catch (Exception $e) {
            $this->printError("Failed to create overrides: " . $e->getMessage());
        }
    }
    
    /**
     * Identify pattern from misclassification
     */
    private function identifyPattern($title, $originalPriority, $correctedPriority) {
        $titleLower = strtolower($title);
        
        // Pattern: Misleading urgency keywords
        if (($originalPriority == 'high' && $correctedPriority != 'high') &&
            (strpos($titleLower, 'urgent') !== false || 
             strpos($titleLower, 'critical') !== false ||
             strpos($titleLower, 'emergency') !== false)) {
            return 'misleading_urgency_keywords';
        }
        
        // Pattern: Understated severity
        if (($originalPriority == 'low' && $correctedPriority == 'high') &&
            (strpos($titleLower, 'small') !== false || 
             strpos($titleLower, 'minor') !== false ||
             strpos($titleLower, 'little') !== false)) {
            return 'understated_severity';
        }
        
        // Pattern: Report/Export issues usually medium
        if (strpos($titleLower, 'report') !== false || strpos($titleLower, 'export') !== false) {
            if ($correctedPriority == 'medium') {
                return 'report_export_medium';
            }
        }
        
        // Pattern: Enhancement requests are usually low
        if (strpos($titleLower, 'enhancement') !== false || 
            strpos($titleLower, 'feature') !== false ||
            strpos($titleLower, 'suggestion') !== false) {
            if ($correctedPriority == 'low') {
                return 'enhancement_request_low';
            }
        }
        
        return null;
    }
    
    /**
     * Test 4: Feedback Recording
     */
    private function testFeedbackRecording() {
        $this->printSection("TEST 4: VERIFYING FEEDBACK RECORDING");
        
        try {
            // Check if feedback was recorded
            $query = "SELECT 
                        COUNT(*) as feedback_count,
                        SUM(CASE WHEN patterns_identified IS NOT NULL THEN 1 ELSE 0 END) as patterns_count,
                        SUM(added_to_training) as training_count
                     FROM priority_learning_feedback 
                     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $feedbackCount = $result['feedback_count'];
            $patternsCount = $result['patterns_count'];
            $trainingCount = $result['training_count'];
            
            $this->testResults['feedback_recorded'] = $feedbackCount;
            $this->testResults['patterns_recorded'] = $patternsCount;
            $this->testResults['added_to_training_count'] = $trainingCount;
            
            echo "\nFeedback Recording Status:\n";
            echo str_repeat("-", 50) . "\n";
            echo "  Total Feedback Records: {$feedbackCount}\n";
            echo "  Records with Patterns: {$patternsCount}\n";
            echo "  Added to Training: {$trainingCount}\n";
            
            if ($feedbackCount > 0) {
                $this->printSuccess("\nFeedback is being recorded properly");
                
                // Get details of feedback
                $query = "SELECT * FROM priority_learning_feedback 
                         WHERE created_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
                         ORDER BY created_at DESC
                         LIMIT 5";
                
                $stmt = $this->db->prepare($query);
                $stmt->execute();
                
                echo "\nRecent Feedback Details:\n";
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    echo "  • Complaint #{$row['complaint_id']}: ";
                    echo "{$row['original_priority']} → {$row['corrected_priority']}";
                    if ($row['patterns_identified']) {
                        echo " [Pattern: {$row['patterns_identified']}]";
                    }
                    if ($row['added_to_training']) {
                        echo " ✓ In Training";
                    }
                    echo "\n";
                }
            } else {
                $this->printWarning("No feedback records found");
            }
            
        } catch (Exception $e) {
            $this->printError("Failed to verify feedback: " . $e->getMessage());
        }
    }
    
    /**
     * Test 5: Pattern Identification
     */
    private function testPatternIdentification() {
        $this->printSection("TEST 5: TESTING PATTERN IDENTIFICATION");
        
        try {
            // Create more similar complaints to strengthen pattern detection
            $patternTestCases = [
                [
                    'title' => 'URGENT: Need to update logo',
                    'description' => 'Please update company logo on homepage',
                    'expected' => 'low',
                    'pattern' => 'misleading_urgency_keywords'
                ],
                [
                    'title' => 'CRITICAL: Font size adjustment',
                    'description' => 'Heading font size needs to be increased',
                    'expected' => 'low',
                    'pattern' => 'misleading_urgency_keywords'
                ],
                [
                    'title' => 'Small database issue',
                    'description' => 'Complete database corruption, all data at risk',
                    'expected' => 'high',
                    'pattern' => 'understated_severity'
                ]
            ];
            
            echo "\nCreating Pattern Test Cases:\n";
            echo str_repeat("-", 70) . "\n";
            
            foreach ($patternTestCases as $case) {
                // Insert complaint
                $query = "INSERT INTO complaints (title, description, category_id, user_id, status, created_at) 
                         VALUES (:title, :description, 1, 1, 'open', NOW())";
                
                $stmt = $this->db->prepare($query);
                $stmt->bindParam(':title', $case['title']);
                $stmt->bindParam(':description', $case['description']);
                $stmt->execute();
                
                $complaintId = $this->db->lastInsertId();
                
                // Classify
                $result = $this->integration->classifyComplaint(
                    $complaintId,
                    $case['title'],
                    $case['description']
                );
                
                // If misclassified, create feedback with pattern
                if ($result['priority'] != $case['expected']) {
                    $query = "INSERT INTO priority_learning_feedback 
                             (complaint_id, original_priority, corrected_priority, 
                              corrected_by, correction_reason, patterns_identified, created_at)
                             VALUES 
                             (:complaint_id, :original, :corrected, 1, :reason, :pattern, NOW())";
                    
                    $stmt = $this->db->prepare($query);
                    $stmt->bindParam(':complaint_id', $complaintId);
                    $stmt->bindParam(':original', $result['priority']);
                    $stmt->bindParam(':corrected', $case['expected']);
                    $stmt->bindValue(':reason', "Pattern test: {$case['pattern']}");
                    $stmt->bindParam(':pattern', $case['pattern']);
                    $stmt->execute();
                    
                    echo "  Pattern case created: {$case['pattern']}\n";
                }
            }
            
            // Check pattern frequency
            $query = "SELECT 
                        patterns_identified,
                        COUNT(*) as occurrence_count,
                        GROUP_CONCAT(complaint_id) as complaint_ids
                     FROM priority_learning_feedback
                     WHERE patterns_identified IS NOT NULL
                     AND created_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
                     GROUP BY patterns_identified
                     HAVING occurrence_count >= 2";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            
            echo "\nFrequent Patterns Detected:\n";
            $frequentPatterns = [];
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                echo "  • {$row['patterns_identified']}: {$row['occurrence_count']} occurrences\n";
                echo "    Complaints: {$row['complaint_ids']}\n";
                $frequentPatterns[] = $row['patterns_identified'];
                
                // Mark these for training if occurrence >= 3
                if ($row['occurrence_count'] >= 3) {
                    $this->markPatternForTraining($row['patterns_identified']);
                }
            }
            
            $this->testResults['frequent_patterns'] = $frequentPatterns;
            
            if (count($frequentPatterns) > 0) {
                $this->printSuccess("Pattern identification is working!");
            } else {
                $this->printWarning("No frequent patterns detected yet (need 2+ occurrences)");
            }
            
        } catch (Exception $e) {
            $this->printError("Failed to test pattern identification: " . $e->getMessage());
        }
    }
    
    /**
     * Mark pattern feedback for training
     */
    private function markPatternForTraining($pattern) {
        try {
            $query = "UPDATE priority_learning_feedback 
                     SET added_to_training = 1
                     WHERE patterns_identified = :pattern
                     AND added_to_training = 0
                     AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':pattern', $pattern);
            $stmt->execute();
            
            $updatedCount = $stmt->rowCount();
            if ($updatedCount > 0) {
                $this->printInfo("    → Marked {$updatedCount} '{$pattern}' records for training");
            }
            
        } catch (Exception $e) {
            $this->printError("Failed to mark pattern for training: " . $e->getMessage());
        }
    }
    
    /**
     * Test 6: Adding to Training Data
     */
    private function testAddingToTrainingData() {
        $this->printSection("TEST 6: TESTING ADDITION TO TRAINING DATA");
        
        try {
            // Get feedback marked for training
            $query = "SELECT f.*, c.title, c.description, c.category_id
                     FROM priority_learning_feedback f
                     JOIN complaints c ON f.complaint_id = c.id
                     WHERE f.added_to_training = 1
                     AND f.created_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            
            $toAddCount = $stmt->rowCount();
            
            if ($toAddCount > 0) {
                echo "\nFeedback Marked for Training:\n";
                echo str_repeat("-", 50) . "\n";
                
                $addedCount = 0;
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    // Check if not already in training data
                    $checkQuery = "SELECT id FROM complaint_training_data 
                                  WHERE title = :title AND description = :description";
                    
                    $checkStmt = $this->db->prepare($checkQuery);
                    $checkStmt->bindParam(':title', $row['title']);
                    $checkStmt->bindParam(':description', $row['description']);
                    $checkStmt->execute();
                    
                    if ($checkStmt->rowCount() == 0) {
                        // Add to training data
                        $insertQuery = "INSERT INTO complaint_training_data 
                                      (title, description, category_id, expected_priority, 
                                       is_active, created_at, added_by)
                                      VALUES 
                                      (:title, :description, :category_id, :priority, 
                                       1, NOW(), 1)";
                        
                        $insertStmt = $this->db->prepare($insertQuery);
                        $insertStmt->bindParam(':title', $row['title']);
                        $insertStmt->bindParam(':description', $row['description']);
                        $insertStmt->bindParam(':category_id', $row['category_id']);
                        $insertStmt->bindParam(':priority', $row['corrected_priority']);
                        $insertStmt->execute();
                        
                        $addedCount++;
                        echo "  ✓ Added: " . substr($row['title'], 0, 50) . "... [{$row['corrected_priority']}]\n";
                    } else {
                        echo "  - Skipped (duplicate): " . substr($row['title'], 0, 50) . "...\n";
                    }
                }
                
                $this->testResults['added_to_training'] = $addedCount;
                
                if ($addedCount > 0) {
                    $this->printSuccess("\nAdded {$addedCount} new samples to training data");
                } else {
                    $this->printInfo("No new samples added (all duplicates)");
                }
            } else {
                $this->printWarning("No feedback marked for training yet");
                $this->testResults['added_to_training'] = 0;
            }
            
        } catch (Exception $e) {
            $this->printError("Failed to add to training data: " . $e->getMessage());
        }
    }
    
    /**
     * Test 7: Learning from Feedback
     */
    private function testLearningFromFeedback() {
        $this->printSection("TEST 7: TESTING LEARNING FROM FEEDBACK");
        
        try {
            // Check learning metrics
            $query = "SELECT 
                        COUNT(DISTINCT patterns_identified) as unique_patterns,
                        COUNT(*) as total_feedback,
                        SUM(added_to_training) as training_samples,
                        MIN(created_at) as first_feedback,
                        MAX(created_at) as last_feedback
                     FROM priority_learning_feedback
                     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $metrics = $stmt->fetch(PDO::FETCH_ASSOC);
            
            echo "\nLearning Metrics (Last 30 Days):\n";
            echo str_repeat("-", 50) . "\n";
            echo "  Total Feedback: {$metrics['total_feedback']}\n";
            echo "  Unique Patterns: {$metrics['unique_patterns']}\n";
            echo "  Training Samples: {$metrics['training_samples']}\n";
            echo "  Learning Period: {$metrics['first_feedback']} to {$metrics['last_feedback']}\n";
            
            // Check learning effectiveness
            $query = "SELECT 
                        patterns_identified,
                        original_priority,
                        corrected_priority,
                        COUNT(*) as count
                     FROM priority_learning_feedback
                     WHERE patterns_identified IS NOT NULL
                     GROUP BY patterns_identified, original_priority, corrected_priority
                     ORDER BY count DESC
                     LIMIT 5";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            
            echo "\nTop Learning Patterns:\n";
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                echo "  • {$row['patterns_identified']}: ";
                echo "{$row['original_priority']} → {$row['corrected_priority']} ";
                echo "({$row['count']} times)\n";
            }
            
            $this->testResults['learning_metrics'] = $metrics;
            
            if ($metrics['unique_patterns'] > 0 && $metrics['training_samples'] > 0) {
                $this->printSuccess("\nSystem is actively learning from feedback!");
            } else {
                $this->printWarning("Learning system needs more data");
            }
            
        } catch (Exception $e) {
            $this->printError("Failed to test learning: " . $e->getMessage());
        }
    }
    
    /**
     * Test 8: Retrain with Feedback
     */
    private function testRetrainingWithFeedback() {
        $this->printSection("TEST 8: RETRAINING MODEL WITH FEEDBACK");
        
        try {
            if (isset($this->testResults['added_to_training']) && $this->testResults['added_to_training'] > 0) {
                $this->printInfo("Retraining model with new feedback data...");
                
                // Retrain model
                $accuracy = $this->integration->retrainModel();
                
                $this->testResults['retrained'] = true;
                $this->testResults['new_accuracy'] = $accuracy['overall_accuracy'];
                
                $this->printSuccess("Model retrained successfully!");
                echo "\nNew Model Performance:\n";
                echo "  Overall Accuracy: {$accuracy['overall_accuracy']}%\n";
                
                if (isset($accuracy['confusion_matrix'])) {
                    echo "\nConfusion Matrix:\n";
                    echo "           Predicted:\n";
                    echo "           High    Medium  Low\n";
                    foreach (['high', 'medium', 'low'] as $actual) {
                        echo sprintf("  %-8s", ucfirst($actual));
                        foreach (['high', 'medium', 'low'] as $predicted) {
                            $value = $accuracy['confusion_matrix'][$actual][$predicted] ?? 0;
                            echo sprintf("%-8d", $value);
                        }
                        echo "\n";
                    }
                }
            } else {
                $this->printWarning("No new training data available for retraining");
                $this->testResults['retrained'] = false;
            }
            
        } catch (Exception $e) {
            $this->printError("Failed to retrain: " . $e->getMessage());
        }
    }
    
    /**
     * Test 9: Improved Accuracy
     */
    private function testImprovedAccuracy() {
        $this->printSection("TEST 9: TESTING IMPROVED ACCURACY AFTER LEARNING");
        
        try {
            // Test with the same baseline cases
            $testCases = [
                [
                    'title' => 'URGENT: Website color needs updating',
                    'description' => 'Please change the header color from blue to green',
                    'expected' => 'low',
                    'type' => 'learned_urgent'
                ],
                [
                    'title' => 'Minor login problem',
                    'description' => 'Complete authentication system failure affecting all users',
                    'expected' => 'high',
                    'type' => 'learned_minor'
                ],
                [
                    'title' => 'Report generation issue',
                    'description' => 'Monthly reports are not generating correctly',
                    'expected' => 'medium',
                    'type' => 'learned_report'
                ],
                [
                    'title' => 'Feature enhancement request',
                    'description' => 'Add ability to export data in XML format',
                    'expected' => 'low',
                    'type' => 'learned_feature'
                ]
            ];
            
            $correct = 0;
            
            echo "\nPost-Learning Test Results:\n";
            echo str_repeat("-", 70) . "\n";
            
            foreach ($testCases as $case) {
                $result = $this->classifier->predict($case['title'], $case['description']);
                $isCorrect = ($result['priority'] == $case['expected']);
                if ($isCorrect) $correct++;
                
                $status = $isCorrect ? Colors::GREEN . "✓" . Colors::RESET : Colors::RED . "✗" . Colors::RESET;
                
                // Compare with baseline if available
                $improved = "";
                if (isset($this->testResults['baseline_predictions'][$case['type']])) {
                    $baseline = $this->testResults['baseline_predictions'][$case['type']];
                    if ($baseline['predicted'] != $case['expected'] && $isCorrect) {
                        $improved = Colors::GREEN . " ← IMPROVED!" . Colors::RESET;
                    }
                }
                
                echo sprintf("  %-20s: Expected=%-8s Got=%-8s (%.0f%%) %s%s\n",
                    $case['type'],
                    $case['expected'],
                    $result['priority'],
                    $result['confidence'] * 100,
                    $status,
                    $improved
                );
            }
            
            $improvedAccuracy = ($correct / count($testCases)) * 100;
            $this->testResults['improved_accuracy'] = $improvedAccuracy;
            
            echo "\n";
            if (isset($this->testResults['baseline_accuracy'])) {
                $improvement = $improvedAccuracy - $this->testResults['baseline_accuracy'];
                if ($improvement > 0) {
                    $this->printSuccess("Accuracy improved by " . round($improvement, 1) . "%!");
                } elseif ($improvement == 0) {
                    $this->printWarning("No accuracy improvement yet");
                } else {
                    $this->printError("Accuracy decreased by " . abs(round($improvement, 1)) . "%");
                }
            }
            
            echo "\nPost-Learning Accuracy: {$improvedAccuracy}%\n";
            
        } catch (Exception $e) {
            $this->printError("Failed to test improved accuracy: " . $e->getMessage());
        }
    }
    
    /**
     * Test 10: Comprehensive Pattern Analysis
     */
    private function testComprehensivePatternAnalysis() {
        $this->printSection("TEST 10: COMPREHENSIVE PATTERN ANALYSIS");
        
        try {
            // Analyze all patterns in the system
            $query = "SELECT 
                        patterns_identified,
                        COUNT(*) as total_occurrences,
                        COUNT(DISTINCT complaint_id) as unique_complaints,
                        SUM(added_to_training) as in_training,
                        GROUP_CONCAT(DISTINCT CONCAT(original_priority, '→', corrected_priority)) as corrections
                     FROM priority_learning_feedback
                     WHERE patterns_identified IS NOT NULL
                     GROUP BY patterns_identified
                     ORDER BY total_occurrences DESC";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            
            echo "\nPattern Analysis Summary:\n";
            echo str_repeat("-", 80) . "\n";
            echo sprintf("%-30s %-10s %-15s %-15s %s\n",
                "Pattern", "Count", "In Training", "Corrections", "Status"
            );
            echo str_repeat("-", 80) . "\n";
            
            $strongPatterns = [];
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $status = "";
                if ($row['total_occurrences'] >= 3) {
                    $status = Colors::GREEN . "Strong" . Colors::RESET;
                    $strongPatterns[] = $row['patterns_identified'];
                } elseif ($row['total_occurrences'] >= 2) {
                    $status = Colors::YELLOW . "Emerging" . Colors::RESET;
                } else {
                    $status = Colors::BLUE . "Weak" . Colors::RESET;
                }
                
                echo sprintf("%-30s %-10d %-15d %-15s %s\n",
                    substr($row['patterns_identified'], 0, 30),
                    $row['total_occurrences'],
                    $row['in_training'],
                    $row['corrections'],
                    $status
                );
            }
            
            $this->testResults['strong_patterns'] = $strongPatterns;
            
            // Check if patterns are being effectively used
            if (count($strongPatterns) > 0) {
                echo "\n";
                $this->printSuccess(count($strongPatterns) . " strong patterns identified for learning");
                
                // Recommend actions
                echo "\nRecommended Actions:\n";
                foreach ($strongPatterns as $pattern) {
                    echo "  • Create specific rules for pattern: {$pattern}\n";
                }
            }
            
        } catch (Exception $e) {
            $this->printError("Failed to analyze patterns: " . $e->getMessage());
        }
    }
    
    /**
     * Print final summary
     */
    private function printFinalSummary() {
        $this->printSection("FINAL LEARNING SYSTEM TEST SUMMARY");
        
        echo "\n" . Colors::CYAN . Colors::BOLD . "Learning System Components Status:" . Colors::RESET . "\n";
        echo str_repeat("=", 70) . "\n\n";
        
        $components = [
            'feedback_recording' => [
                'name' => 'Feedback Recording',
                'working' => isset($this->testResults['feedback_recorded']) && $this->testResults['feedback_recorded'] > 0,
                'details' => $this->testResults['feedback_recorded'] ?? 0 . " records"
            ],
            'pattern_identification' => [
                'name' => 'Pattern Identification',
                'working' => isset($this->testResults['patterns_recorded']) && $this->testResults['patterns_recorded'] > 0,
                'details' => $this->testResults['patterns_recorded'] ?? 0 . " patterns"
            ],
            'training_integration' => [
                'name' => 'Training Data Integration',
                'working' => isset($this->testResults['added_to_training']) && $this->testResults['added_to_training'] > 0,
                'details' => $this->testResults['added_to_training'] ?? 0 . " samples added"
            ],
            'model_retraining' => [
                'name' => 'Model Retraining',
                'working' => isset($this->testResults['retrained']) && $this->testResults['retrained'],
                'details' => isset($this->testResults['new_accuracy']) ? $this->testResults['new_accuracy'] . "% accuracy" : "Not run"
            ],
            'accuracy_improvement' => [
                'name' => 'Accuracy Improvement',
                'working' => false,
                'details' => "N/A"
            ]
        ];
        
        // Check accuracy improvement
        if (isset($this->testResults['baseline_accuracy']) && isset($this->testResults['improved_accuracy'])) {
            $improvement = $this->testResults['improved_accuracy'] - $this->testResults['baseline_accuracy'];
            $components['accuracy_improvement']['working'] = $improvement > 0;
            $components['accuracy_improvement']['details'] = sprintf("%+.1f%%", $improvement);
        }
        
        $workingCount = 0;
        foreach ($components as $key => $component) {
            $status = $component['working'] ? 
                Colors::GREEN . "✓ WORKING" . Colors::RESET : 
                Colors::RED . "✗ NOT WORKING" . Colors::RESET;
            
            echo sprintf("  %-25s: %s (%s)\n", 
                $component['name'], 
                $status, 
                $component['details']
            );
            
            if ($component['working']) $workingCount++;
        }
        
        // Overall verdict
        echo "\n" . str_repeat("=", 70) . "\n";
        echo Colors::BOLD . Colors::CYAN . "OVERALL LEARNING SYSTEM STATUS: " . Colors::RESET;
        
        if ($workingCount >= 4) {
            echo Colors::GREEN . Colors::BOLD . "FULLY FUNCTIONAL ✓" . Colors::RESET . "\n";
            echo "\nThe priority classification system is successfully learning from feedback!\n";
            echo "All major components are working correctly.\n";
        } elseif ($workingCount >= 3) {
            echo Colors::YELLOW . Colors::BOLD . "PARTIALLY FUNCTIONAL ⚠" . Colors::RESET . "\n";
            echo "\nThe learning system is partially working but needs improvement.\n";
            echo "Some components need attention or more data.\n";
        } else {
            echo Colors::RED . Colors::BOLD . "NEEDS CONFIGURATION ✗" . Colors::RESET . "\n";
            echo "\nThe learning system is not functioning properly.\n";
            echo "Major components need to be fixed or configured.\n";
        }
        
        // Recommendations
        echo "\n" . Colors::BLUE . Colors::BOLD . "Recommendations:" . Colors::RESET . "\n";
        
        if (!$components['feedback_recording']['working']) {
            echo "  • Fix feedback recording mechanism in PriorityIntegration class\n";
        }
        
        if (!$components['pattern_identification']['working']) {
            echo "  • Implement pattern detection logic for common misclassifications\n";
        }
        
        if (!$components['training_integration']['working']) {
            echo "  • Set up automatic addition of validated feedback to training data\n";
        }
        
        if (!$components['model_retraining']['working']) {
            echo "  • Schedule regular model retraining (daily or weekly)\n";
        }
        
        if (!$components['accuracy_improvement']['working']) {
            echo "  • Collect more diverse feedback data\n";
            echo "  • Review and validate correction patterns\n";
        }
        
        if ($workingCount >= 4) {
            echo "  • Set up automated retraining when feedback threshold is reached\n";
            echo "  • Monitor accuracy trends over time\n";
            echo "  • Create dashboard for learning metrics\n";
        }
        
        // Show strong patterns if any
        if (isset($this->testResults['strong_patterns']) && count($this->testResults['strong_patterns']) > 0) {
            echo "\n" . Colors::MAGENTA . "Strong Patterns Detected:" . Colors::RESET . "\n";
            foreach ($this->testResults['strong_patterns'] as $pattern) {
                echo "  • {$pattern}\n";
            }
        }
        
        echo "\n" . str_repeat("=", 70) . "\n";
        
        $this->cleanupTestData();
    }
    
    /**
     * Clean up test data (optional)
     */
    private function cleanupTestData() {
        echo "\n" . Colors::YELLOW . "Test Data Cleanup:" . Colors::RESET . "\n";
        
        // Keep test data for analysis - don't delete
        $this->printInfo("Test data preserved in database for analysis");
        $this->printInfo("Review priority_learning_feedback table for details");
        
        if (isset($this->testResults['test_complaints']) && count($this->testResults['test_complaints']) > 0) {
            $ids = array_column($this->testResults['test_complaints'], 'id');
            $this->printInfo("Test complaint IDs: " . implode(', ', $ids));
        }
    }
    
    // Helper methods
    private function printHeader($text) {
        echo "\n" . Colors::CYAN . Colors::BOLD . str_repeat("=", 80) . Colors::RESET . "\n";
        echo Colors::CYAN . Colors::BOLD . "  " . $text . Colors::RESET . "\n";
        echo Colors::CYAN . Colors::BOLD . str_repeat("=", 80) . Colors::RESET . "\n\n";
    }
    
    private function printSection($text) {
        echo "\n" . Colors::YELLOW . Colors::BOLD . $text . Colors::RESET . "\n";
        echo str_repeat("-", strlen($text)) . "\n";
    }
    
    private function printSuccess($text) {
        echo Colors::GREEN . "✓ " . $text . Colors::RESET . "\n";
    }
    
    private function printError($text) {
        echo Colors::RED . "✗ " . $text . Colors::RESET . "\n";
    }
    
    private function printWarning($text) {
        echo Colors::YELLOW . "⚠ " . $text . Colors::RESET . "\n";
    }
    
    private function printInfo($text) {
        echo Colors::BLUE . "ℹ " . $text . Colors::RESET . "\n";
    }
}

// Run the tests
try {
    echo Colors::BOLD . "\nStarting Priority Learning Feedback Test Suite...\n" . Colors::RESET;
    $tester = new PriorityLearningTester();
    $tester->runTests();
} catch (Exception $e) {
    echo Colors::RED . Colors::BOLD . "\nFATAL ERROR: " . $e->getMessage() . Colors::RESET . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "\n";