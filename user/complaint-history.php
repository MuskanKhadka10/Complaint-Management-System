<?php
// user/complaint-history.php - Fixed with Rejected Status Display

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/ComplaintHistory.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$complaintHistory = new ComplaintHistory($db);

// Check if user is logged in
$auth->requireLogin();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $response = ['success' => false, 'message' => ''];
    $history_id = $_POST['history_id'] ?? 0;
    
    if ($_POST['action'] == 'permanent_delete') {
        $result = $complaintHistory->deleteFromHistory($history_id, $_SESSION['user_id']);
        header('Content-Type: application/json');
        echo json_encode($result);
        exit();
    }
}

// Get ALL complaints from history
$all_complaints = $complaintHistory->getUserComplaintHistory($_SESSION['user_id']);

// Filter by status if requested
$filter_status = $_GET['status'] ?? '';
if ($filter_status) {
    $all_complaints = array_filter($all_complaints, function($comp) use ($filter_status) {
        if ($filter_status === 'deleted') {
            return $comp['is_deleted_from_main'] == 1;
        }
        // Handle both 'rejected' and empty status for rejected complaints
        if ($filter_status === 'rejected') {
            return $comp['status'] === 'rejected' || 
                   $comp['status'] === '' || 
                   (isset($comp['admin_remarks']) && strpos($comp['admin_remarks'], 'REJECTED:') !== false);
        }
        return $comp['status'] === $filter_status;
    });
}

