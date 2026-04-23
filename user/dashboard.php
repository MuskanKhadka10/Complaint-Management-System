<?php
// user/dashboard.php - Without Filters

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

// Check if session is already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'delete') {
        $complaint_id = isset($_POST['complaint_id']) ? (int)$_POST['complaint_id'] : 0;
        $result = $complaint->deleteComplaint($complaint_id, $_SESSION['user_id']);
        
        header('Content-Type: application/json');
        echo json_encode($result);
        exit();
    }
}

// Handle records per page
if (isset($_GET['records_per_page'])) {
    $_SESSION['user_records_per_page'] = (int)$_GET['records_per_page'];
}
$records_per_page = isset($_SESSION['user_records_per_page']) ? (int)$_SESSION['user_records_per_page'] : 10;

// Get page numbers for each section
$page_unresolved = isset($_GET['page_unresolved']) ? max(1, (int)$_GET['page_unresolved']) : 1;
$page_wip = isset($_GET['page_wip']) ? max(1, (int)$_GET['page_wip']) : 1;
$page_resolved = isset($_GET['page_resolved']) ? max(1, (int)$_GET['page_resolved']) : 1;
$page_rejected = isset($_GET['page_rejected']) ? max(1, (int)$_GET['page_rejected']) : 1;

// Function to fetch complaints by status with pagination
function fetchUserComplaintsByStatus($db, $user_id, $status, $page, $records_per_page, $feedback) {
    $page = (int)$page;
    $records_per_page = (int)$records_per_page;
    $offset = ($page - 1) * $records_per_page;
    
    try {
        // Get total count
        $count_query = "SELECT COUNT(*) as total FROM complaints 
                        WHERE user_id = :user_id AND permanently_deleted = 0 AND status = :status";
        $count_stmt = $db->prepare($count_query);
        $count_stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $count_stmt->bindParam(':status', $status, PDO::PARAM_STR);
        $count_stmt->execute();
        $total_records = (int)$count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
        $total_pages = max(1, (int)ceil($total_records / $records_per_page));
        
        // Fetch complaints with JOIN
        $query = "SELECT c.*,
                  COALESCE(cat.name, 'General') as category_name,
                  COALESCE(cat.priority, 'medium') as category_priority
                  FROM complaints c
                  LEFT JOIN categories cat ON c.category_id = cat.id
                  WHERE c.user_id = :user_id AND c.permanently_deleted = 0 AND c.status = :status
                  ORDER BY c.created_at DESC
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':status', $status, PDO::PARAM_STR);
        $stmt->bindParam(':limit', $records_per_page, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Process complaints
        foreach ($complaints as &$comp) {
            if (!isset($comp['category_name']) || empty($comp['category_name'])) {
                $comp['category_name'] = 'General';
            }
            if (!isset($comp['category_priority']) || empty($comp['category_priority'])) {
                $comp['category_priority'] = 'medium';
            }
            
            $status_map = [
                'unresolved' => 'Unresolved',
                'work_in_progress' => 'Work in Progress',
                'resolved' => 'Resolved',
                'rejected' => 'Rejected'
            ];
            $comp['status_display'] = isset($status_map[$comp['status']]) ? $status_map[$comp['status']] : 'Pending';
            
            // Format date
            $comp['submitted_date'] = date('M d, Y', strtotime($comp['created_at']));
            $comp['submitted_time'] = date('h:i A', strtotime($comp['created_at']));
            
            // Check feedback
            $comp['has_feedback'] = false;
            if ($comp['status'] === 'resolved') {
                try {
                    $comp['has_feedback'] = $feedback->feedbackExists($comp['id']);
                } catch (Exception $e) {
                    $comp['has_feedback'] = false;
                }
            }
        }
        unset($comp);
        
        return [
            'complaints' => $complaints,
            'total_records' => $total_records,
            'total_pages' => $total_pages,
            'current_page' => $page
        ];
    } catch (Exception $e) {
        return [
            'complaints' => [],
            'total_records' => 0,
            'total_pages' => 1,
            'current_page' => 1
        ];
    }
}

