<?php
// admin/dashboard.php - Fixed with consistent resolution time calculation
require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/Complaint.php';
require_once '../classes/User.php';
require_once '../classes/Feedback.php';
require_once '../classes/Category.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$complaint = new Complaint($db);
$user = new User($db);
$feedback = new Feedback($db);
$category = new Category($db);

// Check if user is admin
$auth->requireAdmin();

// Get statistics
$stats = $complaint->getStatistics();
$all_users = $user->getAllUsers();

// Get ALL complaints sorted by priority, then take first 5
$all_complaints_sorted = $complaint->getAllComplaints();
$recent_complaints = array_slice($all_complaints_sorted, 0, 5);

// Get FORWARDED complaints
$forwarded_query = "SELECT c.*, u.name as user_name, u.department,
                    cat.name as category_name,
                    cf.forward_note, cf.forwarded_at,
                    subadmin.name as assigned_to_name, subadmin.email as assigned_to_email,
                    subadmin.department as subadmin_department,
                    CASE
                        WHEN c.status = 'unresolved' THEN 'Unresolved'
                        WHEN c.status = 'work_in_progress' THEN 'Work in Progress'
                        WHEN c.status = 'resolved' THEN 'Resolved'
                    END as status_display
                  FROM complaints c
                  LEFT JOIN users u ON c.user_id = u.id
                  LEFT JOIN categories cat ON c.category_id = cat.id
                  LEFT JOIN complaint_forwards cf ON c.id = cf.complaint_id AND cf.is_active = 1
                  LEFT JOIN users subadmin ON c.assigned_to = subadmin.id
                  WHERE c.assigned_to IS NOT NULL
                  AND c.permanently_deleted = 0
                  ORDER BY cf.forwarded_at DESC
                  LIMIT 5";

$stmt = $db->prepare($forwarded_query);
$stmt->execute();
$forwarded_complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count total forwarded complaints
$count_query = "SELECT COUNT(*) as total FROM complaints WHERE assigned_to IS NOT NULL AND permanently_deleted = 0";
$count_stmt = $db->prepare($count_query);
$count_stmt->execute();
$total_forwarded = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];

// FIXED: Get feedback statistics directly from database
$feedback_stats_query = "SELECT 
                        COUNT(*) as total_feedbacks,
                        AVG(rating) as avg_rating,
                        COUNT(DISTINCT complaint_id) as complaints_with_feedback
                      FROM feedbacks";

$feedback_stmt = $db->prepare($feedback_stats_query);
$feedback_stmt->execute();
$feedback_stats = $feedback_stmt->fetch(PDO::FETCH_ASSOC);

// If no feedbacks, set default values
if ($feedback_stats['total_feedbacks'] == 0) {
    $feedback_stats['avg_rating'] = 0;
    $feedback_stats['total_feedbacks'] = 0;
}

// Get classification statistics for AI Priority
$classification_stats_query = "SELECT 
                               COUNT(*) as total_complaints,
                               COUNT(CASE WHEN computed_priority IS NOT NULL THEN 1 END) as ai_classified,
                               COUNT(CASE WHEN priority_override IS NOT NULL THEN 1 END) as manually_overridden,
                               AVG(CASE WHEN priority_confidence IS NOT NULL THEN priority_confidence END) as avg_confidence,
                               COUNT(CASE WHEN computed_priority = 'high' THEN 1 END) as ai_high,
                               COUNT(CASE WHEN computed_priority = 'medium' THEN 1 END) as ai_medium,
                               COUNT(CASE WHEN computed_priority = 'low' THEN 1 END) as ai_low
                             FROM complaints
                             WHERE permanently_deleted = 0";

$class_stmt = $db->prepare($classification_stats_query);
$class_stmt->execute();
$class_stats = $class_stmt->fetch(PDO::FETCH_ASSOC);

// Calculate AI classification rate
$ai_classification_rate = $class_stats['total_complaints'] > 0 
    ? round(($class_stats['ai_classified'] / $class_stats['total_complaints']) * 100, 1)
    : 0;

