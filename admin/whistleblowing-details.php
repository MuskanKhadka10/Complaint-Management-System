<?php
// admin/whistleblowing-details.php
// View and manage individual whistleblowing report

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../whistleblowing/classes/Whistleblowing.php';
require_once '../whistleblowing/classes/Encryption.php';
require_once '../whistleblowing/classes/SecureDatabase.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Check if user is admin
$auth->requireAdmin();

// Ensure session variables are set
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_name'])) {
    // Redirect to login if session is invalid
    header('Location: ../login.php');
    exit();
}

$reportId = $_GET['id'] ?? '';
if (empty($reportId)) {
    header('Location: whistleblowing-reports.php');
    exit();
}

$whistleblowing = new Whistleblowing();
$encryption = new Encryption();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_status'])) {
        $newStatus = $_POST['status'];
        $adminNotes = $_POST['admin_notes'] ?? '';
        
        if ($whistleblowing->updateStatus($reportId, $newStatus, $_SESSION['user_id'], $adminNotes)) {
            $success = 'Status updated successfully';
        } else {
            $error = 'Failed to update status';
        }
    }
    
    if (isset($_POST['add_followup'])) {
        $message = $_POST['followup_message'];
        
        if ($whistleblowing->addFollowup($reportId, $message, 'admin', $_SESSION['user_id'])) {
            $success = 'Follow-up message added';
        } else {
            $error = 'Failed to add follow-up';
        }
    }
}

// Get report details (using admin access - no access code needed)
$secureDb = new SecureDatabase();
$conn = $secureDb->getConnection();

$query = "SELECT * FROM whistleblowing_reports WHERE report_id = :report_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':report_id', $reportId);
$stmt->execute();