// Fetch data for all statuses
$unresolved_data = fetchUserComplaintsByStatus($db, $_SESSION['user_id'], 'unresolved', $page_unresolved, $records_per_page, $feedback);
$wip_data = fetchUserComplaintsByStatus($db, $_SESSION['user_id'], 'work_in_progress', $page_wip, $records_per_page, $feedback);
$resolved_data = fetchUserComplaintsByStatus($db, $_SESSION['user_id'], 'resolved', $page_resolved, $records_per_page, $feedback);
$rejected_data = fetchUserComplaintsByStatus($db, $_SESSION['user_id'], 'rejected', $page_rejected, $records_per_page, $feedback);

$total_records = (int)$unresolved_data['total_records'] + 
                (int)$wip_data['total_records'] + 
                (int)$resolved_data['total_records'] + 
                (int)$rejected_data['total_records'];

// Function to build pagination URL
function buildPaginationUrl($params = []) {
    $current_params = $_GET;
    foreach ($params as $key => $value) {
        if ($value === null || $value === '' || (strpos($key, 'page_') === 0 && $value === 1)) {
            unset($current_params[$key]);
        } else {
            $current_params[$key] = $value;
        }
    }
    $query_string = http_build_query($current_params);
    return 'dashboard.php' . ($query_string ? '?' . $query_string : '');
}

