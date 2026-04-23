<?php
// subadmin/complaints.php - Fixed to show only forwarded complaints

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/Complaint.php';
require_once '../classes/Category.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$complaint = new Complaint($db);
$category = new Category($db);

// Check if user is subadmin
// Change this line in subadmin/complaints.php (around line 15)
if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'subadmin') {
    header("Location: ../subadmin-login.php");
    exit();
}
// Get subadmin's ID
$subadmin_id = $_SESSION['user_id'];
$subadmin_department = $_SESSION['department'];

// Get filter status if any
$filter_status = $_GET['status'] ?? null;

// Build query to get only complaints assigned to this sub-admin
$query = "SELECT c.*, u.name as user_name, u.department, 
          cat.name as category_name, cat.priority as category_priority,
          cf.forward_note, cf.forwarded_at, cf.forwarded_from,
          admin_from.name as forwarded_by_name,
          CASE 
            WHEN c.status = 'unresolved' THEN 'Unresolved'
            WHEN c.status = 'work_in_progress' THEN 'Work in Progress'
            WHEN c.status = 'resolved' THEN 'Resolved'
          END as status_display
          FROM complaints c
          LEFT JOIN users u ON c.user_id = u.id
          LEFT JOIN categories cat ON c.category_id = cat.id
          LEFT JOIN complaint_forwards cf ON c.id = cf.complaint_id AND cf.is_active = 1
          LEFT JOIN users admin_from ON cf.forwarded_from = admin_from.id
          WHERE c.assigned_to = :subadmin_id
          AND c.is_deleted = 0";

if ($filter_status) {
    $query .= " AND c.status = :status";
}

$query .= " ORDER BY 
            CASE c.status 
                WHEN 'unresolved' THEN 1
                WHEN 'work_in_progress' THEN 2
                WHEN 'resolved' THEN 3
            END,
            c.created_at DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(':subadmin_id', $subadmin_id);