// Get statistics
$stats = $complaintHistory->getHistoryStats($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complaint History - CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/user-style.css">
    <style>
        /* Status Badge Styles - Including Rejected */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-unresolved {
            background-color: #fef3c7;
            color: #92400e;
        }
        
        .status-work_in_progress {
            background-color: #dbeafe;
            color: #1e40af;
        }
        
        .status-resolved {
            background-color: #d1fae5;
            color: #065f46;
        }
        
        .status-rejected {
            background-color: #fee2e2;
            color: #991b1b;
        }
        
        /* For empty status - treat as rejected */
        .status- {
            background-color: #fee2e2;
            color: #991b1b;
        }
        
        .info-box {
            background-color: #f0f9ff;
            border: 1px solid #bae6fd;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        
        .info-box p {
            margin: 0;
            color: #0369a1;
        }
        
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .data-table {
            width: 100%;
            table-layout: fixed;
        }
        
        .data-table th:nth-child(1) { width: 8%; }  /* # */
        .data-table th:nth-child(2) { width: 22%; } /* Title */
        .data-table th:nth-child(3) { width: 15%; } /* Category */
        .data-table th:nth-child(4) { width: 15%; } /* Status */
        .data-table th:nth-child(5) { width: 12%; } /* Created */
        .data-table th:nth-child(6) { width: 10%; } /* State */
        .data-table th:nth-child(7) { width: 18%; } /* Actions */
        
        .data-table td {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            padding: 0.75rem 0.5rem;
        }
        
        .title-cell {
            max-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .action-btns {
            display: flex;
            gap: 0.3rem;
            align-items: center;
            justify-content: flex-start;
        }
        
        .btn-action {
            display: inline-block;
            padding: 0.3rem 0.6rem;
            border: none;
            border-radius: 5px;
            color: white;
            font-size: 0.8rem;
            text-decoration: none;
            transition: all 0.2s ease;
            cursor: pointer;
            font-weight: 500;
            white-space: nowrap;
        }
        
        .btn-view {
            background-color: #3b82f6;
        }
        
        .btn-view:hover {
            background-color: #2563eb;
        }
        
        .btn-permanent-delete {
            background-color: #dc2626;
        }
        
        .btn-permanent-delete:hover {
            background-color: #b91c1c;
        }
        
        .deleted-row {
            background-color: #fef2f2;
        }
        
        .state-badge {
            padding: 0.2rem 0.5rem;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 500;
            display: inline-block;
            white-space: nowrap;
        }
        
        .state-active {
            background-color: #d1fae5;
            color: #065f46;
        }
        
        .state-deleted {
            background-color: #fee2e2;
            color: #991b1b;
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
        
        .no-data {
            text-align: center;
            padding: 3rem;
            color: var(--text-secondary);
            font-size: 1.1rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Complete Complaint History</h1>
                <div class="action-buttons">
                    <select class="filter-dropdown" onchange="window.location.href='complaint-history.php' + (this.value ? '?status=' + this.value : '')">
                        <option value="">All Complaints</option>
                        <option value="unresolved" <?php echo $filter_status == 'unresolved' ? 'selected' : ''; ?>>Unresolved</option>
                        <option value="work_in_progress" <?php echo $filter_status == 'work_in_progress' ? 'selected' : ''; ?>>Work in Progress</option>
                        <option value="resolved" <?php echo $filter_status == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                        <option value="rejected" <?php echo $filter_status == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        <option value="deleted" <?php echo $filter_status == 'deleted' ? 'selected' : ''; ?>>Deleted from Dashboard</option>
                    </select>
                    <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                </div>
            </div>
            
            <div class="content-card">
                <div class="info-box">
                    <p><strong>Your Complete History:</strong> This page shows all complaints you've ever submitted. Complaints deleted from the main dashboard are marked as "Deleted". You can permanently remove any complaint from this history.</p>
                </div>
                
                <?php if (empty($all_complaints)): ?>
                    <p class="no-data">No complaints in history.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Title</th>
                                    <th>Category</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>State</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_complaints as $comp): ?>
                                    <?php 
                                    // Fix status for display
                                    $status = $comp['status'];
                                    $status_display = $comp['status_display'];
                                    
                                    // Handle empty status or rejected complaints
                                    if (empty($status) || $status === '') {
                                        if (isset($comp['admin_remarks']) && strpos($comp['admin_remarks'], 'REJECTED:') !== false) {
                                            $status = 'rejected';
                                            $status_display = 'Rejected';
                                        } else {
                                            $status = 'rejected';
                                            $status_display = 'Rejected';
                                        }
                                    }
                                    ?>
                                    <tr id="history-row-<?php echo $comp['id']; ?>" class="<?php echo $comp['is_deleted_from_main'] ? 'deleted-row' : ''; ?>">
                                        <td><?php echo str_pad($comp['complaint_id'], 5, '0', STR_PAD_LEFT); ?></td>
                                        <td class="title-cell" title="<?php echo htmlspecialchars($comp['title']); ?>">
                                            <?php echo htmlspecialchars(substr($comp['title'], 0, 30) . (strlen($comp['title']) > 30 ? '...' : '')); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($comp['category_name']); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $status; ?>">
                                                <?php echo $status_display; ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($comp['created_at'])); ?></td>
                                        <td>
                                            <?php if ($comp['is_deleted_from_main']): ?>
                                                <span class="state-badge state-deleted">Deleted</span>
                                            <?php else: ?>
                                                <span class="state-badge state-active">Active</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="action-btns">
                                                <a href="view-complaint-history.php?id=<?php echo $comp['id']; ?>" class="btn-action btn-view">View</a>
                                                <button onclick="permanentlyDelete(<?php echo $comp['id']; ?>)" class="btn-action btn-permanent-delete">Remove</button>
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
                    <span class="stat-label">Total in History</span>
                    <span class="stat-value"><?php echo $stats['total']; ?></span>
                </div>
                <div class="stat-box">
                    <span class="stat-label">Active</span>
                    <span class="stat-value"><?php echo $stats['active']; ?></span>
                </div>
                <div class="stat-box">
                    <span class="stat-label">Deleted from Dashboard</span>
                    <span class="stat-value"><?php echo $stats['deleted']; ?></span>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        function permanentlyDelete(historyId) {
            if (confirm('Are you sure you want to permanently remove this complaint from your history? This action cannot be undone!')) {
                fetch('complaint-history.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=permanent_delete&history_id=' + historyId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const row = document.getElementById('history-row-' + historyId);
                        row.classList.add('fade-out');
                        setTimeout(() => {
                            row.remove();
                            updateStats();
                        }, 500);
                        
                        showNotification(data.message, 'success');
                    } else {
                        showNotification(data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('An error occurred.', 'error');
                });
            }
        }
        
        function updateStats() {
            window.location.reload();
        }
    </script>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>