<?php
// admin/complaints.php - Fixed with proper type casting

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/Complaint.php';
require_once '../classes/Category.php';
require_once '../classes/PureRuleEngine.php';
require_once '../init/initialize-rule-engine.php';
require_once '../classes/PriorityClassifier/PriorityIntegration.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$complaint = new Complaint($db);
$category = new Category($db);

// Check if user is admin
$auth->requireAdmin();

// Get filter status if any
$filter_status = $_GET['status'] ?? null;

// Handle records per page (with session storage for persistence)
// Check if session is already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['records_per_page'])) {
    $_SESSION['records_per_page'] = (int)$_GET['records_per_page'];
}
$records_per_page = isset($_SESSION['records_per_page']) ? (int)$_SESSION['records_per_page'] : 10;

// Get page numbers for each section (only used when no filter is applied)
$page_unresolved = isset($_GET['page_unresolved']) ? max(1, (int)$_GET['page_unresolved']) : 1;
$page_wip = isset($_GET['page_wip']) ? max(1, (int)$_GET['page_wip']) : 1;
$page_resolved = isset($_GET['page_resolved']) ? max(1, (int)$_GET['page_resolved']) : 1;
$page_rejected = isset($_GET['page_rejected']) ? max(1, (int)$_GET['page_rejected']) : 1;

// For filtered view, use single page parameter - ensure it's integer
$current_page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

// Get categories for priority mapping
$categories_raw = $category->getAll();
$category_priority_map = [];
foreach ($categories_raw as $cat) {
    $category_priority_map[$cat['id']] = $cat['priority'];
}

// Function to fetch complaints by status with pagination
function fetchComplaintsByStatus($db, $status, $page, $records_per_page, $category_priority_map) {
    $page = (int)$page;
    $records_per_page = (int)$records_per_page;
    $offset = ($page - 1) * $records_per_page;
    
    // Get total count
    $count_query = "SELECT COUNT(*) as total FROM complaints WHERE permanently_deleted = 0 AND status = :status";
    $count_stmt = $db->prepare($count_query);
    $count_stmt->bindParam(':status', $status);
    $count_stmt->execute();
    $total_records = (int)$count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = max(1, (int)ceil($total_records / $records_per_page));
    
    // Fetch complaints with pagination
    $query = "SELECT c.*, u.name as user_name, u.department, 
              cat.name as category_name, cat.priority as category_priority,
              c.assigned_to,
              subadmin.name as assigned_to_name,
              cf.forwarded_at,
              c.is_rejected,
              c.rejection_reason,
              c.computed_priority,
              c.priority_confidence,
              c.priority_override,
              c.override_reason,
              CASE 
                WHEN c.status = 'unresolved' THEN 'Unresolved'
                WHEN c.status = 'work_in_progress' THEN 'Work in Progress'
                WHEN c.status = 'resolved' THEN 'Resolved'
                WHEN c.status = 'rejected' THEN 'Rejected'
              END as status_display
              FROM complaints c
              LEFT JOIN users u ON c.user_id = u.id
              LEFT JOIN categories cat ON c.category_id = cat.id
              LEFT JOIN users subadmin ON c.assigned_to = subadmin.id
              LEFT JOIN complaint_forwards cf ON c.id = cf.complaint_id AND cf.is_active = 1
              WHERE c.permanently_deleted = 0 AND c.status = :status";
    
    // Special sorting for unresolved complaints
    if ($status === 'unresolved') {
        $query .= " ORDER BY 
                    CASE 
                        WHEN DATEDIFF(NOW(), c.created_at) > 7 THEN 0
                        ELSE 1
                    END,
                    CASE 
                        WHEN c.priority_override IS NOT NULL THEN c.priority_override
                        WHEN c.computed_priority IS NOT NULL THEN c.computed_priority
                        ELSE cat.priority
                    END = 'high' DESC,
                    CASE 
                        WHEN c.priority_override IS NOT NULL THEN c.priority_override
                        WHEN c.computed_priority IS NOT NULL THEN c.computed_priority
                        ELSE cat.priority
                    END = 'medium' DESC,
                    c.created_at DESC";
    } else {
        $query .= " ORDER BY 
                    CASE cat.priority 
                        WHEN 'high' THEN 1
                        WHEN 'medium' THEN 2
                        WHEN 'low' THEN 3
                    END,
                    c.created_at DESC";
    }
    
    $query .= " LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':limit', $records_per_page, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Process complaints
    foreach ($complaints as &$comp) {
        $comp['category_priority'] = $category_priority_map[$comp['category_id']] ?? 'medium';
        
        if ($comp['status'] === 'unresolved') {
            $created_timestamp = strtotime($comp['created_at']);
            $current_timestamp = time();
            $days_old = ($current_timestamp - $created_timestamp) / (60 * 60 * 24);
            $comp['days_old'] = $days_old;
            
            // Determine effective priority
            $effective_priority = $comp['priority_override'] ?? 
                                 $comp['computed_priority'] ?? 
                                 $comp['category_priority'];
            
            // Mark as escalated if 7+ days old AND not already high priority
            // This is for the red border/escalation badge
            $comp['is_escalated'] = ($days_old > 7 && $effective_priority !== 'high');
            
            // Mark if it's 7+ days old (for the badge display)
            $comp['is_old'] = ($days_old > 7);
        } else {
            $comp['days_old'] = 0;
            $comp['is_escalated'] = false;
            $comp['is_old'] = false;
        }
    }
    
    return [
        'complaints' => $complaints,
        'total_records' => $total_records,
        'total_pages' => $total_pages,
        'current_page' => $page
    ];
}

