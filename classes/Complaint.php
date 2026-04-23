<?php
// classes/Complaint.php - Complete Fixed Version with Rejection Support

if (!class_exists('ComplaintStatus')) {
    class ComplaintStatus {
        const UNRESOLVED = 'unresolved';
        const WORK_IN_PROGRESS = 'work_in_progress';
        const RESOLVED = 'resolved';
        const REJECTED = 'rejected';
    }
}

class Complaint {
    private $conn;
    private $table_name = "complaints";
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // ==================== CORE COMPLAINT METHODS ====================
    
    public function getAllComplaints() {
        $query = "SELECT c.*, u.name as user_name, u.email as user_email, 
                         cat.name as category_name, cat.priority as category_priority,
                         (SELECT COUNT(*) FROM complaint_attachments WHERE complaint_id = c.id) as attachment_count,
                         CASE 
                            WHEN c.status = 'unresolved' THEN 'Unresolved'
                            WHEN c.status = 'work_in_progress' THEN 'Work in Progress'
                            WHEN c.status = 'resolved' THEN 'Resolved'
                            WHEN c.status = 'rejected' THEN 'Rejected'
                         END as status_display,
                         c.is_registered,
                         c.registered_at,
                         c.estimated_resolution_date,
                         c.actual_resolution_hours,
                         c.is_rejected,
                         c.rejection_reason
                  FROM " . $this->table_name . " c
                  LEFT JOIN users u ON c.user_id = u.id
                  LEFT JOIN categories cat ON c.category_id = cat.id
                  WHERE c.permanently_deleted = 0
                  ORDER BY 
                    CASE 
                        WHEN c.status = 'resolved' THEN 4
                        WHEN c.status = 'rejected' THEN 3
                        WHEN c.status = 'work_in_progress' THEN 2
                        ELSE 1
                    END,
                    cat.priority = 'high' DESC,
                    cat.priority = 'medium' DESC,
                    cat.priority = 'low' DESC,
                    c.created_at ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getComplaintsByUser($user_id) {
        $query = "SELECT c.*, cat.name as category_name, cat.priority as category_priority,
                         (SELECT COUNT(*) FROM complaint_attachments WHERE complaint_id = c.id) as attachment_count,
                         CASE 
                            WHEN c.status = 'unresolved' THEN 'Unresolved'
                            WHEN c.status = 'work_in_progress' THEN 'Work in Progress'
                            WHEN c.status = 'resolved' THEN 'Resolved'
                            WHEN c.status = 'rejected' THEN 'Rejected'
                         END as status_display,
                         c.is_registered,
                         c.registered_at,
                         c.estimated_resolution_date,
                         c.estimated_resolution_hours,
                         c.actual_resolution_hours,
                         c.is_rejected,
                         c.rejection_reason,
                         c.work_started_at,
                         u.name as registered_by_name
                  FROM " . $this->table_name . " c
                  LEFT JOIN categories cat ON c.category_id = cat.id
                  LEFT JOIN users u ON c.registered_by = u.id
                  WHERE c.user_id = :user_id 
                  AND c.is_deleted = 0
                  ORDER BY c.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function registerComplaint($complaint_id, $admin_id) {
        try {
            $this->conn->beginTransaction();
            
            // Registration should NOT include estimated hours - only registration
            $query = "UPDATE " . $this->table_name . " 
                      SET is_registered = 1, 
                          registered_at = NOW(),
                          registered_by = :admin_id,
                          notification_read = 0,
                          notification_seen = 0
                      WHERE id = :complaint_id 
                      AND is_registered = 0";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':complaint_id', $complaint_id);
            $stmt->bindParam(':admin_id', $admin_id);
            
            if ($stmt->execute()) {
                $this->conn->commit();
                return true;
            }
            
            $this->conn->rollBack();
            return false;
            
        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log("Error registering complaint: " . $e->getMessage());
            return false;
        }
    }
    
    public function rejectComplaint($complaint_id, $rejection_reason, $admin_id) {
        try {
            $this->conn->beginTransaction();
            
            $query = "UPDATE " . $this->table_name . " 
                      SET status = 'rejected', 
                          is_rejected = 1,
                          rejection_reason = :reason,
                          rejected_at = NOW(),
                          rejected_by = :admin_id,
                          last_status_change = NOW(),
                          notification_read = 0,
                          notification_seen = 0
                      WHERE id = :complaint_id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':reason', $rejection_reason);
            $stmt->bindParam(':admin_id', $admin_id);
            $stmt->bindParam(':complaint_id', $complaint_id);
            
            if ($stmt->execute()) {
                // Remove from rule engine if exists
                if (class_exists('PureRuleEngine')) {
                    $ruleEngine = PureRuleEngine::getInstance();
                    $ruleEngine->removeComplaint($complaint_id);
                }
                
                $this->conn->commit();
                return true;
            }
            
            $this->conn->rollBack();
            return false;
            
        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log("Error rejecting complaint: " . $e->getMessage());
            return false;
        }
    }
    
    public function getAverageResolutionTime($category_id, $priority = null) {
        $query = "SELECT 
                    AVG(TIMESTAMPDIFF(HOUR, work_started_at, resolved_at)) as avg_hours,
                    MIN(TIMESTAMPDIFF(HOUR, work_started_at, resolved_at)) as min_hours,
                    MAX(TIMESTAMPDIFF(HOUR, work_started_at, resolved_at)) as max_hours,
                    COUNT(*) as total_resolved
                  FROM " . $this->table_name . " c
                  JOIN categories cat ON c.category_id = cat.id
                  WHERE c.status = 'resolved' 
                  AND c.work_started_at IS NOT NULL
                  AND c.category_id = :category_id
                  AND c.permanently_deleted = 0";
        
        if ($priority) {
            $query .= " AND cat.priority = :priority";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':category_id', $category_id);
        if ($priority) {
            $stmt->bindParam(':priority', $priority);
        }
        
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getSuggestedResolutionTime($category_id) {
        $query = "SELECT 
                    cat.priority,
                    AVG(TIMESTAMPDIFF(HOUR, c.work_started_at, c.resolved_at)) as avg_hours,
                    COUNT(*) as sample_size
                  FROM " . $this->table_name . " c
                  JOIN categories cat ON c.category_id = cat.id
                  WHERE c.category_id = :category_id
                  AND c.status = 'resolved'
                  AND c.work_started_at IS NOT NULL
                  AND c.permanently_deleted = 0
                  GROUP BY cat.priority";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':category_id', $category_id);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result && $result['sample_size'] >= 3) {
            return ceil($result['avg_hours'] * 1.2);
        }
        
        $default_query = "SELECT priority FROM categories WHERE id = :category_id";
        $default_stmt = $this->conn->prepare($default_query);
        $default_stmt->bindParam(':category_id', $category_id);
        $default_stmt->execute();
        $priority_data = $default_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$priority_data) {
            return 48; // Default if category not found
        }
        
        switch($priority_data['priority']) {
            case 'high':
                return 24;
            case 'medium':
                return 48;
            case 'low':
                return 72;
            default:
                return 48;
        }
    }
    


public function updateStatusWithRuleEngine($complaint_id, $new_status, $admin_remarks = null, $estimated_hours = null, $admin_id = null) {
    try {
        $this->conn->beginTransaction();
        
        // Get current complaint data
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $complaint_id);
        $stmt->execute();
        $current = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$current) {
            $this->conn->rollBack();
            return false;
        }
        
