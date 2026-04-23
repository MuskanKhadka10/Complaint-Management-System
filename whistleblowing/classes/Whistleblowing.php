<?php
// whistleblowing/classes/Whistleblowing.php
// Complete updated whistleblowing functionality class with working upload

require_once 'Encryption.php';
require_once 'SecureDatabase.php';

class Whistleblowing {
    private $conn;
    private $encryption;
    private $table_name = "whistleblowing_reports";
    
    public function __construct() {
        $database = new SecureDatabase();
        $this->conn = $database->getConnection();
        $this->encryption = new Encryption();
    }
    
    /**
     * Submit anonymous whistleblowing report
     */
    public function submitReport($data) {
        try {
            // Generate unique identifiers
            $reportId = $this->encryption->generateReportId();
            $accessCode = $this->encryption->generateAccessCode();
            $hashedAccessCode = $this->encryption->hashAccessCode($accessCode);
            
            // Encrypt sensitive data
            $titleEncrypted = $this->encryption->encrypt($data['title']);
            $descriptionEncrypted = $this->encryption->encrypt($data['description']);
            $personsInvolvedEncrypted = !empty($data['persons_involved']) ? 
                $this->encryption->encrypt($data['persons_involved']) : null;
            $evidenceEncrypted = !empty($data['evidence']) ? 
                $this->encryption->encrypt($data['evidence']) : null;
            $contactEncrypted = !empty($data['contact']) ? 
                $this->encryption->encrypt($data['contact']) : null;
            
            // Hash IP for security tracking
            $ipHash = $this->encryption->hash($_SERVER['REMOTE_ADDR'] ?? 'unknown');
            
            // Calculate priority score based on severity
            $priorityScore = $this->calculatePriorityScore($data['severity'] ?? 'medium');
            
            // Insert report
            $query = "INSERT INTO " . $this->table_name . " 
                      (report_id, access_code, severity, title_encrypted, description_encrypted,
                       department_involved, persons_involved_encrypted, evidence_encrypted,
                       contact_encrypted, encryption_key_hash, ip_hash, priority_score)
                      VALUES (:report_id, :access_code, :severity, :title_encrypted, :description_encrypted,
                              :department_involved, :persons_involved_encrypted, :evidence_encrypted,
                              :contact_encrypted, :encryption_key_hash, :ip_hash, :priority_score)";
            
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(':report_id', $reportId);
            $stmt->bindParam(':access_code', $hashedAccessCode);
            $stmt->bindParam(':severity', $data['severity']);
            $stmt->bindParam(':title_encrypted', $titleEncrypted);
            $stmt->bindParam(':description_encrypted', $descriptionEncrypted);
            $stmt->bindParam(':department_involved', $data['department_involved']);
            $stmt->bindParam(':persons_involved_encrypted', $personsInvolvedEncrypted);
            $stmt->bindParam(':evidence_encrypted', $evidenceEncrypted);
            $stmt->bindParam(':contact_encrypted', $contactEncrypted);
            
            $keyHash = $this->encryption->hash($this->encryption->generateKey());
            $stmt->bindParam(':encryption_key_hash', $keyHash);
            $stmt->bindParam(':ip_hash', $ipHash);
            $stmt->bindParam(':priority_score', $priorityScore);
            
            if ($stmt->execute()) {
                // Log submission (without sensitive data)
                $this->logAction($reportId, 0, 'submission', 'Report submitted anonymously');
                
                return [
                    'success' => true,
                    'report_id' => $reportId,
                    'access_code' => $accessCode,
                    'message' => 'Report submitted successfully'
                ];
            }
            
            return ['success' => false, 'message' => 'Failed to submit report'];
            
        } catch (Exception $e) {
            error_log("Whistleblowing submission error: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred during submission'];
        }
    }
    
    /**
     * Handle file upload with encryption - FIXED VERSION
     */
    public function uploadAttachment($reportId, $file) {
        try {
            // Validate file
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 
                            'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            'text/plain'];
            $maxSize = 10 * 1024 * 1024; // 10MB
            
            // Get actual MIME type
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $actualMimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            
            if (!in_array($actualMimeType, $allowedTypes) && !in_array($file['type'], $allowedTypes)) {
                error_log("Invalid file type: " . $actualMimeType . " (claimed: " . $file['type'] . ")");
                return false;
            }
            
            if ($file['size'] > $maxSize) {
                error_log("File too large: " . $file['size']);
                return false;
            }
            
            // Use the uploads folder inside whistleblowing
            $uploadBase = dirname(__DIR__) . '/uploads/';
            
            // Create directory if it doesn't exist
            if (!is_dir($uploadBase)) {
                if (!mkdir($uploadBase, 0777, true)) {
                    error_log("Failed to create directory: " . $uploadBase);
                    return false;
                }
            }
            
            // Generate secure filename
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $safeFilename = uniqid('wb_') . '_' . time() . '.' . $extension;
            $encryptedFilename = $safeFilename . '.enc';
            $encryptedPath = $uploadBase . $encryptedFilename;
            
            // Read original file content
            $originalContent = file_get_contents($file['tmp_name']);
            
            if ($originalContent === false) {
                error_log("Failed to read uploaded file");
                return false;
            }
            
            // Encrypt content
            $encryptedContent = $this->encryption->encrypt($originalContent);
            
            if ($encryptedContent === false || $encryptedContent === null) {
                error_log("Failed to encrypt file content");
                return false;
            }
            
            // Save encrypted file
            if (file_put_contents($encryptedPath, $encryptedContent) === false) {
                error_log("Failed to save encrypted file to: " . $encryptedPath);
                return false;
            }
            
            // Verify the file was saved
            if (!file_exists($encryptedPath)) {
                error_log("Encrypted file not found after save: " . $encryptedPath);
                return false;
            }
            
            // Store in database - save relative path from whistleblowing folder
            $query = "INSERT INTO whistleblowing_attachments 
                      (report_id, file_name_encrypted, file_path_encrypted, file_hash, file_size, mime_type)
                      VALUES (:report_id, :name, :path, :hash, :size, :type)";
            
            $stmt = $this->conn->prepare($query);
            
            // Encrypt metadata
            $encryptedName = $this->encryption->encrypt($file['name']);
            $encryptedPathDb = $this->encryption->encrypt('uploads/' . $encryptedFilename);
            $fileHash = hash('sha256', $encryptedContent);
            
            $stmt->bindParam(':report_id', $reportId);
            $stmt->bindParam(':name', $encryptedName);
            $stmt->bindParam(':path', $encryptedPathDb);
            $stmt->bindParam(':hash', $fileHash);
            $stmt->bindParam(':size', $file['size']);
            $stmt->bindParam(':type', $actualMimeType); // Use actual MIME type
            
            if ($stmt->execute()) {
                error_log("Successfully uploaded and encrypted file: " . $file['name'] . " -> " . $encryptedFilename);
                return $this->conn->lastInsertId();
            } else {
                error_log("Failed to insert attachment record into database");
                // Clean up the file if database insert fails
                unlink($encryptedPath);
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log("Upload error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get attachments for a report
     */
    public function getAttachments($reportId) {
        try {
            $query = "SELECT * FROM whistleblowing_attachments WHERE report_id = :report_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':report_id', $reportId);
            $stmt->execute();
            
            $attachments = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $row['file_name'] = $this->encryption->decrypt($row['file_name_encrypted']);
                $row['file_path'] = $this->encryption->decrypt($row['file_path_encrypted']);
                $attachments[] = $row;
            }
            
            return $attachments;
            
        } catch (Exception $e) {
            error_log("Error getting attachments: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get report by ID and access code (for whistleblower)
     */
    public function getReportByAccessCode($reportId, $accessCode) {
        try {
            $query = "SELECT * FROM " . $this->table_name . " 
                      WHERE report_id = :report_id AND is_deleted = 0";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':report_id', $reportId);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $report = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Verify access code
                if ($this->encryption->verifyAccessCode($accessCode, $report['access_code'])) {
                    // Decrypt data
                    $report['title'] = $this->encryption->decrypt($report['title_encrypted']);
                    $report['description'] = $this->encryption->decrypt($report['description_encrypted']);
                    $report['persons_involved'] = $this->encryption->decrypt($report['persons_involved_encrypted']);
                    $report['evidence'] = $this->encryption->decrypt($report['evidence_encrypted']);
                    $report['contact'] = $this->encryption->decrypt($report['contact_encrypted']);
                    $report['admin_notes'] = $this->encryption->decrypt($report['admin_notes_encrypted']);
                    $report['resolution'] = $this->encryption->decrypt($report['resolution_encrypted']);
                    
                    // Get follow-ups
                    $report['followups'] = $this->getFollowups($reportId);
                    
                    // Get attachments
                    $report['attachments'] = $this->getAttachments($reportId);
                    
                    return $report;
                }
            }
            
            return null;
            
        } catch (Exception $e) {
            error_log("Error retrieving report: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get all reports (admin only)
     */
    public function getAllReports($status = null) {
        try {
            $query = "SELECT * FROM " . $this->table_name . " 
                      WHERE is_deleted = 0";
            
            if ($status) {
                $query .= " AND status = :status";
            }
            
            $query .= " ORDER BY priority_score DESC, submission_timestamp DESC";
            
            $stmt = $this->conn->prepare($query);
            
            if ($status) {
                $stmt->bindParam(':status', $status);
            }
            
            $stmt->execute();
            
            $reports = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                // Decrypt data
                $row['title'] = $this->encryption->decrypt($row['title_encrypted']);
                $row['description'] = $this->encryption->decrypt($row['description_encrypted']);
                $row['persons_involved'] = $this->encryption->decrypt($row['persons_involved_encrypted']);
                $row['evidence'] = $this->encryption->decrypt($row['evidence_encrypted']);
                $row['contact'] = $this->encryption->decrypt($row['contact_encrypted']);
                
                $reports[] = $row;
            }
            
            return $reports;
            
        } catch (Exception $e) {
            error_log("Error retrieving reports: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Update report status (admin only)
     */
    public function updateStatus($reportId, $status, $adminId, $adminNotes = null) {
        try {
            $query = "UPDATE " . $this->table_name . " 
                      SET status = :status, 
                          reviewed_by = :reviewed_by,
                          reviewed_at = NOW()";
            
            if ($adminNotes) {
                $query .= ", admin_notes_encrypted = :admin_notes";
            }
            
            if ($status === 'resolved') {
                $query .= ", resolved_at = NOW()";
            }
            
            $query .= " WHERE report_id = :report_id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':reviewed_by', $adminId);
            $stmt->bindParam(':report_id', $reportId);
            
            if ($adminNotes) {
                $encryptedNotes = $this->encryption->encrypt($adminNotes);
                $stmt->bindParam(':admin_notes', $encryptedNotes);
            }
            
            if ($stmt->execute()) {
                // Log action
                $this->logAction($reportId, $adminId, 'status_change', "Status changed to: $status");
                return true;
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log("Error updating status: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Add follow-up message
     */
    public function addFollowup($reportId, $message, $senderType, $senderId = null) {
        try {
            $encryptedMessage = $this->encryption->encrypt($message);
            
            $query = "INSERT INTO whistleblowing_followups 
                      (report_id, message_encrypted, sender_type, sender_id)
                      VALUES (:report_id, :message, :sender_type, :sender_id)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':report_id', $reportId);
            $stmt->bindParam(':message', $encryptedMessage);
            $stmt->bindParam(':sender_type', $senderType);
            $stmt->bindParam(':sender_id', $senderId);
            
            return $stmt->execute();
            
        } catch (Exception $e) {
            error_log("Error adding followup: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get follow-up messages
     */
    public function getFollowups($reportId) {
        try {
            $query = "SELECT * FROM whistleblowing_followups 
                      WHERE report_id = :report_id 
                      ORDER BY created_at ASC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':report_id', $reportId);
            $stmt->execute();
            
            $followups = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $row['message'] = $this->encryption->decrypt($row['message_encrypted']);
                $followups[] = $row;
            }
            
            return $followups;
            
        } catch (Exception $e) {
            error_log("Error retrieving followups: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Log action for audit trail
     */
    private function logAction($reportId, $userId, $action, $details = null) {
        try {
            $query = "INSERT INTO whistleblowing_access_logs 
                      (report_id, accessed_by, action, details, ip_address, user_agent)
                      VALUES (:report_id, :user_id, :action, :details, :ip, :agent)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':report_id', $reportId);
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':action', $action);
            $stmt->bindParam(':details', $details);
            
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
            
            $stmt->bindParam(':ip', $ip);
            $stmt->bindParam(':agent', $agent);
            
            $stmt->execute();
            
        } catch (Exception $e) {
            error_log("Error logging action: " . $e->getMessage());
        }
    }
    
    /**
     * Calculate priority score
     */
    private function calculatePriorityScore($severity) {
        $scores = [
            'critical' => 100,
            'high' => 75,
            'medium' => 50,
            'low' => 25
        ];
        
        return $scores[$severity] ?? 50;
    }
    
    /**
     * Get statistics
     */
    public function getStatistics() {
        try {
            $stats = [];
            
            // Total reports
            $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " WHERE is_deleted = 0";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // By status
            $query = "SELECT status, COUNT(*) as count FROM " . $this->table_name . " 
                      WHERE is_deleted = 0 GROUP BY status";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $stats[$row['status']] = $row['count'];
            }
            
            // By severity
            $query = "SELECT severity, COUNT(*) as count FROM " . $this->table_name . " 
                      WHERE is_deleted = 0 GROUP BY severity";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $stats['severity_' . $row['severity']] = $row['count'];
            }
            
            return $stats;
            
        } catch (Exception $e) {
            error_log("Error getting statistics: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Search reports
     */
    public function searchReports($searchTerm) {
        try {
            // Since data is encrypted, we need to get all and filter
            $allReports = $this->getAllReports();
            $filtered = [];
            
            foreach ($allReports as $report) {
                if (stripos($report['title'], $searchTerm) !== false ||
                    stripos($report['description'], $searchTerm) !== false ||
                    stripos($report['report_id'], $searchTerm) !== false) {
                    $filtered[] = $report;
                }
            }
            
            return $filtered;
            
        } catch (Exception $e) {
            error_log("Error searching reports: " . $e->getMessage());
            return [];
        }
    }
}