// Fetch data based on filter
if ($filter_status) {
    // Single status view - simple pagination
    $result = fetchComplaintsByStatus($db, $filter_status, $current_page, $records_per_page, $category_priority_map);
    $complaints = $result['complaints'];
    $total_records = (int)$result['total_records'];
    $total_pages = (int)$result['total_pages'];
} else {
    // All statuses view - fetch each status separately with pagination
    $unresolved_data = fetchComplaintsByStatus($db, 'unresolved', $page_unresolved, $records_per_page, $category_priority_map);
    $wip_data = fetchComplaintsByStatus($db, 'work_in_progress', $page_wip, $records_per_page, $category_priority_map);
    $resolved_data = fetchComplaintsByStatus($db, 'resolved', $page_resolved, $records_per_page, $category_priority_map);
    $rejected_data = fetchComplaintsByStatus($db, 'rejected', $page_rejected, $records_per_page, $category_priority_map);
    
    // Combine all complaints for display
    $complaints = array_merge(
        $unresolved_data['complaints'],
        $wip_data['complaints'],
        $resolved_data['complaints'],
        $rejected_data['complaints']
    );
    
    // Calculate total records - ensure integers
    $total_records = (int)$unresolved_data['total_records'] + 
                    (int)$wip_data['total_records'] + 
                    (int)$resolved_data['total_records'] + 
                    (int)$rejected_data['total_records'];
}

// Page title based on filter
$page_title = 'All Complaints';
if ($filter_status == 'unresolved') {
    $page_title = 'Unresolved Complaints';
} elseif ($filter_status == 'work_in_progress') {
    $page_title = 'In Progress Complaints';
} elseif ($filter_status == 'resolved') {
    $page_title = 'Resolved Complaints';
} elseif ($filter_status == 'rejected') {
    $page_title = 'Rejected Complaints';
}

// Function to build pagination URL
function buildPaginationUrl($params = []) {
    $current_params = $_GET;
    foreach ($params as $key => $value) {
        if ($value === null || $value === 1) {
            unset($current_params[$key]);
        } else {
            $current_params[$key] = $value;
        }
    }
    return 'complaints.php' . (!empty($current_params) ? '?' . http_build_query($current_params) : '');
}

// Calculate pagination display values - ensure integers
$current_page_int = (int)$current_page;
$records_per_page_int = (int)$records_per_page;
$total_records_int = (int)$total_records;

$showing_from = min((($current_page_int - 1) * $records_per_page_int) + 1, $total_records_int);
$showing_to = min($current_page_int * $records_per_page_int, $total_records_int);