        // Build the update query
        $sql = "UPDATE " . $this->table_name . " SET status = :status, last_status_change = NOW()";
        $params = [':status' => $new_status, ':id' => $complaint_id];
        
        // Add admin remarks if provided
        if ($admin_remarks !== null && $admin_remarks !== '') {
            $sql .= ", admin_remarks = :admin_remarks";
            $params[':admin_remarks'] = $admin_remarks;
        }
        
        // Handle unresolved status - RESET all time tracking
        if ($new_status === 'unresolved') {
            $sql .= ", work_started_at = NULL";
            $sql .= ", estimated_resolution_hours = NULL";
            $sql .= ", estimated_resolution_date = NULL";
            $sql .= ", actual_resolution_hours = NULL";
        }
        
        // Handle resolved status
        elseif ($new_status === 'resolved') {
            $sql .= ", resolved_at = NOW()";
            
            // Calculate actual resolution hours from work_started_at
            if ($current['work_started_at']) {
                $work_start = strtotime($current['work_started_at']);
                $now = time();
                $actual_hours = round(($now - $work_start) / 3600, 1);
                $sql .= ", actual_resolution_hours = :actual_hours";
                $params[':actual_hours'] = $actual_hours;
            }
        }
        
        // Handle work_in_progress status
        elseif ($new_status === 'work_in_progress') {
            // Register if not already registered
            if (!$current['is_registered']) {
                $sql .= ", is_registered = 1, registered_at = NOW()";
                if ($admin_id) {
                    $sql .= ", registered_by = :admin_id";
                    $params[':admin_id'] = $admin_id;
                }
            }
            
            // IMPORTANT: Only set work_started_at if it's NULL (starting fresh or after reset)
            if ($current['work_started_at'] === null || $current['work_started_at'] === '') {
                $sql .= ", work_started_at = NOW()";
                
                // Set initial estimated hours and date based on NOW (when work starts)
                if ($estimated_hours && $estimated_hours > 0) {
                    $sql .= ", estimated_resolution_hours = :estimated_hours";
                    $sql .= ", estimated_resolution_date = DATE_ADD(NOW(), INTERVAL :estimated_hours2 HOUR)";
                    $params[':estimated_hours'] = $estimated_hours;
                    $params[':estimated_hours2'] = $estimated_hours;
                }
            }
        }
        
        $sql .= " WHERE id = :id";
        
        // Execute the update
        $update_stmt = $this->conn->prepare($sql);
        foreach ($params as $key => $value) {
            $update_stmt->bindValue($key, $value);
        }
        
        if (!$update_stmt->execute()) {
            error_log("Update failed: " . print_r($update_stmt->errorInfo(), true));
            $this->conn->rollBack();
            return false;
        }
        
