<?php
// user/view-complaint-history.php

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/ComplaintHistory.php';
require_once '../classes/Feedback.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$complaintHistory = new ComplaintHistory($db);
$feedback = new Feedback($db);

// Check if user is logged in
$auth->requireLogin();

$history_id = $_GET['id'] ?? 0;
$complaint_data = $complaintHistory->getHistoryComplaint($history_id, $_SESSION['user_id']);

// If complaint not found in history, redirect back
if (!$complaint_data) {
    header('Location: complaint-history.php');
    exit();
}

// Get feedback if complaint is resolved
$feedback_data = null;
if ($complaint_data['status'] === 'resolved') {
    $feedback_data = $feedback->getFeedbackByComplaint($complaint_data['complaint_id']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Historical Complaint #<?php echo str_pad($complaint_data['complaint_id'], 5, '0', STR_PAD_LEFT); ?> - CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/user-style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="complaint-details">
                <!-- Complaint Information -->
                <div class="content-card">
                    <h2>Complaint Details</h2>
                    
                    <div class="detail-grid">
                        <div class="detail-item">
                            <label>Title:</label>
                            <strong><?php echo htmlspecialchars($complaint_data['title']); ?></strong>
                        </div>
                        
                        <div class="detail-item">
                            <label>Category:</label>
                            <span><?php echo htmlspecialchars($complaint_data['category_name']); ?></span>
                        </div>
                        
                        <div class="detail-item">
                            <label>Status:</label>
                            <span class="status-badge status-<?php echo $complaint_data['status']; ?>">
                                <?php echo $complaint_data['status_display']; ?>
                            </span>
                        </div>
                        
                        <div class="detail-item">
                            <label>Submitted:</label>
                            <span><?php echo date('M d, Y h:i A', strtotime($complaint_data['created_at'])); ?></span>
                        </div>
                        
                        <?php if ($complaint_data['updated_at']): ?>
                        <div class="detail-item">
                            <label>Last Updated:</label>
                            <span><?php echo date('M d, Y h:i A', strtotime($complaint_data['updated_at'])); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($complaint_data['resolved_at']): ?>
                        <div class="detail-item">
                            <label>Resolved On:</label>
                            <span><?php echo date('M d, Y h:i A', strtotime($complaint_data['resolved_at'])); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($complaint_data['deleted_from_main'] && $complaint_data['deleted_at']): ?>
                        <div class="detail-item">
                            <label>Deleted from Dashboard:</label>
                            <span><?php echo date('M d, Y h:i A', strtotime($complaint_data['deleted_at'])); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="description-section">
                        <label>Description:</label>
                        <div class="description-content">
                            <?php echo nl2br(htmlspecialchars($complaint_data['description'])); ?>
                        </div>
                    </div>
                    
                    <?php if ($complaint_data['attachment_name']): ?>
                        <div class="attachment-section">
                            <label>Attachment:</label>
                            <div class="attachment-info">
                                <a href="../view-attachment.php?file=<?php echo urlencode($complaint_data['attachment_path']); ?>" 
                                   target="_blank" 
                                   class="attachment-link">
                                    📎 <?php echo htmlspecialchars($complaint_data['attachment_name']); ?>
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($complaint_data['admin_remarks']): ?>
                        <div class="remarks-section">
                            <label>Admin Response:</label>
                            <div class="remarks-content">
                                <?php echo nl2br(htmlspecialchars($complaint_data['admin_remarks'])); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Feedback Display -->
                <?php if ($feedback_data): ?>
                    <div class="content-card">
                        <h3>Your Feedback</h3>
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
    
    <style>
        .complaint-details {
            max-width: 800px;
        }
        
        .alert-warning {
            background-color: #fef3c7;
            color: #92400e;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border: 1px solid #fcd34d;
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .detail-item label {
            display: block;
            color: var(--text-secondary);
            font-size: 0.875rem;
            margin-bottom: 0.25rem;
        }
        
        .description-section {
            margin-top: 2rem;
        }
        
        .description-content {
            background-color: #f9fafb;
            padding: 1rem;
            border-radius: 8px;
            margin-top: 0.5rem;
            line-height: 1.8;
        }
        
        .attachment-section {
            margin-top: 2rem;
        }
        
        .attachment-info {
            background-color: #f0f9ff;
            padding: 1rem;
            border-radius: 8px;
            margin-top: 0.5rem;
            border: 1px solid #bae6fd;
        }
        
        .attachment-link {
            color: #0369a1;
            text-decoration: none;
            font-weight: 500;
        }
        
        .attachment-link:hover {
            text-decoration: underline;
        }
        
        .remarks-section {
            margin-top: 2rem;
        }
        
        .remarks-content {
            background-color: #fef3c7;
            border: 1px solid #fcd34d;
            padding: 1rem;
            border-radius: 8px;
            margin-top: 0.5rem;
        }
        
        /* Feedback Styles */
        .feedback-content {
            background-color: #f0f9ff;
            padding: 1.5rem;
            border-radius: 8px;
            border: 1px solid #bae6fd;
        }
        
        .rating {
            margin-bottom: 1rem;
        }
        
        .star {
            color: #d1d5db;
            font-size: 1.5rem;
        }
        
        .star.filled {
            color: #fbbf24;
        }
        
        .feedback-text {
            margin: 1rem 0;
        }
        
        .feedback-date {
            color: #6b7280;
        }
        
        @media (max-width: 768px) {
            .detail-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>="page-header">
                <h1 class="page-title">Historical Complaint #<?php echo str_pad($complaint_data['complaint_id'], 5, '0', STR_PAD_LEFT); ?></h1>
                <a href="complaint-history.php" class="btn btn-secondary">← Back to History</a>
            </div>
            
            <?php if ($complaint_data['deleted_from_main']): ?>
                <div class="alert alert-warning">
                    This complaint has been deleted from your main dashboard and exists only in your history.
                </div>
            <?php endif; ?>
            
            <div class