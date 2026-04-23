<?php
// admin/view-complaint.php - Complete Updated Version with Training Modal
require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/Complaint.php';
require_once '../classes/Feedback.php';
require_once '../classes/PureRuleEngine.php';
require_once '../classes/User.php';
require_once '../classes/PriorityClassifier/PriorityIntegration.php';
require_once '../init/initialize-rule-engine.php';

$database = new Database();
$db = $database->getConnection();

$auth = new Auth($db);
$complaint_obj = new Complaint($db);
$feedback = new Feedback($db);
$user = new User($db);

$auth->requireAdmin();

$complaint_id = $_GET['id'] ?? 0;

// Get complaint details
$complaint_data = $complaint_obj->getComplaintById($complaint_id);

if (!$complaint_data) {
    header('Location: complaints.php');
    exit();
}

// Get time analytics for the complaint using the updated method
$time_analytics = $complaint_obj->getTimeAnalytics($complaint_id);

$show_time_analytics = false;
// Only show analytics for registered complaints that are not rejected
if ($complaint_data['is_registered'] && $complaint_data['status'] !== 'rejected') {
    $show_time_analytics = true;
}

// Get suggested resolution time
$suggested_time = $complaint_obj->getSuggestedResolutionTime($complaint_data['category_id']);

// Get all attachments
$attachments_query = "SELECT * FROM complaint_attachments WHERE complaint_id = :complaint_id ORDER BY id";
$attach_stmt = $db->prepare($attachments_query);
$attach_stmt->bindParam(':complaint_id', $complaint_id);
$attach_stmt->execute();
$attachments = $attach_stmt->fetchAll(PDO::FETCH_ASSOC);

$ruleEngine = PureRuleEngine::getInstance();

// Check if there's existing learning feedback for this complaint
$feedback_query = "SELECT * FROM priority_learning_feedback WHERE complaint_id = :complaint_id ORDER BY created_at DESC LIMIT 1";
$feedback_stmt = $db->prepare($feedback_query);
$feedback_stmt->bindParam(':complaint_id', $complaint_id);
$feedback_stmt->execute();
$learning_feedback = $feedback_stmt->fetch(PDO::FETCH_ASSOC);

// Handle POST requests
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Handle manual registration
    if (isset($_POST['register_complaint'])) {
        if ($complaint_obj->registerComplaint($complaint_id, $_SESSION['user_id'])) {
            header('Location: view-complaint.php?id=' . $complaint_id . '&registered=1');
            exit();
        }
    }
    
    // Handle rejection
    if (isset($_POST['reject_complaint'])) {
        $rejection_reason = $_POST['rejection_reason'];
        if ($complaint_obj->rejectComplaint($complaint_id, $rejection_reason, $_SESSION['user_id'])) {
            header('Location: view-complaint.php?id=' . $complaint_id . '&rejected=1');
            exit();
        }
    }
    
    // Handle status update
    if (isset($_POST['action']) && $_POST['action'] === 'update_status') {
        $new_status = $_POST['new_status'];
        $admin_remarks = $_POST['admin_remarks'] ?? '';
        $estimated_hours = null;
        
        // Only get estimated hours if changing to work_in_progress AND work hasn't started yet
        if ($new_status === 'work_in_progress' && !$complaint_data['work_started_at']) {
            $estimated_hours = $_POST['estimated_hours'] ?? $suggested_time;
        }
        
        if ($complaint_obj->updateStatusWithRuleEngine($complaint_id, $new_status, $admin_remarks, $estimated_hours, $_SESSION['user_id'])) {
            header('Location: view-complaint.php?id=' . $complaint_id . '&success=1');
            exit();
        } else {
            $error_message = "Failed to update status. Please try again.";
        }
    }
    
    // Handle forwarding to sub-admin
    if (isset($_POST['forward_to_subadmin'])) {
        $subadmin_id = $_POST['subadmin_id'];
        $forward_note = $_POST['forward_note'];
        
        // Deactivate any existing forwards
        $deactivate_query = "UPDATE complaint_forwards SET is_active = 0 WHERE complaint_id = :complaint_id";
        $deactivate_stmt = $db->prepare($deactivate_query);
        $deactivate_stmt->bindParam(':complaint_id', $complaint_id);
        $deactivate_stmt->execute();
        
        // Insert new forward
        $query = "INSERT INTO complaint_forwards (complaint_id, forwarded_from, forwarded_to, forward_note, forwarded_at, is_active) 
                  VALUES (:complaint_id, :from_id, :to_id, :note, NOW(), 1)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':complaint_id', $complaint_id);
        $stmt->bindParam(':from_id', $_SESSION['user_id']);
        $stmt->bindParam(':to_id', $subadmin_id);
        $stmt->bindParam(':note', $forward_note);
        
        if ($stmt->execute()) {
            $update_query = "UPDATE complaints SET assigned_to = :subadmin_id WHERE id = :complaint_id";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->bindParam(':subadmin_id', $subadmin_id);
            $update_stmt->bindParam(':complaint_id', $complaint_id);
            $update_stmt->execute();
            
            header('Location: view-complaint.php?id=' . $complaint_id . '&forwarded=1');
            exit();
        }
    }
    
    // Handle priority override submission
    if (isset($_POST['action']) && $_POST['action'] == 'override_priority') {
        $new_priority = $_POST['new_priority'] ?? '';
        $override_reason = $_POST['override_reason'] ?? '';
        
        if (!empty($new_priority) && in_array($new_priority, ['high', 'medium', 'low'])) {
            $priorityIntegration = new PriorityIntegration();
            $result = $priorityIntegration->overridePriority(
                $complaint_id,
                $new_priority,
                $override_reason,
                $_SESSION['user_id']
            );
            
            if ($result['success']) {
                $success_message = "Priority successfully overridden to " . strtoupper($new_priority);
                // Refresh complaint data
                $complaint_data = $complaint_obj->getComplaintById($complaint_id);
            } else {
                $error_message = "Failed to override priority: " . ($result['error'] ?? 'Unknown error');
            }
        }
    }
    
    // Handle Add to Training submission
    if (isset($_POST['action']) && $_POST['action'] == 'add_to_training') {
        $original_priority = $_POST['original_priority'] ?? '';
        $corrected_priority = $_POST['corrected_priority'] ?? '';
        $correction_reason = $_POST['correction_reason'] ?? '';
        $patterns_identified = $_POST['patterns_identified'] ?? '';
        
        if (!empty($original_priority) && !empty($corrected_priority)) {
            try {
                // Insert or update learning feedback
                $insert_query = "INSERT INTO priority_learning_feedback 
                                (complaint_id, original_priority, corrected_priority, corrected_by, 
                                 correction_reason, patterns_identified, added_to_training, created_at) 
                                VALUES (:complaint_id, :original_priority, :corrected_priority, :corrected_by, 
                                        :correction_reason, :patterns_identified, 1, NOW())";
                
                $insert_stmt = $db->prepare($insert_query);
                $insert_stmt->bindParam(':complaint_id', $complaint_id);
                $insert_stmt->bindParam(':original_priority', $original_priority);
                $insert_stmt->bindParam(':corrected_priority', $corrected_priority);
                $insert_stmt->bindParam(':corrected_by', $_SESSION['user_id']);
                $insert_stmt->bindParam(':correction_reason', $correction_reason);
                $insert_stmt->bindParam(':patterns_identified', $patterns_identified);
                
                if ($insert_stmt->execute()) {
                    // Also update the complaint priority if needed
                    if ($corrected_priority != $complaint_data['computed_priority']) {
                        $priorityIntegration = new PriorityIntegration();
                        $priorityIntegration->overridePriority(
                            $complaint_id,
                            $corrected_priority,
                            "Added to training dataset: " . $correction_reason,
                            $_SESSION['user_id']
                        );
                    }
                    
                    $success_message = "Successfully added to training dataset.";
                    // Refresh learning feedback
                    $feedback_stmt->execute();
                    $learning_feedback = $feedback_stmt->fetch(PDO::FETCH_ASSOC);
                    // Refresh complaint data
                    $complaint_data = $complaint_obj->getComplaintById($complaint_id);
                } else {
                    $error_message = "Failed to add to training dataset.";
                }
            } catch (Exception $e) {
                $error_message = "Error: " . $e->getMessage();
            }
        } else {
            $error_message = "Please select both original and corrected priorities.";
        }
    }
    
    // Handle Remove from Training
    if (isset($_POST['action']) && $_POST['action'] == 'remove_from_training') {
        $feedback_id = $_POST['feedback_id'] ?? 0;
        
        if ($feedback_id > 0) {
            $update_query = "UPDATE priority_learning_feedback SET added_to_training = 0 WHERE id = :feedback_id";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->bindParam(':feedback_id', $feedback_id);
            
            if ($update_stmt->execute()) {
                $success_message = "Successfully removed from training dataset.";
                // Refresh learning feedback
                $feedback_stmt->execute();
                $learning_feedback = $feedback_stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $error_message = "Failed to remove from training dataset.";
            }
        }
    }
}