        $this->conn->commit();
        return true;
        
    } catch (Exception $e) {
        $this->conn->rollBack();
        error_log("Exception in updateStatusWithRuleEngine: " . $e->getMessage());
        return false;
    }
}
    public function getComplaintById($id) {
        $query = "SELECT c.*, u.name as user_name, u.email as user_email, u.department,
                         cat.name as category_name, cat.priority as category_priority,
                         c.is_registered, c.registered_at, c.registered_by,
                         c.estimated_resolution_hours, c.estimated_resolution_date,
                         c.actual_resolution_hours,
                         c.is_rejected, c.rejection_reason, c.rejected_at,
                         c.work_started_at,
                         c.assigned_to,
                         reg_user.name as registered_by_name,
                         rej_user.name as rejected_by_name,
                         assigned_user.name as assigned_to_name,
                         assigned_user.email as assigned_to_email
                  FROM " . $this->table_name . " c
                  LEFT JOIN users u ON c.user_id = u.id
                  LEFT JOIN categories cat ON c.category_id = cat.id
                  LEFT JOIN users reg_user ON c.registered_by = reg_user.id
                  LEFT JOIN users rej_user ON c.rejected_by = rej_user.id
                  LEFT JOIN users assigned_user ON c.assigned_to = assigned_user.id
                  WHERE c.id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
   public function getStatistics() {
    $stats = [];
    
    // Initialize ALL status counts first
    $stats['unresolved'] = 0;
    $stats['work_in_progress'] = 0;
    $stats['resolved'] = 0;
    $stats['rejected'] = 0;
    
    // Get total count
    $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " WHERE permanently_deleted = 0";
    $stmt = $this->conn->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['total'] = $result['total'] ?? 0;
    
    // Get counts by status
    $query = "SELECT status, COUNT(*) as count 
              FROM " . $this->table_name . " 
              WHERE permanently_deleted = 0 
              GROUP BY status";
    $stmt = $this->conn->prepare($query);
    $stmt->execute();
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $stats[$row['status']] = $row['count'];
    }
    
    // Get today's count
    $query = "SELECT COUNT(*) as today FROM " . $this->table_name . " 
              WHERE DATE(created_at) = CURDATE() AND permanently_deleted = 0";
    $stmt = $this->conn->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['today'] = $result['today'] ?? 0;
    
    // Calculate resolution rate - now the keys will always exist
    $resolved = $stats['resolved'];
    $rejected = $stats['rejected'];
    $total = $stats['total'];
    $stats['resolution_rate'] = $total > 0 ? round((($resolved + $rejected) / $total) * 100, 1) : 0;
    
    return $stats;
}
    
    // ==================== ADDITIONAL METHODS FROM THE SECOND VERSION ====================
    
    public function getResolutionAnalytics() {
        $query = "SELECT 
                    cat.name as category,
                    cat.priority,
                    COUNT(CASE WHEN c.status = 'resolved' THEN 1 END) as resolved_count,
                    AVG(CASE 
                        WHEN c.status = 'resolved' AND c.work_started_at IS NOT NULL 
                        THEN TIMESTAMPDIFF(HOUR, c.work_started_at, c.resolved_at) 
                    END) as avg_resolution_hours,
                    COUNT(CASE 
                        WHEN c.status = 'resolved' 
                        AND c.estimated_resolution_date IS NOT NULL 
                        AND c.resolved_at <= c.estimated_resolution_date 
                        THEN 1 
                    END) as on_time_resolutions,
                    COUNT(CASE WHEN c.is_registered = 1 THEN 1 END) as registered_count,
                    COUNT(CASE WHEN c.is_rejected = 1 THEN 1 END) as rejected_count,
                    COUNT(*) as total_count
                  FROM " . $this->table_name . " c
                  JOIN categories cat ON c.category_id = cat.id
                  WHERE c.permanently_deleted = 0
                  GROUP BY cat.id, cat.name, cat.priority
                  ORDER BY cat.priority DESC, resolved_count DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getPerformanceMetrics() {
        $query = "SELECT 
                    COUNT(*) as total_complaints,
                    COUNT(CASE WHEN is_registered = 1 THEN 1 END) as registered_complaints,
                    COUNT(CASE WHEN status = 'resolved' THEN 1 END) as resolved_complaints,
                    COUNT(CASE WHEN is_rejected = 1 THEN 1 END) as rejected_complaints,
                    AVG(CASE 
                        WHEN status = 'resolved' AND work_started_at IS NOT NULL 
                        THEN TIMESTAMPDIFF(HOUR, work_started_at, resolved_at) 
                    END) as avg_resolution_hours,
                    COUNT(CASE 
                        WHEN status = 'resolved' 
                        AND estimated_resolution_date IS NOT NULL 
                        AND resolved_at <= estimated_resolution_date 
                        THEN 1 
                    END) as on_time_resolutions,
                    COUNT(CASE 
                        WHEN status = 'resolved' 
                        AND estimated_resolution_date IS NOT NULL 
                        THEN 1 
                    END) as total_with_estimates
                  FROM " . $this->table_name . "
                  WHERE permanently_deleted = 0";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $metrics = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($metrics['total_with_estimates'] > 0) {
            $metrics['on_time_percentage'] = round(
                ($metrics['on_time_resolutions'] / $metrics['total_with_estimates']) * 100, 
                1
            );
        } else {
            $metrics['on_time_percentage'] = 0;
        }
        
        return $metrics;
    }
    
    public function getUnreadNotifications($user_id) {
        $query = "SELECT c.*, cat.name as category_name,
                         CASE 
                            WHEN c.status = 'unresolved' THEN 'Unresolved'
                            WHEN c.status = 'work_in_progress' THEN 'Work in Progress'
                            WHEN c.status = 'resolved' THEN 'Resolved'
                            WHEN c.status = 'rejected' THEN 'Rejected'
                         END as status_display
                  FROM " . $this->table_name . " c
                  LEFT JOIN categories cat ON c.category_id = cat.id
                  WHERE c.user_id = :user_id 
                  AND c.status IN ('work_in_progress', 'resolved', 'rejected') 
                  AND c.notification_read = 0
                  AND c.is_deleted = 0
                  ORDER BY c.last_status_change DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getUnreadNotificationCount($user_id) {
        $query = "SELECT COUNT(*) as count 
                  FROM " . $this->table_name . " 
                  WHERE user_id = :user_id 
                  AND status IN ('work_in_progress', 'resolved', 'rejected') 
                  AND notification_read = 0
                  AND is_deleted = 0";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'];
    }
    
    public function markNotificationAsSeen($complaint_id, $user_id) {
        $query = "UPDATE " . $this->table_name . " 
                  SET notification_seen = 1 
                  WHERE id = :complaint_id AND user_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':complaint_id', $complaint_id);
        $stmt->bindParam(':user_id', $user_id);
        
        return $stmt->execute();
    }
    
    public function markNotificationRead($complaint_id) {
        $query = "UPDATE " . $this->table_name . " 
                  SET notification_read = 1, notification_seen = 1 
                  WHERE id = :complaint_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':complaint_id', $complaint_id);
        
        return $stmt->execute();
    }
    
    public function markAllNotificationsAsRead($user_id) {
        $query = "UPDATE " . $this->table_name . " 
                  SET notification_read = 1, notification_seen = 1 
                  WHERE user_id = :user_id 
                  AND notification_read = 0";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        
        return $stmt->execute();
    }
    
   