// Get recent learning feedback
$feedback_learning_query = "SELECT 
                           COUNT(*) as feedback_count,
                           COUNT(CASE WHEN added_to_training = 1 THEN 1 END) as added_to_training
                         FROM priority_learning_feedback
                         WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";

$feedback_learning_stmt = $db->prepare($feedback_learning_query);
$feedback_learning_stmt->execute();
$learning_stats = $feedback_learning_stmt->fetch(PDO::FETCH_ASSOC);

// Get category-wise complaint distribution
$category_distribution_query = "SELECT 
                                cat.name as category_name,
                                COUNT(c.id) as complaint_count,
                                COUNT(CASE WHEN c.status = 'resolved' THEN 1 END) as resolved_count,
                                COUNT(CASE WHEN c.status = 'unresolved' THEN 1 END) as unresolved_count,
                                COUNT(CASE WHEN c.status = 'work_in_progress' THEN 1 END) as in_progress_count
                              FROM categories cat
                              LEFT JOIN complaints c ON cat.id = c.category_id AND c.permanently_deleted = 0
                              WHERE cat.is_active = 1
                              GROUP BY cat.id, cat.name
                              ORDER BY complaint_count DESC
                              LIMIT 5";

$cat_dist_stmt = $db->prepare($category_distribution_query);
$cat_dist_stmt->execute();
$category_distribution = $cat_dist_stmt->fetchAll(PDO::FETCH_ASSOC);

// FIXED: Get Resolution Time Analytics - Using same calculation as reports.php
$resolution_analytics_query = "SELECT 
    AVG(CASE 
        WHEN status = 'resolved' AND registered_at IS NOT NULL AND resolved_at IS NOT NULL
        THEN TIMESTAMPDIFF(HOUR, registered_at, resolved_at) 
    END) as avg_resolution_time,
    MIN(CASE 
        WHEN status = 'resolved' AND registered_at IS NOT NULL AND resolved_at IS NOT NULL
        THEN TIMESTAMPDIFF(HOUR, registered_at, resolved_at) 
    END) as min_resolution_time,
    MAX(CASE 
        WHEN status = 'resolved' AND registered_at IS NOT NULL AND resolved_at IS NOT NULL
        THEN TIMESTAMPDIFF(HOUR, registered_at, resolved_at) 
    END) as max_resolution_time,
    COUNT(CASE 
        WHEN status = 'resolved' AND registered_at IS NOT NULL AND resolved_at IS NOT NULL
        AND TIMESTAMPDIFF(HOUR, registered_at, resolved_at) <= 48 
        THEN 1 
    END) as on_time_resolutions,
    COUNT(CASE 
        WHEN status = 'resolved' AND registered_at IS NOT NULL AND resolved_at IS NOT NULL
        AND TIMESTAMPDIFF(HOUR, registered_at, resolved_at) > 48 
        THEN 1 
    END) as delayed_resolutions,
    COUNT(CASE WHEN status = 'resolved' THEN 1 END) as total_resolved
FROM complaints
WHERE permanently_deleted = 0";

$res_analytics_stmt = $db->prepare($resolution_analytics_query);
$res_analytics_stmt->execute();
$resolution_analytics = $res_analytics_stmt->fetch(PDO::FETCH_ASSOC);

// Calculate on-time percentage
$on_time_percentage = 0;
if ($resolution_analytics['total_resolved'] > 0) {
    $on_time_percentage = round(($resolution_analytics['on_time_resolutions'] / $resolution_analytics['total_resolved']) * 100, 1);
}

// Get monthly trend data
$monthly_trend_query = "SELECT 
                       DATE_FORMAT(created_at, '%Y-%m') as month,
                       COUNT(*) as total,
                       COUNT(CASE WHEN status = 'resolved' THEN 1 END) as resolved
                     FROM complaints
                     WHERE permanently_deleted = 0
                     AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                     GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                     ORDER BY month DESC
                     LIMIT 6";