// Check for success message
$show_success = isset($_GET['success']) && $_GET['success'] == 'complaint_submitted';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Complaints - CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/user-style.css">
    
    <script>
        (function() {
            var scrollPos = sessionStorage.getItem('dashboardScrollPosition');
            if (scrollPos) {
                window.scrollTo(0, parseInt(scrollPos));
                sessionStorage.removeItem('dashboardScrollPosition');
            }
        })();
    </script>
    
    <style>
        body { opacity: 0; transition: opacity 0.1s; }
        body.loaded { opacity: 1; }
        
        .main-content { padding-top: 2rem !important; }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .page-title-section {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .page-title { margin: 0; }
        
        .action-buttons {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .filter-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .filter-group label {
            font-size: 0.875rem;
            color: #6b7280;
            font-weight: 500;
            white-space: nowrap;
        }
        
        .filter-group select {
            padding: 0.5rem 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: white;
            color: #1f2937;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s ease;
            min-width: 80px;
        }
        
        .filter-group select:hover { border-color: #667eea; }
        
        .filter-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .status-badge {
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 500;
            display: inline-block;
            white-space: nowrap;
        }
        
        .status-unresolved { background-color: #fef3c7; color: #92400e; }
        .status-work_in_progress { background-color: #dbeafe; color: #1e40af; }
        .status-resolved { background-color: #d1fae5; color: #065f46; }
        .status-rejected { background-color: #fee2e2; color: #991b1b; }
        
        .content-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        
        .table-responsive { overflow-x: auto; }
        
        .data-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            table-layout: fixed;
        }
        
        .data-table th {
            background: #f9fafb;
            padding: 0.75rem 0.5rem;
            text-align: center;
            font-weight: 600;
            font-size: 0.8rem;
            color: #6b7280;
            border-bottom: 2px solid #e5e7eb;
            white-space: nowrap;
        }
        
        .data-table th.text-left {
            text-align: left;
            padding-left: 1rem;
        }
        
        .data-table td {
            padding: 0.75rem 0.5rem;
            border-bottom: 1px solid #f0f0f0;
            text-align: center;
            vertical-align: middle;
            font-size: 0.875rem;
        }
        
        .data-table td.title-column {
            text-align: left;
            padding-left: 1rem;
        }
        
        .data-table tbody tr {
            transition: all 0.2s ease;
            background-color: white;
        }
        
        .data-table tbody tr:hover { background-color: #f9fafb; }
        
        /* Column widths */
        .col-id { width: 10%; }
        .col-title { width: 28%; }
        .col-category { width: 14%; }
        .col-submitted { width: 14%; }
        .col-status { width: 14%; }
        .col-actions { width: 20%; }
        
        /* Title truncation */
        .complaint-title {
            display: block;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        /* Date column styling */
        .date-cell {
            font-size: 0.8rem;
            line-height: 1.4;
        }
        
        .date-primary {
            color: #1f2937;
            font-weight: 500;
        }
        
        .date-secondary {
            color: #9ca3af;
            font-size: 0.7rem;
        }
        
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
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .section-page-current {
            background: #667eea;
            color: white;
            border: 1px solid #667eea;
        }
        
        .section-page-info {
            font-size: 0.7rem;
            color: #6b7280;
            margin: 0 0.5rem;
        }
        
        /* Icon Action Buttons */
        .action-btns {
            display: flex;
            gap: 0.35rem;
            align-items: center;
            justify-content: center;
            flex-wrap: nowrap;
        }
        
        .btn-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border: none;
            border-radius: 6px;
            color: white;
            text-decoration: none;
            transition: all 0.2s ease;
            cursor: pointer;
            position: relative;
        }
        
        .btn-icon svg {
            width: 16px;
            height: 16px;
            fill: currentColor;
        }
        
        .btn-icon:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        
        .btn-icon:active {
            transform: translateY(0);
        }
        
        /* Tooltip */
        .btn-icon::after {
            content: attr(data-tooltip);
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            background: #1f2937;
            color: white;
            padding: 0.35rem 0.6rem;
            border-radius: 4px;
            font-size: 0.7rem;
            white-space: nowrap;
            opacity: 0;
            visibility: hidden;
            transition: all 0.2s ease;
            pointer-events: none;
            margin-bottom: 5px;
            z-index: 100;
        }
        
        .btn-icon::before {
            content: '';
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            border: 5px solid transparent;
            border-top-color: #1f2937;
            opacity: 0;
            visibility: hidden;
            transition: all 0.2s ease;
            margin-bottom: -5px;
            z-index: 100;
        }
        
        .btn-icon:hover::after,
        .btn-icon:hover::before {
            opacity: 1;
            visibility: visible;
        }
        
        .btn-view { background-color: #3b82f6; }
        .btn-view:hover { background-color: #2563eb; }
        
        .btn-edit { background-color: #f59e0b; }
        .btn-edit:hover { background-color: #d97706; }
        
        .btn-feedback { background-color: #10b981; }
        .btn-feedback:hover { background-color: #059669; }
        
        .btn-delete { background-color: #ef4444; }
        .btn-delete:hover { background-color: #dc2626; }
        
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        
        .alert-success {
            background-color: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
        }
        
        .no-data {
            text-align: center;
            padding: 3rem 1rem;
            color: #6b7280;
            font-size: 1rem;
        }
        
        .no-data i {
            font-size: 3rem;
            display: block;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            padding: 15px 20px;
            border-radius: 8px;
            background: white;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            animation: slideIn 0.3s ease;
            max-width: 400px;
        }
        
        .notification.success {
            border-left: 4px solid #10b981;
            background: #f0fdf4;
        }
        
        .notification.info {
            border-left: 4px solid #3b82f6;
            background: #eff6ff;
        }
        
        .notification.error {
            border-left: 4px solid #ef4444;
            background: #fef2f2;
        }
        
        .notification-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }
        
        .notification button {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #6b7280;
            padding: 0;
            line-height: 1;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .page-title-section {
                width: 100%;
                flex-direction: column;
                align-items: flex-start;
            }
            
            .action-buttons {
                width: 100%;
            }
            
            .filter-group {
                width: 100%;
            }
            
            .filter-group select {
                flex: 1;
            }
            
            .data-table { min-width: 750px; }
            
            .btn-icon {
                width: 28px;
                height: 28px;
            }
            
            .btn-icon svg {
                width: 14px;
                height: 14px;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <div class="page-title-section">
                    <a href="new-complaint.php" class="btn btn-primary">+ New Complaint</a>
                    <h1 class="page-title">
                        My Complaints
                        <span style="font-size: 0.875rem; color: #6b7280; font-weight: normal; margin-left: 1rem;">
                            (<?php echo $total_records; ?> total)
                        </span>
                    </h1>
                </div>
                <div class="action-buttons">
                    <div class="filter-group">
                        <label for="records-select">Show:</label>
                        <select id="records-select">
                            <option value="5" <?php echo $records_per_page == 5 ? 'selected' : ''; ?>>5</option>
                            <option value="10" <?php echo $records_per_page == 10 ? 'selected' : ''; ?>>10</option>
                            <option value="20" <?php echo $records_per_page == 20 ? 'selected' : ''; ?>>20</option>
                            <option value="30" <?php echo $records_per_page == 30 ? 'selected' : ''; ?>>30</option>
                            <option value="50" <?php echo $records_per_page == 50 ? 'selected' : ''; ?>>50</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <?php if ($show_success): ?>
                <div class="alert alert-success">
                    ✓ Complaint submitted successfully! Your complaint ID is #<?php echo str_pad(isset($_GET['id']) ? $_GET['id'] : '', 5, '0', STR_PAD_LEFT); ?>
                </div>
            <?php endif; ?>
            
            <div class="content-card">
                <?php if ($total_records == 0): ?>
                    <div class="no-data">
                        <i>📭</i>
                        <h3>No complaints found</h3>
                        <p>You haven't submitted any complaints yet.</p>
                        <a href="new-complaint.php" class="btn btn-primary" style="margin-top: 1rem;">Submit Your First Complaint</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th class="col-id">ID</th>
                                    <th class="col-title text-left">Title</th>
                                    <th class="col-category">Category</th>
                                    <th class="col-submitted">Submitted</th>
                                    <th class="col-status">Status</th>
                                    <th class="col-actions">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $sections_to_display = [
                                    'unresolved' => ['data' => $unresolved_data, 'title' => 'Unresolved Complaints', 'page_var' => 'page_unresolved'],
                                    'work_in_progress' => ['data' => $wip_data, 'title' => 'Work in Progress', 'page_var' => 'page_wip'],
                                    'resolved' => ['data' => $resolved_data, 'title' => 'Resolved Complaints', 'page_var' => 'page_resolved'],
                                    'rejected' => ['data' => $rejected_data, 'title' => 'Rejected Complaints', 'page_var' => 'page_rejected']
                                ];
                                
                                foreach ($sections_to_display as $status_key => $section_info):
                                    $section_data = $section_info['data'];
                                    
                                    // Skip if no complaints in this section
                                    if (!$section_data || $section_data['total_records'] == 0) continue;
                                    
                                    // Get current section page
                                    $page_var_name = 'page_' . ($status_key === 'work_in_progress' ? 'wip' : $status_key);
                                    $current_section_page = isset($$page_var_name) ? $$page_var_name : 1;
                                    ?>
                                    <tr class="status-divider-row">
                                        <td colspan="6">
                                            <div class="status-divider-content">
                                                <div class="status-divider-title">── <?php echo $section_info['title']; ?> (<?php echo $section_data['total_records']; ?>) ──</div>
                                                <?php if ($section_data['total_pages'] > 1): ?>
                                                    <div class="section-pagination">
                                                        <span class="section-page-info">
                                                            Page <?php echo $current_section_page; ?> of <?php echo $section_data['total_pages']; ?>
                                                        </span>
                                                        <?php for ($i = 1; $i <= min(5, $section_data['total_pages']); $i++): ?>
                                                            <?php if ($i == $current_section_page): ?>
                                                                <span class="section-page-current"><?php echo $i; ?></span>
                                                            <?php else: ?>
                                                                <a href="<?php echo buildPaginationUrl([$section_info['page_var'] => $i]); ?>" class="section-page-link"><?php echo $i; ?></a>
                                                            <?php endif; ?>
                                                        <?php endfor; ?>
                                                        <?php if ($section_data['total_pages'] > 5): ?>
                                                            <span style="color: #9ca3af; font-size: 0.75rem;">...</span>
                                                            <a href="<?php echo buildPaginationUrl([$section_info['page_var'] => $section_data['total_pages']]); ?>" class="section-page-link"><?php echo $section_data['total_pages']; ?></a>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    
                                    <?php 
                                    // Display complaints for this section
                                    foreach ($section_data['complaints'] as $comp):
                                    ?>
                                    <tr id="complaint-row-<?php echo $comp['id']; ?>">
                                        <td>#<?php echo str_pad($comp['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                        <td class="title-column">
                                            <span class="complaint-title" title="<?php echo htmlspecialchars($comp['title']); ?>">
                                                <?php echo htmlspecialchars($comp['title']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($comp['category_name']); ?></td>
                                        <td class="date-cell">
                                            <div class="date-primary"><?php echo $comp['submitted_date']; ?></div>
                                            <div class="date-secondary"><?php echo $comp['submitted_time']; ?></div>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $comp['status']; ?>">
                                                <?php echo htmlspecialchars($comp['status_display']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-btns">
                                                <a href="view-complaint.php?id=<?php echo $comp['id']; ?>" class="btn-icon btn-view" data-tooltip="View Details">
                                                    <svg viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
                                                </a>
                                                <?php if ($comp['status'] === 'unresolved'): ?>
                                                    <a href="edit-complaint.php?id=<?php echo $comp['id']; ?>" class="btn-icon btn-edit" data-tooltip="Edit">
                                                        <svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                                                    </a>
                                                    <button type="button" class="btn-icon btn-delete" data-tooltip="Delete" data-id="<?php echo $comp['id']; ?>">
                                                        <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                                                    </button>
                                                <?php endif; ?>
                                                <?php if ($comp['status'] === 'resolved' && !$comp['has_feedback']): ?>
                                                    <a href="feedback.php?complaint_id=<?php echo $comp['id']; ?>" class="btn-icon btn-feedback" data-tooltip="Give Feedback">
                                                        <svg viewBox="0 0 24 24"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script>
        // Wait for DOM to be ready
        document.addEventListener('DOMContentLoaded', function() {
            document.body.classList.add('loaded');
            
            // Initialize event listeners
            initializeRecordsPerPage();
            initializeDeleteButtons();
            initializePaginationLinks();
        });
        
        function saveScrollPosition() {
            sessionStorage.setItem('dashboardScrollPosition', window.pageYOffset.toString());
        }
        
        // Initialize records per page dropdown
        function initializeRecordsPerPage() {
            var recordsSelect = document.getElementById('records-select');
            if (recordsSelect) {
                recordsSelect.addEventListener('change', function() {
                    changeRecordsPerPage(this.value);
                });
            }
        }
        
        // Initialize pagination links
        function initializePaginationLinks() {
            var sectionLinks = document.querySelectorAll('.section-page-link');
            for (var i = 0; i < sectionLinks.length; i++) {
                sectionLinks[i].addEventListener('click', saveScrollPosition);
            }
        }
        
        // Initialize delete buttons
        function initializeDeleteButtons() {
            var deleteButtons = document.querySelectorAll('.btn-delete');
            for (var i = 0; i < deleteButtons.length; i++) {
                deleteButtons[i].addEventListener('click', function() {
                    var complaintId = this.getAttribute('data-id');
                    if (complaintId) {
                        deleteComplaint(parseInt(complaintId), this);
                    }
                });
            }
        }
        
        function changeRecordsPerPage(value) {
            saveScrollPosition();
            
            var baseUrl = window.location.pathname;
            var params = new URLSearchParams(window.location.search);
            
            // Reset all pagination params
            params.delete('page_unresolved');
            params.delete('page_wip');
            params.delete('page_resolved');
            params.delete('page_rejected');
            
            params.set('records_per_page', value);
            
            var newUrl = baseUrl + '?' + params.toString();
            window.location.href = newUrl;
        }
        
        function deleteComplaint(complaintId, buttonElement) {
            if (!confirm('Are you sure you want to delete this complaint?')) {
                return;
            }
            
            // Disable button
            if (buttonElement) {
                buttonElement.disabled = true;
                buttonElement.style.opacity = '0.5';
            }
            
            var formData = new FormData();
            formData.append('action', 'delete');
            formData.append('complaint_id', complaintId);
            
            fetch('dashboard.php', {
                method: 'POST',
                body: formData
            })
            .then(function(response) {
                return response.json();
            })
            .then(function(data) {
                if (data.success) {
                    var row = document.getElementById('complaint-row-' + complaintId);
                    if (row) {
                        row.style.transition = 'opacity 0.5s, transform 0.5s';
                        row.style.opacity = '0';
                        row.style.transform = 'translateX(-20px)';
                        
                        setTimeout(function() {
                            saveScrollPosition();
                            location.reload();
                        }, 500);
                    }
                    showNotification('Complaint deleted successfully!', 'success');
                } else {
                    if (buttonElement) {
                        buttonElement.disabled = false;
                        buttonElement.style.opacity = '1';
                    }
                    showNotification(data.message || 'Failed to delete complaint', 'error');
                }
            })
            .catch(function(error) {
                console.error('Error:', error);
                if (buttonElement) {
                    buttonElement.disabled = false;
                    buttonElement.style.opacity = '1';
                }
                showNotification('An error occurred while deleting the complaint.', 'error');
            });
        }

        <?php if (isset($_SESSION['pending_classification'])): ?>
            var pendingComplaintId = <?php echo (int)$_SESSION['pending_classification']; ?>;
            <?php unset($_SESSION['pending_classification']); ?>
            
            setTimeout(function() {
                showNotification('Analyzing your complaint priority...', 'info');
                fetch('../ajax/classify-complaint.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({complaint_id: pendingComplaintId})
                })
                .then(function(response) { return response.json(); })
                .then(function(data) {
                    if (data.success) {
                        showNotification('Complaint classified as ' + data.priority.toUpperCase() + ' priority (' + Math.round(data.confidence * 100) + '% confidence)', 'success');
                    }
                })
                .catch(function(error) { console.error('Classification error:', error); });
            }, 500);
        <?php endif; ?>

        <?php if (isset($_GET['success']) && $_GET['success'] == 'complaint_submitted'): ?>
            showNotification('✓ Your complaint has been submitted successfully!', 'success');
        <?php endif; ?>

        function showNotification(message, type) {
            // Remove existing notifications
            var existingNotifications = document.querySelectorAll('.notification');
            for (var i = 0; i < existingNotifications.length; i++) {
                existingNotifications[i].remove();
            }
            
            type = type || 'info';
            
            var notification = document.createElement('div');
            notification.className = 'notification ' + type;
            notification.innerHTML = '<div class="notification-content"><span>' + message + '</span><button type="button">×</button></div>';
            
            document.body.appendChild(notification);
            
            // Add close button functionality
            var closeBtn = notification.querySelector('button');
            if (closeBtn) {
                closeBtn.addEventListener('click', function() {
                    notification.remove();
                });
            }
            
            // Auto remove after 5 seconds
            setTimeout(function() { 
                if (notification.parentElement) {
                    notification.style.opacity = '0';
                    notification.style.transform = 'translateX(100%)';
                    setTimeout(function() {
                        if (notification.parentElement) {
                            notification.remove();
                        }
                    }, 300);
                }
            }, 5000);
        }
    </script>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>