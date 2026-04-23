<?php
// classes/PriorityClassifier/PriorityIntegration.php

require_once __DIR__ . '/EnhancedPriorityClassifier.php';
require_once __DIR__ . '/../../config/database.php';

class PriorityIntegration {
    private $db;
    private $classifier;
    private $useEnhanced = true; // Use enhanced classifier by default
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        
        // Load the trained classifier
        $this->loadClassifier();
    }
    
    /**
     * Load the trained classifier model
     */
    private function loadClassifier() {
        if ($this->useEnhanced) {
            $this->classifier = new EnhancedPriorityClassifier();
            // Try to load saved model, if not available, train new one
            if (!$this->classifier->loadModel()) {
                $this->classifier->loadTrainingData();
                $this->classifier->train();
                $this->classifier->saveModel();
            }
        } else {
            require_once __DIR__ . '/PriorityClassifier.php';
            $this->classifier = new PriorityClassifier();
            if (!$this->classifier->loadModel()) {
                $this->classifier->loadTrainingData();
                $this->classifier->train();
                $this->classifier->saveModel();
            }
        }
    }
    
    /**
     * Classify a new complaint and update database
     */
    public function classifyComplaint($complaintId, $title, $description, $categoryId = null) {
        try {
            // Get prediction from classifier
            $result = $this->classifier->predict($title, $description);
            
            // Extract results
            $priority = $result['priority'];
            $confidence = $result['confidence'];
            $similarComplaints = isset($result['similar_complaints']) ? $result['similar_complaints'] : [];
            $featureAnalysis = isset($result['feature_analysis']) ? $result['feature_analysis'] : [];
            
            // Prepare analysis data for storage
            $analysisData = [
                'similar_complaints' => $similarComplaints,
                'feature_analysis' => $featureAnalysis,
                'classification_timestamp' => date('Y-m-d H:i:s'),
                'classifier_version' => $this->useEnhanced ? 'enhanced_v1' : 'basic_v1'
            ];
            
            // Update complaint with computed priority
            $updateQuery = "UPDATE complaints 
                           SET computed_priority = :priority,
                               priority_confidence = :confidence,
                               priority_analysis = :analysis,
                               priority_computed_at = NOW()
                           WHERE id = :complaint_id";
            
            $stmt = $this->db->prepare($updateQuery);
            $stmt->bindParam(':priority', $priority);
            $stmt->bindParam(':confidence', $confidence);
            $stmt->bindValue(':analysis', json_encode($analysisData));
            $stmt->bindParam(':complaint_id', $complaintId);
            $stmt->execute();
            
            // Log classification
            $this->logClassification($complaintId, $title, $description, $priority, $confidence, $analysisData);
            
            return [
                'success' => true,
                'priority' => $priority,
                'confidence' => $confidence,
                'analysis' => $analysisData
            ];
            
        } catch (Exception $e) {
            // Log error
            error_log("Classification failed for complaint #$complaintId: " . $e->getMessage());
            
            // Return default priority if classification fails
            return [
                'success' => false,
                'priority' => 'medium',
                'confidence' => 0,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Log classification for audit trail
     */
    private function logClassification($complaintId, $title, $description, $priority, $confidence, $analysisData) {
        try {
            $logQuery = "INSERT INTO priority_classification_log 
                        (complaint_id, classified_at, title_analyzed, description_analyzed, 
                         computed_priority, confidence_score, similar_complaints, 
                         features_extracted, algorithm_version)
                        VALUES 
                        (:complaint_id, NOW(), :title, :description, 
                         :priority, :confidence, :similar, 
                         :features, :version)";
            
            $stmt = $this->db->prepare($logQuery);
            $stmt->bindParam(':complaint_id', $complaintId);
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':priority', $priority);
            $stmt->bindParam(':confidence', $confidence);
            $stmt->bindValue(':similar', json_encode($analysisData['similar_complaints']));
            $stmt->bindValue(':features', json_encode($analysisData['feature_analysis']));
            $stmt->bindValue(':version', $analysisData['classifier_version']);
            $stmt->execute();
        } catch (Exception $e) {
            // Log error but don't fail the main process
            error_log("Failed to log classification: " . $e->getMessage());
        }
    }
    
    /**
     * Handle admin override of priority
     */
    public function overridePriority($complaintId, $newPriority, $reason, $adminId) {
        try {
            // Get current priority for learning feedback
            $query = "SELECT computed_priority FROM complaints WHERE id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $complaintId);
            $stmt->execute();
            $currentData = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($currentData) {
                $originalPriority = $currentData['computed_priority'];
                
                // Update complaint with override
                $updateQuery = "UPDATE complaints 
                               SET priority_override = :new_priority,
                                   override_reason = :reason,
                                   override_by = :admin_id
                               WHERE id = :complaint_id";
                
                $stmt = $this->db->prepare($updateQuery);
                $stmt->bindParam(':new_priority', $newPriority);
                $stmt->bindParam(':reason', $reason);
                $stmt->bindParam(':admin_id', $adminId);
                $stmt->bindParam(':complaint_id', $complaintId);
                $stmt->execute();
                
                // Record learning feedback for future improvement
                $this->recordLearningFeedback($complaintId, $originalPriority, $newPriority, $adminId, $reason);
                
                return ['success' => true];
            }
            
            return ['success' => false, 'error' => 'Complaint not found'];
            
        } catch (Exception $e) {
            error_log("Override priority failed: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Record learning feedback for model improvement
     */
    private function recordLearningFeedback($complaintId, $originalPriority, $correctedPriority, $correctedBy, $reason) {
        try {
            $query = "INSERT INTO priority_learning_feedback 
                     (complaint_id, original_priority, corrected_priority, 
                      corrected_by, correction_reason, created_at)
                     VALUES 
                     (:complaint_id, :original, :corrected, 
                      :by, :reason, NOW())";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':complaint_id', $complaintId);
            $stmt->bindParam(':original', $originalPriority);
            $stmt->bindParam(':corrected', $correctedPriority);
            $stmt->bindParam(':by', $correctedBy);
            $stmt->bindParam(':reason', $reason);
            $stmt->execute();
            
            // Check if we should add this to training data
            $this->considerForTraining($complaintId, $correctedPriority);
            
        } catch (Exception $e) {
            error_log("Failed to record learning feedback: " . $e->getMessage());
        }
    }
    
    /**
     * Consider adding corrected complaint to training data
     */
    private function considerForTraining($complaintId, $correctedPriority) {
        try {
            // Get complaint details
            $query = "SELECT title, description, category_id FROM complaints WHERE id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $complaintId);
            $stmt->execute();
            $complaint = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($complaint) {
                // Check if this correction has happened multiple times
                $checkQuery = "SELECT COUNT(*) as correction_count 
                              FROM priority_learning_feedback 
                              WHERE complaint_id IN (
                                  SELECT id FROM complaints 
                                  WHERE title LIKE :title_pattern
                              )";
                
                $stmt = $this->db->prepare($checkQuery);
                $titlePattern = '%' . substr($complaint['title'], 0, 20) . '%';
                $stmt->bindParam(':title_pattern', $titlePattern);
                $stmt->execute();
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // If similar complaints have been corrected 3+ times, add to training data
                if ($result['correction_count'] >= 3) {
                    $this->addToTrainingData($complaint['title'], $complaint['description'], 
                                            $complaint['category_id'], $correctedPriority);
                }
            }
        } catch (Exception $e) {
            error_log("considerForTraining failed: " . $e->getMessage());
        }
    }
    
    /**
     * Add a complaint to training data for future model improvement
     */
    private function addToTrainingData($title, $description, $categoryId, $priority) {
        try {
            // Check if similar training data already exists
            $checkQuery = "SELECT id FROM complaint_training_data 
                          WHERE title = :title AND description = :description";
            $stmt = $this->db->prepare($checkQuery);
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':description', $description);
            $stmt->execute();
            
            if ($stmt->rowCount() == 0) {
                // Add to training data
                $insertQuery = "INSERT INTO complaint_training_data 
                              (title, description, category_id, expected_priority, 
                               is_active, created_at, added_by)
                              VALUES 
                              (:title, :description, :category_id, :priority, 
                               1, NOW(), 1)";
                
                $stmt = $this->db->prepare($insertQuery);
                $stmt->bindParam(':title', $title);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':category_id', $categoryId);
                $stmt->bindParam(':priority', $priority);
                $stmt->execute();
                
                // Mark for retraining
                $this->markForRetraining();
            }
        } catch (Exception $e) {
            error_log("addToTrainingData failed: " . $e->getMessage());
        }
    }
    
    /**
     * Mark that model needs retraining
     */
    private function markForRetraining() {
        // This could trigger a notification or scheduled job
        error_log("Model retraining recommended - new training data added");
    }
    
    /**
     * Get priority badge HTML for display
     */
    public static function getPriorityBadge($priority, $confidence = null, $isOverride = false) {
        $colors = [
            'high' => 'danger',
            'medium' => 'warning', 
            'low' => 'success'
        ];
        
        $color = isset($colors[$priority]) ? $colors[$priority] : 'secondary';
        $badgeText = strtoupper($priority);
        
        if ($isOverride) {
            $badgeText .= ' (Override)';
        } elseif ($confidence !== null) {
            $confidencePercent = round($confidence * 100);
            $badgeText .= " ({$confidencePercent}%)";
        }
        
        return "<span class='badge badge-{$color}'>{$badgeText}</span>";
    }
    
    /**
     * Get priority icon
     */
    public static function getPriorityIcon($priority) {
        $icons = [
            'high' => '🔴',
            'medium' => '🟡',
            'low' => '🟢'
        ];
        
        return isset($icons[$priority]) ? $icons[$priority] : '⚪';
    }
    
    /**
     * Retrain model with updated training data
     */
    public function retrainModel() {
        try {
            // Reload training data and retrain
            $this->classifier->loadTrainingData();
            $this->classifier->train();
            $this->classifier->saveModel();
            
            // Get and store accuracy metrics
            $accuracy = $this->classifier->testAccuracy();
            
            // FIXED: Use INSERT ... ON DUPLICATE KEY UPDATE to handle duplicate dates
            $logQuery = "INSERT INTO classification_metrics 
                        (metric_date, overall_accuracy, created_at)
                        VALUES 
                        (CURDATE(), :accuracy, NOW())
                        ON DUPLICATE KEY UPDATE
                        overall_accuracy = VALUES(overall_accuracy),
                        created_at = NOW()";
            
            $stmt = $this->db->prepare($logQuery);
            $stmt->bindValue(':accuracy', $accuracy['overall_accuracy']);
            $stmt->execute();
            
            return $accuracy;
            
        } catch (Exception $e) {
            error_log("Model retraining failed: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Get classification statistics
     */
    public function getStatistics() {
        try {
            $query = "SELECT 
                        COUNT(*) as total_classifications,
                        AVG(priority_confidence) as avg_confidence,
                        COUNT(CASE WHEN computed_priority = 'high' THEN 1 END) as high_count,
                        COUNT(CASE WHEN computed_priority = 'medium' THEN 1 END) as medium_count,
                        COUNT(CASE WHEN computed_priority = 'low' THEN 1 END) as low_count,
                        COUNT(CASE WHEN priority_override IS NOT NULL THEN 1 END) as override_count
                      FROM complaints 
                      WHERE computed_priority IS NOT NULL";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            error_log("Failed to get statistics: " . $e->getMessage());
            return null;
        }
    }
}
?>