// Handle empty results
if ($total_records_int == 0) {
    $showing_from = 0;
    $showing_to = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Admin CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
    
    <!-- Restore scroll position immediately before page renders -->
    <script>
        (function() {
            // Restore scroll position immediately
            const scrollPos = sessionStorage.getItem('complaintsScrollPosition');
            if (scrollPos) {
                window.scrollTo(0, parseInt(scrollPos));
                sessionStorage.removeItem('complaintsScrollPosition');
            }
        })();
    </script>
    
    <style>
        /* Prevent layout shift during load */
        body {
            opacity: 0;
            transition: opacity 0.1s;
        }
        
        body.loaded {
            opacity: 1;
        }
        
        /* Statistics Container */
        .stats-container {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            background: #e5e7eb;
            border-radius: 12px;
            padding: 1px;
            overflow: hidden;
        }
        
        .stat-item {
            flex: 1;
            background: white;
            padding: 1.5rem;
            position: relative;
            overflow: hidden;
            text-align: center;
        }
        
        .stat-item:first-child {
            border-radius: 11px 0 0 11px;
        }
        
        .stat-item:last-child {
            border-radius: 0 11px 11px 0;
        }
        
        .stat-header {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .stat-icon {
            font-size: 1.5rem;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: #1f2937;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 600;
        }
        
        .stat-info {
            font-size: 0.8rem;
            color: #9ca3af;
        }
        
        /* Priority specific styling */
        .stat-item.high-priority {
            background: linear-gradient(to bottom, rgba(220, 38, 38, 0.1) 0%, white 50%);
        }
        
        .stat-item.medium-priority {
            background: linear-gradient(to bottom, rgba(245, 158, 11, 0.1) 0%, white 50%);
        }
        
        .stat-item.low-priority {
            background: linear-gradient(to bottom, rgba(59, 130, 246, 0.1) 0%, white 50%);
        }
        
        /* Table Enhancements */
        .data-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .data-table tbody tr {
            transition: all 0.2s ease;
            position: relative;
            background-color: white;
        }
        
        /* Priority Edge Styling */
        .data-table tbody tr.priority-high td:first-child {
            border-left: 4px solid #dc2626;
            padding-left: 1rem;
        }
        
        .data-table tbody tr.priority-medium td:first-child {
            border-left: 4px solid #f59e0b;
            padding-left: 1rem;
        }
        
        .data-table tbody tr.priority-low td:first-child {
            border-left: 4px solid #3b82f6;
            padding-left: 1rem;
        }
        
        /* Rejected complaints styling */
        .data-table tbody tr.rejected td:first-child {
            border-left: 4px solid #ef4444;
            padding-left: 1rem;
        }
        
        /* Escalated complaints */
        .data-table tbody tr.escalated td:first-child {
            border-left: 4px solid #dc2626;
            padding-left: 1rem;
            position: relative;
        }
        
        /* Status Dividers with Pagination - All sections now use same gray style */
        .status-divider-row td {
            background-color: #e5e7eb !important;
            padding: 0 !important;
        }
        
        .status-divider-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.5rem 1rem;
            background-color: #e5e7eb;
        }
        
        .status-divider-title {
            color: #6b7280;
            font-weight: 600;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        /* Section Pagination */
        .section-pagination {
            display: flex;
            gap: 0.25rem;
            align-items: center;
        }
        
        .section-page-link,
        .section-page-current {
            padding: 0.25rem 0.5rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            min-width: 1.75rem;
            text-align: center;
            display: inline-block;
        }
        
        .section-page-link {
            background: white;
            color: #4b5563;
            border: 1px solid #d1d5db;
        }
        
        .section-page-link:hover {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }
        
        .section-page-current {
            background: #3b82f6;
            color: white;
            border: 1px solid #3b82f6;
        }
        
        .section-page-info {
            font-size: 0.7rem;
            color: #6b7280;
            margin: 0 0.5rem;
        }
        
        /* Other existing styles remain the same... */
        
        /* Forwarding Indicator */
        .forwarded-indicator {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
            color: white;
            padding: 0.2rem 0.5rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            margin-left: 0.5rem;
        }
        
        .forwarded-indicator .icon {
            font-size: 0.8rem;
        }
        
        .assigned-to-info {
            display: block;
            font-size: 0.75rem;
            color: #64748b;
            margin-top: 0.25rem;
        }
        
        /* Rejection reason tooltip */
        .rejection-info {
            display: block;
            font-size: 0.7rem;
            color: #ef4444;
            margin-top: 0.25rem;
            font-style: italic;
        }
        
        /* Status Badge */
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
        
        .status-rejected {
            background-color: #fee2e2;
            color: #991b1b;
        }
        
        /* Escalation badge */
        .escalation-badge {
            background-color: #dc2626;
            color: white;
            font-size: 0.65rem;
            padding: 0.15rem 0.4rem;
            border-radius: 10px;
            margin-left: 0.5rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        
        .data-table tbody tr:hover {
            background-color: #f9fafb;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        
        /* Priority badges */
        .priority-indicator {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .computed-priority-badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .computed-priority-high {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        
        .computed-priority-medium {
            background: #fed7aa;
            color: #92400e;
            border: 1px solid #fdba74;
        }
        
        .computed-priority-low {
            background: #dbeafe;
            color: #1e40af;
            border: 1px solid #93c5fd;
        }
        
        .confidence-indicator {
            font-size: 0.65rem;
            color: #6b7280;
            background: #f3f4f6;
            padding: 0.15rem 0.3rem;
            border-radius: 8px;
        }
        
        .ai-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-size: 0.6rem;
            padding: 0.1rem 0.3rem;
            border-radius: 6px;
            margin-left: 0.25rem;
        }
        
        /* Override indicator */
        .override-indicator {
            background: #fbbf24;
            color: #78350f;
            font-size: 0.65rem;
            padding: 0.15rem 0.3rem;
            border-radius: 8px;
            margin-left: 0.25rem;
        }
        
        /* Table Column Widths */
        .col-id { width: 10%; }
        .col-user { width: 15%; }
        .col-title { width: 25%; }
        .col-cat { width: 15%; }
        .col-ai-priority { width: 15%; }
        .col-status { width: 15%; }
        .col-date { width: 10%; }
        .col-action { width: 10%; }
        
        /* Main Pagination for filtered views */
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 2rem;
            padding: 1rem;
            background: #f9fafb;
            border-radius: 0 0 12px 12px;
            border-top: 1px solid #e5e7eb;
        }
        
        .pagination-info {
            color: #6b7280;
            font-size: 0.875rem;
        }
        
        .pagination-info strong {
            color: #1f2937;
            font-weight: 600;
        }
        
        .pagination {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }
        
        .pagination-link,
        .pagination-current,
        .pagination-disabled {
            padding: 0.5rem 0.75rem;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 2.5rem;
        }
        
        .pagination-link {
            background: white;
            color: #4b5563;
            border: 1px solid #e5e7eb;
        }
        
        .pagination-link:hover {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(59, 130, 246, 0.2);
        }
        
        .pagination-current {
            background: #3b82f6;
            color: white;
            border: 1px solid #3b82f6;
            box-shadow: 0 2px 4px rgba(59, 130, 246, 0.2);
        }
        
        /* Records per page selector */
        .records-selector {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-left: auto;
            margin-right: 1rem;
        }
        
        .records-selector label {
            font-size: 0.875rem;
            color: #6b7280;
            font-weight: 500;
        }
        
        .records-selector select {
            padding: 0.5rem 0.75rem;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            background: white;
            color: #1f2937;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s ease;
            min-width: 70px;
        }
        
        .records-selector select:hover {
            border-color: #3b82f6;
        }
        
        .records-selector select:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">
                    <?php echo $page_title; ?>
                    <span style="font-size: 0.875rem; color: #6b7280; font-weight: normal; margin-left: 1rem;">
                        (<?php echo $total_records; ?> total)
                    </span>
                </h1>
                <div class="action-buttons" style="display: flex; align-items: center; gap: 1rem;">
                    <div class="records-selector">
                        <label for="records-select">Show:</label>
                        <select id="records-select" onchange="changeRecordsPerPage(this.value)">
                            <option value="5" <?php echo $records_per_page == 5 ? 'selected' : ''; ?>>5</option>
                            <option value="10" <?php echo $records_per_page == 10 ? 'selected' : ''; ?>>10</option>
                            <option value="20" <?php echo $records_per_page == 20 ? 'selected' : ''; ?>>20</option>
                            <option value="30" <?php echo $records_per_page == 30 ? 'selected' : ''; ?>>30</option>
                            <option value="50" <?php echo $records_per_page == 50 ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo $records_per_page == 100 ? 'selected' : ''; ?>>100</option>
                        </select>
                    </div>
                    <select class="filter-dropdown" onchange="window.location.href='complaints.php' + (this.value ? '?status=' + this.value : '')">
                        <option value="">All Status</option>
                        <option value="unresolved" <?php echo $filter_status == 'unresolved' ? 'selected' : ''; ?>>Unresolved</option>
                        <option value="work_in_progress" <?php echo $filter_status == 'work_in_progress' ? 'selected' : ''; ?>>Work in Progress</option>
                        <option value="resolved" <?php echo $filter_status == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                        <option value="rejected" <?php echo $filter_status == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
            </div>
            
            <!-- Priority Statistics -->
            <div class="stats-container">
                <div class="stat-item high-priority">
                    <div class="stat-header">
                        <span class="stat-icon">🔴</span>
                        <span class="stat-label">High Priority</span>
                    </div>
                    <div class="stat-info">Top Position</div>
                </div>
                
                <div class="stat-item medium-priority">
                    <div class="stat-header">
                        <span class="stat-icon">🟠</span>
                        <span class="stat-label">Medium Priority</span>
                    </div>
                    <div class="stat-info">Middle Position</div>
                </div>
                
                <div class="stat-item low-priority">
                    <div class="stat-header">
                        <span class="stat-icon">🔵</span>
                        <span class="stat-label">Low Priority</span>
                    </div>
                    <div class="stat-info">Bottom Position</div>
                </div>
            </div>
            
            <div class="content-card">
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th class="col-id text-center">Complaint ID</th>
                                <th class="col-user text-center">User</th>
                                <th class="col-title text-center">Title</th>
                                <th class="col-cat text-center">Category</th>
                                <th class="col-ai-priority text-center">Priority</th>
                                <th class="col-status text-center">Status</th>
                                <th class="col-date text-center">Date</th>
                                <th class="col-action text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($complaints)): ?>
                                <tr>
                                    <td colspan="8" class="text-center" style="padding: 3rem;">
                                        <div style="color: #9ca3af;">
                                            <div style="font-size: 3rem; margin-bottom: 1rem;">📭</div>
                                            <div style="font-size: 1.125rem; font-weight: 500; color: #6b7280;">No complaints found</div>
                                            <div style="font-size: 0.875rem; margin-top: 0.5rem;">
                                                <?php if ($filter_status): ?>
                                                    No <?php echo strtolower($page_title); ?> at the moment.
                                                <?php else: ?>
                                                    No complaints have been submitted yet.
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php if ($filter_status): ?>
                                    <!-- Single status view - normal display -->
                                    <?php foreach ($complaints as $comp): ?>
                                        <?php include 'includes/complaint-row.php'; ?>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <!-- All statuses view with section dividers and pagination -->
                                    <?php 
                                    $sections = [
                                        'unresolved' => $unresolved_data,
                                        'work_in_progress' => $wip_data,
                                        'resolved' => $resolved_data,
                                        'rejected' => $rejected_data
                                    ];
                                    
                                    $section_titles = [
                                        'work_in_progress' => 'Work in Progress',
                                        'resolved' => 'Resolved Complaints',
                                        'rejected' => 'Rejected Complaints'
                                    ];
                                    
                                    // Add pagination for unresolved section at the top if it has multiple pages
                                    if ($unresolved_data['total_pages'] > 1 || $unresolved_data['total_records'] > 0): ?>
                                        <tr class="status-divider-row">
                                            <td colspan="8">
                                                <div class="status-divider-content">
                                                    <div class="status-divider-title">
                                                        ── Unresolved Complaints ──
                                                    </div>
                                                    <?php if ($unresolved_data['total_pages'] > 1): ?>
                                                        <div class="section-pagination">
                                                            <span class="section-page-info">
                                                                Page <?php echo $page_unresolved; ?> of <?php echo $unresolved_data['total_pages']; ?>
                                                                (<?php echo $unresolved_data['total_records']; ?> total)
                                                            </span>
                                                            <?php for ($i = 1; $i <= min(5, $unresolved_data['total_pages']); $i++): ?>
                                                                <?php if ($i == $page_unresolved): ?>
                                                                    <span class="section-page-current"><?php echo $i; ?></span>
                                                                <?php else: ?>
                                                                    <a href="<?php echo buildPaginationUrl(['page_unresolved' => $i]); ?>" 
                                                                       class="section-page-link pagination-ajax"><?php echo $i; ?></a>
                                                                <?php endif; ?>
                                                            <?php endfor; ?>
                                                            <?php if ($unresolved_data['total_pages'] > 5): ?>
                                                                <span style="color: #9ca3af; font-size: 0.75rem;">...</span>
                                                                <a href="<?php echo buildPaginationUrl(['page_unresolved' => $unresolved_data['total_pages']]); ?>" 
                                                                   class="section-page-link pagination-ajax"><?php echo $unresolved_data['total_pages']; ?></a>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                    
                                    <?php
                                    $last_status = '';
                                    foreach ($complaints as $comp): 
                                        // Add divider with pagination when status changes
                                        if ($last_status !== $comp['status'] && $last_status !== '' && $comp['status'] !== 'unresolved'): 
                                            $section_key = $comp['status'];
                                            $section_data = $sections[$section_key];
                                            $page_param = 'page_' . ($section_key === 'work_in_progress' ? 'wip' : $section_key);
                                            $current_section_page = ${'page_' . ($section_key === 'work_in_progress' ? 'wip' : $section_key)};
                                            ?>
                                            <tr class="status-divider-row">
                                                <td colspan="8">
                                                    <div class="status-divider-content">
                                                        <div class="status-divider-title">
                                                            ── <?php echo $section_titles[$section_key] ?? ''; ?> ──
                                                        </div>
                                                        <?php if ($section_data['total_pages'] > 1): ?>
                                                            <div class="section-pagination">
                                                                <span class="section-page-info">
                                                                    Page <?php echo $current_section_page; ?> of <?php echo $section_data['total_pages']; ?>
                                                                    (<?php echo $section_data['total_records']; ?> total)
                                                                </span>
                                                                <?php for ($i = 1; $i <= min(5, $section_data['total_pages']); $i++): ?>
                                                                    <?php if ($i == $current_section_page): ?>
                                                                        <span class="section-page-current"><?php echo $i; ?></span>
                                                                    <?php else: ?>
                                                                        <a href="<?php echo buildPaginationUrl([$page_param => $i]); ?>" 
                                                                           class="section-page-link pagination-ajax"><?php echo $i; ?></a>
                                                                    <?php endif; ?>
                                                                <?php endfor; ?>
                                                                <?php if ($section_data['total_pages'] > 5): ?>
                                                                    <span style="color: #9ca3af; font-size: 0.75rem;">...</span>
                                                                    <a href="<?php echo buildPaginationUrl([$page_param => $section_data['total_pages']]); ?>" 
                                                                       class="section-page-link pagination-ajax"><?php echo $section_data['total_pages']; ?></a>
                                                                <?php endif; ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php 
                                        endif;
                                        $last_status = $comp['status'];
                                        
                                        // Include the complaint row
                                        include 'includes/complaint-row.php';
                                    endforeach; ?>
                                <?php endif; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if ($filter_status && $total_pages > 1): ?>
                <!-- Standard Pagination for filtered view -->
                <div class="pagination-container">
                    <div class="pagination-info">
                        Showing <strong><?php echo $showing_from; ?></strong> to 
                        <strong><?php echo $showing_to; ?></strong> 
                        of <strong><?php echo $total_records; ?></strong> complaints
                    </div>
                    
                    <div class="pagination-nav">
                        <div class="pagination">
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <?php if ($i == $current_page): ?>
                                    <span class="pagination-current"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="<?php echo buildPaginationUrl(['page' => $i, 'status' => $filter_status]); ?>" 
                                       class="pagination-link pagination-ajax"><?php echo $i; ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script src="../assets/js/script.js"></script>
    <script>
        // Show body after initial render
        document.addEventListener('DOMContentLoaded', function() {
            document.body.classList.add('loaded');
        });
        
        // Save scroll position before navigation
        document.querySelectorAll('.pagination-ajax, .section-page-link, .pagination-link').forEach(function(link) {
            link.addEventListener('click', function(e) {
                // Save current scroll position
                sessionStorage.setItem('complaintsScrollPosition', window.pageYOffset);
            });
        });
        
        // Also save scroll position for other navigation
        function changeRecordsPerPage(value) {
            // Save scroll position before changing
            sessionStorage.setItem('complaintsScrollPosition', window.pageYOffset);
            
            const url = new URL(window.location.href);
            url.searchParams.set('records_per_page', value);
            // Reset all page numbers
            url.searchParams.delete('page');
            url.searchParams.delete('page_unresolved');
            url.searchParams.delete('page_wip');
            url.searchParams.delete('page_resolved');
            url.searchParams.delete('page_rejected');
            window.location.href = url.toString();
        }
    </script>
</body>
</html>