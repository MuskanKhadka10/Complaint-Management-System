<?php
// admin/forwarded-complaints.php - Fixed with proper column widths, notification handling, and pagination

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/Complaint.php';
require_once '../classes/Category.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$complaint = new Complaint($db);
$category = new Category($db);

// Check if user is admin
$auth->requireAdmin();

// Check if session is already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Mark forwarded complaints as seen when viewing this page
try {
    // First check if notification_seen column exists
    $check_column = "SHOW COLUMNS FROM complaint_forwards LIKE 'notification_seen'";
    $check_stmt = $db->prepare($check_column);
    $check_stmt->execute();
    $column_exists = $check_stmt->rowCount() > 0;
    
    if ($column_exists) {
        // Mark all active forwarded complaints as seen
        $update_seen_query = "UPDATE complaint_forwards SET notification_seen = 1 WHERE is_active = 1 AND (notification_seen = 0 OR notification_seen IS NULL)";
        $db->prepare($update_seen_query)->execute();
    }
} catch (Exception $e) {
    // Silently continue if column doesn't exist
}

// Handle records per page (with session storage for persistence)
if (isset($_GET['records_per_page'])) {
    $_SESSION['forwarded_records_per_page'] = (int)$_GET['records_per_page'];
}
$records_per_page = isset($_SESSION['forwarded_records_per_page']) ? (int)$_SESSION['forwarded_records_per_page'] : 10;

// Get current page number
$current_page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

// Get filter parameters
$filter_status = $_GET['status'] ?? null;
$filter_subadmin = $_GET['subadmin'] ?? null;

// Calculate offset for pagination
$offset = ($current_page - 1) * $records_per_page;

// First, get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM complaints c
          LEFT JOIN complaint_forwards cf ON c.id = cf.complaint_id AND cf.is_active = 1
          WHERE c.assigned_to IS NOT NULL
          AND c.is_deleted = 0";

if ($filter_status) {
    $count_query .= " AND c.status = :status";
}

if ($filter_subadmin) {
    $count_query .= " AND c.assigned_to = :subadmin_id";
}

$count_stmt = $db->prepare($count_query);
if ($filter_status) {
    $count_stmt->bindParam(':status', $filter_status);
}
if ($filter_subadmin) {
    $count_stmt->bindParam(':subadmin_id', $filter_subadmin);
}
$count_stmt->execute();
$total_records = (int)$count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = max(1, (int)ceil($total_records / $records_per_page));

// Ensure current page is within valid range
$current_page = min($current_page, $total_pages);

// Build query for forwarded complaints with pagination
$query = "SELECT c.*, u.name as user_name, u.department, 
          cat.name as category_name, cat.priority as category_priority,
          cf.forward_note, cf.forwarded_at, cf.forwarded_from,
          admin_from.name as forwarded_by_name,
          subadmin.name as assigned_to_name, subadmin.email as assigned_to_email,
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
          LEFT JOIN users subadmin ON c.assigned_to = subadmin.id
          WHERE c.assigned_to IS NOT NULL
          AND c.is_deleted = 0";

if ($filter_status) {
    $query .= " AND c.status = :status";
}

if ($filter_subadmin) {
    $query .= " AND c.assigned_to = :subadmin_id";
}

$query .= " ORDER BY cf.forwarded_at DESC LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);
if ($filter_status) {
    $stmt->bindParam(':status', $filter_status);
}
if ($filter_subadmin) {
    $stmt->bindParam(':subadmin_id', $filter_subadmin);
}
$stmt->bindParam(':limit', $records_per_page, PDO::PARAM_INT);
$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$forwarded_complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get list of sub-admins for filter dropdown
$subadmin_query = "SELECT id, name, email FROM users WHERE role = 'subadmin' AND is_active = 1 ORDER BY name";
$subadmin_stmt = $db->prepare($subadmin_query);
$subadmin_stmt->execute();
$subadmins = $subadmin_stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics (for all records, not just current page)
$stats_query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN c.status = 'unresolved' THEN 1 ELSE 0 END) as unresolved,
                SUM(CASE WHEN c.status = 'work_in_progress' THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN c.status = 'resolved' THEN 1 ELSE 0 END) as resolved
                FROM complaints c
                LEFT JOIN complaint_forwards cf ON c.id = cf.complaint_id AND cf.is_active = 1
                WHERE c.assigned_to IS NOT NULL AND c.is_deleted = 0";

$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

$total_forwarded = (int)$stats['total'];
$forwarded_unresolved = (int)$stats['unresolved'];
$forwarded_in_progress = (int)$stats['in_progress'];
$forwarded_resolved = (int)$stats['resolved'];