if ($filter_status) {
    $stmt->bindParam(':status', $filter_status);
}
$stmt->execute();
$assigned_complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Page title based on filter
$page_title = 'My Assigned Complaints';
if ($filter_status == 'unresolved') {
    $page_title = 'Unresolved Assigned Complaints';
} elseif ($filter_status == 'work_in_progress') {
    $page_title = 'In Progress Assigned Complaints';
} elseif ($filter_status == 'resolved') {
    $page_title = 'Resolved Assigned Complaints';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Sub-Admin CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
    <style>
        /* Sub-admin specific styles */
        :root {
            --subadmin-primary: #00b4db;
            --subadmin-secondary: #0083b0;
        }
        
        .header {
            background: linear-gradient(135deg, var(--subadmin-primary) 0%, var(--subadmin-secondary) 100%);
        }
        
        .forwarded-info-box {
            background-color: #f0f9ff;
            border: 1px solid #bae6fd;
            color: #0369a1;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        
        .forward-note {
            background-color: #fef3c7;
            border: 1px solid #fcd34d;
            padding: 0.75rem;
            border-radius: 6px;
            margin-top: 0.5rem;
            font-size: 0.9rem;
            color: #92400e;
        }
        
        .forward-note strong {
            color: #78350f;
        }
        
        .forwarded-by {
            font-size: 0.85rem;
            color: #6b7280;
            margin-top: 0.25rem;
        }
        
        /* Priority indicators */
        .priority-indicator {
            width: 4px;
            height: 100%;
            position: absolute;
            left: 0;
            top: 0;
        }
        
        .priority-high {
            background-color: #dc2626;
        }
        
        .priority-medium {
            background-color: #f59e0b;
        }
        
        .priority-low {
            background-color: #3b82f6;
        }
        
        .table-row-wrapper {
            position: relative;
        }
        
        .no-complaints {
            text-align: center;
            padding: 4rem 2rem;
            color: #6b7280;
        }
        
        .no-complaints i {
            font-size: 3rem;
            display: block;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title"><?php echo $page_title; ?></h1>
                <div class="action-buttons">
                    <select class="filter-dropdown" onchange="window.location.href='complaints.php' + (this.value ? '?status=' + this.value : '')">
                        <option value="">All Status</option>
                        <option value="unresolved" <?php echo $filter_status == 'unresolved' ? 'selected' : ''; ?>>Unresolved</option>
                        <option value="work_in_progress" <?php echo $filter_status == 'work_in_progress' ? 'selected' : ''; ?>>Work in Progress</option>
                        <option value="resolved" <?php echo $filter_status == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                    </select>
                </div>
            </div>
            
            <div class="forwarded-info-box">
                <strong>📥 Forwarded Complaints Only</strong>
                <p>This page shows only complaints that have been specifically forwarded to you by administrators. You have full access to update their status and add remarks.</p>
            </div>
            
            <div class="content-card">
                <?php if (empty($assigned_complaints)): ?>
                    <div class="no-complaints">
                        <i>📭</i>
                        <h3>No complaints assigned to you</h3>
                        <p>When administrators forward complaints to you, they will appear here.</p>
                    </div>
                <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th class="col-id text-center" style="width: 10%">Complaint ID</th>
                                    <th class="col-user text-center" style="width: 15%">User</th>
                                    <th class="col-title text-center" style="width: 25%">Title</th>
                                    <th class="col-cat text-center" style="width: 15%">Category</th>
                                    <th class="col-status text-center" style="width: 12%">Status</th>
                                    <th class="col-date text-center" style="width: 13%">Forwarded On</th>
                                    <th class="col-action text-center" style="width: 10%">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($assigned_complaints as $comp): ?>
                                    <tr class="table-row-wrapper">
                                        <td class="text-center" style="position: relative;">
                                            <div class="priority-indicator priority-<?php echo $comp['category_priority']; ?>"></div>
                                            #<?php echo str_pad($comp['id'], 5, '0', STR_PAD_LEFT); ?>
                                        </td>
                                        <td class="text-center"><?php echo htmlspecialchars($comp['user_name']); ?></td>
                                        <td>
                                            <div><?php echo htmlspecialchars($comp['title']); ?></div>
                                            <?php if ($comp['forward_note']): ?>
                                                <div class="forward-note">
                                                    <strong>Forwarding Note:</strong> <?php echo htmlspecialchars($comp['forward_note']); ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($comp['forwarded_by_name']): ?>
                                                <div class="forwarded-by">
                                                    Forwarded by: <?php echo htmlspecialchars($comp['forwarded_by_name']); ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center"><?php echo htmlspecialchars($comp['category_name']); ?></td>
                                        <td class="text-center">
                                            <span class="status-badge status-<?php echo $comp['status']; ?>">
                                                <?php echo $comp['status_display']; ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <?php echo $comp['forwarded_at'] ? date('M d, Y', strtotime($comp['forwarded_at'])) : 'N/A'; ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="view-complaint.php?id=<?php echo $comp['id']; ?>" class="btn-action">View</a>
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
                    <span class="stat-label">Total Assigned</span>
                    <span class="stat-value"><?php echo count($assigned_complaints); ?></span>
                </div>
                <div class="stat-box">
                    <span class="stat-label">Unresolved</span>
                    <span class="stat-value">
                        <?php echo count(array_filter($assigned_complaints, function($c) { 
                            return $c['status'] === 'unresolved'; 
                        })); ?>
                    </span>
                </div>
                <div class="stat-box">
                    <span class="stat-label">In Progress</span>
                    <span class="stat-value">
                        <?php echo count(array_filter($assigned_complaints, function($c) { 
                            return $c['status'] === 'work_in_progress'; 
                        })); ?>
                    </span>
                </div>
                <div class="stat-box">
                    <span class="stat-label">Resolved</span>
                    <span class="stat-value">
                        <?php echo count(array_filter($assigned_complaints, function($c) { 
                            return $c['status'] === 'resolved'; 
                        })); ?>
                    </span>
                </div>
            </div>
        </main>
    </div>
    
    <style>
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
            color: var(--subadmin-primary);
        }
        
        /* Center utility class */
        .text-center {
            text-align: center !important;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .table-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .data-table {
                min-width: 700px;
            }
        }
    </style>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>