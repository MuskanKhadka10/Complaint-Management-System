<?php
// user/view-complaint.php - Updated to match SubAdmin styling

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/Complaint.php';
require_once '../classes/Feedback.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$complaint = new Complaint($db);
$feedback = new Feedback($db);

$auth->requireLogin();

$complaint_id = $_GET['id'] ?? 0;

// Get complaint details with resolution info
$complaint_data = $complaint->getComplaintById($complaint_id);

// Verify complaint belongs to user
if (!$complaint_data || $complaint_data['user_id'] != $_SESSION['user_id']) {
    header('Location: dashboard.php');
    exit();
}

// Mark notification as read
$complaint->markNotificationRead($complaint_id);

// Get all attachments for this complaint
$attachments_query = "SELECT * FROM complaint_attachments WHERE complaint_id = :complaint_id ORDER BY id";
$attach_stmt = $db->prepare($attachments_query);
$attach_stmt->bindParam(':complaint_id', $complaint_id);
$attach_stmt->execute();
$attachments = $attach_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get feedback if complaint is resolved
$feedback_data = null;
if ($complaint_data['status'] === 'resolved') {
    $feedback_data = $feedback->getFeedbackByComplaint($complaint_id);
}

// Get time analytics using the proper method
$time_analytics = $complaint->getTimeAnalytics($complaint_id);

// Determine if we should show time analytics
$show_time_analytics = false;
if ($complaint_data['is_registered'] && $complaint_data['status'] !== 'rejected' && 
    ($complaint_data['status'] === 'work_in_progress' || $complaint_data['status'] === 'resolved')) {
    $show_time_analytics = true;
}

