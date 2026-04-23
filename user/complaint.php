<?php
// user/complaint.php - User Dashboard

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';
require_once '../classes/Auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Check if user is logged in
$auth->requireLogin();

$user_id = $_SESSION['user_id'];

// Get user information from database
$user_query = "SELECT name, email, department FROM users WHERE id = :user_id";
$user_stmt = $db->prepare($user_query);
$user_stmt->bindParam(':user_id', $user_id);
$user_stmt->execute();
$user_info = $user_stmt->fetch(PDO::FETCH_ASSOC);

// Set user name with fallback
if ($user_info && isset($user_info['name'])) {
    $user_name = $user_info['name'];
    // Update session variable
    $_SESSION['user_name'] = $user_name;
    $_SESSION['name'] = $user_name;
} else {
    $user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 
                 (isset($_SESSION['name']) ? $_SESSION['name'] : 'User');
}

// Get user's complaint statistics
$stats_query = "SELECT 
    COUNT(*) as total,
    COUNT(CASE WHEN status = 'unresolved' THEN 1 END) as unresolved,
    COUNT(CASE WHEN status = 'work_in_progress' THEN 1 END) as work_in_progress,
    COUNT(CASE WHEN status = 'resolved' THEN 1 END) as resolved,
    COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END) as today
    FROM complaints 
    WHERE user_id = :user_id AND is_deleted = 0";

