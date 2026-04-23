<?php
// classes/ComplaintHistory.php - Fixed with Rejected Status

require_once __DIR__ . '/../config/database.php';

class ComplaintHistory {
    private $conn;
    private $table_name = "complaint_history";

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Get all complaints from history for a user
     * @param int $user_id
     * @param bool $includeDeleted Include complaints deleted from history
     * @return array
     */
    public function getUserComplaintHistory($user_id, $includeDeleted = false) {
        $query = "SELECT ch.*, cat.name as category_name,
                  CASE 
                    WHEN ch.status = 'unresolved' THEN 'Unresolved'
                    WHEN ch.status = 'work_in_progress' THEN 'Work in Progress'
                    WHEN ch.status = 'resolved' THEN 'Resolved'
                    WHEN ch.status = 'rejected' THEN 'Rejected'
                    WHEN ch.status = '' OR ch.status IS NULL THEN 'Rejected'
                    ELSE ch.status
                  END as status_display,
                  CASE
                    WHEN ch.deleted_from_main = 1 THEN 1
                    ELSE 0
                  END as is_deleted_from_main
                  FROM " . $this->table_name . " ch
                  LEFT JOIN categories cat ON ch.category_id = cat.id
                  WHERE ch.user_id = :user_id";
        
        if (!$includeDeleted) {
            $query .= " AND ch.deleted_from_history = 0";
        }
        
        $query .= " ORDER BY ch.id DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();

        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Fix empty status for rejected complaints
        foreach ($results as &$result) {
            if (empty($result['status']) || $result['status'] === '') {
                // Check if admin_remarks contains "REJECTED:"
                if (strpos($result['admin_remarks'], 'REJECTED:') !== false) {
                    $result['status'] = 'rejected';
                    $result['status_display'] = 'Rejected';
                }
            }
        }

        return $results;
    }

    /**
     * Permanently delete a complaint from history
     * @param int $history_id The ID from complaint_history table
     * @param int $user_id
     * @return array
     */
    public function deleteFromHistory($history_id, $user_id) {
        // First verify the complaint belongs to the user
        $query = "SELECT id FROM " . $this->table_name . " 
                  WHERE id = :id AND user_id = :user_id AND deleted_from_history = 0";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $history_id);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        if ($stmt->rowCount() == 0) {
            return ['success' => false, 'message' => 'Complaint not found in history.'];
        }
        
        // Mark as deleted from history
        $query = "UPDATE " . $this->table_name . " 
                  SET deleted_from_history = 1, deleted_at = NOW() 
                  WHERE id = :id AND user_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $history_id);
        $stmt->bindParam(':user_id', $user_id);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Complaint permanently deleted from history.'];
        }
        
        return ['success' => false, 'message' => 'Failed to delete complaint from history.'];
    }

    /**
     * Get statistics for user's complaint history
     * @param int $user_id
     * @return array
     */
    public function getHistoryStats($user_id) {
        $stats = [];
        
        // Total complaints in history
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " 
                  WHERE user_id = :user_id AND deleted_from_history = 0";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Active complaints (not deleted from main)
        $query = "SELECT COUNT(*) as active FROM " . $this->table_name . " 
                  WHERE user_id = :user_id AND deleted_from_history = 0 AND deleted_from_main = 0";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $stats['active'] = $stmt->fetch(PDO::FETCH_ASSOC)['active'];
        
        // Deleted from main
        $query = "SELECT COUNT(*) as deleted FROM " . $this->table_name . " 
                  WHERE user_id = :user_id AND deleted_from_history = 0 AND deleted_from_main = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $stats['deleted'] = $stmt->fetch(PDO::FETCH_ASSOC)['deleted'];
        
        return $stats;
    }

    /**
     * Get a single complaint from history
     * @param int $history_id
     * @param int $user_id
     * @return array|false
     */
    public function getHistoryComplaint($history_id, $user_id) {
        $query = "SELECT ch.*, cat.name as category_name,
                  CASE 
                    WHEN ch.status = 'unresolved' THEN 'Unresolved'
                    WHEN ch.status = 'work_in_progress' THEN 'Work in Progress'
                    WHEN ch.status = 'resolved' THEN 'Resolved'
                    WHEN ch.status = 'rejected' THEN 'Rejected'
                    WHEN ch.status = '' OR ch.status IS NULL THEN 'Rejected'
                  END as status_display
                  FROM " . $this->table_name . " ch
                  LEFT JOIN categories cat ON ch.category_id = cat.id
                  WHERE ch.id = :id AND ch.user_id = :user_id 
                  AND ch.deleted_from_history = 0";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $history_id);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Manually add a complaint to history (if needed for migration)
     * @param array $complaint_data
     * @return bool
     */
    public function addToHistory($complaint_data) {
        $query = "INSERT INTO " . $this->table_name . " 
                  (complaint_id, user_id, category_id, title, description, status, 
                   admin_remarks, attachment_name, attachment_path, created_at, 
                   updated_at, resolved_at, deleted_from_main)
                  VALUES (:complaint_id, :user_id, :category_id, :title, :description, 
                          :status, :admin_remarks, :attachment_name, :attachment_path, 
                          :created_at, :updated_at, :resolved_at, :deleted_from_main)";
        
        $stmt = $this->conn->prepare($query);
        
        // Bind all parameters
        $stmt->bindParam(':complaint_id', $complaint_data['complaint_id']);
        $stmt->bindParam(':user_id', $complaint_data['user_id']);
        $stmt->bindParam(':category_id', $complaint_data['category_id']);
        $stmt->bindParam(':title', $complaint_data['title']);
        $stmt->bindParam(':description', $complaint_data['description']);
        $stmt->bindParam(':status', $complaint_data['status']);
        $stmt->bindParam(':admin_remarks', $complaint_data['admin_remarks']);
        $stmt->bindParam(':attachment_name', $complaint_data['attachment_name']);
        $stmt->bindParam(':attachment_path', $complaint_data['attachment_path']);
        $stmt->bindParam(':created_at', $complaint_data['created_at']);
        $stmt->bindParam(':updated_at', $complaint_data['updated_at']);
        $stmt->bindParam(':resolved_at', $complaint_data['resolved_at']);
        $stmt->bindParam(':deleted_from_main', $complaint_data['deleted_from_main']);
        
        return $stmt->execute();
    }
}