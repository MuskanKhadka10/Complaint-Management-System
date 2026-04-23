<?php
// subadmin/view-complaint.php - Updated with Resolution Time Features matching Admin

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/Complaint.php';
require_once '../classes/Feedback.php';
require_once '../classes/Category.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$complaint = new Complaint($db);
$feedback = new Feedback($db);
$category = new Category($db);

// Check if user is subadmin
if (!$auth->isLoggedIn() || $_SESSION['role'] !== 'subadmin') {
    header("Location: ../subadmin-login.php");
    exit();
}

$complaint_id = $_GET['id'] ?? 0;
$subadmin_id = $_SESSION['user_id'];

// Verify this complaint is assigned to this sub-admin
$verify_query = "SELECT assigned_to FROM complaints WHERE id = :complaint_id";
$verify_stmt = $db->prepare($verify_query);
$verify_stmt->bindParam(':complaint_id', $complaint_id);
$verify_stmt->execute();
$assignment = $verify_stmt->fetch(PDO::FETCH_ASSOC);

if (!$assignment || $assignment['assigned_to'] != $subadmin_id) {
    header('Location: complaints.php');
    exit();
}

// Get complaint details with resolution info
$complaint_data = $complaint->getComplaintById($complaint_id);

if (!$complaint_data) {
    header('Location: complaints.php');
    exit();
}

// Get time analytics using the proper method
$time_analytics = $complaint->getTimeAnalytics($complaint_id);
$show_time_analytics = false;

// Only show analytics for registered complaints that are not rejected
if ($complaint_data['is_registered'] && $complaint_data['status'] !== 'rejected') {
    $show_time_analytics = true;
}

// Get suggested resolution time
$suggested_time = $complaint->getSuggestedResolutionTime($complaint_data['category_id']);

// Get forwarding information with the name of who forwarded it
$forward_query = "SELECT cf.*, 
                  u_from.name as forwarded_by_name, 
                  u_from.email as forwarded_by_email
                  FROM complaint_forwards cf
                  LEFT JOIN users u_from ON cf.forwarded_from = u_from.id
                  WHERE cf.complaint_id = :complaint_id AND cf.is_active = 1";
$forward_stmt = $db->prepare($forward_query);
$forward_stmt->bindParam(':complaint_id', $complaint_id);
$forward_stmt->execute();
$forward_data = $forward_stmt->fetch(PDO::FETCH_ASSOC);

// Register complaint if not registered (when subadmin views for first time)
if (!$complaint_data['is_registered']) {
    $complaint->registerComplaint($complaint_id, $subadmin_id);
    // Refresh complaint data
    $complaint_data = $complaint->getComplaintById($complaint_id);
}

// Get all attachments
$attachments_query = "SELECT * FROM complaint_attachments WHERE complaint_id = :complaint_id ORDER BY id";
$attach_stmt = $db->prepare($attachments_query);
$attach_stmt->bindParam(':complaint_id', $complaint_id);
$attach_stmt->execute();
$attachments = $attach_stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Handle status update
    if (isset($_POST['action']) && $_POST['action'] === 'update_status') {
        $new_status = $_POST['new_status'];
        $admin_remarks = $_POST['admin_remarks'] ?? '';
        $estimated_hours = null;
        
        // Only get estimated hours if changing to work_in_progress AND work hasn't started yet
        if ($new_status === 'work_in_progress' && !$complaint_data['work_started_at']) {
            $estimated_hours = $_POST['estimated_hours'] ?? $suggested_time;
        }
        
        if ($complaint->updateStatusWithRuleEngine($complaint_id, $new_status, $admin_remarks, $estimated_hours, $subadmin_id)) {
            header('Location: view-complaint.php?id=' . $complaint_id . '&success=1');
            exit();
        } else {
            $error_message = "Failed to update status. Please try again.";
        }
    }
}

// Get feedback if resolved
$feedback_data = null;
if ($complaint_data['status'] === 'resolved') {
    $feedback_data = $feedback->getFeedbackByComplaint($complaint_id);
}