$stmt = $db->prepare($stats_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get recent complaints
$recent_query = "SELECT c.*, cat.name as category_name,
                 CASE 
                   WHEN c.status = 'unresolved' THEN 'Unresolved'
                   WHEN c.status = 'work_in_progress' THEN 'Work in Progress'
                   WHEN c.status = 'resolved' THEN 'Resolved'
                 END as status_display
                 FROM complaints c
                 LEFT JOIN categories cat ON c.category_id = cat.id
                 WHERE c.user_id = :user_id AND c.is_deleted = 0
                 ORDER BY c.created_at DESC
                 LIMIT 5";

$recent_stmt = $db->prepare($recent_query);
$recent_stmt->bindParam(':user_id', $user_id);
$recent_stmt->execute();
$recent_complaints = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unread notifications count
$notif_query = "SELECT COUNT(*) as unread_count FROM notifications 
                WHERE user_id = :user_id AND is_read = 0";
$notif_stmt = $db->prepare($notif_query);
$notif_stmt->bindParam(':user_id', $user_id);
$notif_stmt->execute();
$notif_result = $notif_stmt->fetch(PDO::FETCH_ASSOC);
$unread_notifications = $notif_result['unread_count'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <div class="page-header-text">
                    <h1 class="page-title">Welcome back, <?php echo htmlspecialchars($user_name); ?></h1>
                    <p class="page-subtitle">Here's an overview of your complaints</p>
                </div>
                <div class="action-buttons">
                    <a href="new-complaint.php" class="btn btn-primary">New Complaint</a>
                </div>
            </div>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card stat-total">
                    <div class="stat-info">
                        <div class="stat-label">Total Complaints</div>
                        <div class="stat-value"><?php echo $stats['total'] ?? 0; ?></div>
                    </div>
                </div>
                
                <div class="stat-card stat-pending">
                    <div class="stat-info">
                        <div class="stat-label">Pending</div>
                        <div class="stat-value"><?php echo $stats['unresolved'] ?? 0; ?></div>
                    </div>
                </div>
                
                <div class="stat-card stat-progress">
                    <div class="stat-info">
                        <div class="stat-label">In Progress</div>
                        <div class="stat-value"><?php echo $stats['work_in_progress'] ?? 0; ?></div>
                    </div>
                </div>
                
                <div class="stat-card stat-resolved">
                    <div class="stat-info">
                        <div class="stat-label">Resolved</div>
                        <div class="stat-value"><?php echo $stats['resolved'] ?? 0; ?></div>
                    </div>
                </div>
            </div>
            
            <div class="dashboard-grid">
                <!-- Recent Complaints -->
                <div class="content-card main-content-area">
                    <div class="card-header">
                        <h2>Recent Complaints</h2>
                        <a href="dashboard.php" class="btn-link">View All</a>
                    </div>
                    
                    <?php if (empty($recent_complaints)): ?>
                        <div class="empty-state">
                            <h3>No complaints yet</h3>
                            <p>You haven't submitted any complaints yet.</p>
                            <a href="new-complaint.php" class="btn btn-primary">Submit Your First Complaint</a>
                        </div>
                    <?php else: ?>
                        <div class="complaints-list">
                            <?php foreach ($recent_complaints as $comp): ?>
                                <div class="complaint-item">
                                    <div class="complaint-header">
                                        <div class="complaint-title-section">
                                            <h3><?php echo htmlspecialchars($comp['title']); ?></h3>
                                            <span class="complaint-id">#<?php echo str_pad($comp['id'], 5, '0', STR_PAD_LEFT); ?></span>
                                        </div>
                                        <span class="status-badge status-<?php echo $comp['status']; ?>">
                                            <?php echo $comp['status_display']; ?>
                                        </span>
                                    </div>
                                    <div class="complaint-meta">
                                        <span class="meta-item">
                                            Date: <?php echo date('M d, Y', strtotime($comp['created_at'])); ?>
                                        </span>
                                        <span class="meta-item">
                                            Category: <?php echo htmlspecialchars($comp['category_name']); ?>
                                        </span>
                                    </div>
                                    <p class="complaint-description">
                                        <?php echo htmlspecialchars(substr($comp['description'], 0, 120)) . (strlen($comp['description']) > 120 ? '...' : ''); ?>
                                    </p>
                                    <div class="complaint-actions">
                                        <a href="view-complaint.php?id=<?php echo $comp['id']; ?>" class="btn-view">View Details</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Sidebar -->
                <div class="sidebar-content">
                    <!-- Quick Actions -->
                    <div class="content-card">
                        <h3>Quick Actions</h3>
                        <div class="quick-actions">
                            <a href="new-complaint.php" class="action-btn primary">
                                New Complaint
                            </a>
                            <a href="dashboard.php" class="action-btn">
                                All Complaints
                            </a>
                            <a href="complaint-history.php" class="action-btn">
                                History
                            </a>
                            <?php if ($unread_notifications > 0): ?>
                            <a href="notifications.php" class="action-btn notification-btn">
                                Notifications
                                <span class="notification-count"><?php echo $unread_notifications; ?></span>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Status Summary -->
                    <div class="content-card">
                        <h3>Status Summary</h3>
                        <div class="summary-list">
                            <div class="summary-item">
                                <span class="summary-label">Submitted Today</span>
                                <span class="summary-value"><?php echo $stats['today'] ?? 0; ?></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Awaiting Response</span>
                                <span class="summary-value"><?php echo $stats['unresolved'] ?? 0; ?></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Being Processed</span>
                                <span class="summary-value"><?php echo $stats['work_in_progress'] ?? 0; ?></span>
                            </div>
                            <div class="summary-item success">
                                <span class="summary-label">Resolved</span>
                                <span class="summary-value"><?php echo $stats['resolved'] ?? 0; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Help -->
                    <div class="content-card help-card">
                        <h3>Need Help?</h3>
                        <p>If you have any questions or need assistance, please visit our help center.</p>
                        <a href="help.php" class="btn btn-secondary btn-block">Help Center</a>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <style>
        /* Layout - Compatible with Fixed Sidebar */
        .layout {
            display: flex;
            min-height: calc(100vh - 70px);
        }
        
        /* Main Content - Moved up by 2cm (approximately 75px) */
        .main-content {
            flex: 1;
            padding: 0.25rem 2rem 1.5rem 2rem; /* Top padding reduced from 1.5rem to 0.25rem */
            background: #f9fafb;
            min-height: calc(100vh - 70px);
        }
        
        /* Page Header - Reduced spacing */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem; /* Reduced from 1.5rem */
            padding-bottom: 0.75rem; /* Reduced from 1rem */
            border-bottom: 2px solid #e5e7eb;
            gap: 2rem;
            margin-top: 0; /* Ensure no extra top margin */
        }
        
        .page-header-text {
            flex: 1;
        }
        
        .page-title {
            font-size: 1.75rem;
            color: #1f2937;
            margin: 0 0 0.25rem 0;
            font-weight: 700;
            line-height: 1.2;
        }
        
        .page-subtitle {
            color: #6b7280;
            font-size: 0.875rem;
            margin: 0;
            line-height: 1.4;
        }
        
        .action-buttons {
            flex-shrink: 0;
        }
        
        /* Statistics Grid - Reduced spacing */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.25rem;
            margin-bottom: 1.5rem;
            margin-top: 0; /* No extra top margin */
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s, box-shadow 0.2s;
            border-left: 4px solid #e5e7eb;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .stat-card.stat-total {
            border-left-color: #667eea;
        }
        
        .stat-card.stat-pending {
            border-left-color: #f59e0b;
        }
        
        .stat-card.stat-progress {
            border-left-color: #3b82f6;
        }
        
        .stat-card.stat-resolved {
            border-left-color: #10b981;
        }
        
        .stat-info {
            width: 100%;
        }
        
        .stat-label {
            font-size: 0.875rem;
            color: #6b7280;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 600;
        }
        
        .stat-value {
            font-size: 2.25rem;
            font-weight: 700;
            color: #1f2937;
            line-height: 1;
        }
        
        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 2rem;
        }
        
        /* Content Card */
        .content-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 1.5rem;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #f3f4f6;
        }
        
        .card-header h2 {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0;
        }
        
        .content-card h3 {
            font-size: 1.125rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0 0 1rem 0;
        }
        
        /* Complaints List */
        .complaints-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .complaint-item {
            border: 2px solid #f3f4f6;
            border-radius: 8px;
            padding: 1.25rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        
        .complaint-item:hover {
            border-color: #e5e7eb;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }
        
        .complaint-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 0.75rem;
            gap: 1rem;
        }
        
        .complaint-title-section {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        
        .complaint-item h3 {
            font-size: 1rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0;
        }
        
        .complaint-id {
            font-size: 0.75rem;
            color: #6b7280;
            background: #f3f4f6;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-weight: 500;
        }
        
        .complaint-meta {
            display: flex;
            gap: 1.5rem;
            margin-bottom: 0.75rem;
            flex-wrap: wrap;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
            color: #6b7280;
        }
        
        .complaint-description {
            color: #4b5563;
            font-size: 0.875rem;
            line-height: 1.6;
            margin: 0 0 1rem 0;
        }
        
        .complaint-actions {
            display: flex;
            justify-content: flex-end;
        }
        
        .btn-view {
            color: #667eea;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            transition: color 0.2s;
        }
        
        .btn-view:hover {
            color: #764ba2;
            text-decoration: underline;
        }
        
        /* Status Badges */
        .status-badge {
            display: inline-block;
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            white-space: nowrap;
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
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
        }
        
        .empty-state h3 {
            font-size: 1.25rem;
            color: #1f2937;
            margin: 0 0 0.5rem 0;
        }
        
        .empty-state p {
            color: #6b7280;
            margin: 0 0 1.5rem 0;
        }
        
        /* Quick Actions */
        .quick-actions {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .action-btn {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.875rem 1rem;
            background: #f9fafb;
            border: 2px solid transparent;
            border-radius: 8px;
            color: #374151;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s;
        }
        
        .action-btn:hover {
            background: #f3f4f6;
            border-color: #e5e7eb;
        }
        
        .action-btn.primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .action-btn.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(102, 126, 234, 0.3);
        }
        
        .action-btn.notification-btn {
            background: #fef3c7;
            border-color: #fbbf24;
        }
        
        .notification-count {
            background: #ef4444;
            color: white;
            padding: 0.125rem 0.5rem;
            border-radius: 10px;
            font-size: 0.75rem;
            font-weight: 700;
        }
        
        /* Summary List */
        .summary-list {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem;
            background: #f9fafb;
            border-radius: 6px;
        }
        
        .summary-label {
            color: #6b7280;
            font-size: 0.875rem;
        }
        
        .summary-value {
            font-weight: 700;
            color: #1f2937;
            font-size: 1rem;
        }
        
        .summary-item.success {
            background: #d1fae5;
        }
        
        .summary-item.success .summary-value {
            color: #065f46;
        }
        
        /* Help Card */
        .help-card {
            background: linear-gradient(135deg, #f0f9ff 0%, #ffffff 100%);
            border: 2px solid #bae6fd;
        }
        
        .help-card p {
            color: #475569;
            font-size: 0.875rem;
            line-height: 1.6;
            margin: 0 0 1rem 0;
        }
        
        /* Buttons */
        .btn {
            display: inline-block;
            padding: 0.625rem 1.25rem;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
            text-align: center;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(102, 126, 234, 0.3);
        }
        
        .btn-secondary {
            background: #f3f4f6;
            color: #374151;
        }
        
        .btn-secondary:hover {
            background: #e5e7eb;
        }
        
        .btn-block {
            display: block;
            width: 100%;
        }
        
        .btn-link {
            color: #667eea;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
        }
        
        .btn-link:hover {
            color: #764ba2;
        }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .sidebar-content {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
                gap: 1.5rem;
            }
        }
        
        @media (max-width: 768px) {
            .main-content {
                padding: 0.5rem 1rem 1rem 1rem;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
                margin-bottom: 1rem;
                padding-bottom: 0.75rem;
            }
            
            .page-title {
                font-size: 1.5rem;
            }
            
            .page-subtitle {
                font-size: 0.8rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .sidebar-content {
                grid-template-columns: 1fr;
            }
            
            .complaint-title-section {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
            
            .complaint-meta {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .complaint-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>