// Format resolution display
$resolution_display = '';
if ($complaint_data['status'] === 'resolved' && $complaint_data['actual_resolution_hours']) {
    $days = floor($complaint_data['actual_resolution_hours'] / 24);
    $hours = $complaint_data['actual_resolution_hours'] % 24;
    
    if ($days > 0) {
        $resolution_display = $days . ' day' . ($days > 1 ? 's' : '') . ' ' . $hours . ' hour' . ($hours != 1 ? 's' : '');
    } else {
        $resolution_display = $hours . ' hour' . ($hours != 1 ? 's' : '');
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Complaint #<?php echo str_pad($complaint_id, 5, '0', STR_PAD_LEFT); ?> - CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/user-style.css">
    <style>
        :root {
            --user-primary: #667eea;
            --user-secondary: #764ba2;
        }
        
        .header {
            background: linear-gradient(135deg, var(--user-primary) 0%, var(--user-secondary) 100%);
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
    
    .registration-banner.rejected {
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    }
    
    .registration-banner.pending {
        background: linear-gradient(135deg, #94a3b8 0%, #64748b 40%, #475569 60%, #334155 100%);
        /* Sophisticated multi-toned gray gradient */
        position: relative;
        overflow: hidden;
    }
    
    /* Optional: Add a subtle shimmer effect for pending status */
    .registration-banner.pending::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, 
            transparent 0%, 
            rgba(255,255,255,0.05) 50%, 
            transparent 100%);
        animation: shimmer 3s infinite;
    }
    
    @keyframes shimmer {
        0% {
            left: -100%;
        }
        100% {
            left: 100%;
        }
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
            background: linear-gradient(135deg, var(--user-primary) 0%, var(--user-secondary) 100%);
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
        
        
        /* Rejection Info Box matching SubAdmin style */
        .rejection-info {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            border: 2px solid #fecaca;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .rejection-info h3 {
            color: #991b1b;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .rejection-info h3::before {
            content: "❌";
            font-size: 1.5rem;
        }
        
        .rejection-reason {
            color: #7f1d1d;
            line-height: 1.6;
            font-weight: 500;
        }
        
        /* Content Cards matching SubAdmin */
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
        
        .complaint-details {
            max-width: 1000px;
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .detail-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .detail-item label {
            color: #6b7280;
            font-size: 0.875rem;
            margin-bottom: 0.25rem;
            display: block;
        }
        
        .detail-item strong {
            font-weight: 700;
        }
        
        /* Priority Badge matching SubAdmin */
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
        
        /* Description Section matching SubAdmin */
        .description-section {
            margin-top: 2rem;
        }
        
        .description-content {
            background: #f0f9ff;
            padding: 1.25rem;
            border-radius: 8px;
            border-left: 4px solid var(--user-primary);
            line-height: 1.6;
            color: #1f2937;
            font-size: 1rem;
        }
        
        /* Admin Response matching SubAdmin */
        .remarks-section {
            margin-top: 2rem;
        }
        
        .remarks-content {
            background: #fef3c7;
            padding: 1.25rem;
            border-radius: 8px;
            border-left: 4px solid #f59e0b;
            line-height: 1.6;
            color: #78350f;
            font-size: 1rem;
        }
        
        /* Attachments Section matching SubAdmin */
        .attachments-section {
            margin-top: 2rem;
        }
        
        .attachments-section label {
            font-weight: 700;
            color: #374151;
            margin-bottom: 0.75rem;
            display: block;
        }
        
        .attachment-count {
            background: var(--user-primary);
            color: white;
            padding: 0.125rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            margin-left: 0.5rem;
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
            border-color: var(--user-primary);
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
            text-align: center;
            padding: 2rem;
            background: #f8fafc;
            border-radius: 8px;
            color: #718096;
        }
        
        /* User Information Card */
        .user-info-card h3 {
            font-weight: 700;
            color: #1f2937;
        }
        
        /* Feedback Section */
        .feedback-content {
            background: #f0f9ff;
            padding: 1.5rem;
            border-radius: 10px;
            border-left: 4px solid var(--user-primary);
        }
        
        .rating {
            margin: 1rem 0;
        }
        
        .star {
            color: #d1d5db;
            font-size: 1.5rem;
        }
        
        .star.filled {
            color: #fbbf24;
        }
        
        .feedback-text {
            margin-top: 1rem;
            line-height: 1.6;
        }
        
        .feedback-date {
            margin-top: 1rem;
            color: #6b7280;
        }
        
        /* Feedback Prompt */
        .feedback-prompt {
            background: linear-gradient(135deg, var(--user-primary), var(--user-secondary));
            color: white;
            padding: 2rem;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        
        .feedback-prompt h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: white !important;
            border: none !important;
            padding-bottom: 0 !important;
        }
        
        .feedback-prompt p {
            margin-bottom: 1.5rem;
            font-size: 1rem;
        }
        
        .btn-feedback {
            background: white;
            color: var(--user-primary);
            padding: 0.75rem 2rem;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-feedback:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }
        
        /* Status Badge */
        .status-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-unresolved {
            background: #fef3c7;
            color: #92400e;
        }
        
        .status-work_in_progress {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .status-resolved {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }
        
        /* Page Header matching SubAdmin */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .page-title {
            font-size: 1.875rem;
            font-weight: 700;
            color: #1f2937;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-secondary {
            background: #6b7280;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #4b5563;
        }
        
        /* Main content wrapper */
        .main-content {
            padding: 2rem;
            background: #f9fafb;
            min-height: 100vh;
        }
        
        @media (max-width: 768px) {
            .detail-grid {
                grid-template-columns: 1fr;
            }
            
            .time-stats {
                grid-template-columns: 1fr;
            }
            
            .page-header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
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
                <?php if (isset($_GET['from']) && $_GET['from'] === 'notifications'): ?>
                    <a href="notifications.php" class="btn btn-secondary">← Back to Notifications</a>
                <?php else: ?>
                    <a href="dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
                <?php endif; ?>
            </div>
            
            <!-- Registration Status Banner -->
            <?php if ($complaint_data['is_rejected']): ?>
            <div class="registration-banner rejected">
                <div class="registration-info">
                    <div class="registration-icon">❌</div>
                    <div>
                        <h3>Complaint Rejected</h3>
                        <p>
                            Rejected by <?php echo htmlspecialchars($complaint_data['rejected_by_name'] ?? 'Administrator'); ?> 
                            on <?php echo date('M d, Y h:i A', strtotime($complaint_data['rejected_at'])); ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Rejection Reason Box -->
            <div class="rejection-info">
                <h3>Rejection Reason</h3>
                <div class="rejection-reason">
                    <?php echo nl2br(htmlspecialchars($complaint_data['rejection_reason'])); ?>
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
            <div class="registration-banner pending">
                <div class="registration-info">
                    <div class="registration-icon">⏳</div>
                    <div>
                        <h3>Pending Registration</h3>
                        <p>Your complaint has been submitted and is awaiting review by our team</p>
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
                            <span><?php echo htmlspecialchars($complaint_data['category_name']); ?>
                            <span class="priority-badge priority-<?php echo $complaint_data['category_priority']; ?>">
                                <?php echo ucfirst($complaint_data['category_priority']); ?> Priority
                            </span></span>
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
                    
                    <div class="description-section">
                        <label style="font-weight: 700; color: #374151; margin-bottom: 0.75rem; display: block;">
                            Description:
                        </label>
                        <div class="description-content">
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
                    
                    <?php if ($complaint_data['admin_remarks'] && !$complaint_data['is_rejected']): ?>
                        <div class="remarks-section">
                            <label style="font-weight: 700; color: #374151; margin-bottom: 0.75rem; display: block;">
                                Admin Response:
                            </label>
                            <div class="remarks-content">
                                <?php echo nl2br(htmlspecialchars($complaint_data['admin_remarks'])); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Feedback Section -->
                <?php if ($complaint_data['status'] === 'resolved' && !$complaint_data['is_rejected']): ?>
                <div class="content-card">
                    <?php if ($feedback_data): ?>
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
                    <?php else: ?>
                        <div class="feedback-prompt">
                            <h3>How was your experience?</h3>
                            <p>Your complaint has been resolved. We'd love to hear your feedback!</p>
                            <a href="feedback.php?complaint_id=<?php echo $complaint_id; ?>" class="btn-feedback">
                                ⭐ Provide Feedback
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>