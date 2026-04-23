<?php
// subadmin/dashboard.php - Fixed session check and view button

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/Complaint.php';
require_once '../classes/User.php';
require_once '../classes/Feedback.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$complaint = new Complaint($db);
$user = new User($db);
$feedback = new Feedback($db);

// Check if user is subadmin - FIXED: using 'role' instead of 'user_role'
if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? '') !== 'subadmin') {
    header("Location: ../subadmin-login.php");
    exit();
}

// Get subadmin's ID
$subadmin_id = $_SESSION['user_id'];

// Get ALL complaints assigned to this sub-admin (no limit)
$query = "SELECT c.*, u.name as user_name, u.department, 
          cat.name as category_name, cat.priority as category_priority,
          cf.forward_note, cf.forwarded_at,
          CASE 
            WHEN c.status = 'unresolved' THEN 'Unresolved'
            WHEN c.status = 'work_in_progress' THEN 'Work in Progress'
            WHEN c.status = 'resolved' THEN 'Resolved'
          END as status_display
          FROM complaints c
          LEFT JOIN users u ON c.user_id = u.id
          LEFT JOIN categories cat ON c.category_id = cat.id
          LEFT JOIN complaint_forwards cf ON c.id = cf.complaint_id AND cf.is_active = 1
          WHERE c.assigned_to = :subadmin_id
          AND c.is_deleted = 0
          ORDER BY 
            CASE c.status 
                WHEN 'unresolved' THEN 1
                WHEN 'work_in_progress' THEN 2
                WHEN 'resolved' THEN 3
            END,
            c.created_at DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(':subadmin_id', $subadmin_id);
$stmt->execute();
$assigned_complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics for assigned complaints
$total_assigned = count($assigned_complaints);
$assigned_unresolved = count(array_filter($assigned_complaints, function($c) { 
    return $c['status'] === 'unresolved'; 
}));
$assigned_in_progress = count(array_filter($assigned_complaints, function($c) { 
    return $c['status'] === 'work_in_progress'; 
}));
$assigned_resolved = count(array_filter($assigned_complaints, function($c) { 
    return $c['status'] === 'resolved'; 
}));

// Calculate resolution rate
$resolution_rate = $total_assigned > 0 ? round(($assigned_resolved / $total_assigned) * 100, 1) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sub-Admin Dashboard - CMS</title>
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
        
        .nav-item.active {
            background: linear-gradient(135deg, var(--subadmin-primary) 0%, var(--subadmin-secondary) 100%);
        }
        
        .nav-item.active::before {
            background: var(--subadmin-primary);
        }
        
        .nav-item:hover {
            color: var(--subadmin-primary);
        }
        
        .forwarded-notice {
            background-color: #f0f9ff;
            border: 1px solid #bae6fd;
            color: #0369a1;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .forwarded-notice i {
            font-size: 1.2rem;
        }
        
        .forward-info {
            background-color: #fef3c7;
            padding: 0.5rem;
            border-radius: 6px;
            font-size: 0.85rem;
            margin-top: 0.5rem;
            color: #92400e;
        }
        
        /* Full width table container */
        .full-table-container {
            background: var(--bg-secondary);
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 1.5rem;
            margin-top: 2rem;
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border-color);
        }
        
        .table-header h2 {
            color: var(--subadmin-primary);
            font-size: 1.5rem;
        }
        
        .complaint-count {
            background: linear-gradient(135deg, var(--subadmin-primary) 0%, var(--subadmin-secondary) 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
        }
        
        /* Priority indicator in table */
        .priority-indicator {
            width: 4px;
            height: 30px;
            display: inline-block;
            margin-right: 0.5rem;
            border-radius: 2px;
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
        
        /* Fix for view button */
        .btn-action {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.4rem 1rem;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.875rem;
            transition: all 0.3s ease;
            display: inline-block;
        }
        
        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        
        .text-center {
            text-align: center !important;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Sub-Admin Dashboard</h1>
            </div>
            
            <div class="forwarded-notice">
                <i>📥</i>
                <span>You are viewing complaints that have been <strong>forwarded to you</strong> by administrators.</span>
            </div>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card primary">
                    <div class="stat-label">Assigned Complaints</div>
                    <div class="stat-value"><?php echo $total_assigned; ?></div>
                    <div class="stat-change">Forwarded to you</div>
                </div>
                
                <div class="stat-card warning">
                    <div class="stat-label">Unresolved</div>
                    <div class="stat-value"><?php echo $assigned_unresolved; ?></div>
                    <div class="stat-change">Requires attention</div>
                </div>
                
                <div class="stat-card info">
                    <div class="stat-label">Work in Progress</div>
                    <div class="stat-value"><?php echo $assigned_in_progress; ?></div>
                    <div class="stat-change">Being processed</div>
                </div>
                
                <div class="stat-card success">
                    <div class="stat-label">Resolved</div>
                    <div class="stat-value"><?php echo $assigned_resolved; ?></div>
                    <div class="stat-change"><?php echo $resolution_rate; ?>% resolution rate</div>
                </div>
            </div>
            
            <!-- All Assigned Complaints Table -->
            <div class="full-table-container">
                <div class="table-header">
                    <h2>All Assigned Complaints</h2>
                    <span class="complaint-count">Total: <?php echo $total_assigned; ?></span>
                </div>
                
                <?php if (empty($assigned_complaints)): ?>
                    <div class="no-complaints">
                        <i>🔭</i>
                        <h3>No complaints assigned to you</h3>
                        <p>When administrators forward complaints to you, they will appear here.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th style="width: 10%">#</th>
                                    <th style="width: 15%">User</th>
                                    <th style="width: 25%">Title</th>
                                    <th style="width: 15%">Category</th>
                                    <th style="width: 12%">Status</th>
                                    <th style="width: 13%">Forwarded On</th>
                                    <th style="width: 10%">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($assigned_complaints as $comp): ?>
                                    <tr>
                                        <td class="text-center">
                                            <span class="priority-indicator priority-<?php echo $comp['category_priority']; ?>"></span>
                                            #<?php echo str_pad($comp['id'], 5, '0', STR_PAD_LEFT); ?>
                                        </td>
                                        <td class="text-center"><?php echo htmlspecialchars($comp['user_name']); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($comp['title']); ?>
                                            <?php if ($comp['forward_note']): ?>
                                                <div class="forward-info" title="Forwarding Note: <?php echo htmlspecialchars($comp['forward_note']); ?>">
                                                    📌 Has forwarding note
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
        </main>
    </div>
    
    <script src="../assets/js/script.js"></script>
    <script>
        // Debug: Check if view buttons are working
        document.addEventListener('DOMContentLoaded', function() {
            const viewButtons = document.querySelectorAll('.btn-action');
            console.log('Found ' + viewButtons.length + ' view buttons');
            
            viewButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    console.log('Clicking view button for: ' + this.href);
                });
            });
        });
    </script>
</body>
</html>