$success = isset($_GET['success']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Complaint #<?php echo str_pad($complaint_id, 5, '0', STR_PAD_LEFT); ?> - Sub-Admin CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
    <style>
        :root {
            --subadmin-primary: #00b4db;
            --subadmin-secondary: #0083b0;
        }
        
        .header {
            background: linear-gradient(135deg, var(--subadmin-primary) 0%, var(--subadmin-secondary) 100%);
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
            background: linear-gradient(135deg, var(--subadmin-primary) 0%, var(--subadmin-secondary) 100%);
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
        
        /* Subadmin forwarding info styles */
        .forwarding-info {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border: 2px solid #00b4db;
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
            content: "👤";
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
            border-left: 4px solid #00b4db;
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
        
        /* Attachments Section */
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
            border-color: var(--subadmin-primary);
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
        
        .complaint-details {
            max-width: 1000px;
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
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
        
        /* Modal Styles - FIXED VERSION WITHOUT SHADOW AND PROPERLY CENTERED */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: transparent; /* NO SHADOW BACKGROUND */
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
            /* Shift left to account for sidebar - 5cm = approximately 189px */
            margin-left: -189px;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            background: linear-gradient(135deg, var(--subadmin-primary) 0%, var(--subadmin-secondary) 100%);
            color: white;
            border-radius: 12px 12px 0 0;
        }
        
        .modal-header h2 {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 500;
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
            border: none;
        }
        
        .close:hover {
            background: rgba(255,255,255,0.3);
            transform: rotate(90deg);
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
        
        /* Resolution Analytics Box in Modal */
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
        
        .error-message {
            background: #fee2e2;
            color: #dc2626;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border-left: 4px solid #dc2626;
        }
        
        /* Responsive adjustments */
        @media (max-width: 1200px) {
            .modal-content {
                /* Reduce left shift on smaller screens */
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
            
            .time-grid {
                grid-template-columns: 1fr;
            }
            
            .modal-content {
                /* No left shift on mobile as sidebar typically collapses */
                margin-left: 0;
                width: 95%;
            }
        }
        
        /* Enhanced styling for subadmin view */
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
            background: var(--subadmin-primary);
            color: white;
            padding: 0.125rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            margin-left: 0.5rem;
        }
        
        /* Subadmin specific color adjustments */
        .description-content {
            background: #f0f9ff !important;
            border-left-color: var(--subadmin-primary) !important;
        }
        
        .attachment-item:hover {
            border-color: var(--subadmin-primary);
        }
        
        /* Priority badges with proper styling */
        .priority-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            margin-left: 0.5rem;
            font-weight: 600;
        }
        
        .priority-high {
            background: #fee2e2;
            color: #dc2626;
        }
        
        .priority-medium {
            background: #fef3c7;
            color: #d97706;
        }
        
        .priority-low {
            background: #dbeafe;
            color: #2563eb;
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
            
            <?php if (isset($error_message)): ?>
                <div class="error-message">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    Status updated successfully!
                </div>
            <?php endif; ?>
            
            <!-- Registration Status Banner -->
            <?php if ($complaint_data['is_registered']): ?>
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
            <?php endif; ?>
            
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
                        <span class="forwarding-label">Assigned By:</span>
                        <span class="forwarding-value"><?php echo htmlspecialchars($forward_data['forwarded_by_name'] ?? 'Admin'); ?></span>
                    </div>
                    <div class="forwarding-item">
                        <span class="forwarding-label">Forwarded On:</span>
                        <span class="forwarding-value"><?php echo date('M d, Y h:i A', strtotime($forward_data['forwarded_at'])); ?></span>
                    </div>
                    <?php if ($forward_data['forward_note']): ?>
                    <div class="forward-note">
                        <div class="forward-note-label">Forwarding Note:</div>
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
                        <div class="description-content" style="background: #f0f9ff; padding: 1.25rem; border-radius: 8px; border-left: 4px solid var(--subadmin-primary); line-height: 1.6;">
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
                                $thumbnailUrl = '../serve-image.php?id=' . $attachment['id'];
                                ?>
                                <div class="attachment-item" 
                                     onclick="window.location.href='<?php echo htmlspecialchars($imageViewerUrl); ?>'"
                                     title="<?php echo htmlspecialchars($attachment['file_name']); ?>">
                                    
                                    <?php if ($is_image): ?>
                                        <img src="<?php echo htmlspecialchars($thumbnailUrl); ?>" 
                                             alt="<?php echo htmlspecialchars($attachment['file_name']); ?>" 
                                             class="attachment-image"
                                             loading="lazy">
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
                        </div>
                    </div>
                    <?php else: ?>
                    <div style="text-align: center; padding: 2rem; color: #6b7280;">
                        <p style="font-size: 1.1rem;">⚠️ Please wait for admin registration before taking action.</p>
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
                            <option value="unresolved" <?php echo $complaint_data['status'] == 'unresolved' ? 'disabled' : ''; ?>>Unresolved</option>
                            <option value="work_in_progress" <?php echo $complaint_data['status'] == 'work_in_progress' ? 'disabled' : ''; ?>>Work in Progress</option>
                            <option value="resolved" <?php echo $complaint_data['status'] == 'resolved' ? 'disabled' : ''; ?>>Resolved</option>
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
            
            fetch('../admin/ajax/extend-resolution-time.php', {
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
        
        // DO NOT close modal when clicking outside - removed for better UX
        // Users should explicitly click close or cancel buttons
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            const estimatedHoursInput = document.getElementById('estimatedHours');
            if (estimatedHoursInput) {
                estimatedHoursInput.addEventListener('input', updateEstimatedDate);
            }
        });
    </script>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>