// Replace the existing deleteComplaint method in classes/Complaint.php with this complete version

public function deleteComplaint($complaint_id, $user_id) {
    try {
        $this->conn->beginTransaction();
        
        // First check if the complaint exists and belongs to the user
        $check_query = "SELECT status, title, description, category_id, created_at, admin_remarks, 
                              attachment_name, attachment_path, resolved_at, updated_at
                       FROM " . $this->table_name . " 
                       WHERE id = :id AND user_id = :user_id AND is_deleted = 0";
        
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bindParam(':id', $complaint_id);
        $check_stmt->bindParam(':user_id', $user_id);
        $check_stmt->execute();
        
        $complaint = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$complaint) {
            $this->conn->rollBack();
            return ['success' => false, 'message' => 'Complaint not found or already deleted.'];
        }
        
        // Only allow deletion of unresolved complaints
        if ($complaint['status'] !== ComplaintStatus::UNRESOLVED) {
            $this->conn->rollBack();
            return ['success' => false, 'message' => 'Only unresolved complaints can be deleted.'];
        }
        
        // Step 1: Check if entry exists in history table
        $history_check = "SELECT id FROM complaint_history WHERE complaint_id = :complaint_id";
        $history_stmt = $this->conn->prepare($history_check);
        $history_stmt->bindParam(':complaint_id', $complaint_id);
        $history_stmt->execute();
        
        if ($history_stmt->rowCount() == 0) {
            // Insert into history table if it doesn't exist
            $history_insert = "INSERT INTO complaint_history 
                             (complaint_id, user_id, category_id, title, description, 
                              status, admin_remarks, attachment_name, attachment_path, 
                              created_at, updated_at, resolved_at, deleted_from_main, deleted_from_history) 
                             VALUES 
                             (:complaint_id, :user_id, :category_id, :title, :description, 
                              :status, :admin_remarks, :attachment_name, :attachment_path, 
                              :created_at, :updated_at, :resolved_at, 1, 0)";
            
            $insert_stmt = $this->conn->prepare($history_insert);
            $insert_stmt->bindParam(':complaint_id', $complaint_id);
            $insert_stmt->bindParam(':user_id', $user_id);
            $insert_stmt->bindParam(':category_id', $complaint['category_id']);
            $insert_stmt->bindParam(':title', $complaint['title']);
            $insert_stmt->bindParam(':description', $complaint['description']);
            $insert_stmt->bindParam(':status', $complaint['status']);
            $insert_stmt->bindParam(':admin_remarks', $complaint['admin_remarks']);
            $insert_stmt->bindParam(':attachment_name', $complaint['attachment_name']);
            $insert_stmt->bindParam(':attachment_path', $complaint['attachment_path']);
            $insert_stmt->bindParam(':created_at', $complaint['created_at']);
            $insert_stmt->bindParam(':updated_at', $complaint['updated_at']);
            $insert_stmt->bindParam(':resolved_at', $complaint['resolved_at']);
            
            if (!$insert_stmt->execute()) {
                $this->conn->rollBack();
                return ['success' => false, 'message' => 'Failed to save complaint to history.'];
            }
        } else {
            // Update existing history entry to mark as deleted from main
            $history_update = "UPDATE complaint_history 
                             SET deleted_from_main = 1, 
                                 deleted_at = NOW() 
                             WHERE complaint_id = :complaint_id";
            $update_stmt = $this->conn->prepare($history_update);
            $update_stmt->bindParam(':complaint_id', $complaint_id);
            
            if (!$update_stmt->execute()) {
                $this->conn->rollBack();
                return ['success' => false, 'message' => 'Failed to update complaint history.'];
            }
        }
        
        // Step 2: Update the complaint to set both is_deleted and permanently_deleted flags
        // This removes it from both user and admin views
        $query = "UPDATE " . $this->table_name . " 
                 SET is_deleted = 1, 
                     deleted_at = NOW(),
                     permanently_deleted = 1
                 WHERE id = :id AND user_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $complaint_id);
        $stmt->bindParam(':user_id', $user_id);
        
        if ($stmt->execute()) {
            // Remove from rule engine if it exists
            if (class_exists('PureRuleEngine')) {
                $ruleEngine = PureRuleEngine::getInstance();
                $ruleEngine->removeComplaint($complaint_id);
            }
            
            $this->conn->commit();
            return ['success' => true, 'message' => 'Complaint deleted successfully.'];
        }
        
        $this->conn->rollBack();
        return ['success' => false, 'message' => 'Failed to delete complaint.'];
        
    } catch (Exception $e) {
        $this->conn->rollBack();
        error_log("Error deleting complaint: " . $e->getMessage());
        return ['success' => false, 'message' => 'An error occurred while deleting the complaint.'];
    }
}
    
   
public function createWithRuleEngine($user_id, $title, $description, $category_id, $attachment_name = null, $attachment_path = null) {
    try {
        // ADD PRIORITY CLASSIFICATION HERE
        $computed_priority = 'medium';  // Default value
        $priority_confidence = 0.0;     // Default confidence
        
        // Try to classify the complaint
        $classifierPath = __DIR__ . '/PriorityClassifier/PriorityClassifier.php';
        if (file_exists($classifierPath)) {
            require_once $classifierPath;
            
            if (class_exists('PriorityClassifier')) {
                try {
                    // Create classifier instance
                    $classifier = new \PriorityClassifier();
                    
                    // Check if saved model exists
                    $modelFile = 'priority_classifier.model';
                    if ($classifier->loadModel($modelFile)) {
                        // Model loaded successfully
                        error_log("Using saved priority classifier model");
                    } else {
                        // No saved model, train a new one
                        error_log("Training new priority classifier model");
                        $classifier->loadTrainingData();
                        $classifier->train();
                        $classifier->saveModel($modelFile);
                    }
                    
                    // Predict priority
                    $result = $classifier->predict($title, $description);
                    
                    // Extract priority and confidence from result
                    if ($result && is_array($result)) {
                        $computed_priority = isset($result['priority']) ? $result['priority'] : 'medium';
                        $priority_confidence = isset($result['confidence']) ? $result['confidence'] : 0.0;
                    }
                } catch (\Exception $e) {
                    error_log("Priority classification failed: " . $e->getMessage());
                    // Keep default values
                }
            }
        }
        
        // Updated INSERT query with priority fields
        $query = "INSERT INTO " . $this->table_name . " 
                  (user_id, title, description, category_id, status, 
                   computed_priority, priority_confidence, priority_computed_at, created_at) 
                  VALUES (:user_id, :title, :description, :category_id, :status, 
                          :computed_priority, :priority_confidence, NOW(), NOW())";
        
        $stmt = $this->conn->prepare($query);
        
        $status = ComplaintStatus::UNRESOLVED;
        
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':category_id', $category_id);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':computed_priority', $computed_priority);
        $stmt->bindParam(':priority_confidence', $priority_confidence);
        
        if ($stmt->execute()) {
            $complaint_id = $this->conn->lastInsertId();
            
            // Log the classification if log table exists
            try {
                $log_query = "INSERT INTO priority_classification_log 
                             (complaint_id, computed_priority, confidence_score, classified_at) 
                             VALUES (:complaint_id, :priority, :confidence, NOW())";
                $log_stmt = $this->conn->prepare($log_query);
                $log_stmt->bindParam(':complaint_id', $complaint_id);
                $log_stmt->bindParam(':priority', $computed_priority);
                $log_stmt->bindParam(':confidence', $priority_confidence);
                $log_stmt->execute();
            } catch (\Exception $e) {
                // Log table might not exist, continue anyway
                error_log("Could not log classification: " . $e->getMessage());
            }
            
            if (class_exists('PureRuleEngine')) {
                $ruleEngine = PureRuleEngine::getInstance();
                $ruleEngine->addComplaint($complaint_id);
            }
            
            return $complaint_id;
        }
        
        return false;
    } catch (\Exception $e) {
        error_log("Error creating complaint: " . $e->getMessage());
        return false;
    }
}
    
    
    public function getComplaintAttachments($complaint_id) {
        $query = "SELECT * FROM complaint_attachments 
                  WHERE complaint_id = :complaint_id 
                  ORDER BY uploaded_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':complaint_id', $complaint_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function addAttachment($complaint_id, $file_name, $file_path, $file_type, $file_size) {
        $query = "INSERT INTO complaint_attachments 
                  (complaint_id, file_name, file_path, file_type, file_size) 
                  VALUES (:complaint_id, :file_name, :file_path, :file_type, :file_size)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':complaint_id', $complaint_id);
        $stmt->bindParam(':file_name', $file_name);
        $stmt->bindParam(':file_path', $file_path);
        $stmt->bindParam(':file_type', $file_type);
        $stmt->bindParam(':file_size', $file_size);
        
        return $stmt->execute();
    }
    
    public function getComplaintsForAdmin($status_filter = null, $search = null) {
        $query = "SELECT c.*, u.name as user_name, u.email as user_email, 
                         cat.name as category_name, cat.priority as category_priority,
                         (SELECT COUNT(*) FROM complaint_attachments WHERE complaint_id = c.id) as attachment_count,
                         c.is_rejected, c.rejection_reason
                  FROM " . $this->table_name . " c
                  LEFT JOIN users u ON c.user_id = u.id
                  LEFT JOIN categories cat ON c.category_id = cat.id
                  WHERE c.permanently_deleted = 0";
        
        if ($status_filter && $status_filter !== 'all') {
            $query .= " AND c.status = :status";
        }
        
        if ($search) {
            $query .= " AND (c.title LIKE :search OR c.description LIKE :search 
                        OR u.name LIKE :search OR cat.name LIKE :search)";
        }
        
        $query .= " ORDER BY 
                    CASE 
                        WHEN c.status = 'resolved' THEN 4
                        WHEN c.status = 'rejected' THEN 3
                        WHEN c.status = 'work_in_progress' THEN 2
                        ELSE 1
                    END,
                    cat.priority = 'high' DESC,
                    cat.priority = 'medium' DESC,
                    cat.priority = 'low' DESC,
                    c.created_at ASC";
        
        $stmt = $this->conn->prepare($query);
        
        if ($status_filter && $status_filter !== 'all') {
            $stmt->bindParam(':status', $status_filter);
        }
        
        if ($search) {
            $search_term = "%{$search}%";
            $stmt->bindParam(':search', $search_term);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getComplaintsForSubAdmin($subadmin_id) {
        $query = "SELECT c.*, u.name as user_name, u.email as user_email, 
                         cat.name as category_name, cat.priority as category_priority,
                         cf.forward_note, cf.forwarded_at,
                         (SELECT COUNT(*) FROM complaint_attachments WHERE complaint_id = c.id) as attachment_count,
                         c.is_registered, c.registered_at, c.estimated_resolution_date,
                         c.is_rejected, c.rejection_reason
                  FROM " . $this->table_name . " c
                  LEFT JOIN users u ON c.user_id = u.id
                  LEFT JOIN categories cat ON c.category_id = cat.id
                  LEFT JOIN complaint_forwards cf ON c.id = cf.complaint_id AND cf.is_active = 1
                  WHERE c.assigned_to = :subadmin_id
                  AND c.permanently_deleted = 0
                  ORDER BY cat.priority = 'high' DESC,
                           cat.priority = 'medium' DESC,
                           cat.priority = 'low' DESC,
                           c.created_at ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':subadmin_id', $subadmin_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function canEdit($complaint_id, $user_id) {
        $query = "SELECT status FROM " . $this->table_name . " 
                  WHERE id = :id AND user_id = :user_id AND is_deleted = 0";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $complaint_id);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        $complaint = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $complaint && $complaint['status'] === ComplaintStatus::UNRESOLVED;
    }
    
    public function update($complaint_id, $user_id, $title, $description, $category_id) {
        try {
            $query = "UPDATE " . $this->table_name . " 
                      SET title = :title, 
                          description = :description, 
                          category_id = :category_id,
                          updated_at = NOW()
                      WHERE id = :id AND user_id = :user_id AND status = :status";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':category_id', $category_id);
            $stmt->bindParam(':id', $complaint_id);
            $stmt->bindParam(':user_id', $user_id);
            
            $status = ComplaintStatus::UNRESOLVED;
            $stmt->bindParam(':status', $status);
            
            return $stmt->execute();
            
        } catch (Exception $e) {
            error_log("Error updating complaint: " . $e->getMessage());
            return false;
        }
    }
    
    public function getDeletedComplaints($user_id) {
        $query = "SELECT c.*, cat.name as category_name, cat.priority as category_priority,
                         CASE 
                            WHEN c.status = 'unresolved' THEN 'Unresolved'
                            WHEN c.status = 'work_in_progress' THEN 'Work in Progress'
                            WHEN c.status = 'resolved' THEN 'Resolved'
                            WHEN c.status = 'rejected' THEN 'Rejected'
                         END as status_display
                  FROM " . $this->table_name . " c
                  LEFT JOIN categories cat ON c.category_id = cat.id
                  WHERE c.user_id = :user_id 
                  AND c.is_deleted = 1
                  AND c.permanently_deleted = 0
                  ORDER BY c.deleted_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function restoreComplaint($complaint_id, $user_id) {
        try {
            $query = "UPDATE " . $this->table_name . " 
                     SET is_deleted = 0, deleted_at = NULL 
                     WHERE id = :id AND user_id = :user_id 
                     AND is_deleted = 1 AND permanently_deleted = 0";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $complaint_id);
            $stmt->bindParam(':user_id', $user_id);
            
            if ($stmt->execute()) {
                if (class_exists('PureRuleEngine')) {
                    $ruleEngine = PureRuleEngine::getInstance();
                    $ruleEngine->addComplaint($complaint_id);
                }
                return ['success' => true, 'message' => 'Complaint restored successfully.'];
            }
            
            return ['success' => false, 'message' => 'Failed to restore complaint.'];
            
        } catch (Exception $e) {
            error_log("Error restoring complaint: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred while restoring the complaint.'];
        }
    }
    
    public function permanentlyDeleteComplaint($complaint_id, $user_id) {
        try {
            $query = "UPDATE " . $this->table_name . " 
                     SET permanently_deleted = 1 
                     WHERE id = :id AND user_id = :user_id 
                     AND is_deleted = 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $complaint_id);
            $stmt->bindParam(':user_id', $user_id);
            
            if ($stmt->execute()) {
                return ['success' => true, 'message' => 'Complaint permanently deleted.'];
            }
            
            return ['success' => false, 'message' => 'Failed to permanently delete complaint.'];
            
        } catch (Exception $e) {
            error_log("Error permanently deleting complaint: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred while permanently deleting the complaint.'];
        }
    }
    
    public function getComplaintHistory($complaint_id) {
        $query = "SELECT 
                    'Status Change' as event_type,
                    last_status_change as event_date,
                    CONCAT('Status changed to ', status) as event_description,
                    admin_remarks as additional_info
                  FROM " . $this->table_name . "
                  WHERE id = :complaint_id
                  
                  UNION ALL
                  
                  SELECT 
                    'Registration' as event_type,
                    registered_at as event_date,
                    'Complaint registered' as event_description,
                    CONCAT('Registered by admin') as additional_info
                  FROM " . $this->table_name . "
                  WHERE id = :complaint_id AND registered_at IS NOT NULL
                  
                  UNION ALL
                  
                  SELECT 
                    'Work Started' as event_type,
                    work_started_at as event_date,
                    'Work started on complaint' as event_description,
                    CONCAT('Estimated resolution: ', estimated_resolution_hours, ' hours') as additional_info
                  FROM " . $this->table_name . "
                  WHERE id = :complaint_id AND work_started_at IS NOT NULL
                  
                  UNION ALL
                  
                  SELECT 
                    'Forwarding' as event_type,
                    cf.forwarded_at as event_date,
                    CONCAT('Forwarded to ', u.name) as event_description,
                    cf.forward_note as additional_info
                  FROM complaint_forwards cf
                  JOIN users u ON cf.forwarded_to = u.id
                  WHERE cf.complaint_id = :complaint_id
                  
                  ORDER BY event_date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':complaint_id', $complaint_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getRecentComplaints($limit = 5) {
        $query = "SELECT c.*, u.name as user_name, 
                         cat.name as category_name,
                         CASE 
                            WHEN c.status = 'unresolved' THEN 'Unresolved'
                            WHEN c.status = 'work_in_progress' THEN 'Work in Progress'
                            WHEN c.status = 'resolved' THEN 'Resolved'
                            WHEN c.status = 'rejected' THEN 'Rejected'
                         END as status_display
                  FROM " . $this->table_name . " c
                  LEFT JOIN users u ON c.user_id = u.id
                  LEFT JOIN categories cat ON c.category_id = cat.id
                  WHERE c.permanently_deleted = 0
                  ORDER BY c.created_at DESC
                  LIMIT :limit";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getComplaintsByStatus($status) {
        $query = "SELECT c.*, u.name as user_name, u.email as user_email,
                         cat.name as category_name, cat.priority as category_priority,
                         (SELECT COUNT(*) FROM complaint_attachments WHERE complaint_id = c.id) as attachment_count
                  FROM " . $this->table_name . " c
                  LEFT JOIN users u ON c.user_id = u.id
                  LEFT JOIN categories cat ON c.category_id = cat.id
                  WHERE c.status = :status 
                  AND c.permanently_deleted = 0
                  ORDER BY c.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getOverdueComplaints() {
        $query = "SELECT c.*, u.name as user_name, 
                         cat.name as category_name,
                         TIMESTAMPDIFF(HOUR, c.estimated_resolution_date, NOW()) as hours_overdue
                  FROM " . $this->table_name . " c
                  LEFT JOIN users u ON c.user_id = u.id
                  LEFT JOIN categories cat ON c.category_id = cat.id
                  WHERE c.status = 'work_in_progress'
                  AND c.estimated_resolution_date IS NOT NULL
                  AND c.estimated_resolution_date < NOW()
                  AND c.permanently_deleted = 0
                  ORDER BY hours_overdue DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function searchComplaints($search_term, $user_id = null) {
        $query = "SELECT c.*, u.name as user_name, 
                         cat.name as category_name,
                         CASE 
                            WHEN c.status = 'unresolved' THEN 'Unresolved'
                            WHEN c.status = 'work_in_progress' THEN 'Work in Progress'
                            WHEN c.status = 'resolved' THEN 'Resolved'
                            WHEN c.status = 'rejected' THEN 'Rejected'
                         END as status_display
                  FROM " . $this->table_name . " c
                  LEFT JOIN users u ON c.user_id = u.id
                  LEFT JOIN categories cat ON c.category_id = cat.id
                  WHERE (c.title LIKE :search 
                         OR c.description LIKE :search 
                         OR c.id LIKE :search)
                  AND c.permanently_deleted = 0";
        
        if ($user_id) {
            $query .= " AND c.user_id = :user_id";
        }
        
        $query .= " ORDER BY c.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $search_param = "%{$search_term}%";
        $stmt->bindParam(':search', $search_param);
        
        if ($user_id) {
            $stmt->bindParam(':user_id', $user_id);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function exportComplaintsToCSV($status_filter = null) {
        $query = "SELECT 
                    c.id as 'Complaint ID',
                    c.title as 'Title',
                    c.description as 'Description',
                    u.name as 'User Name',
                    u.email as 'User Email',
                    u.department as 'Department',
                    cat.name as 'Category',
                    cat.priority as 'Priority',
                    CASE 
                        WHEN c.status = 'unresolved' THEN 'Unresolved'
                        WHEN c.status = 'work_in_progress' THEN 'Work in Progress'
                        WHEN c.status = 'resolved' THEN 'Resolved'
                        WHEN c.status = 'rejected' THEN 'Rejected'
                    END as 'Status',
                    c.created_at as 'Created Date',
                    c.registered_at as 'Registered Date',
                    c.work_started_at as 'Work Started',
                    c.resolved_at as 'Resolved Date',
                    c.rejected_at as 'Rejected Date',
                    c.rejection_reason as 'Rejection Reason',
                    c.estimated_resolution_hours as 'Estimated Hours',
                    c.actual_resolution_hours as 'Actual Hours',
                    c.admin_remarks as 'Admin Remarks'
                  FROM " . $this->table_name . " c
                  LEFT JOIN users u ON c.user_id = u.id
                  LEFT JOIN categories cat ON c.category_id = cat.id
                  WHERE c.permanently_deleted = 0";
        
        if ($status_filter && $status_filter !== 'all') {
            $query .= " AND c.status = :status";
        }
        
        $query .= " ORDER BY c.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        
        if ($status_filter && $status_filter !== 'all') {
            $stmt->bindParam(':status', $status_filter);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
  
// Add this new method to classes/Complaint.php

/**
 * Extend the resolution time for a complaint in progress
 * @param int $complaint_id
 * @param int $additional_hours Hours to add to current estimate
 * @param int $admin_id Admin making the extension
 * @param string $extension_reason Reason for extension
 * @return array Result with success status
 */
public function extendResolutionTime($complaint_id, $additional_hours, $admin_id = null, $extension_reason = null) {
    try {
        $this->conn->beginTransaction();
        
        // Get current complaint details
        $query = "SELECT status, work_started_at, estimated_resolution_hours, estimated_resolution_date 
                  FROM " . $this->table_name . " 
                  WHERE id = :id AND status = 'work_in_progress'";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $complaint_id);
        $stmt->execute();
        
        $complaint = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$complaint) {
            $this->conn->rollBack();
            return ['success' => false, 'message' => 'Complaint not found or not in progress.'];
        }
        
        if (!$complaint['work_started_at']) {
            $this->conn->rollBack();
            return ['success' => false, 'message' => 'Work has not started on this complaint.'];
        }
        
        // Calculate new total hours (current + additional)
        $current_total_hours = $complaint['estimated_resolution_hours'] ?? 0;
        $new_total_hours = $current_total_hours + $additional_hours;
        
        // Calculate new estimated resolution date from original work_started_at
        $new_resolution_date = date('Y-m-d H:i:s', strtotime($complaint['work_started_at']) + ($new_total_hours * 3600));
        
        // Update the complaint with extended time
        $update_query = "UPDATE " . $this->table_name . " 
                        SET estimated_resolution_hours = :new_hours,
                            estimated_resolution_date = :new_date,
                            last_extension_hours = :additional_hours,
                            last_extension_at = NOW(),
                            extension_reason = :reason,
                            extended_by = :admin_id
                        WHERE id = :id";
        
        $update_stmt = $this->conn->prepare($update_query);
        $update_stmt->bindParam(':new_hours', $new_total_hours);
        $update_stmt->bindParam(':new_date', $new_resolution_date);
        $update_stmt->bindParam(':additional_hours', $additional_hours);
        $update_stmt->bindParam(':reason', $extension_reason);
        $update_stmt->bindParam(':admin_id', $admin_id);
        $update_stmt->bindParam(':id', $complaint_id);
        
        if ($update_stmt->execute()) {
            // Log the extension in complaint history if needed
            $log_query = "INSERT INTO complaint_activity_log (complaint_id, action_type, action_by, action_details, created_at) 
                         VALUES (:complaint_id, 'time_extended', :admin_id, :details, NOW())";
            $log_stmt = $this->conn->prepare($log_query);
            $details = "Extended by {$additional_hours} hours. Reason: " . ($extension_reason ?? 'Not specified');
            $log_stmt->bindParam(':complaint_id', $complaint_id);
            $log_stmt->bindParam(':admin_id', $admin_id);
            $log_stmt->bindParam(':details', $details);
            $log_stmt->execute(); // Don't fail if log fails
            
            $this->conn->commit();
            
            // Calculate hours elapsed and remaining for response
            $elapsed_seconds = time() - strtotime($complaint['work_started_at']);
            $elapsed_hours = round($elapsed_seconds / 3600, 1);
            $remaining_hours = $new_total_hours - $elapsed_hours;
            
            return [
                'success' => true, 
                'message' => 'Resolution time extended successfully.',
                'new_total_hours' => $new_total_hours,
                'new_resolution_date' => $new_resolution_date,
                'elapsed_hours' => $elapsed_hours,
                'remaining_hours' => round($remaining_hours, 1)
            ];
        }
        
        $this->conn->rollBack();
        return ['success' => false, 'message' => 'Failed to extend resolution time.'];
        
    } catch (Exception $e) {
        $this->conn->rollBack();
        error_log("Error extending resolution time: " . $e->getMessage());
        return ['success' => false, 'message' => 'An error occurred while extending resolution time.'];
    }
}

/**
 * Get time analytics for a complaint
 * @param int $complaint_id
 * @return array Time information
 */

// Add/Update this method in classes/Complaint.php

/**
 * Get accurate time analytics for a complaint
 * @param int $complaint_id
 * @return array Time information
 */

// In classes/Complaint.php - Add this method if it doesn't exist or replace it

// In classes/Complaint.php - Replace the existing getTimeAnalytics method with this fixed version

public function getTimeAnalytics($complaint_id) {
    $query = "SELECT work_started_at, estimated_resolution_hours, estimated_resolution_date, 
              status, is_registered, resolved_at, actual_resolution_hours
              FROM " . $this->table_name . " 
              WHERE id = :id";
    
    $stmt = $this->conn->prepare($query);
    $stmt->bindParam(':id', $complaint_id);
    $stmt->execute();
    
    $complaint = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Case 1: Complaint doesn't exist
    if (!$complaint) {
        return [
            'elapsed_hours' => 0,
            'remaining_hours' => 0,
            'estimated_hours' => 0,
            'is_overdue' => false,
            'work_not_started' => true
        ];
    }
    
    // Case 2: Complaint is registered but work hasn't started yet
    if (!$complaint['work_started_at'] || $complaint['work_started_at'] === null) {
        return [
            'elapsed_hours' => 0,
            'remaining_hours' => $complaint['estimated_resolution_hours'] ?? 0,
            'estimated_hours' => $complaint['estimated_resolution_hours'] ?? 0,
            'is_overdue' => false,
            'work_not_started' => true
        ];
    }
    
    // Case 3: Complaint is RESOLVED - use the actual resolution hours or calculate from resolved_at
    if ($complaint['status'] === 'resolved') {
        // If we have actual_resolution_hours stored, use it
        if ($complaint['actual_resolution_hours']) {
            $elapsed_hours = $complaint['actual_resolution_hours'];
        } 
        // Otherwise calculate from resolved_at timestamp
        elseif ($complaint['resolved_at']) {
            $work_start_time = strtotime($complaint['work_started_at']);
            $resolved_time = strtotime($complaint['resolved_at']);
            
            if ($work_start_time !== false && $resolved_time !== false) {
                $elapsed_seconds = $resolved_time - $work_start_time;
                $elapsed_hours = round($elapsed_seconds / 3600, 1);
            } else {
                $elapsed_hours = 0;
            }
        } else {
            $elapsed_hours = 0;
        }
        
        $estimated_hours = $complaint['estimated_resolution_hours'] ?? 0;
        $remaining_hours = $estimated_hours - $elapsed_hours;
        
        // For resolved complaints, freeze the timer at resolution point
        return [
            'elapsed_hours' => $elapsed_hours,
            'remaining_hours' => round($remaining_hours, 1),
            'estimated_hours' => $estimated_hours,
            'is_overdue' => $remaining_hours < 0,
            'work_not_started' => false,
            'work_started_at' => $complaint['work_started_at'],
            'estimated_resolution_date' => $complaint['estimated_resolution_date'],
            'is_resolved' => true,  // Flag to indicate resolved status
            'resolved_at' => $complaint['resolved_at']
        ];
    }
    
    // Case 4: Work in progress - calculate real-time elapsed hours
    $current_time = time();
    $work_start_time = strtotime($complaint['work_started_at']);
    
    // Make sure we have valid timestamp
    if ($work_start_time === false) {
        return [
            'elapsed_hours' => 0,
            'remaining_hours' => $complaint['estimated_resolution_hours'] ?? 0,
            'estimated_hours' => $complaint['estimated_resolution_hours'] ?? 0,
            'is_overdue' => false,
            'work_not_started' => true
        ];
    }
    
    // Calculate elapsed hours from when work started (only for non-resolved)
    $elapsed_seconds = $current_time - $work_start_time;
    $elapsed_hours = max(0, round($elapsed_seconds / 3600, 1));
    
    $estimated_hours = $complaint['estimated_resolution_hours'] ?? 0;
    $remaining_hours = $estimated_hours - $elapsed_hours;
    
    return [
        'elapsed_hours' => $elapsed_hours,
        'remaining_hours' => round($remaining_hours, 1),
        'estimated_hours' => $estimated_hours,
        'is_overdue' => $remaining_hours < 0,
        'work_not_started' => false,
        'work_started_at' => $complaint['work_started_at'],
        'estimated_resolution_date' => $complaint['estimated_resolution_date']
    ];
}
}
?>