<?php
// user/my-complaints.php

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/Complaint.php';
require_once '../classes/Feedback.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$complaint = new Complaint($db);
$feedback = new Feedback($db);

// Check if user is logged in
$auth->requireLogin();

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $response = ['success' => false, 'message' => ''];
    
    if ($_POST['action'] == 'delete') {
        $complaint_id = $_POST['complaint_id'] ?? 0;
        $result = $complaint->deleteComplaint($complaint_id, $_SESSION['user_id']);
        
        header('Content-Type: application/json');
        echo json_encode($result);
        exit();
    }
}

// Get user's complaints
$user_complaints = $complaint->getComplaintsByUser($_SESSION['user_id']);

// Check feedback status for each complaint
foreach ($user_complaints as &$comp) {
    if ($comp['status'] === ComplaintStatus::RESOLVED) {
        $comp['has_feedback'] = $feedback->feedbackExists($comp['id']);
    }
}

// Filter by status if requested
$filter_status = $_GET['status'] ?? '';
if ($filter_status) {
    $user_complaints = array_filter($user_complaints, function($comp) use ($filter_status) {
        return $comp['status'] === $filter_status;
    });
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Complaints - CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/user-style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">My Complaints</h1>
                <div class="action-buttons">
                    <select class="filter-dropdown" onchange="window.location.href='my-complaints.php' + (this.value ? '?status=' + this.value : '')">
                        <option value="">All Status</option>
                        <option value="unresolved" <?php echo $filter_status == 'unresolved' ? 'selected' : ''; ?>>Unresolved</option>
                        <option value="work_in_progress" <?php echo $filter_status == 'work_in_progress' ? 'selected' : ''; ?>>Work in Progress</option>
                        <option value="resolved" <?php echo $filter_status == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                    </select>
                    <a href="complaint-history.php" class="btn btn-secondary">History</a>
                    <a href="new-complaint.php" class="btn btn-primary">+ New Complaint</a>
                </div>
            </div>
            
            <div class="content-card">
                <?php if (empty($user_complaints)): ?>
                    <p class="no-data">You haven't submitted any complaints yet.</p>
                    <a href="new-complaint.php" class="btn btn-primary">Submit Your First Complaint</a>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th width="10%">#</th>
                                    <th width="25%">Title</th>
                                    <th width="15%">Category</th>
                                    <th width="15%">Status</th>
                                    <th width="15%">Date</th>
                                    <th width="20%">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $counter = 1; ?>
                                <?php foreach ($user_complaints as $comp): ?>
                                    <tr id="complaint-row-<?php echo $comp['id']; ?>">
                                        <td><?php echo str_pad($counter++, 5, '0', STR_PAD_LEFT); ?></td>
                                        <td><?php echo htmlspecialchars($comp['title']); ?></td>
                                        <td><?php echo htmlspecialchars($comp['category_name']); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $comp['status']; ?>">
                                                <?php echo $comp['status_display']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($comp['created_at'])); ?></td>
                                        <td>
                                            <div class="action-btns">
                                                <a href="view-complaint.php?id=<?php echo $comp['id']; ?>" class="btn-action btn-view">View</a>
                                                <?php if ($comp['status'] === ComplaintStatus::UNRESOLVED): ?>
                                                    <a href="edit-complaint.php?id=<?php echo $comp['id']; ?>" class="btn-action btn-edit">Edit</a>
                                                <?php endif; ?>
                                                <?php if ($comp['status'] === ComplaintStatus::RESOLVED && (!isset($comp['has_feedback']) || !$comp['has_feedback'])): ?>
                                                    <a href="feedback.php?complaint_id=<?php echo $comp['id']; ?>" class="btn-action btn-feedback">Feedback</a>
                                                <?php endif; ?>
                                                <?php if ($comp['status'] === ComplaintStatus::UNRESOLVED): ?>
                                                    <button onclick="deleteComplaint(<?php echo $comp['id']; ?>)" class="btn-action btn-delete">Delete</button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Summary Stats -->
            <div class="stats-summary">
                <div class="stat-box">
                    <span class="stat-label">Total Complaints</span>
                    <span class="stat-value"><?php echo count($user_complaints); ?></span>
                </div>
                <div class="stat-box">
                    <span class="stat-label">Resolved</span>
                    <span class="stat-value">
                        <?php echo count(array_filter($user_complaints, function($c) { 
                            return $c['status'] === ComplaintStatus::RESOLVED; 
                        })); ?>
                    </span>
                </div>
                <div class="stat-box">
                    <span class="stat-label">Pending</span>
                    <span class="stat-value">
                        <?php echo count(array_filter($user_complaints, function($c) { 
                            return $c['status'] !== ComplaintStatus::RESOLVED; 
                        })); ?>
                    </span>
                </div>
            </div>
        </main>
    </div>
    
    <style>
        .action-btns {
            display: flex;
            gap: 0.5rem;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .btn-action {
            display: inline-block;
            padding: 0.4rem 0.8rem;
            border: none;
            border-radius: 6px;
            color: white;
            font-size: 0.875rem;
            text-decoration: none;
            transition: all 0.2s ease;
            cursor: pointer;
            font-weight: 500;
        }
        
        .btn-view {
            background-color: #3b82f6;
        }
        
        .btn-view:hover {
            background-color: #2563eb;
        }
        
        .btn-edit {
            background-color: #f59e0b;
        }
        
        .btn-edit:hover {
            background-color: #d97706;
        }
        
        .btn-feedback {
            background-color: #10b981;
        }
        
        .btn-feedback:hover {
            background-color: #059669;
        }
        
        .btn-delete {
            background-color: #ef4444;
        }
        
        .btn-delete:hover {
            background-color: #dc2626;
        }
        
        .filter-dropdown {
            padding: 0.5rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background: white;
            cursor: pointer;
            font-size: 0.95rem;
        }
        
        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .stat-box {
            background: var(--bg-secondary);
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .stat-label {
            display: block;
            color: var(--text-secondary);
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
        }
        
        .stat-value {
            display: block;
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-color);
        }
        
        /* Animation for row removal */
        .fade-out {
            animation: fadeOut 0.5s ease-out forwards;
        }
        
        @keyframes fadeOut {
            to {
                opacity: 0;
                transform: translateX(-20px);
            }
        }
    </style>
    
    <script>
        function deleteComplaint(complaintId) {
            if (confirm('Are you sure you want to delete this complaint? It will be moved to history.')) {
                fetch('my-complaints.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=delete&complaint_id=' + complaintId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Animate and remove the row
                        const row = document.getElementById('complaint-row-' + complaintId);
                        row.classList.add('fade-out');
                        setTimeout(() => {
                            row.remove();
                            // Update stats
                            updateStats();
                        }, 500);
                        
                        showNotification(data.message, 'success');
                    } else {
                        showNotification(data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('An error occurred while deleting the complaint.', 'error');
                });
            }
        }
        
        function updateStats() {
            // Recount the complaints
            const rows = document.querySelectorAll('.data-table tbody tr');
            const total = rows.length;
            
            // Update total count
            document.querySelector('.stats-summary .stat-box:nth-child(1) .stat-value').textContent = total;
            
            // If no complaints left, show the no-data message
            if (total === 0) {
                document.querySelector('.content-card').innerHTML = `
                    <p class="no-data">You haven't submitted any complaints yet.</p>
                    <a href="new-complaint.php" class="btn btn-primary">Submit Your First Complaint</a>
                `;
            }
        }
    </script>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>