// Get sub-admins for forwarding
$subadmins = $user->getAllSubAdmins();

// Get feedback if resolved
$feedback_data = null;
if ($complaint_data['status'] === 'resolved') {
    $feedback_data = $feedback->getFeedbackByComplaint($complaint_id);
}

// Get forwarding information
$forward_query = "SELECT cf.*, u.name as forwarded_to_name, u.email as forwarded_to_email 
                  FROM complaint_forwards cf 
                  LEFT JOIN users u ON cf.forwarded_to = u.id 
                  WHERE cf.complaint_id = :complaint_id AND cf.is_active = 1";
$forward_stmt = $db->prepare($forward_query);
$forward_stmt->bindParam(':complaint_id', $complaint_id);
$forward_stmt->execute();
$forward_data = $forward_stmt->fetch(PDO::FETCH_ASSOC);

// Get priority analysis if it exists
$priority_analysis = null;
if (!empty($complaint_data['priority_analysis'])) {
    $priority_analysis = json_decode($complaint_data['priority_analysis'], true);
}

// Get URL parameters
$success = isset($_GET['success']);
$forwarded = isset($_GET['forwarded']);
$registered = isset($_GET['registered']);
$rejected = isset($_GET['rejected']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Complaint #<?php echo str_pad($complaint_id, 5, '0', STR_PAD_LEFT); ?> - Admin CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
    <style>
        :root {
            --admin-primary: #667eea;
            --admin-secondary: #764ba2;
        }
        
        .header {
            background: linear-gradient(135deg, var(--admin-primary) 0%, var(--admin-secondary) 100%);
        }
        
        .registration-banner {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            padding: 1.5rem;
            margin: 1.5rem 0;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            animation: slideIn 0.5s ease;
        }
        
        .registration-banner.not-registered {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        
        .registration-banner.rejected {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }
        
        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .registration-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .registration-icon {
            font-size: 2rem;
        }
        
        .resolution-time-section {
            background: linear-gradient(135deg, var(--admin-primary) 0%, var(--admin-secondary) 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin: 2rem 0;
        }
        
        .resolution-time-section h3 {
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .time-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1.5rem;
        }
        
        .time-stat {
            text-align: center;
            background: rgba(255,255,255,0.2);
            padding: 1rem;
            border-radius: 8px;
            backdrop-filter: blur(10px);
        }
        
        .time-stat-value {
            font-size: 1.8rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .time-stat-value.overdue {
            color: #ff6b6b;
        }
        
        .time-stat-label {
            font-size: 0.875rem;
            opacity: 0.9;
        }
        
        .forwarding-info {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border: 2px solid #0ea5e9;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .forwarding-info h3 {
            color: #0369a1;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .forwarding-info h3::before {
            content: "📥";
            font-size: 1.5rem;
        }
        
        .forwarding-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        
        .forwarding-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .forwarding-label {
            font-size: 0.875rem;
            color: #64748b;
            font-weight: 500;
        }
        
        .forwarding-value {
            color: #0f172a;
            font-weight: 600;
        }
        
        .forward-note {
            grid-column: span 2;
            background: white;
            padding: 1rem;
            border-radius: 8px;
            border-left: 4px solid #0ea5e9;
            margin-top: 0.5rem;
        }
        
        .forward-note-label {
            color: #0369a1;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .forward-note-text {
            color: #334155;
            line-height: 1.6;
        }
        
        .resolution-input-group {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1rem;
            align-items: end;
            margin-top: 0.5rem;
        }
        
        .btn-suggestion {
            background: var(--admin-primary);
            color: white;
            padding: 0.75rem 1rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s;
        }
        
        .btn-suggestion:hover {
            background: var(--admin-secondary);
            transform: translateY(-2px);
        }
        
        .estimated-date-display {
            background: #f7fafc;
            padding: 1rem;
            border-radius: 8px;
            margin-top: 1rem;
            border-left: 4px solid #48bb78;
        }
        
        .estimated-date-display strong {
            color: #22543d;
        }
        
        .analytics-preview {
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            padding: 1.5rem;
            margin-top: 1rem;
        }
        
        .analytics-preview h4 {
            color: #2d3748;
            margin-bottom: 1rem;
        }
        
        .analytics-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
        }
        
        .analytics-item {
            text-align: center;
            padding: 1rem;
            background: #f7fafc;
            border-radius: 8px;
        }
        
        .analytics-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--admin-primary);
        }
        
        .analytics-label {
            font-size: 0.875rem;
            color: #718096;
            margin-top: 0.25rem;
        }
        
        /* Fixed Attachments Section */
        .attachments-section {
            margin-top: 2rem;
        }
        
        .attachments-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .attachment-item {
            position: relative;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
            background: white;
            transition: all 0.3s ease;
            cursor: pointer;
            height: 150px;
        }
        
        .attachment-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            border-color: var(--admin-primary);
        }
        
        .attachment-image {
            width: 100%;
            height: 120px;
            object-fit: cover;
            display: block;
        }
        
        .attachment-file {
            height: 120px;
            padding: 2rem 1rem;
            text-align: center;
            background: #f9fafb;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        .attachment-icon {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
        
        .attachment-name {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 0.5rem;
            font-size: 0.75rem;
            color: #4a5568;
            text-align: center;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            background: rgba(255, 255, 255, 0.95);
            border-top: 1px solid #e2e8f0;
        }
        
        .no-attachments {
            color: #6b7280;
            font-style: italic;
        }
        
        .complaint-details {
            max-width: 1000px;
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .registration-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-register, .btn-reject {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 0.875rem;
        }
        
        .btn-register {
            background: white;
            color: #22c55e;
        }
        
        .btn-reject {
            background: rgba(255,255,255,0.2);
            color: white;
            border: 1px solid white;
        }
        
        .action-buttons-group {
            display: flex;
            gap: 1rem;
            justify-content: center;
            padding: 1.5rem;
            background: #f9fafb;
            border-radius: 8px;
        }
        
        .content-card {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        
        .content-card h2, .content-card h3 {
            color: #1f2937;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #e5e7eb;
        }
        
        /* Modal Styles - PROPERLY CENTERED VERSION */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            align-items: center;
            justify-content: center;
        }
        
        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background-color: white;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            position: relative;
            margin-left: -189px;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            background: linear-gradient(135deg, var(--admin-primary) 0%, var(--admin-secondary) 100%);
            color: white;
            border-radius: 12px 12px 0 0;
        }
        
        .modal-header.danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }
        
        .modal-body {
            padding: 1.5rem;
        }
        
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
            padding: 1rem 1.5rem;
            border-top: 1px solid #e5e7eb;
            background: #f8f9fa;
            border-radius: 0 0 12px 12px;
        }
        
        .close {
            font-size: 1.5rem;
            font-weight: bold;
            color: white;
            cursor: pointer;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255,255,255,0.2);
            transition: all 0.3s;
        }
        
        .close:hover {
            background: rgba(255,255,255,0.3);
            transform: rotate(90deg);
        }
        
        .modal-header h2, .modal-header h3 {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 500;
        }
        
        .form-group {
            margin-bottom: 1.25rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #374151;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .form-select, .form-input, .form-textarea {
            width: 100%;
            padding: 0.5rem 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 0.875rem;
            transition: border-color 0.2s;
        }
        
        .form-select:focus, .form-input:focus, .form-textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        /* Resolution Time Analytics Box */
        .resolution-analytics-box {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        
        .resolution-analytics-box h4 {
            margin: 0 0 0.75rem 0;
            font-size: 0.875rem;
            color: #495057;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .time-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.75rem;
        }
        
        .time-item {
            text-align: center;
            background: white;
            padding: 0.75rem 0.5rem;
            border-radius: 6px;
            border: 1px solid #e5e7eb;
        }
        
        .time-label {
            display: block;
            font-size: 0.7rem;
            color: #6b7280;
            margin-bottom: 0.25rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .time-value {
            display: block;
            font-size: 1.25rem;
            font-weight: 600;
            color: #111827;
        }
        
        .time-value.warning {
            color: #f59e0b;
        }
        
        .time-value.danger {
            color: #dc2626;
        }
        
        .time-value.success {
            color: #10b981;
        }
        
        /* Extension Button */
        .btn-extend {
            width: 100%;
            background: #f59e0b;
            color: white;
            border: none;
            padding: 0.625rem 1rem;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            margin-top: 0.75rem;
            transition: background 0.2s;
        }
        
        .btn-extend:hover {
            background: #d97706;
        }
        
        /* Info Box */
        .info-box {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 6px;
            padding: 0.75rem;
            margin-top: 1rem;
            font-size: 0.8rem;
        }
        
        .info-box p {
            margin: 0.25rem 0;
            color: #1e40af;
        }
        
        /* Modal Footer */
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5a67d8;
        }
        
        .btn-secondary {
            background: #6b7280;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #4b5563;
        }
        
        .btn-suggestion {
            background: #667eea;
            color: white;
            padding: 0.4rem 0.75rem;
            border: none;
            border-radius: 4px;
            font-size: 0.75rem;
            cursor: pointer;
            margin-top: 0.5rem;
        }
        
        .btn-suggestion:hover {
            background: #5a67d8;
        }
        
        .estimated-date-info {
            margin-top: 0.5rem;
            padding: 0.5rem;
            background: #f0fdf4;
            border-radius: 4px;
            font-size: 0.8rem;
            color: #166534;
        }
        
        /* Priority Section Styles */
        .priority-section {
            background: linear-gradient(135deg, #667eea15 0%, #764ba215 100%);
            border: 2px solid #667eea30;
            margin: 1.5rem 0;
        }
        
        .priority-section h3 {
            color: #5a67d8;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .priority-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .priority-item {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .priority-item.full-width {
            grid-column: 1 / -1;
        }
        
        .priority-item label {
            font-weight: 600;
            color: #4a5568;
            font-size: 0.9rem;
        }
        
        .computed-priority-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .computed-priority-high {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: #991b1b;
            border: 2px solid #fca5a5;
        }
        
        .computed-priority-medium {
            background: linear-gradient(135deg, #fed7aa, #fdba74);
            color: #92400e;
            border: 2px solid #fb923c;
        }
        
        .computed-priority-low {
            background: linear-gradient(135deg, #dbeafe, #bfdbfe);
            color: #1e40af;
            border: 2px solid #93c5fd;
        }
        
        .confidence-meter {
            position: relative;
            background: #e5e7eb;
            height: 30px;
            border-radius: 15px;
            overflow: hidden;
            max-width: 300px;
        }
        
        .confidence-bar {
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            background: linear-gradient(90deg, #667eea, #764ba2);
            transition: width 0.5s ease;
        }
        
        .confidence-text {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            font-weight: 600;
            color: #1f2937;
            z-index: 1;
        }
        
        .override-info {
            background: #fef3c7;
            padding: 1rem;
            border-radius: 8px;
            border-left: 4px solid #f59e0b;
        }
        
        .override-badge {
            background: #f59e0b;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .override-reason {
            margin-top: 0.5rem;
            color: #78350f;
        }
        
        .analysis-details {
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 2px solid #e5e7eb;
        }
        
        .analysis-details h4 {
            color: #4b5563;
            margin-bottom: 1rem;
        }
        
        .feature-analysis,
        .similar-complaints {
            margin-top: 1.5rem;
        }
        
        .feature-analysis h5,
        .similar-complaints h5 {
            color: #6b7280;
            font-size: 0.9rem;
            margin-bottom: 0.75rem;
        }
        
        .feature-analysis ul {
            list-style: none;
            padding: 0;
        }
        
        .feature-analysis li {
            padding: 0.5rem;
            background: white;
            margin-bottom: 0.5rem;
            border-radius: 6px;
            border-left: 3px solid #667eea;
            font-size: 0.9rem;
        }
        
        .similar-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .similar-item {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            display: grid;
            grid-template-columns: auto auto 1fr;
            gap: 1rem;
            align-items: center;
        }
        
        .similarity-score {
            background: #f3f4f6;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #4b5563;
        }
        
        .similar-priority {
            padding: 0.25rem 0.5rem;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .priority-high {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .priority-medium {
            background: #fed7aa;
            color: #92400e;
        }
        
        .priority-low {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .similar-text {
            font-size: 0.85rem;
            color: #6b7280;
            margin: 0;
        }
        
        .no-classification {
            background: #f9fafb;
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
            color: #6b7280;
        }
        
        .priority-override-section {
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 2px dashed #cbd5e0;
        }
        
        .priority-override-section h4 {
            color: #e53e3e;
            margin-bottom: 1rem;
        }
        
        .override-form .form-row {
            display: flex;
            gap: 1rem;
            align-items: flex-end;
        }
        
        .override-form .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .override-form .form-group.flex-grow {
            flex: 1;
        }
        
        .override-form label {
            font-size: 0.875rem;
            font-weight: 600;
            color: #4a5568;
        }
        
        .override-form select,
        .override-form input[type="text"] {
            padding: 0.5rem;
            border: 1px solid #cbd5e0;
            border-radius: 6px;
            font-size: 0.9rem;
        }
        
        .override-form .btn-warning {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
            padding: 0.5rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .override-form .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
        }
        
        /* Training Status Badge */
        .training-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-left: 1rem;
            animation: pulse 2s ease-in-out infinite;
        }
        
        @keyframes pulse {
            0%, 100% {
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            }
            50% {
                box-shadow: 0 0 0 10px rgba(16, 185, 129, 0);
            }
        }
        
        /* Training Button */
        .btn-add-training {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.3);
        }
        
        .btn-add-training:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
        }
        
        /* Enhanced training info display */
        .training-info-enhanced {
            background: linear-gradient(135deg, #ecfdf5, #d1fae5);
            padding: 1.25rem;
            border-radius: 10px;
            border-left: 4px solid #10b981;
            margin-bottom: 1rem;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.1);
        }
        
        .training-info-enhanced p {
            margin: 0.5rem 0;
            color: #064e3b;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .training-badge {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-success {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 0.5rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            padding: 0.5rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }
        
        /* Responsive adjustments */
        @media (max-width: 1200px) {
            .modal-content {
                margin-left: -120px;
            }
        }
        
        @media (max-width: 768px) {
            .detail-grid,
            .forwarding-details {
                grid-template-columns: 1fr;
            }
            
            .forward-note {
                grid-column: span 1;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .form-actions .btn {
                width: 100%;
            }
            
            .analytics-grid {
                grid-template-columns: 1fr;
            }
            
            .modal-content {
                margin-left: 0;
                width: 95%;
            }
            
            .priority-info-grid {
                grid-template-columns: 1fr;
            }
            
            .override-form .form-row {
                flex-direction: column;
            }
            
            .similar-item {
                grid-template-columns: 1fr;
                gap: 0.5rem;
            }
        }
        
        /* Additional CSS for Enhanced Complaint Information Section */
        .detail-item label {
            color: #6b7280;
            font-size: 0.875rem;
            margin-bottom: 0.25rem;
            display: block;
        }
        
        .detail-item strong {
            font-weight: 700;
        }
        
        .description-content {
            color: #1f2937;
            font-size: 1rem;
        }
        
        .remarks-content {
            color: #78350f;
            font-size: 1rem;
        }
        
        .attachments-section label {
            font-weight: 700;
            color: #374151;
            margin-bottom: 0.75rem;
            display: block;
        }
        
        .attachment-count {
            background: var(--admin-primary);
            color: white;
            padding: 0.125rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            margin-left: 0.5rem;
        }
        
        /* Style for the star ratings in User Feedback */
        .feedback-content .rating .star {
            color: #FFD700;
            font-size: 1.2rem;
        }
        
        .feedback-content .rating .star.filled {
            color: #FFD700;
        }
        
        .feedback-content .rating .star:not(.filled) {
            color: #ccc;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Complaint #<?php echo str_pad($complaint_id, 5, '0', STR_PAD_LEFT); ?></h1>
                <a href="complaints.php" class="btn btn-secondary">← Back to Complaints</a>
            </div>
            
            <?php if (isset($error_message) && !empty($error_message)): ?>
                <div class="error-message">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    Status and resolution time updated successfully!
                </div>
            <?php endif; ?>
            
            <?php if ($registered): ?>
                <div class="alert alert-success">
                    Complaint registered successfully!
                </div>
            <?php endif; ?>
            
            <?php if ($rejected): ?>
                <div class="alert alert-warning">
                    Complaint has been rejected.
                </div>
            <?php endif; ?>
            
            <?php if ($forwarded): ?>
                <div class="alert alert-success">
                    Complaint forwarded to sub-admin successfully!
                </div>
            <?php endif; ?>
            
            <!-- Registration Status Banner - MOVED TO TOP -->
            <?php if ($complaint_data['is_rejected']): ?>
            <div class="registration-banner rejected">
                <div class="registration-info">
                    <div class="registration-icon">❌</div>
                    <div>
                        <h3>Complaint Rejected</h3>
                        <p>
                            Reason: <?php echo htmlspecialchars($complaint_data['rejection_reason']); ?>
                            • Rejected on: <?php echo date('M d, Y h:i A', strtotime($complaint_data['rejected_at'])); ?>
                        </p>
                    </div>
                </div>
            </div>
            <?php elseif ($complaint_data['is_registered']): ?>
            <div class="registration-banner">
                <div class="registration-info">
                    <div class="registration-icon">✅</div>
                    <div>
                        <h3>Complaint Registered</h3>
                        <p>
                            Acknowledged by <?php echo htmlspecialchars($complaint_data['registered_by_name'] ?? 'Admin'); ?> 
                            on <?php echo date('M d, Y h:i A', strtotime($complaint_data['registered_at'])); ?>
                            <?php if ($complaint_data['estimated_resolution_date']): ?>
                                • Estimated Resolution: <?php echo date('M d, Y h:i A', strtotime($complaint_data['estimated_resolution_date'])); ?>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="registration-banner not-registered">
                <div class="registration-info">
                    <div class="registration-icon">⚠️</div>
                    <div>
                        <h3>Registration Pending</h3>
                        <p>This complaint needs to be registered or rejected before processing</p>
                    </div>
                </div>
                <div class="registration-actions">
                    <button class="btn-register" onclick="showRegisterModal()">✔ Register</button>
                    <button class="btn-reject" onclick="showRejectModal()">✗ Reject</button>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Priority Classification Section -->
            <div class="content-card priority-section">
                <h3>
                     Priority Analysis 
                    <?php if ($learning_feedback && $learning_feedback['added_to_training'] == 1): ?>
                        <span class="training-status-badge">
                            ✓ In Training Dataset
                        </span>
                    <?php endif; ?>
                </h3>
                
                <div class="priority-display">
                    <?php if (!empty($complaint_data['computed_priority'])): ?>
                        <div class="priority-info-grid">
                            <div class="priority-item">
                                <label>Computed Priority:</label>
                                <span class="computed-priority-badge computed-priority-<?php echo $complaint_data['computed_priority']; ?>">
                                    <?php echo strtoupper($complaint_data['computed_priority']); ?>
                                </span>
                            </div>
                            
                            <div class="priority-item">
                                <label>Confidence Score:</label>
                                <div class="confidence-meter">
                                    <div class="confidence-bar" style="width: <?php echo ($complaint_data['priority_confidence'] * 100); ?>%"></div>
                                    <span class="confidence-text"><?php echo round($complaint_data['priority_confidence'] * 100); ?>%</span>
                                </div>
                            </div>
                            
                            <?php if (!empty($complaint_data['priority_override'])): ?>
                            <div class="priority-item full-width">
                                <label>Override Status:</label>
                                <div class="override-info">
                                    <span class="override-badge">
                                        Overridden to: <?php echo strtoupper($complaint_data['priority_override']); ?>
                                    </span>
                                    <?php if (!empty($complaint_data['override_reason'])): ?>
                                        <p class="override-reason">
                                            <strong>Reason:</strong> <?php echo htmlspecialchars($complaint_data['override_reason']); ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if (!empty($complaint_data['override_by'])): ?>
                                        <small>By Admin ID: <?php echo $complaint_data['override_by']; ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($learning_feedback && $learning_feedback['added_to_training'] == 1): ?>
                            <div class="priority-item full-width">
                                <label>Training Status:</label>
                                <div class="training-badge" style="margin-bottom: 1rem;">
                                    ✓ Added to Training Dataset
                                </div>
                                <div class="training-info-enhanced">
                                    <p>
                                        <strong>Original Priority:</strong> 
                                        <span class="computed-priority-badge computed-priority-<?php echo $learning_feedback['original_priority']; ?>">
                                            <?php echo strtoupper($learning_feedback['original_priority']); ?>
                                        </span>
                                    </p>
                                    <p>
                                        <strong>Corrected to:</strong> 
                                        <span class="computed-priority-badge computed-priority-<?php echo $learning_feedback['corrected_priority']; ?>">
                                            <?php echo strtoupper($learning_feedback['corrected_priority']); ?>
                                        </span>
                                    </p>
                                    <?php if ($learning_feedback['correction_reason']): ?>
                                    <p>
                                        <strong>Correction Reason:</strong> 
                                        <?php echo htmlspecialchars($learning_feedback['correction_reason']); ?>
                                    </p>
                                    <?php endif; ?>
                                    <?php if ($learning_feedback['patterns_identified']): ?>
                                    <p>
                                        <strong> Patterns Identified:</strong> 
                                        <?php echo htmlspecialchars($learning_feedback['patterns_identified']); ?>
                                    </p>
                                    <?php endif; ?>
                                    <p>
                                        <strong> Added on:</strong> 
                                        <?php echo date('M d, Y h:i A', strtotime($learning_feedback['created_at'])); ?>
                                    </p>
                                    <p>
                                        <strong> Added by:</strong> 
                                        Admin ID <?php echo $learning_feedback['corrected_by']; ?>
                                    </p>
                                </div>
                                <form method="POST" action="" style="margin-top: 1rem;" onsubmit="return confirm('Are you sure you want to remove this from the training dataset?');">
                                    <input type="hidden" name="action" value="remove_from_training">
                                    <input type="hidden" name="feedback_id" value="<?php echo $learning_feedback['id']; ?>">
                                    <button type="submit" class="btn btn-danger">
                                         Remove from Training Dataset
                                    </button>
                                </form>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if (!empty($priority_analysis)): ?>
                        <div class="analysis-details">
                            <h4>Analysis Details</h4>
                            
                            <?php if (!empty($priority_analysis['feature_analysis'])): ?>
                            <div class="feature-analysis">
                                <h5>Key Features Detected:</h5>
                                <ul>
                                    <?php foreach ($priority_analysis['feature_analysis'] as $feature): ?>
                                        <li><?php echo htmlspecialchars($feature); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($priority_analysis['similar_complaints'])): ?>
                            <div class="similar-complaints">
                                <h5>Similar Past Complaints:</h5>
                                <div class="similar-list">
                                    <?php foreach (array_slice($priority_analysis['similar_complaints'], 0, 3) as $similar): ?>
                                        <div class="similar-item">
                                            <span class="similarity-score"><?php echo $similar['similarity']; ?>% match</span>
                                            <span class="similar-priority priority-<?php echo $similar['priority']; ?>">
                                                <?php echo strtoupper($similar['priority']); ?>
                                            </span>
                                            <p class="similar-text"><?php echo htmlspecialchars($similar['text']); ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        
                    <?php else: ?>
                        <div class="no-classification">
                            <p>This complaint was submitted before AI classification was enabled.</p>
                            <p>Priority is based on category default: <strong><?php echo strtoupper($complaint_data['category_priority']); ?></strong></p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Priority Override Form (Admin Only) -->
                <?php if ($_SESSION['role'] == 'admin' && $complaint_data['status'] != 'resolved'): ?>
                <div class="priority-override-section">
                    <h4> Override Priority </h4>
                    <form method="POST" action="" class="override-form">
                        <input type="hidden" name="action" value="override_priority">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="new_priority">New Priority:</label>
                                <select name="new_priority" id="new_priority" required>
                                    <option value="">Select Priority</option>
                                    <option value="high" <?php echo ($complaint_data['priority_override'] ?? $complaint_data['computed_priority']) == 'high' ? 'selected' : ''; ?>>High</option>
                                    <option value="medium" <?php echo ($complaint_data['priority_override'] ?? $complaint_data['computed_priority']) == 'medium' ? 'selected' : ''; ?>>Medium</option>
                                    <option value="low" <?php echo ($complaint_data['priority_override'] ?? $complaint_data['computed_priority']) == 'low' ? 'selected' : ''; ?>>Low</option>
                                </select>
                            </div>
                            
                            <div class="form-group flex-grow">
                                <label for="override_reason">Reason for Override:</label>
                                <input type="text" name="override_reason" id="override_reason" 
                                       placeholder="Brief explanation for the priority change" 
                                       value="<?php echo htmlspecialchars($complaint_data['override_reason'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn btn-warning">Override Priority</button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Add to Training Button (Admin Only) -->
                <?php if (!$learning_feedback || $learning_feedback['added_to_training'] == 0): ?>
                <div style="margin-top: 1.5rem; text-align: center;">
                    <button type="button" class="btn-add-training" onclick="showTrainingModal()">
                         Add to Training Dataset
                    </button>
                  
                </div>
                <?php endif; ?>
                
                <?php endif; ?>
            </div>
            
            <!-- Resolution Time Analytics -->
            <?php if ($show_time_analytics && ($complaint_data['status'] === 'work_in_progress' || $complaint_data['status'] === 'resolved')): ?>
            <div class="resolution-time-section">
                <h3>⏱️ Resolution Time Analytics</h3>
                <div class="time-stats">
                    <?php if (isset($time_analytics['work_not_started']) && $time_analytics['work_not_started']): ?>
                        <div class="time-stat">
                            <div class="time-stat-value">Pending</div>
                            <div class="time-stat-label">Work Status</div>
                        </div>
                        <div class="time-stat">
                            <div class="time-stat-value">0h</div>
                            <div class="time-stat-label">Hours Elapsed</div>
                        </div>
                        <div class="time-stat">
                            <div class="time-stat-value">-</div>
                            <div class="time-stat-label">Time Remaining</div>
                        </div>
                    <?php else: ?>
                        <div class="time-stat">
                            <div class="time-stat-value"><?php echo $time_analytics['estimated_hours']; ?>h</div>
                            <div class="time-stat-label">Estimated Hours</div>
                        </div>
                        
                        <div class="time-stat">
                            <div class="time-stat-value"><?php echo $time_analytics['elapsed_hours']; ?>h</div>
                            <div class="time-stat-label">Hours Elapsed</div>
                        </div>
                        
                        <div class="time-stat">
                            <div class="time-stat-value <?php echo $time_analytics['is_overdue'] ? 'overdue' : ''; ?>">
                                <?php 
                                if ($time_analytics['is_overdue']) {
                                    echo abs($time_analytics['remaining_hours']) . 'h';
                                } else {
                                    echo $time_analytics['remaining_hours'] . 'h';
                                }
                                ?>
                            </div>
                            <div class="time-stat-label">
                                <?php echo $time_analytics['is_overdue'] ? 'Overdue By' : 'Time Remaining'; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Forwarding Information -->
            <?php if ($forward_data): ?>
            <div class="forwarding-info">
                <h3>Forwarding Information</h3>
                <div class="forwarding-details">
                    <div class="forwarding-item">
                        <span class="forwarding-label">Assigned To:</span>
                        <span class="forwarding-value"><?php echo htmlspecialchars($forward_data['forwarded_to_name']); ?></span>
                    </div>
                    <div class="forwarding-item">
                        <span class="forwarding-label">Forwarded On:</span>
                        <span class="forwarding-value"><?php echo date('M d, Y h:i A', strtotime($forward_data['forwarded_at'])); ?></span>
                    </div>
                    <?php if ($forward_data['forward_note']): ?>
                    <div class="forward-note">
                        <div class="forward-note-label">Administrator's Note:</div>
                        <div class="forward-note-text"><?php echo nl2br(htmlspecialchars($forward_data['forward_note'])); ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="complaint-details">
                <!-- Complaint Information -->
                <div class="content-card">
                    <h2>Complaint Details</h2>
                    
                    <div class="detail-grid">
                        <div class="detail-item">
                            <label><strong>Title:</strong></label>
                            <strong style="color: #1f2937; font-size: 1.1rem;"><?php echo htmlspecialchars($complaint_data['title']); ?></strong>
                        </div>
                        
                        <div class="detail-item">
                            <label><strong>Category:</strong></label>
                            <span><?php echo htmlspecialchars($complaint_data['category_name']); ?></span>
                            <span class="priority-badge priority-<?php echo $complaint_data['category_priority']; ?>">
                                <?php echo ucfirst($complaint_data['category_priority']); ?> Priority
                            </span>
                        </div>
                        
                        <div class="detail-item">
                            <label><strong>Status:</strong></label>
                            <span class="status-badge status-<?php echo $complaint_data['status']; ?>">
                                <?php 
                                switch($complaint_data['status']) {
                                    case 'unresolved':
                                        echo 'Unresolved';
                                        break;
                                    case 'work_in_progress':
                                        echo 'Work in Progress';
                                        break;
                                    case 'resolved':
                                        echo 'Resolved';
                                        break;
                                    case 'rejected':
                                        echo 'Rejected';
                                        break;
                                }
                                ?>
                            </span>
                        </div>
                        
                        <div class="detail-item">
                            <label><strong>Submitted:</strong></label>
                            <span><?php echo date('M d, Y h:i A', strtotime($complaint_data['created_at'])); ?></span>
                        </div>
                        
                        <?php if ($complaint_data['work_started_at']): ?>
                        <div class="detail-item">
                            <label><strong>Work Started:</strong></label>
                            <span style="color: #000000; font-weight: 600;">
                                <?php echo date('M d, Y h:i A', strtotime($complaint_data['work_started_at'])); ?>
                            </span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($complaint_data['resolved_at']): ?>
                        <div class="detail-item">
                            <label><strong>Resolved:</strong></label>
                            <span style="color: #000000; font-weight: 600;">
                                <?php echo date('M d, Y h:i A', strtotime($complaint_data['resolved_at'])); ?>
                            </span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($complaint_data['actual_resolution_hours']): ?>
                        <div class="detail-item">
                            <label><strong>Actual Resolution Time:</strong></label>
                            <span style="font-weight: 600; color: #000000;">
                                <?php echo $complaint_data['actual_resolution_hours']; ?> hours
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="description-section" style="margin-top: 2rem;">
                        <label style="font-weight: 700; color: #374151; margin-bottom: 0.75rem; display: block;">
                            Description:
                        </label>
                        <div class="description-content" style="background: #f9fafb; padding: 1.25rem; border-radius: 8px; border-left: 4px solid var(--admin-primary); line-height: 1.6;">
                            <?php echo nl2br(htmlspecialchars($complaint_data['description'])); ?>
                        </div>
                    </div>
                    
                    <!-- Attachments Section -->
                    <?php if (!empty($attachments)): ?>
                    <div class="attachments-section">
                        <label><strong>Attachments</strong> <span class="attachment-count"><?php echo count($attachments); ?></span></label>
                        <div class="attachments-gallery">
                            <?php foreach ($attachments as $attachment): ?>
                                <?php 
                                $is_image = strpos($attachment['file_type'], 'image/') === 0;
                                $file_extension = pathinfo($attachment['file_name'], PATHINFO_EXTENSION);
                                $file_icon = '📎';
                                
                                switch(strtolower($file_extension)) {
                                    case 'pdf':
                                        $file_icon = '📄';
                                        break;
                                    case 'doc':
                                    case 'docx':
                                        $file_icon = '📝';
                                        break;
                                    case 'xls':
                                    case 'xlsx':
                                        $file_icon = '📊';
                                        break;
                                    case 'zip':
                                    case 'rar':
                                        $file_icon = '🗜️';
                                        break;
                                }
                                
                                $imageViewerUrl = '../complaint-image-viewer.php?complaint_id=' . $complaint_id . '&attachment_id=' . $attachment['id'];
                                $downloadUrl = '../serve-image.php?id=' . $attachment['id'] . '&download=1';
                                $thumbnailUrl = '../serve-image.php?id=' . $attachment['id'];
                                ?>
                                <div class="attachment-item" 
                                     onclick="window.location.href='<?php echo htmlspecialchars($imageViewerUrl); ?>'"
                                     title="<?php echo htmlspecialchars($attachment['file_name']); ?>">
                                    
                                    <?php if ($is_image): ?>
                                        <img src="<?php echo htmlspecialchars($thumbnailUrl); ?>" 
                                             alt="<?php echo htmlspecialchars($attachment['file_name']); ?>" 
                                             class="attachment-image"
                                             loading="lazy"
                                             onerror="this.style.display='none'; this.parentElement.innerHTML+='<div class=\'attachment-file\'><div class=\'attachment-icon\'>🖼️</div><div style=\'font-size: 0.75rem; color: #718096;\'>IMAGE</div></div>';">
                                    <?php else: ?>
                                        <div class="attachment-file">
                                            <div class="attachment-icon"><?php echo $file_icon; ?></div>
                                            <div style="font-size: 0.75rem; color: #718096;">
                                                <?php echo strtoupper($file_extension); ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="attachment-name">
                                        <?php echo htmlspecialchars($attachment['file_name']); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="attachments-section">
                        <label><strong>Attachments</strong></label>
                        <div class="no-attachments">
                            No attachments uploaded for this complaint
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($complaint_data['admin_remarks']): ?>
                        <div class="remarks-section" style="margin-top: 2rem;">
                            <label style="font-weight: 700; color: #374151; margin-bottom: 0.75rem; display: block;">
                                Admin Response:
                            </label>
                            <div class="remarks-content" style="background: #fef3c7; padding: 1.25rem; border-radius: 8px; border-left: 4px solid #f59e0b; line-height: 1.6;">
                                <?php echo nl2br(htmlspecialchars($complaint_data['admin_remarks'])); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- User Information -->
                <div class="content-card">
                    <h3 style="font-weight: 700; color: #1f2937;">User Information</h3>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <label><strong>Name:</strong></label>
                            <span style="font-weight: 500; color: #374151;"><?php echo htmlspecialchars($complaint_data['user_name']); ?></span>
                        </div>
                        <div class="detail-item">
                            <label><strong>Email:</strong></label>
                            <span style="font-weight: 500; color: #374151;"><?php echo htmlspecialchars($complaint_data['user_email']); ?></span>
                        </div>
                        <div class="detail-item">
                            <label><strong>Department:</strong></label>
                            <span style="font-weight: 500; color: #374151;"><?php echo htmlspecialchars($complaint_data['department']); ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Take Action / Update Status -->
                <?php if ($complaint_data['status'] !== 'resolved' && $complaint_data['status'] !== 'rejected'): ?>
                <div class="content-card">
                    <?php if ($complaint_data['is_registered']): ?>
                    <div id="take-action-section">
                        <div class="action-buttons-group">
                            <button type="button" class="btn btn-primary" onclick="showStatusModal()">
                                Take Action
                            </button>
                            <?php if (!$complaint_data['assigned_to']): ?>
                            <button type="button" class="btn btn-info" onclick="showForwardDialog()">
                                <span>↗</span> Forward to Sub-Admin
                            </button>
                            <?php else: ?>
                            <button type="button" class="btn btn-secondary" disabled style="opacity: 0.6; cursor: not-allowed;">
                                 Already Forwarded
                            </button>
                            <?php endif; ?>
                            <button type="button" class="btn btn-danger" onclick="showRejectModal()">
                                 Reject Complaint
                            </button>
                        </div>
                    </div>
                    <?php else: ?>
                    <div style="text-align: center; padding: 2rem; color: #6b7280;">
                        <p style="font-size: 1.1rem;"> Please register or reject this complaint before taking any action.</p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <!-- Feedback Section -->
                <?php if ($feedback_data): ?>
                    <div class="content-card">
                        <h3>User Feedback</h3>
                        <div class="feedback-content">
                            <div class="rating">
                                <strong>Rating:</strong>
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <span class="star <?php echo $i <= $feedback_data['rating'] ? 'filled' : ''; ?>">★</span>
                                <?php endfor; ?>
                            </div>
                            <div class="feedback-text">
                                <strong>Comments:</strong>
                                <p><?php echo nl2br(htmlspecialchars($feedback_data['comments'])); ?></p>
                            </div>
                            <div class="feedback-date">
                                <small>Submitted on: <?php echo date('M d, Y h:i A', strtotime($feedback_data['created_at'])); ?></small>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- Registration Modal -->
    <div id="registerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Register Complaint</h3>
                <span class="close" onclick="closeRegisterModal()">×</span>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <p style="margin-bottom: 1rem; color: #4b5563; line-height: 1.5;">
                        By registering this complaint, you acknowledge that it has been received and will be processed by the relevant department.
                    </p>
                    
                    <div style="background: #f0f9ff; padding: 1rem; border-radius: 8px; border-left: 4px solid #0ea5e9;">
                                        <p style="margin: 0; color: #0369a1;">
                            <strong>Note:</strong> Resolution time tracking will begin when the status is changed to "Work in Progress"
                        </p>
                    </div>
                </div>
                
                <div class="modal-footer">
                                        <button type="submit" name="register_complaint" class="btn btn-primary">Register Complaint</button>
                    <button type="button" class="btn btn-secondary" onclick="closeRegisterModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Rejection Modal -->
    <div id="rejectModal" class="modal">
        <div class="modal-content">
            <div class="modal-header danger">
                <h3>Reject Complaint</h3>
                <span class="close" onclick="closeRejectModal()">×</span>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <p style="margin-bottom: 1rem; color: #dc2626;">⚠️ This action will reject the complaint and notify the user.</p>
                    
                    <div class="form-group">
                        <label class="form-label">Rejection Reason *</label>
                        <textarea name="rejection_reason" 
                                  class="form-control" 
                                  rows="4" 
                                  required
                                  placeholder="Please provide a reason for rejection..."></textarea>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="submit" name="reject_complaint" class="btn btn-danger">Reject Complaint</button>
                    <button type="button" class="btn btn-secondary" onclick="closeRejectModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Forward to Sub-Admin Modal -->
    <div id="forwardModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Forward Complaint to Sub-Admin</h3>
                <span class="close" onclick="closeForwardDialog()">×</span>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label" for="subadmin_id">Select Sub-Admin *</label>
                        <select id="subadmin_id" name="subadmin_id" class="form-control" required onchange="displaySubadminInfo(this)">
                            <option value="">Choose a sub-admin...</option>
                            <?php foreach ($subadmins as $subadmin): ?>
                                <option value="<?php echo $subadmin['id']; ?>" 
                                        data-name="<?php echo htmlspecialchars($subadmin['name']); ?>"
                                        data-email="<?php echo htmlspecialchars($subadmin['email']); ?>"
                                        data-department="<?php echo htmlspecialchars($subadmin['department'] ?? 'Not specified'); ?>"
                                        data-phone="<?php echo htmlspecialchars($subadmin['phone'] ?? 'Not available'); ?>">
                                    <?php echo htmlspecialchars($subadmin['name']); ?> 
                                    (<?php echo htmlspecialchars($subadmin['email']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="forward_note">Forwarding Note</label>
                        <textarea id="forward_note" 
                                  name="forward_note" 
                                  class="form-control" 
                                  rows="4"
                                  placeholder="Add any notes for the sub-admin..."></textarea>
                    </div>
                    
                    <!-- Sub-Admin Information Display -->
                    <div id="subadmin-info-display" style="display: none;">
                        <div style="background: #f0f9ff; border: 1px solid #0ea5e9; border-radius: 8px; padding: 1rem; margin-top: 1rem;">
                            <h4 style="color: #0369a1; margin: 0 0 0.75rem 0; font-size: 0.95rem; font-weight: 600;">
                                Selected Sub-Admin Information
                            </h4>
                            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.75rem;">
                                <div>
                                    <span style="color: #6b7280; font-size: 0.8rem;">Name:</span>
                                    <div id="subadmin-name" style="color: #111827; font-weight: 600; font-size: 0.9rem;"></div>
                                </div>
                                <div>
                                    <span style="color: #6b7280; font-size: 0.8rem;">Email:</span>
                                    <div id="subadmin-email" style="color: #111827; font-size: 0.9rem;"></div>
                                </div>
                                <div>
                                    <span style="color: #6b7280; font-size: 0.8rem;">Department:</span>
                                    <div id="subadmin-department" style="color: #111827; font-size: 0.9rem;"></div>
                                </div>
                                <div>
                                    <span style="color: #6b7280; font-size: 0.8rem;">Phone:</span>
                                    <div id="subadmin-phone" style="color: #111827; font-size: 0.9rem;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="submit" name="forward_to_subadmin" class="btn btn-primary">Forward Complaint</button>
                    <button type="button" class="btn btn-secondary" onclick="closeForwardDialog()">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Update Status Modal -->
    <div id="statusModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Update Status & Resolution Time</h2>
                <button class="close" onclick="closeStatusModal()">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_status">
                    
                    <div class="form-group">
                        <label>Change Status</label>
                        <select name="new_status" id="statusSelect" class="form-select" onchange="handleStatusChange()">
                            <option value="">Select Status</option>
                            <option value="unresolved" <?php echo $complaint_data['status'] == 'unresolved' ? 'disabled' : ''; ?>>
                                Unresolved <?php echo $complaint_data['status'] == 'unresolved' ? '(Current)' : ''; ?>
                            </option>
                            <option value="work_in_progress" <?php echo $complaint_data['status'] == 'work_in_progress' ? 'disabled' : ''; ?>>
                                Work in Progress <?php echo $complaint_data['status'] == 'work_in_progress' ? '(Current)' : ''; ?>
                            </option>
                            <option value="resolved" <?php echo $complaint_data['status'] == 'resolved' ? 'disabled' : ''; ?>>
                                Resolved <?php echo $complaint_data['status'] == 'resolved' ? '(Current)' : ''; ?>
                            </option>
                        </select>
                    </div>
                    
                    <?php if ($complaint_data['status'] === 'work_in_progress' && $complaint_data['work_started_at']): ?>
                        <!-- Show time analytics for existing work in progress -->
                        <div class="resolution-analytics-box">
                            <h4>⏱ Resolution Time Analytics</h4>
                            <div class="time-grid">
                                <div class="time-item">
                                    <span class="time-label">Estimated Hours</span>
                                    <span class="time-value"><?php echo $time_analytics['estimated_hours']; ?>h</span>
                                </div>
                                <div class="time-item">
                                    <span class="time-label">Time Elapsed</span>
                                    <span class="time-value <?php echo $time_analytics['elapsed_hours'] > $time_analytics['estimated_hours'] * 0.7 ? 'warning' : ''; ?>">
                                        <?php echo $time_analytics['elapsed_hours']; ?>h
                                    </span>
                                </div>
                                <div class="time-item">
                                    <span class="time-label">Time Remaining</span>
                                    <span class="time-value <?php echo $time_analytics['is_overdue'] ? 'danger' : 'success'; ?>">
                                        <?php echo $time_analytics['remaining_hours']; ?>h
                                    </span>
                                </div>
                            </div>
                            
                            <button type="button" class="btn-extend" onclick="openExtensionModal()">
                                + Extend Resolution Time
                            </button>
                        </div>
                    <?php else: ?>
                        <!-- Show for initial time setting -->
                        <div id="resolutionTimeSection" style="display: none;">
                            <div class="form-group">
                                <label>Estimated Resolution Time (Hours)</label>
                                <input type="number" name="estimated_hours" id="estimatedHours" 
                                       class="form-input" min="1" placeholder="Enter hours">
                                
                                <button type="button" class="btn-suggestion" onclick="useSuggestedTime()">
                                    Use Suggested (<?php echo $suggested_time; ?>h)
                                </button>
                                
                                <div class="estimated-date-info">
                                    📅 Estimated Resolution: <span id="estimatedDate">-</span>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label>Admin Remarks</label>
                        <textarea name="admin_remarks" class="form-textarea" rows="4" 
                                  placeholder="Enter any remarks..."><?php echo htmlspecialchars($complaint_data['admin_remarks'] ?? ''); ?></textarea>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Update Status</button>
                    <button type="button" class="btn btn-secondary" onclick="closeStatusModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Extension Modal -->
    <div id="extensionModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Extend Resolution Time</h2>
                <button class="close" onclick="closeExtensionModal()">&times;</button>
            </div>
            <form id="extensionForm">
                <div class="modal-body">
                    <input type="hidden" name="complaint_id" value="<?php echo $complaint_id; ?>">
                    
                    <div class="form-group">
                        <label>Additional Hours Needed</label>
                        <input type="number" name="additional_hours" id="additionalHours" 
                               class="form-input" min="1" required placeholder="Enter additional hours">
                        <small style="color: #6b7280; font-size: 0.75rem;">This will be added to the current estimated time.</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Reason for Extension</label>
                        <textarea name="extension_reason" class="form-textarea" rows="3" 
                                  required placeholder="Explain why additional time is needed..."></textarea>
                    </div>
                    
                    <div class="info-box">
                        <p><strong>Current Status:</strong></p>
                        <p>Total Estimated: <?php echo $time_analytics['estimated_hours'] ?? 0; ?>h</p>
                        <p>Time Elapsed: <?php echo $time_analytics['elapsed_hours'] ?? 0; ?>h</p>
                        <p>New Total: <span id="newTotalHours">-</span></p>
                        <p>New Deadline: <span id="newDeadline">-</span></p>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Extend Time</button>
                    <button type="button" class="btn btn-secondary" onclick="closeExtensionModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Add to Training Dataset Modal - NEW! -->
    <div id="trainingModal" class="modal">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #10b981, #059669);">
                <h2>Add to Training Dataset</h2>
                <button class="close" onclick="closeTrainingModal()">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_to_training">
                    
                    <div style="background: #ecfdf5; padding: 1rem; border-radius: 8px; border-left: 4px solid #10b981; margin-bottom: 1.5rem;">
                        <p style="margin: 0 0 0.5rem 0; color: #064e3b; font-weight: 600;">
                            <strong>Training Purpose:</strong>
                        </p>
                    
                    </div>
                    
                    <div class="form-group">
                        <label for="original_priority_modal">Original Priority Classification:</label>
                        <select name="original_priority" id="original_priority_modal" class="form-select" required>
                            <option value="">Select Original Priority</option>
                            <option value="high" <?php echo ($complaint_data['computed_priority'] ?? $complaint_data['category_priority']) == 'high' ? 'selected' : ''; ?>>
                                High Priority
                            </option>
                            <option value="medium" <?php echo ($complaint_data['computed_priority'] ?? $complaint_data['category_priority']) == 'medium' ? 'selected' : ''; ?>>
                                Medium Priority
                            </option>
                            <option value="low" <?php echo ($complaint_data['computed_priority'] ?? $complaint_data['category_priority']) == 'low' ? 'selected' : ''; ?>>
                                Low Priority
                            </option>
                        </select>
                       
                    </div>
                    
                    <div class="form-group">
                        <label for="corrected_priority_modal">Correct Priority (Your Assessment):</label>
                        <select name="corrected_priority" id="corrected_priority_modal" class="form-select" required>
                            <option value="">Select Correct Priority</option>
                            <option value="high">High Priority</option>
                            <option value="medium">Medium Priority</option>
                            <option value="low">Low Priority</option>
                        </select>
                       
                    </div>
                    
                    <div class="form-group">
                        <label for="correction_reason_modal">Correction Reason: <span style="color: red;">*</span></label>
                        <textarea name="correction_reason" 
                                  id="correction_reason_modal" 
                                  class="form-textarea" 
                                  rows="3"
                                  required
                                  placeholder="Explain why this priority is more accurate..."></textarea>
                       
                    </div>
                    
                    <div class="form-group">
                        <label for="patterns_identified_modal">Patterns Identified (Optional):</label>
                        <input type="text" 
                               name="patterns_identified" 
                               id="patterns_identified_modal" 
                               class="form-input"
                               placeholder="E.g., 'Keywords like urgent, critical indicate high priority'">
                        <small style="color: #6b7280; font-size: 0.8rem;">
                            Any specific keywords or patterns you noticed
                        </small>
                    </div>
                    
                    
                </div>
                
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">
                         Add to Training
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="closeTrainingModal()">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function showStatusModal() {
            document.getElementById('statusModal').classList.add('show');
            
            // Reset dropdown to show current status
            const currentStatus = '<?php echo $complaint_data['status']; ?>';
            const statusSelect = document.getElementById('statusSelect');
            
            // Set dropdown to empty/select status first
            statusSelect.value = '';
            
            // Show/hide analytics based on CURRENT status (not selected status)
            const analyticsBox = document.querySelector('.resolution-analytics-box');
            if (analyticsBox) {
                if (currentStatus === 'work_in_progress') {
                    analyticsBox.style.display = 'block';
                } else {
                    analyticsBox.style.display = 'none';
                }
            }
            
            handleStatusChange();
        }
        
        function closeStatusModal() {
            document.getElementById('statusModal').classList.remove('show');
            
            // Reset dropdown when closing
            document.getElementById('statusSelect').value = '';
            
            // Reset analytics visibility based on current status
            const currentStatus = '<?php echo $complaint_data['status']; ?>';
            const analyticsBox = document.querySelector('.resolution-analytics-box');
            if (analyticsBox) {
                if (currentStatus === 'work_in_progress') {
                    analyticsBox.style.display = 'block';
                }
            }
        }
        
        function handleStatusChange() {
            const status = document.getElementById('statusSelect').value;
            const currentStatus = '<?php echo $complaint_data['status']; ?>';
            const resolutionSection = document.getElementById('resolutionTimeSection');
            const analyticsBox = document.querySelector('.resolution-analytics-box');
            
            // Show resolution time input only when changing TO work_in_progress for first time
            if (status === 'work_in_progress' && resolutionSection) {
                resolutionSection.style.display = 'block';
                updateEstimatedDate();
            } else if (resolutionSection) {
                resolutionSection.style.display = 'none';
            }
            
            // Analytics box logic
            if (analyticsBox) {
                // If nothing selected, show based on current status
                if (status === '' || !status) {
                    analyticsBox.style.display = currentStatus === 'work_in_progress' ? 'block' : 'none';
                } 
                // If work_in_progress selected, show analytics
                else if (status === 'work_in_progress') {
                    analyticsBox.style.display = 'block';
                } 
                // Hide for unresolved or resolved
                else {
                    analyticsBox.style.display = 'none';
                }
            }
        }
        
        function showRegisterModal() {
            document.getElementById('registerModal').classList.add('show');
        }
        
        function closeRegisterModal() {
            document.getElementById('registerModal').classList.remove('show');
        }
        
        function showRejectModal() {
            document.getElementById('rejectModal').classList.add('show');
        }
        
        function closeRejectModal() {
            document.getElementById('rejectModal').classList.remove('show');
        }
        
        function useSuggestedTime() {
            const suggestedTime = <?php echo $suggested_time; ?>;
            document.getElementById('estimatedHours').value = suggestedTime;
            updateEstimatedDate();
        }
        
        function updateEstimatedDate() {
            const hours = document.getElementById('estimatedHours').value;
            if (hours) {
                const date = new Date();
                date.setHours(date.getHours() + parseInt(hours));
                document.getElementById('estimatedDate').textContent = date.toLocaleString();
            }
        }
        
        function openExtensionModal() {
            document.getElementById('extensionModal').classList.add('show');
            closeStatusModal();
        }
        
        function closeExtensionModal() {
            document.getElementById('extensionModal').classList.remove('show');
        }
        
        // Training Modal Functions - NEW!
        function showTrainingModal() {
            document.getElementById('trainingModal').classList.add('show');
        }
        
        function closeTrainingModal() {
            document.getElementById('trainingModal').classList.remove('show');
            // Reset form fields
            document.getElementById('original_priority_modal').selectedIndex = 0;
            document.getElementById('corrected_priority_modal').selectedIndex = 0;
            document.getElementById('correction_reason_modal').value = '';
            document.getElementById('patterns_identified_modal').value = '';
        }
        
        // Handle additional hours input
        document.getElementById('additionalHours')?.addEventListener('input', function() {
            const additional = parseInt(this.value) || 0;
            const current = <?php echo $time_analytics['estimated_hours'] ?? 0; ?>;
            const newTotal = current + additional;
            
            document.getElementById('newTotalHours').textContent = newTotal + 'h';
            
            <?php if ($complaint_data['work_started_at']): ?>
            const workStarted = new Date('<?php echo $complaint_data['work_started_at']; ?>');
            const newDeadline = new Date(workStarted.getTime() + (newTotal * 3600 * 1000));
            document.getElementById('newDeadline').textContent = newDeadline.toLocaleString();
            <?php endif; ?>
        });
        
        // Handle extension form submission
        document.getElementById('extensionForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('ajax/extend-resolution-time.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    closeExtensionModal();
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while extending time.');
            });
        });
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            const estimatedHoursInput = document.getElementById('estimatedHours');
            if (estimatedHoursInput) {
                estimatedHoursInput.addEventListener('input', updateEstimatedDate);
            }
        });
        
        // Function to display sub-admin information when selected
        function displaySubadminInfo(selectElement) {
            const selectedOption = selectElement.options[selectElement.selectedIndex];
            const infoDisplay = document.getElementById('subadmin-info-display');
            
            if (selectElement.value === '') {
                // Hide info if no sub-admin selected
                infoDisplay.style.display = 'none';
            } else {
                // Show and populate sub-admin info
                infoDisplay.style.display = 'block';
                
                document.getElementById('subadmin-name').textContent = selectedOption.getAttribute('data-name') || 'N/A';
                document.getElementById('subadmin-email').textContent = selectedOption.getAttribute('data-email') || 'N/A';
                document.getElementById('subadmin-department').textContent = selectedOption.getAttribute('data-department') || 'Not specified';
                document.getElementById('subadmin-phone').textContent = selectedOption.getAttribute('data-phone') || 'Not available';
            }
        }
        
        // Also reset the info display when closing the modal
        function closeForwardDialog() {
            document.getElementById('forwardModal').classList.remove('show');
            // Reset the select and hide info
            document.getElementById('subadmin_id').value = '';
            document.getElementById('subadmin-info-display').style.display = 'none';
            document.getElementById('forward_note').value = '';
        }
        
        function showForwardDialog() {
            document.getElementById('forwardModal').classList.add('show');
            // Make sure info is hidden initially
            document.getElementById('subadmin-info-display').style.display = 'none';
        }
        
        // Optional: Close modal when clicking outside
        window.addEventListener('click', function(event) {
            const trainingModal = document.getElementById('trainingModal');
            if (event.target === trainingModal) {
                closeTrainingModal();
            }
        });
    </script>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>