$trend_stmt = $db->prepare($monthly_trend_query);
$trend_stmt->execute();
$monthly_trends = $trend_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Admin Dashboard</h1>
                <div class="action-buttons">
                    <button class="btn btn-secondary" onclick="window.print()">
                        Export Report
                    </button>
                </div>
            </div>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card primary">
                    <div class="stat-label">Total Complaints</div>
                    <div class="stat-value"><?php echo $stats['total'] ?? 0; ?></div>
                    <div class="stat-change"><?php echo $stats['today'] ?? 0; ?> new today</div>
                </div>
                
                <div class="stat-card warning">
                    <div class="stat-label">Unresolved</div>
                    <div class="stat-value"><?php echo $stats['unresolved'] ?? 0; ?></div>
                    <div class="stat-change">Requires attention</div>
                </div>
                
                <div class="stat-card info">
                    <div class="stat-label">Work in Progress</div>
                    <div class="stat-value"><?php echo $stats['work_in_progress'] ?? 0; ?></div>
                    <div class="stat-change">Being processed</div>
                </div>
                
                <div class="stat-card success">
                    <div class="stat-label">Resolved</div>
                    <div class="stat-value"><?php echo $stats['resolved'] ?? 0; ?></div>
                    <div class="stat-change"><?php echo $stats['resolution_rate'] ?? 0; ?>% resolution rate</div>
                </div>
            </div>
            
            <!-- AI Classification Widget -->
            <div class="ai-classification-widget">
                <div class="widget-header">
                    <h3>Priority Classification Analytics</h3>
                    <span class="widget-subtitle">Automated Priority Assignment Performance</span>
                </div>
                
                <div class="classification-stats-grid">
                    <!-- AI Classification Rate -->
                    <div class="stat-card ai-primary">
                        <div class="stat-content">
                            <div class="stat-label">Classification Rate</div>
                            <div class="stat-value"><?php echo $ai_classification_rate; ?>%</div>
                            <div class="stat-detail">
                                <?php echo $class_stats['ai_classified']; ?> of <?php echo $class_stats['total_complaints']; ?> complaints
                            </div>
                        </div>
                    </div>
                    
                    <!-- Average Confidence -->
                    <div class="stat-card ai-confidence">
                        <div class="stat-content">
                            <div class="stat-label">Average Confidence</div>
                            <div class="stat-value"><?php echo round(($class_stats['avg_confidence'] ?? 0) * 100, 1); ?>%</div>
                            <div class="stat-detail">prediction confidence</div>
                        </div>
                    </div>
                    
                    <!-- Manual Overrides -->
                    <div class="stat-card ai-override">
                        <div class="stat-content">
                            <div class="stat-label">Manual Overrides</div>
                            <div class="stat-value"><?php echo $class_stats['manually_overridden']; ?></div>
                            <div class="stat-detail">Admin corrections</div>
                        </div>
                    </div>
                    
                    <!-- Priority Distribution -->
                    <div class="stat-card ai-distribution">
                        <div class="stat-content">
                            <div class="stat-label">Priority Distribution</div>
                            <div class="priority-bars">
                                <div class="priority-bar">
                                    <span class="priority-label high">High</span>
                                    <div class="bar-container">
                                        <div class="bar high" style="width: <?php echo ($class_stats['ai_classified'] > 0) ? round(($class_stats['ai_high'] / $class_stats['ai_classified']) * 100) : 0; ?>%"></div>
                                    </div>
                                    <span class="priority-count"><?php echo $class_stats['ai_high']; ?></span>
                                </div>
                                <div class="priority-bar">
                                    <span class="priority-label medium">Med</span>
                                    <div class="bar-container">
                                        <div class="bar medium" style="width: <?php echo ($class_stats['ai_classified'] > 0) ? round(($class_stats['ai_medium'] / $class_stats['ai_classified']) * 100) : 0; ?>%"></div>
                                    </div>
                                    <span class="priority-count"><?php echo $class_stats['ai_medium']; ?></span>
                                </div>
                                <div class="priority-bar">
                                    <span class="priority-label low">Low</span>
                                    <div class="bar-container">
                                        <div class="bar low" style="width: <?php echo ($class_stats['ai_classified'] > 0) ? round(($class_stats['ai_low'] / $class_stats['ai_classified']) * 100) : 0; ?>%"></div>
                                    </div>
                                    <span class="priority-count"><?php echo $class_stats['ai_low']; ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="learning-feedback-section">
                    <h4>Model Learning Progress</h4>
                    <div class="learning-stats">
                        <div class="learning-item">
                            <span class="learning-label">Corrections (30 days):</span>
                            <span class="learning-value"><?php echo $learning_stats['feedback_count'] ?? 0; ?></span>
                        </div>
                        <div class="learning-item">
                            <span class="learning-label">Added to Training:</span>
                            <span class="learning-value"><?php echo $learning_stats['added_to_training'] ?? 0; ?></span>
                        </div>
                        <div class="learning-item">
                            <button onclick="retrainModel()" class="btn-retrain">
                                Retrain Model
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Complaints Table -->
            <div class="content-card">
                <div class="card-header">
                    <h2>Recent Complaints</h2>
                    <a href="complaints.php" class="btn btn-primary">View All</a>
                </div>
                
                <?php if (empty($recent_complaints)): ?>
                    <p class="no-data">No complaints found.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th style="width: 8%">#</th>
                                    <th style="width: 15%">User</th>
                                    <th style="width: 25%">Title</th>
                                    <th style="width: 15%">Category</th>
                                    <th style="width: 15%">Status</th>
                                    <th style="width: 12%">Date</th>
                                    <th style="width: 10%">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $counter = 1; ?>
                                <?php foreach ($recent_complaints as $comp): ?>
                                    <tr>
                                        <td class="text-center"><?php echo str_pad($comp['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                        <td class="text-center"><?php echo htmlspecialchars($comp['user_name']); ?></td>
                                        <td class="text-center"><?php echo htmlspecialchars($comp['title']); ?></td>
                                        <td class="text-center"><?php echo htmlspecialchars($comp['category_name']); ?></td>
                                        <td class="text-center">
                                            <span class="status-badge status-<?php echo $comp['status']; ?>">
                                                <?php echo $comp['status_display']; ?>
                                            </span>
                                        </td>
                                        <td class="text-center"><?php echo date('M d, Y', strtotime($comp['created_at'])); ?></td>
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
            
            <!-- Forwarded Complaints Section -->
            <div class="content-card forwarded-section">
                <div class="card-header">
                    <h2>
                        Forwarded Complaints
                        <span class="forward-count"><?php echo $total_forwarded; ?> Total</span>
                    </h2>
                    <a href="forwarded-complaints.php" class="btn btn-primary">View All Forwarded</a>
                </div>
                
                <?php if (empty($forwarded_complaints)): ?>
                    <p class="no-data">No complaints have been forwarded to sub-admins yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table forwarded-table">
                            <thead>
                                <tr>
                                    <th style="width: 8%">#</th>
                                    <th style="width: 15%">User</th>
                                    <th style="width: 22%">Title</th>
                                    <th style="width: 18%">Assigned To</th>
                                    <th style="width: 12%">Status</th>
                                    <th style="width: 13%">Forwarded On</th>
                                    <th style="width: 12%">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($forwarded_complaints as $comp): ?>
                                    <tr>
                                        <td class="text-center"><?php echo str_pad($comp['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                        <td class="text-center"><?php echo htmlspecialchars($comp['user_name']); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($comp['title']); ?>
                                            <?php if ($comp['forward_note']): ?>
                                                <div class="forward-note-badge" title="<?php echo htmlspecialchars($comp['forward_note']); ?>">
                                                    Note: <?php echo htmlspecialchars(substr($comp['forward_note'], 0, 30)); ?>...
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="assigned-info">
                                                <strong><?php echo htmlspecialchars($comp['assigned_to_name']); ?></strong>
                                                <small>
                                                    <?php if ($comp['subadmin_department'] == 'All Departments'): ?>
                                                        Universal Access
                                                    <?php else: ?>
                                                        <?php echo htmlspecialchars($comp['subadmin_department']); ?>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="status-badge status-<?php echo $comp['status']; ?>">
                                                <?php echo $comp['status_display']; ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <?php echo date('M d, Y', strtotime($comp['forwarded_at'])); ?>
                                            <small style="display: block; color: #6b7280;">
                                                <?php echo date('h:i A', strtotime($comp['forwarded_at'])); ?>
                                            </small>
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
            
            <div class="grid-2">
                <!-- User Statistics -->
                <div class="content-card">
                    <h3>User Statistics</h3>
                    <div class="stat-list">
                        <div class="stat-item">
                            <span>Total Users</span>
                            <strong><?php echo count($all_users); ?></strong>
                        </div>
                        <div class="stat-item">
                            <span>Active Users</span>
                            <strong><?php echo count(array_filter($all_users, function($u) { return $u['is_active'] == 1; })); ?></strong>
                        </div>
                        
                        <!-- Fixed Feedback Statistics -->
                        <div class="stat-item">
                            <span>Avg. Rating</span>
                            <strong>
                                <?php if ($feedback_stats['total_feedbacks'] > 0): ?>
                                    <?php echo number_format($feedback_stats['avg_rating'], 1); ?> / 5.0
                                <?php else: ?>
                                    No ratings yet
                                <?php endif; ?>
                            </strong>
                        </div>
                        
                        <div class="stat-item">
                            <span>Total Feedbacks</span>
                            <strong><?php echo $feedback_stats['total_feedbacks']; ?></strong>
                        </div>
                        
                        <div class="stat-item highlighted">
                            <span>Forwarded Complaints</span>
                            <strong><?php echo $total_forwarded; ?></strong>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="content-card">
                    <h3>Quick Actions</h3>
                    <div class="quick-actions">
                        <a href="users.php" class="action-item">
                            <span class="action-label">Manage Users</span>
                        </a>
                        <a href="complaints.php?status=unresolved" class="action-item">
                            <span class="action-label">Unresolved Complaints</span>
                        </a>
                        <a href="forwarded-complaints.php" class="action-item highlighted">
                            <span class="action-label">Forwarded Complaints</span>
                        </a>
                        <a href="categories.php" class="action-item">
                            <span class="action-label">Categories</span>
                        </a>
                        <a href="reports.php" class="action-item">
                            <span class="action-label">Generate Reports</span>
                        </a>
                        <a href="manage-subadmins.php" class="action-item">
                            <span class="action-label">Manage Sub-Admins</span>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Second Grid Row - Categories and Resolution Analytics -->
            <div class="grid-2" style="margin-top: 2rem;">
                <!-- Top Categories by Complaints -->
                <div class="content-card">
                    <h3>Top Categories by Complaints</h3>
                    <?php if (!empty($category_distribution)): ?>
                        <div class="category-distribution">
                            <?php foreach ($category_distribution as $cat): ?>
                            <div class="category-item">
                                <div class="category-header">
                                    <span class="category-name"><?php echo htmlspecialchars($cat['category_name']); ?></span>
                                    <span class="category-total"><?php echo $cat['complaint_count']; ?> total</span>
                                </div>
                                <div class="category-bar">
                                    <div class="category-bar-fill" style="width: <?php echo ($stats['total'] > 0) ? ($cat['complaint_count'] / $stats['total']) * 100 : 0; ?>%"></div>
                                </div>
                                <div class="category-stats">
                                    <span class="cat-stat resolved">
                                        <strong><?php echo $cat['resolved_count']; ?></strong> Resolved
                                    </span>
                                    <span class="cat-stat in-progress">
                                        <strong><?php echo $cat['in_progress_count']; ?></strong> In Progress
                                    </span>
                                    <span class="cat-stat unresolved">
                                        <strong><?php echo $cat['unresolved_count']; ?></strong> Pending
                                    </span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="no-data">No category data available</p>
                    <?php endif; ?>
                </div>
                
                <!-- Resolution Time Analytics -->
                <div class="content-card">
                    <h3>Resolution Time Analytics</h3>
                    <div class="resolution-analytics">
                        <div class="resolution-metric">
                            <div class="metric-header">
                                <span class="metric-label">Average Resolution Time</span>
                                <span class="metric-value primary">
                                    <?php echo round($resolution_analytics['avg_resolution_time'] ?? 0, 1); ?> hours
                                </span>
                            </div>
                        </div>
                        
                        <div class="resolution-metric">
                            <div class="metric-header">
                                <span class="metric-label">On-Time Resolution Rate</span>
                                <span class="metric-value <?php echo $on_time_percentage >= 70 ? 'success' : 'warning'; ?>">
                                    <?php echo $on_time_percentage; ?>%
                                </span>
                            </div>
                            <div class="metric-bar">
                                <div class="metric-bar-fill <?php echo $on_time_percentage >= 70 ? 'success' : 'warning'; ?>" 
                                     style="width: <?php echo $on_time_percentage; ?>%"></div>
                            </div>
                        </div>
                        
                        <div class="resolution-grid">
                            <div class="res-stat">
                                <span class="res-label">Fastest</span>
                                <strong><?php echo round($resolution_analytics['min_resolution_time'] ?? 0, 1); ?>h</strong>
                            </div>
                            <div class="res-stat">
                                <span class="res-label">Slowest</span>
                                <strong><?php echo round($resolution_analytics['max_resolution_time'] ?? 0, 1); ?>h</strong>
                            </div>
                            <div class="res-stat">
                                <span class="res-label">On Time</span>
                                <strong><?php echo $resolution_analytics['on_time_resolutions'] ?? 0; ?></strong>
                            </div>
                            <div class="res-stat">
                                <span class="res-label">Delayed</span>
                                <strong><?php echo $resolution_analytics['delayed_resolutions'] ?? 0; ?></strong>
                            </div>
                        </div>
                        
                        <!-- Monthly Trend -->
                        <div class="monthly-trend">
                            <h4>6-Month Trend</h4>
                            <div class="trend-list">
                                <?php foreach ($monthly_trends as $trend): ?>
                                <div class="trend-item">
                                    <span class="trend-month"><?php echo date('M Y', strtotime($trend['month'] . '-01')); ?></span>
                                    <div class="trend-bar-container">
                                        <div class="trend-bar total" style="width: <?php echo ($stats['total'] > 0) ? ($trend['total'] / $stats['total']) * 100 : 0; ?>%">
                                            <span class="trend-count"><?php echo $trend['total']; ?></span>
                                        </div>
                                    </div>
                                    <span class="trend-resolved"><?php echo $trend['resolved']; ?> resolved</span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <style>
        /* Existing styles preserved... */
        
        /* Category Distribution Card Styles */
        .category-distribution {
            padding: 0.5rem 0;
        }
        
        .category-item {
            padding: 1rem;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            margin-bottom: 1rem;
            background: #fafbfc;
        }
        
        .category-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        
        .category-name {
            font-size: 0.95rem;
            color: #1f2937;
            font-weight: 600;
        }
        
        .category-total {
            font-size: 0.85rem;
            color: #6b7280;
            font-weight: 500;
        }
        
        .category-bar {
            height: 10px;
            background: #e5e7eb;
            border-radius: 5px;
            overflow: hidden;
            margin-bottom: 0.75rem;
        }
        
        .category-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea, #764ba2);
            transition: width 0.5s ease;
        }
        
        .category-stats {
            display: flex;
            justify-content: space-between;
            font-size: 0.8rem;
        }
        
        .cat-stat {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .cat-stat strong {
            font-size: 1rem;
        }
        
        .cat-stat.resolved {
            color: #10b981;
        }
        
        .cat-stat.in-progress {
            color: #3b82f6;
        }
        
        .cat-stat.unresolved {
            color: #f59e0b;
        }
        
        /* Resolution Analytics Styles */
        .resolution-analytics {
            padding: 0.5rem 0;
        }
        
        .resolution-metric {
            padding: 1rem;
            background: #fafbfc;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        
        .metric-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .metric-label {
            font-size: 0.9rem;
            color: #6b7280;
            font-weight: 500;
        }
        
        .metric-value {
            font-size: 1.25rem;
            font-weight: 700;
        }
        
        .metric-value.primary {
            color: #667eea;
        }
        
        .metric-value.success {
            color: #10b981;
        }
        
        .metric-value.warning {
            color: #f59e0b;
        }
        
        .metric-bar {
            height: 8px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .metric-bar-fill {
            height: 100%;
            transition: width 0.5s ease;
        }
        
        .metric-bar-fill.success {
            background: linear-gradient(90deg, #34d399, #10b981);
        }
        
        .metric-bar-fill.warning {
            background: linear-gradient(90deg, #fbbf24, #f59e0b);
        }
        
        .resolution-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            padding: 1rem;
            background: white;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        
        .res-stat {
            text-align: center;
            padding: 0.5rem;
        }
        
        .res-label {
            display: block;
            font-size: 0.75rem;
            color: #6b7280;
            margin-bottom: 0.25rem;
            text-transform: uppercase;
        }
        
        .res-stat strong {
            font-size: 1.25rem;
            color: #1f2937;
        }
        
        .monthly-trend {
            padding: 1rem;
            background: white;
            border-radius: 8px;
        }
        
        .monthly-trend h4 {
            font-size: 0.9rem;
            color: #4b5563;
            margin-bottom: 1rem;
        }
        
        .trend-item {
            display: grid;
            grid-template-columns: 80px 1fr 80px;
            align-items: center;
            gap: 1rem;
            margin-bottom: 0.75rem;
        }
        
        .trend-month {
            font-size: 0.8rem;
            color: #4b5563;
            font-weight: 500;
        }
        
        .trend-bar-container {
            height: 20px;
            background: #f3f4f6;
            border-radius: 4px;
            position: relative;
        }
        
        .trend-bar {
            height: 100%;
            background: linear-gradient(90deg, #667eea, #764ba2);
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            padding-right: 0.5rem;
            min-width: 30px;
        }
        
        .trend-count {
            font-size: 0.7rem;
            color: white;
            font-weight: 600;
        }
        
        .trend-resolved {
            font-size: 0.75rem;
            color: #10b981;
            text-align: right;
        }
        
        /* Forwarded complaints section styling */
        .forwarded-section {
            background: linear-gradient(135deg, #f0f9ff 0%, #ffffff 100%);
            border: 2px solid #0ea5e9;
        }
        
        .forwarded-section .card-header h2 {
            color: #0369a1;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .forward-count {
            background: #0ea5e9;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            margin-left: auto;
            margin-right: 1rem;
        }
        
        .assigned-info {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .assigned-info small {
            color: #6b7280;
            font-size: 0.75rem;
        }
        
        .forward-note-badge {
            font-size: 0.75rem;
            color: #92400e;
            background: #fef3c7;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            margin-top: 0.25rem;
            display: inline-block;
        }
        
        /* Highlighted items */
        .stat-item.highlighted {
            background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
            color: white;
            padding: 0.75rem;
            border-radius: 8px;
            margin-top: 0.5rem;
        }
        
        .stat-item.highlighted strong {
            color: white;
        }
        
        .action-item.highlighted {
            background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
            border: 2px solid #0369a1;
        }
        
        /* Table adjustments for forwarded complaints */
        .forwarded-table {
            font-size: 0.9rem;
        }
        
        .forwarded-table td {
            padding: 0.75rem 0.5rem;
        }
        
        /* Center align all table cells */
        .data-table th,
        .data-table td {
            text-align: center;
            vertical-align: middle;
        }
        
        /* Center utility class */
        .text-center {
            text-align: center !important;
        }
        
        /* Status Badge Improvements */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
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
        
        /* AI Classification Widget Styles (preserved) */
        .ai-classification-widget {
            background: linear-gradient(135deg, #ffffff, #f3f4f6);
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 1.5rem;
            margin: 2rem 0;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
        
        .widget-header {
            margin-bottom: 1.5rem;
        }
        
        .widget-header h3 {
            font-size: 1.25rem;
            color: #1f2937;
            margin: 0;
        }
        
        .widget-subtitle {
            font-size: 0.875rem;
            color: #6b7280;
            display: block;
            margin-top: 0.25rem;
        }
        
        .classification-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 1.25rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        .stat-content {
            flex: 1;
        }
        
        .stat-label {
            font-size: 0.75rem;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.25rem;
        }
        
        .stat-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: #1f2937;
            line-height: 1;
            margin-bottom: 0.25rem;
        }
        
        .stat-detail {
            font-size: 0.8rem;
            color: #9ca3af;
        }
        
        .ai-primary {
            border-left: 4px solid #667eea;
        }
        
        .ai-confidence {
            border-left: 4px solid #10b981;
        }
        
        .ai-override {
            border-left: 4px solid #f59e0b;
        }
        
        .ai-distribution {
            border-left: 4px solid #ec4899;
        }
        
        .priority-bars {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        
        .priority-bar {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .priority-label {
            font-size: 0.7rem;
            font-weight: 600;
            width: 30px;
            text-transform: uppercase;
        }
        
        .priority-label.high {
            color: #dc2626;
        }
        
        .priority-label.medium {
            color: #f59e0b;
        }
        
        .priority-label.low {
            color: #3b82f6;
        }
        
        .bar-container {
            flex: 1;
            height: 16px;
            background: #f3f4f6;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .bar {
            height: 100%;
            transition: width 0.5s ease;
        }
        
        .bar.high {
            background: linear-gradient(90deg, #fca5a5, #dc2626);
        }
        
        .bar.medium {
            background: linear-gradient(90deg, #fcd34d, #f59e0b);
        }
        
        .bar.low {
            background: linear-gradient(90deg, #93c5fd, #3b82f6);
        }
        
        .priority-count {
            font-size: 0.75rem;
            font-weight: 600;
            color: #4b5563;
            width: 25px;
            text-align: right;
        }
        
        .learning-feedback-section {
            background: #fef3c7;
            border-radius: 8px;
            padding: 1rem;
            border: 1px solid #fcd34d;
        }
        
        .learning-feedback-section h4 {
            font-size: 0.9rem;
            color: #78350f;
            margin: 0 0 0.75rem 0;
        }
        
        .learning-stats {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
        }
        
        .learning-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .learning-label {
            font-size: 0.8rem;
            color: #92400e;
        }
        
        .learning-value {
            font-size: 1rem;
            font-weight: 700;
            color: #78350f;
        }
        
        .btn-retrain {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .btn-retrain:hover {
            transform: translateY(-2px);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .forwarded-section .card-header h2 {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .forward-count {
                margin-left: 0;
                margin-top: 0.5rem;
            }
            
            .forwarded-table {
                font-size: 0.8rem;
            }
            
            .resolution-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .trend-item {
                grid-template-columns: 1fr;
                gap: 0.5rem;
            }
            
            .trend-month {
                text-align: left;
            }
            
            .trend-resolved {
                text-align: left;
            }
        }
    </style>

    <script>
        function retrainModel() {
            if (confirm('This will retrain the AI model with the latest training data. This may take a few minutes. Continue?')) {
                fetch('retrain-model.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Model retrained successfully!\nNew accuracy: ' + data.accuracy + '%');
                        location.reload();
                    } else {
                        alert('Error retraining model: ' + data.error);
                    }
                })
                .catch(error => {
                    alert('Error: ' + error);
                });
            }
        }
    </script>
    <script src="../assets/js/script.js"></script>
</body>
</html>