// Calculate pagination display values
$showing_from = $total_records > 0 ? (($current_page - 1) * $records_per_page) + 1 : 0;
$showing_to = min($current_page * $records_per_page, $total_records);

// Function to build pagination URL
function buildPaginationUrl($params = []) {
    $current_params = $_GET;
    foreach ($params as $key => $value) {
        if ($value === null || ($key === 'page' && $value === 1)) {
            unset($current_params[$key]);
        } else {
            $current_params[$key] = $value;
        }
    }
    return 'forwarded-complaints.php' . (!empty($current_params) ? '?' . http_build_query($current_params) : '');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forwarded Complaints - Admin CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
    
    <!-- Restore scroll position immediately before page renders -->
    <script>
        (function() {
            const scrollPos = sessionStorage.getItem('forwardedScrollPosition');
            if (scrollPos) {
                window.scrollTo(0, parseInt(scrollPos));
                sessionStorage.removeItem('forwardedScrollPosition');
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
        
        /* Page specific styles */
        .forwarded-header {
            background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
        }
        
        .forwarded-header h2 {
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .forwarded-header .description {
            margin-top: 0.5rem;
            opacity: 0.9;
        }
        
        .stats-mini {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-mini {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .stat-mini-label {
            font-size: 0.875rem;
            color: #6b7280;
            margin-bottom: 0.5rem;
        }
        
        .stat-mini-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: #1f2937;
        }
        
        .filter-bar {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .filter-dropdown {
            padding: 0.5rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background: white;
            cursor: pointer;
            font-size: 0.95rem;
        }
        
        /* Records per page selector */
        .records-selector {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-left: auto;
        }
        
        .records-selector label {
            font-size: 0.875rem;
            color: #6b7280;
            font-weight: 500;
        }
        
        .records-selector select {
            padding: 0.5rem 0.75rem;
            border: 1px solid var(--border-color);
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
        
        /* Fixed table structure */
        .table-container {
            width: 100%;
            overflow-x: auto;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        
        .data-table th,
        .data-table td {
            padding: 0.75rem 0.5rem;
            text-align: left;
            vertical-align: middle;
            border-bottom: 1px solid var(--border-color);
        }
        
        .data-table th {
            background-color: var(--bg-primary);
            font-weight: 600;
            color: var(--text-secondary);
            white-space: nowrap;
        }
        
        /* Fixed Column Widths */
        .col-id { width: 10%; }
        .col-user { width: 15%; }
        .col-title { width: 28%; }
        .col-assigned { width: 18%; }
        .col-status { width: 12%; }
        .col-forwarded { width: 12%; }
        .col-actions { width: 5%; }
        
        /* Center align certain columns */
        .text-center {
            text-align: center !important;
        }
        
        .assigned-cell {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .assigned-name {
            font-weight: 600;
            color: #1f2937;
        }
        
        .assigned-email {
            font-size: 0.75rem;
            color: #6b7280;
        }
        
        .forward-badge {
            background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 0.25rem;
        }
        
        .priority-indicator {
            width: 4px;
            height: 100%;
            position: absolute;
            left: 0;
            top: 0;
        }
        
        .priority-high { background-color: #dc2626; }
        .priority-medium { background-color: #f59e0b; }
        .priority-low { background-color: #3b82f6; }
        
        .no-forwards {
            text-align: center;
            padding: 3rem;
            color: #6b7280;
        }
        
        .no-forwards i {
            font-size: 3rem;
            display: block;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        /* Status badges */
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
        
        /* Action button */
        .btn-action {
            padding: 0.3rem 0.6rem;
            font-size: 0.8rem;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }
        
        .btn-action:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
        }
        
        /* Pagination Styles */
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
        
        .pagination-disabled {
            background: #f3f4f6;
            color: #9ca3af;
            border: 1px solid #e5e7eb;
            cursor: not-allowed;
        }
        
        @media (max-width: 768px) {
            .stats-mini {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .filter-bar {
                flex-direction: column;
            }
            
            .filter-dropdown,
            .records-selector {
                width: 100%;
            }
            
            .data-table {
                min-width: 800px;
            }
            
            .pagination-container {
                flex-direction: column;
                gap: 1rem;
            }
            
            .pagination {
                width: 100%;
                justify-content: center;
                flex-wrap: wrap;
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
                <h1 class="page-title">
                    Forwarded Complaints Management
                    <span style="font-size: 0.875rem; color: #6b7280; font-weight: normal; margin-left: 1rem;">
                        (<?php echo $total_forwarded; ?> total)
                    </span>
                </h1>
                <a href="dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
            </div>
            
            <!-- Forwarded Header -->
            <div class="forwarded-header">
                <h2><span style="font-size: 1.5rem;">📩</span> Forwarded Complaints</h2>
                <p class="description">View and manage all complaints that have been forwarded to sub-administrators for handling.</p>
            </div>
            
            <!-- Statistics -->
            <div class="stats-mini">
                <div class="stat-mini">
                    <div class="stat-mini-label">Total Forwarded</div>
                    <div class="stat-mini-value"><?php echo $total_forwarded; ?></div>
                </div>
                <div class="stat-mini">
                    <div class="stat-mini-label">Unresolved</div>
                    <div class="stat-mini-value" style="color: #f59e0b;"><?php echo $forwarded_unresolved; ?></div>
                </div>
                <div class="stat-mini">
                    <div class="stat-mini-label">In Progress</div>
                    <div class="stat-mini-value" style="color: #3b82f6;"><?php echo $forwarded_in_progress; ?></div>
                </div>
                <div class="stat-mini">
                    <div class="stat-mini-label">Resolved</div>
                    <div class="stat-mini-value" style="color: #10b981;"><?php echo $forwarded_resolved; ?></div>
                </div>
            </div>
            
            <!-- Complaints Table -->
            <div class="content-card">
                <!-- Filter Bar -->
                <div class="filter-bar">
                    <select class="filter-dropdown" onchange="applyFilters()" id="status-filter">
                        <option value="">All Status</option>
                        <option value="unresolved" <?php echo $filter_status == 'unresolved' ? 'selected' : ''; ?>>Unresolved</option>
                        <option value="work_in_progress" <?php echo $filter_status == 'work_in_progress' ? 'selected' : ''; ?>>Work in Progress</option>
                        <option value="resolved" <?php echo $filter_status == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                    </select>
                    
                    <select class="filter-dropdown" onchange="applyFilters()" id="subadmin-filter">
                        <option value="">All Sub-Admins</option>
                        <?php foreach ($subadmins as $subadmin): ?>
                            <option value="<?php echo $subadmin['id']; ?>" <?php echo $filter_subadmin == $subadmin['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($subadmin['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <?php if ($filter_status || $filter_subadmin): ?>
                        <a href="forwarded-complaints.php" class="btn btn-secondary">Clear Filters</a>
                    <?php endif; ?>
                    
                    <!-- Records Per Page Selector -->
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
                </div>
                
                <?php if (empty($forwarded_complaints)): ?>
                    <div class="no-forwards">
                        <i>📭</i>
                        <h3>No forwarded complaints found</h3>
                        <p>
                            <?php if ($filter_status || $filter_subadmin): ?>
                                No complaints match the selected filters.
                            <?php else: ?>
                                Complaints that have been forwarded to sub-admins will appear here.
                            <?php endif; ?>
                        </p>
                    </div>
                <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th class="col-id">ID</th>
                                    <th class="col-user">User</th>
                                    <th class="col-title">Title</th>
                                    <th class="col-assigned">Assigned To</th>
                                    <th class="col-status text-center">Status</th>
                                    <th class="col-forwarded text-center">Forwarded</th>
                                    <th class="col-actions text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($forwarded_complaints as $comp): ?>
                                    <tr style="position: relative;">
                                        <td style="position: relative; padding-left: 1rem;">
                                            <div class="priority-indicator priority-<?php echo $comp['category_priority']; ?>"></div>
                                            #<?php echo str_pad($comp['id'], 5, '0', STR_PAD_LEFT); ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($comp['user_name']); ?>
                                            <small style="display: block; color: #6b7280; font-size: 0.75rem;">
                                                <?php echo htmlspecialchars($comp['department']); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($comp['title']); ?>
                                            <span class="forward-badge">Forwarded</span>
                                            <?php if ($comp['forward_note']): ?>
                                                <small style="display: block; color: #92400e; font-size: 0.75rem; margin-top: 0.25rem;">
                                                    📌 Has forwarding note
                                                </small>
                                            <?php endif; ?>
                                            <small style="display: block; color: #6b7280; font-size: 0.75rem;">
                                                <?php echo htmlspecialchars($comp['category_name']); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div class="assigned-cell">
                                                <span class="assigned-name"><?php echo htmlspecialchars($comp['assigned_to_name']); ?></span>
                                                <span class="assigned-email"><?php echo htmlspecialchars($comp['assigned_to_email']); ?></span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="status-badge status-<?php echo $comp['status']; ?>">
                                                <?php echo $comp['status_display']; ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <?php echo date('M d', strtotime($comp['forwarded_at'])); ?>
                                            <small style="display: block; color: #6b7280; font-size: 0.7rem;">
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
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination-container">
                            <div class="pagination-info">
                                Showing <strong><?php echo $showing_from; ?></strong> to 
                                <strong><?php echo $showing_to; ?></strong> 
                                of <strong><?php echo $total_records; ?></strong> forwarded complaints
                            </div>
                            
                            <div class="pagination">
                                <!-- First Page -->
                                <?php if ($current_page > 1): ?>
                                    <a href="<?php echo buildPaginationUrl(['page' => 1]); ?>" 
                                       class="pagination-link pagination-ajax" title="First Page">«</a>
                                    <a href="<?php echo buildPaginationUrl(['page' => $current_page - 1]); ?>" 
                                       class="pagination-link pagination-ajax" title="Previous Page">‹</a>
                                <?php else: ?>
                                    <span class="pagination-disabled">«</span>
                                    <span class="pagination-disabled">‹</span>
                                <?php endif; ?>
                                
                                <!-- Page Numbers -->
                                <?php
                                $start_page = max(1, $current_page - 2);
                                $end_page = min($total_pages, $current_page + 2);
                                
                                // Show first page if not in range
                                if ($start_page > 1): ?>
                                    <a href="<?php echo buildPaginationUrl(['page' => 1]); ?>" 
                                       class="pagination-link pagination-ajax">1</a>
                                    <?php if ($start_page > 2): ?>
                                        <span class="pagination-disabled">...</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                                
                                <!-- Page range -->
                                <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                                    <?php if ($i == $current_page): ?>
                                        <span class="pagination-current"><?php echo $i; ?></span>
                                    <?php else: ?>
                                        <a href="<?php echo buildPaginationUrl(['page' => $i]); ?>" 
                                           class="pagination-link pagination-ajax"><?php echo $i; ?></a>
                                    <?php endif; ?>
                                <?php endfor; ?>
                                
                                <!-- Show last page if not in range -->
                                <?php if ($end_page < $total_pages): ?>
                                    <?php if ($end_page < $total_pages - 1): ?>
                                        <span class="pagination-disabled">...</span>
                                    <?php endif; ?>
                                    <a href="<?php echo buildPaginationUrl(['page' => $total_pages]); ?>" 
                                       class="pagination-link pagination-ajax"><?php echo $total_pages; ?></a>
                                <?php endif; ?>
                                
                                <!-- Last Page -->
                                <?php if ($current_page < $total_pages): ?>
                                    <a href="<?php echo buildPaginationUrl(['page' => $current_page + 1]); ?>" 
                                       class="pagination-link pagination-ajax" title="Next Page">›</a>
                                    <a href="<?php echo buildPaginationUrl(['page' => $total_pages]); ?>" 
                                       class="pagination-link pagination-ajax" title="Last Page">»</a>
                                <?php else: ?>
                                    <span class="pagination-disabled">›</span>
                                    <span class="pagination-disabled">»</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script>
        // Show body after initial render
        document.addEventListener('DOMContentLoaded', function() {
            document.body.classList.add('loaded');
        });
        
        // Save scroll position before navigation
        document.querySelectorAll('.pagination-ajax').forEach(function(link) {
            link.addEventListener('click', function(e) {
                sessionStorage.setItem('forwardedScrollPosition', window.pageYOffset);
            });
        });
        
        function applyFilters() {
            // Save scroll position
            sessionStorage.setItem('forwardedScrollPosition', window.pageYOffset);
            
            const status = document.getElementById('status-filter').value;
            const subadmin = document.getElementById('subadmin-filter').value;
            
            let url = 'forwarded-complaints.php?';
            const params = [];
            
            if (status) params.push('status=' + status);
            if (subadmin) params.push('subadmin=' + subadmin);
            
            // Keep current records per page setting
            const recordsPerPage = document.getElementById('records-select').value;
            if (recordsPerPage != 10) {
                params.push('records_per_page=' + recordsPerPage);
            }
            
            if (params.length > 0) {
                url += params.join('&');
            } else {
                url = 'forwarded-complaints.php';
            }
            
            window.location.href = url;
        }
        
        function changeRecordsPerPage(value) {
            // Save scroll position
            sessionStorage.setItem('forwardedScrollPosition', window.pageYOffset);
            
            const url = new URL(window.location.href);
            url.searchParams.set('records_per_page', value);
            // Reset to first page when changing records per page
            url.searchParams.delete('page');
            window.location.href = url.toString();
        }
    </script>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>