if ($stmt->rowCount() > 0) {
    $report = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // AUTO-UPDATE STATUS: Mark as 'under_review' if currently 'new' (for notification count)
    if ($report['status'] === 'new' && !isset($_POST['update_status'])) {
        try {
            $autoUpdateQuery = "UPDATE whistleblowing_reports 
                               SET status = 'under_review', 
                                   reviewed_by = :reviewed_by,
                                   reviewed_at = NOW()
                               WHERE report_id = :report_id 
                               AND status = 'new'";
            
            $autoUpdateStmt = $conn->prepare($autoUpdateQuery);
            $autoUpdateStmt->bindParam(':reviewed_by', $_SESSION['user_id']);
            $autoUpdateStmt->bindParam(':report_id', $reportId);
            
            if ($autoUpdateStmt->execute() && $autoUpdateStmt->rowCount() > 0) {
                // Update the current report status
                $report['status'] = 'under_review';
                $report['reviewed_by'] = $_SESSION['user_id'];
                $report['reviewed_at'] = date('Y-m-d H:i:s');
                
                // Log this automatic status change - make all fields safe
                try {
                    $logQuery = "INSERT INTO whistleblowing_access_logs 
                                (report_id, accessed_by, accessed_by_name, action, details, ip_address, user_agent)
                                VALUES (:report_id, :user_id, :user_name, 'auto_status_change', 
                                        'Status automatically changed from new to under_review on first view', :ip, :agent)";
                    
                    $logStmt = $conn->prepare($logQuery);
                    $logStmt->bindParam(':report_id', $reportId);
                    $userId = $_SESSION['user_id'] ?? 0;
                    $userName = $_SESSION['user_name'] ?? 'Unknown';
                    $logStmt->bindParam(':user_id', $userId);
                    $logStmt->bindParam(':user_name', $userName);
                    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
                    $agent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255); // Limit user agent length
                    $logStmt->bindParam(':ip', $ip);
                    $logStmt->bindParam(':agent', $agent);
                    $logStmt->execute();
                } catch (Exception $logEx) {
                    // Continue even if logging fails
                    error_log("Failed to log auto status change: " . $logEx->getMessage());
                }
            }
        } catch (Exception $autoEx) {
            // Continue even if auto-update fails
            error_log("Failed to auto-update status: " . $autoEx->getMessage());
        }
    }
    
    // Decrypt data - handle null values safely
    $report['title'] = $report['title_encrypted'] ? $encryption->decrypt($report['title_encrypted']) : 'Untitled Report';
    $report['description'] = $report['description_encrypted'] ? $encryption->decrypt($report['description_encrypted']) : '';
    $report['persons_involved'] = $report['persons_involved_encrypted'] ? $encryption->decrypt($report['persons_involved_encrypted']) : '';
    $report['evidence'] = $report['evidence_encrypted'] ? $encryption->decrypt($report['evidence_encrypted']) : '';
    $report['contact'] = $report['contact_encrypted'] ? $encryption->decrypt($report['contact_encrypted']) : '';
    $report['admin_notes'] = $report['admin_notes_encrypted'] ? $encryption->decrypt($report['admin_notes_encrypted']) : '';
    $report['resolution'] = $report['resolution_encrypted'] ? $encryption->decrypt($report['resolution_encrypted']) : '';
    
    // Get follow-ups - handle errors
    try {
        $report['followups'] = $whistleblowing->getFollowups($reportId);
        // Decrypt follow-up messages
        foreach ($report['followups'] as &$followup) {
            $followup['message'] = $followup['message_encrypted'] ? $encryption->decrypt($followup['message_encrypted']) : '';
        }
    } catch (Exception $e) {
        $report['followups'] = [];
        error_log("Failed to get followups: " . $e->getMessage());
    }
    
    // Get attachments
    try {
        $attachQuery = "SELECT * FROM whistleblowing_attachments WHERE report_id = :report_id";
        $attachStmt = $conn->prepare($attachQuery);
        $attachStmt->bindParam(':report_id', $reportId);
        $attachStmt->execute();
        
        $attachments = [];
        while ($row = $attachStmt->fetch(PDO::FETCH_ASSOC)) {
            $row['file_name'] = $row['file_name_encrypted'] ? $encryption->decrypt($row['file_name_encrypted']) : null;
            if (!$row['file_name']) {
                $row['file_name'] = 'Attachment_' . $row['id'];
            }
            $fileExt = strtolower(pathinfo($row['file_name'], PATHINFO_EXTENSION));
            $row['is_image'] = in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp']);
            $row['file_ext'] = strtoupper($fileExt);
            $attachments[] = $row;
        }
    } catch (Exception $e) {
        $attachments = [];
        error_log("Failed to get attachments: " . $e->getMessage());
    }
    
    // Get access logs
    try {
        $logsQuery = "SELECT * FROM whistleblowing_access_logs WHERE report_id = :report_id ORDER BY id DESC"; // Assuming auto-increment id, or use access_timestamp if exists
        $logsStmt = $conn->prepare($logsQuery);
        $logsStmt->bindParam(':report_id', $reportId);
        $logsStmt->execute();
        $accessLogs = $logsStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $accessLogs = [];
        error_log("Failed to get access logs: " . $e->getMessage());
    }
    
    // Log access (regular view log) - handle safely
    try {
        $logQuery = "INSERT INTO whistleblowing_access_logs 
                     (report_id, accessed_by, accessed_by_name, action, ip_address, user_agent)
                     VALUES (:report_id, :user_id, :user_name, 'view', :ip, :agent)";
        
        $logStmt = $conn->prepare($logQuery);
        $logStmt->bindParam(':report_id', $reportId);
        $userId = $_SESSION['user_id'] ?? 0;
        $userName = $_SESSION['user_name'] ?? 'Unknown';
        $logStmt->bindParam(':user_id', $userId);
        $logStmt->bindParam(':user_name', $userName);
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $agent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255); // Limit user agent length
        $logStmt->bindParam(':ip', $ip);
        $logStmt->bindParam(':agent', $agent);
        $logStmt->execute();
    } catch (Exception $logEx) {
        // Continue even if logging fails
        error_log("Failed to log access: " . $logEx->getMessage());
    }
} else {
    header('Location: whistleblowing-reports.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Whistleblowing Report Details - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
    <style>
        * {
            box-sizing: border-box;
        }
        
        body {
            background: #f3f4f6;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
        }
        
        /* Override container styles for no sidebar */
        .container {
            display: block;
        }
        
        .main-content-full {
            padding: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .navigation-buttons {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }
        
        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        
        .back-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }
        
        .back-button.secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
            box-shadow: 0 4px 15px rgba(107, 114, 128, 0.3);
        }
        
        .back-button.secondary:hover {
            box-shadow: 0 6px 20px rgba(107, 114, 128, 0.4);
        }
        
        .page-header {
            margin-bottom: 2rem;
        }
        
        .page-title {
            font-size: 1.75rem;
            color: #1f2937;
            margin: 0;
        }
        
        /* Alert styles */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            font-weight: 500;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
            border: 1px solid #6ee7b7;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        
        .report-container {
            max-width: 1000px;
        }
        
        .report-header {
            background: white;
            padding: 2rem;
            border-radius: 16px;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            border: 1px solid #e5e7eb;
        }
        
        .report-header-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .report-header h2 {
            margin: 0;
            color: #1f2937;
            font-size: 1.5rem;
        }
        
        .report-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .meta-item {
            padding: 1.25rem;
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            transition: all 0.2s ease;
        }
        
        .meta-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        
        .meta-label {
            font-size: 0.8rem;
            color: #6b7280;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }
        
        .meta-value {
            font-weight: 600;
            color: #1f2937;
            font-size: 1rem;
        }
        
        .report-content {
            background: white;
            padding: 2rem;
            border-radius: 16px;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            border: 1px solid #e5e7eb;
        }
        
        .content-section {
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .content-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .section-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #f3f4f6;
        }
        
        .section-content {
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            padding: 1.25rem;
            border-radius: 10px;
            line-height: 1.7;
            color: #4b5563;
            border: 1px solid #e5e7eb;
        }
        
        /* Attachment styles */
        .attachments-section {
            margin-top: 1rem;
        }
        
        .attachments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.25rem;
            margin-bottom: 1rem;
        }
        
        .attachment-item {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        
        .attachment-item:hover {
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            transform: translateY(-3px);
        }
        
        .attachment-image-preview {
            width: 100%;
            height: 180px;
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }
        
        .attachment-image-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        
        .attachment-image-preview:hover img {
            transform: scale(1.05);
        }
        
        .attachment-image-preview:hover::after {
            content: 'Click to view';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.875rem;
        }
        
        .attachment-file-icon {
            width: 64px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 700;
        }
        
        .attachment-info {
            padding: 1.25rem;
        }
        
        .attachment-name {
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.5rem;
            word-break: break-word;
            line-height: 1.4;
        }
        
        .attachment-meta {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.875rem;
            color: #6b7280;
            flex-wrap: wrap;
        }
        
        .attachment-size {
            color: #6b7280;
        }
        
        .attachment-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        .btn-view-attachment,
        .btn-download-attachment {
            flex: 1;
            padding: 0.625rem;
            text-align: center;
            text-decoration: none;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-view-attachment {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
        }
        
        .btn-view-attachment:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
        }
        
        .btn-download-attachment {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.3);
        }
        
        .btn-download-attachment:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
        }
        
        .attachment-status {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.25rem 0.625rem;
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        /* Image modal */
        .image-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.95);
            z-index: 10000;
            cursor: zoom-out;
        }
        
        .image-modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-image-container {
            max-width: 90%;
            max-height: 90%;
            position: relative;
        }
        
        .modal-image {
            width: 100%;
            height: auto;
            max-height: 90vh;
            object-fit: contain;
            border-radius: 8px;
        }
        
        .modal-close {
            position: absolute;
            top: 20px;
            right: 40px;
            color: white;
            font-size: 36px;
            font-weight: bold;
            cursor: pointer;
            z-index: 10001;
            transition: color 0.2s ease;
        }
        
        .modal-close:hover {
            color: #f87171;
        }
        
        .modal-filename {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            color: white;
            background: rgba(0,0,0,0.8);
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
        }
        
        .security-notice {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border: 1px solid #fcd34d;
            color: #92400e;
            padding: 1rem 1.25rem;
            border-radius: 10px;
            margin-top: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 500;
        }
        
        .security-notice-icon {
            font-size: 1.25rem;
        }
        
        .status-update-form {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border: 2px solid #7dd3fc;
            padding: 2rem;
            border-radius: 16px;
            margin-bottom: 1.5rem;
        }
        
        .status-update-form h3 {
            margin: 0 0 1.5rem 0;
            color: #0c4a6e;
            font-size: 1.25rem;
        }
        
        .final-status-notice {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            border: 2px solid #6ee7b7;
            padding: 2rem;
            border-radius: 16px;
            margin-bottom: 1.5rem;
            color: #065f46;
        }
        
        .final-status-notice h3 {
            margin: 0 0 0.5rem 0;
            color: #065f46;
            font-size: 1.25rem;
        }
        
        .final-status-notice p {
            margin: 0.5rem 0 0 0;
        }
        
        .followup-section {
            background: white;
            padding: 2rem;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
            border: 1px solid #e5e7eb;
        }
        
        .followup-section h2 {
            margin: 0 0 1.5rem 0;
            font-size: 1.25rem;
            color: #1f2937;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #f3f4f6;
        }
        
        .followup-message {
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1.25rem;
            margin-bottom: 1rem;
            transition: all 0.2s ease;
            border-left: 4px solid #667eea;
        }
        
        .followup-message:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        
        .followup-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.75rem;
            font-size: 0.875rem;
            color: #6b7280;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        
        .followup-header span:first-child {
            font-weight: 600;
            color: #1f2937;
        }
        
        .followup-content {
            color: #4b5563;
            line-height: 1.6;
        }
        
        .admin-message {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 50%, #fef3c7 100%);
            border-color: #fcd34d;
            border-left-color: #f59e0b;
        }
        
        .whistleblower-message {
            background: linear-gradient(135deg, #e0e7ff 0%, #c7d2fe 50%, #e0e7ff 100%);
            border-color: #a5b4fc;
            border-left-color: #6366f1;
        }
        
        .access-logs {
            margin-top: 1.5rem;
            padding: 2rem;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            border: 1px solid #e5e7eb;
        }
        
        .access-logs h2 {
            margin: 0 0 1.5rem 0;
            font-size: 1.25rem;
            color: #1f2937;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #f3f4f6;
        }
        
        .log-entry {
            padding: 1rem;
            border-bottom: 1px solid #f3f4f6;
            font-size: 0.875rem;
            color: #4b5563;
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            border-radius: 8px;
            margin-bottom: 0.75rem;
        }
        
        .log-entry:last-child {
            margin-bottom: 0;
        }
        
        .log-entry strong {
            color: #1f2937;
        }
        
        .log-meta {
            margin-top: 0.5rem;
            font-size: 0.8rem;
            color: #9ca3af;
        }
        
        /* Status badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        
        .status-new {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            color: #1e40af;
        }
        
        .status-under_review {
            background: linear-gradient(135deg, #fed7aa 0%, #fdba74 100%);
            color: #9a3412;
        }
        
        .status-investigating {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            color: #92400e;
        }
        
        .status-resolved {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
        }
        
        .status-dismissed {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
        }
        
        .severity-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.375rem 0.875rem;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .severity-critical {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
        }
        
        .severity-high {
            background: linear-gradient(135deg, #fed7aa 0%, #fdba74 100%);
            color: #9a3412;
        }
        
        .severity-medium {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            color: #92400e;
        }
        
        .severity-low {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            color: #1e40af;
        }
        
        /* Form styles */
        .form-row {
            margin-bottom: 1.25rem;
        }
        
        .form-group {
            margin-bottom: 1.25rem;
        }
        
        .form-group label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
        }
        
        .form-control {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 1rem;
            font-family: inherit;
            transition: all 0.3s ease;
            background: white;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }
        
        select.form-control {
            cursor: pointer;
        }
        
        textarea.form-control {
            resize: vertical;
            min-height: 120px;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.875rem 1.75rem;
            font-size: 1rem;
            font-weight: 600;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }
        
        .contact-warning {
            color: #dc2626;
            margin-top: 0.75rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .main-content-full {
                padding: 1rem;
            }
            
            .report-header,
            .report-content,
            .status-update-form,
            .followup-section,
            .access-logs {
                padding: 1.5rem;
            }
            
            .report-header-top {
                flex-direction: column;
            }
            
            .attachments-grid {
                grid-template-columns: 1fr;
            }
            
            .navigation-buttons {
                flex-direction: column;
            }
            
            .back-button {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <!-- Image Modal -->
    <div id="imageModal" class="image-modal" onclick="closeImageModal()">
        <span class="modal-close" onclick="closeImageModal()">x</span>
        <div class="modal-image-container">
            <img id="modalImage" class="modal-image" src="" alt="">
            <div id="modalFilename" class="modal-filename"></div>
        </div>
    </div>
    
    <div class="container">
        <main class="main-content-full">
            <div class="navigation-buttons">
                <a href="dashboard.php" class="back-button">
                    <span>&larr;</span> Back to Dashboard
                </a>
                <a href="whistleblowing-reports.php" class="back-button secondary">
                    <span>&larr;</span> Back to Reports List
                </a>
            </div>
            
            <div class="page-header">
                <h1 class="page-title">Whistleblowing Report: <?php echo htmlspecialchars($report['report_id']); ?></h1>
            </div>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="report-container">
                <!-- Report Header -->
                <div class="report-header">
                    <div class="report-header-top">
                        <h2><?php echo htmlspecialchars($report['title']); ?></h2>
                        <span class="status-badge status-<?php echo $report['status']; ?>">
                            <?php echo str_replace('_', ' ', ucfirst($report['status'])); ?>
                        </span>
                    </div>
                    
                    <div class="report-meta">
                        <div class="meta-item">
                            <div class="meta-label">Severity</div>
                            <div class="meta-value">
                                <span class="severity-badge severity-<?php echo $report['severity']; ?>">
                                    <?php echo ucfirst($report['severity']); ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="meta-item">
                            <div class="meta-label">Submitted</div>
                            <div class="meta-value"><?php echo date('M d, Y h:i A', strtotime($report['submission_timestamp'])); ?></div>
                        </div>
                        
                        <div class="meta-item">
                            <div class="meta-label">Department</div>
                            <div class="meta-value"><?php echo htmlspecialchars($report['department_involved'] ?? 'Not specified'); ?></div>
                        </div>
                        
                        <div class="meta-item">
                            <div class="meta-label">Priority Score</div>
                            <div class="meta-value"><?php echo $report['priority_score']; ?></div>
                        </div>
                    </div>
                </div>
                
                <!-- Report Content -->
                <div class="report-content">
                    <div class="content-section">
                        <h3 class="section-title">Description</h3>
                        <div class="section-content">
                            <?php echo nl2br(htmlspecialchars($report['description'])); ?>
                        </div>
                    </div>
                    
                    <?php if ($report['persons_involved']): ?>
                    <div class="content-section">
                        <h3 class="section-title">Persons Involved</h3>
                        <div class="section-content">
                            <?php echo nl2br(htmlspecialchars($report['persons_involved'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($report['evidence']): ?>
                    <div class="content-section">
                        <h3 class="section-title">Evidence/Documentation</h3>
                        <div class="section-content">
                            <?php echo nl2br(htmlspecialchars($report['evidence'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Attachments Section -->
                    <?php if (!empty($attachments)): ?>
                    <div class="content-section">
                        <h3 class="section-title">Attachments (<?php echo count($attachments); ?>)</h3>
                        <div class="attachments-section">
                            <div class="attachments-grid">
                                <?php foreach ($attachments as $attachment): ?>
                                    <div class="attachment-item">
                                        <?php if ($attachment['is_image']): ?>
                                            <div class="attachment-image-preview" 
                                                 onclick="window.location.href='image-viewer.php?report_id=<?php echo urlencode($reportId); ?>&attachment_id=<?php echo $attachment['id']; ?>'">
                                                <img src="download-attachment.php?report_id=<?php echo urlencode($reportId); ?>&attachment_id=<?php echo $attachment['id']; ?>" 
                                                     alt="<?php echo htmlspecialchars($attachment['file_name']); ?>"
                                                     onerror="this.style.display='none'; this.parentElement.innerHTML='<span class=\'attachment-file-icon\'><?php echo $attachment['file_ext']; ?></span>';">
                                            </div>
                                        <?php else: ?>
                                            <div class="attachment-image-preview">
                                                <span class="attachment-file-icon"><?php echo $attachment['file_ext']; ?></span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="attachment-info">
                                            <div class="attachment-name"><?php echo htmlspecialchars($attachment['file_name']); ?></div>
                                            <div class="attachment-meta">
                                                <span class="attachment-size">
                                                    <?php 
                                                    $size = $attachment['file_size'];
                                                    if ($size < 1024) {
                                                        echo $size . ' B';
                                                    } elseif ($size < 1048576) {
                                                        echo round($size / 1024, 2) . ' KB';
                                                    } else {
                                                        echo round($size / 1048576, 2) . ' MB';
                                                    }
                                                    ?>
                                                </span>
                                                <span class="attachment-status">Encrypted</span>
                                            </div>
                                            
                                            <div class="attachment-actions">
                                                <?php if ($attachment['is_image']): ?>
                                                    <a href="image-viewer.php?report_id=<?php echo urlencode($reportId); ?>&attachment_id=<?php echo $attachment['id']; ?>" 
                                                       class="btn-view-attachment">View</a>
                                                <?php endif; ?>
                                                <a href="download-attachment.php?report_id=<?php echo urlencode($reportId); ?>&attachment_id=<?php echo $attachment['id']; ?>&download=1" 
                                                   class="btn-download-attachment">Download</a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                           
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($report['contact']): ?>
                    <div class="content-section">
                        <h3 class="section-title">Contact Information</h3>
                        <div class="section-content">
                            <p><strong>Provided Contact:</strong> <?php echo htmlspecialchars($report['contact']); ?></p>
                            <p class="contact-warning">Handle with extreme confidentiality</p>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($report['admin_notes']): ?>
                    <div class="content-section">
                        <h3 class="section-title">Administrative Notes/Resolution</h3>
                        <div class="section-content">
                            <?php echo nl2br(htmlspecialchars($report['admin_notes'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Status Update Form - Only show if not resolved or dismissed -->
                <?php if ($report['status'] !== 'resolved' && $report['status'] !== 'dismissed'): ?>
                <div class="status-update-form">
                    <h3>Update Status</h3>
                    <form method="POST" action="">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="status">New Status</label>
                                <select id="status" name="status" class="form-control" required>
                                    <option value="">Select Status</option>
                                    <option value="new" <?php echo $report['status'] === 'new' ? 'selected' : ''; ?>>New</option>
                                    <option value="under_review" <?php echo $report['status'] === 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                                    <option value="investigating" <?php echo $report['status'] === 'investigating' ? 'selected' : ''; ?>>Investigating</option>
                                    <option value="resolved" <?php echo $report['status'] === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                    <option value="dismissed" <?php echo $report['status'] === 'dismissed' ? 'selected' : ''; ?>>Dismissed</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="admin_notes">Administrative Notes/Resolution</label>
                            <textarea id="admin_notes" name="admin_notes" class="form-control"
                                      placeholder="Add notes about the investigation, actions taken, or resolution..."><?php echo htmlspecialchars($report['admin_notes'] ?? ''); ?></textarea>
                        </div>
                        
                        <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                    </form>
                </div>
                <?php else: ?>
                <div class="final-status-notice">
                    <h3>Report Status: <?php echo str_replace('_', ' ', ucfirst($report['status'])); ?></h3>
                    <p>This report has been marked as <strong><?php echo $report['status']; ?></strong> and is now closed. The status cannot be changed further.</p>
                    <?php if ($report['resolved_at']): ?>
                        <p>Date closed: <?php echo date('F d, Y h:i A', strtotime($report['resolved_at'])); ?></p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Follow-up Section -->
<div class="followup-section">
    <h2>Follow-up Communications</h2>

    <?php if (!empty($report['followups'])): ?>
        <?php foreach ($report['followups'] as $followup): ?>
            
            <?php
                // Safe values
                $senderType = $followup['sender_type'] ?? 'unknown';
                $senderName = htmlspecialchars($followup['sender_name'] ?? 'Anonymous');
                $message = nl2br(htmlspecialchars($followup['message'] ?? ''));

                // Handle timestamp safely
                $time = $followup['timestamp'] ?? null;
                $formattedTime = $time ? date('M d, Y h:i A', strtotime($time)) : 'No date available';
            ?>

            <div class="followup-message <?php echo $senderType === 'admin' ? 'admin-message' : 'whistleblower-message'; ?>">
                <div class="followup-header">
                    <span>
                        <?php echo ucfirst($senderType); ?> - <?php echo $senderName; ?>
                    </span>
                    <span>
                        <?php echo $formattedTime; ?>
                    </span>
                </div>

                <div class="followup-content">
                    <?php echo $message; ?>
                </div>
            </div>

        <?php endforeach; ?>
    <?php else: ?>
        <p style="color: #6b7280;">No follow-up messages yet.</p>
    <?php endif; ?>

    <?php if (($report['status'] ?? '') !== 'resolved' && ($report['status'] ?? '') !== 'dismissed'): ?>
        <form method="POST" action="" style="margin-top: 1.5rem;">
            <h3 style="margin-bottom: 1rem; color: #1f2937;">Add Follow-up Message</h3>
            <textarea name="followup_message" class="form-control" placeholder="Enter your message here..." required></textarea>
            <button type="submit" name="add_followup" class="btn btn-primary" style="margin-top: 1rem;">
                Send Message
            </button>
        </form>
    <?php endif; ?>
</div>

                <!-- Access Logs -->
                <div class="access-logs">
                    <h2>Access Audit Logs</h2>
                    <?php if (!empty($accessLogs)): ?>
                        <?php foreach ($accessLogs as $log): ?>
                            <div class="log-entry">
                                <strong><?php echo htmlspecialchars(ucfirst($log['action'])); ?></strong> by <?php echo htmlspecialchars($log['accessed_by_name']); ?> 
                                (ID: <?php echo $log['accessed_by']; ?>) 
                                <?php if (isset($log['access_timestamp'])): ?>
                                    on <?php echo date('M d, Y h:i A', strtotime($log['access_timestamp'])); ?>
                                <?php endif; ?>
                                <?php if ($log['details']): ?> - <?php echo htmlspecialchars($log['details']); ?><?php endif; ?>
                                <div class="log-meta">
                                    IP: <?php echo htmlspecialchars($log['ip_address'] ?? 'N/A'); ?> | User Agent: <?php echo htmlspecialchars($log['user_agent'] ?? 'N/A'); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #6b7280;">No access logs found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        function closeImageModal() {
            document.getElementById('imageModal').classList.remove('active');
        }
        
        // Close modal on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeImageModal();
            }
        });
    </script>
</body>
</html>