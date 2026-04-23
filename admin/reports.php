<?php
// admin/reports.php - Enhanced PowerBI-Style Dashboard with Working Export
require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/Complaint.php';
require_once '../classes/Category.php';
require_once '../classes/User.php';
require_once '../classes/Feedback.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$complaint = new Complaint($db);
$category = new Category($db);
$user = new User($db);
$feedback = new Feedback($db);

$auth->requireAdmin();

// Get date range from request
$start_date = $_GET['start_date'] ?? date('Y-m-01', strtotime('-6 months'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Handle Excel Export
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="CMS_Report_' . date('Y-m-d') . '.csv"');
    
    // Build date condition for export queries
    $date_condition = "";
    $date_params = [];
    if ($start_date && $end_date) {
        $date_condition = " AND DATE(comp.created_at) BETWEEN :start_date AND :end_date ";
        $date_params = ['start_date' => $start_date, 'end_date' => $end_date];
    }
    
    // Get all data for export
    $stats_query = "SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
        SUM(CASE WHEN status = 'work_in_progress' THEN 1 ELSE 0 END) as work_in_progress,
        SUM(CASE WHEN status = 'unresolved' THEN 1 ELSE 0 END) as unresolved
    FROM complaints comp
    WHERE 1=1 " . ($date_condition ? str_replace('comp.', '', $date_condition) : "");
    
    $stmt = $db->prepare($stats_query);
    if ($date_params) {
        foreach ($date_params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
    }
    $stmt->execute();
    $export_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get categories
    $category_query = "SELECT 
        c.name, c.priority,
        COALESCE(COUNT(comp.id), 0) as total,
        COALESCE(SUM(CASE WHEN comp.status = 'resolved' THEN 1 ELSE 0 END), 0) as resolved,
        COALESCE(SUM(CASE WHEN comp.status = 'work_in_progress' THEN 1 ELSE 0 END), 0) as in_progress,
        COALESCE(SUM(CASE WHEN comp.status = 'unresolved' THEN 1 ELSE 0 END), 0) as unresolved
    FROM categories c
    LEFT JOIN complaints comp ON c.id = comp.category_id
    WHERE c.is_active = 1
    GROUP BY c.id, c.name, c.priority
    ORDER BY total DESC";
    
    $stmt = $db->prepare($category_query);
    $stmt->execute();
    $export_categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get departments
    $dept_query = "SELECT 
        u.department,
        COUNT(DISTINCT u.id) as users,
        COUNT(c.id) as total_complaints,
        SUM(CASE WHEN c.status = 'resolved' THEN 1 ELSE 0 END) as resolved,
        SUM(CASE WHEN c.status = 'work_in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN c.status = 'unresolved' THEN 1 ELSE 0 END) as unresolved
    FROM users u
    LEFT JOIN complaints c ON u.id = c.user_id
    WHERE u.role = 'user'
    GROUP BY u.department
    HAVING total_complaints > 0
    ORDER BY total_complaints DESC";
    
    $stmt = $db->prepare($dept_query);
    $stmt->execute();
    $export_depts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all complaints
    $complaints_query = "SELECT 
        c.id, c.title, c.status, c.created_at, c.resolved_at,
        u.name as user_name, u.department,
        cat.name as category_name
    FROM complaints c
    LEFT JOIN users u ON c.user_id = u.id
    LEFT JOIN categories cat ON c.category_id = cat.id
    ORDER BY c.created_at DESC";
    
    $stmt = $db->prepare($complaints_query);
    $stmt->execute();
    $export_complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for Excel UTF-8 recognition
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Title and Header
    fputcsv($output, ['COMPLAINT MANAGEMENT SYSTEM - COMPREHENSIVE REPORT']);
    fputcsv($output, ['Report Generated:', date('Y-m-d H:i:s')]);
    fputcsv($output, ['Date Range:', $start_date . ' to ' . $end_date]);
    fputcsv($output, []);
    
    // Executive Summary
    fputcsv($output, ['EXECUTIVE SUMMARY']);
    fputcsv($output, ['Metric', 'Value']);
    fputcsv($output, ['Total Complaints', $export_stats['total']]);
    fputcsv($output, ['Resolved Complaints', $export_stats['resolved']]);
    fputcsv($output, ['Work in Progress', $export_stats['work_in_progress']]);
    fputcsv($output, ['Unresolved', $export_stats['unresolved']]);
    
    $resolution_rate = $export_stats['total'] > 0 
        ? round(($export_stats['resolved'] / $export_stats['total']) * 100, 1) 
        : 0;
    fputcsv($output, ['Resolution Rate', $resolution_rate . '%']);
    fputcsv($output, []);
    
    // Category Analysis
    fputcsv($output, ['CATEGORY-WISE ANALYSIS']);
    fputcsv($output, ['Category', 'Priority', 'Total', 'Resolved', 'In Progress', 'Unresolved']);
    foreach($export_categories as $cat) {
        fputcsv($output, [
            $cat['name'],
            $cat['priority'],
            $cat['total'],
            $cat['resolved'],
            $cat['in_progress'],
            $cat['unresolved']
        ]);
    }
    fputcsv($output, []);
    
    // Department Analysis
    fputcsv($output, ['DEPARTMENT-WISE ANALYSIS']);
    fputcsv($output, ['Department', 'Users', 'Total Complaints', 'Resolved', 'In Progress', 'Unresolved']);
    foreach($export_depts as $dept) {
        fputcsv($output, [
            $dept['department'],
            $dept['users'],
            $dept['total_complaints'],
            $dept['resolved'],
            $dept['in_progress'],
            $dept['unresolved']
        ]);
    }
    fputcsv($output, []);
    
    // Detailed Complaints Log
    fputcsv($output, ['DETAILED COMPLAINTS LOG']);
    fputcsv($output, ['ID', 'Title', 'User', 'Department', 'Category', 'Status', 'Created Date', 'Resolved Date']);
    foreach($export_complaints as $comp) {
        fputcsv($output, [
            $comp['id'],
            $comp['title'],
            $comp['user_name'] ?? 'N/A',
            $comp['department'] ?? 'N/A',
            $comp['category_name'] ?? 'N/A',
            $comp['status'],
            $comp['created_at'],
            $comp['resolved_at'] ?? 'N/A'
        ]);
    }
    
    fclose($output);
    exit;
}

// Build date condition for queries
$date_condition = "";
$date_params = [];
if ($start_date && $end_date) {
    $date_condition = " AND DATE(comp.created_at) BETWEEN :start_date AND :end_date ";
    $date_params = ['start_date' => $start_date, 'end_date' => $end_date];
}

// Get overall statistics with date filter
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
    SUM(CASE WHEN status = 'work_in_progress' THEN 1 ELSE 0 END) as work_in_progress,
    SUM(CASE WHEN status = 'unresolved' THEN 1 ELSE 0 END) as unresolved
FROM complaints comp
WHERE 1=1 " . ($date_condition ? str_replace('comp.', '', $date_condition) : "");

$stmt = $db->prepare($stats_query);
if ($date_params) {
    foreach ($date_params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
}
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$feedback_stats = $feedback->getAverageRating();
$all_users = $user->getAllUsers();

// Get performance metrics with date filter
$performance_query = "SELECT 
    COUNT(*) as total_complaints,
    SUM(CASE WHEN is_registered = 1 THEN 1 ELSE 0 END) as registered_complaints,
    AVG(CASE 
        WHEN status = 'resolved' AND registered_at IS NOT NULL 
        THEN TIMESTAMPDIFF(HOUR, registered_at, resolved_at) 
    END) as avg_resolution_hours,
    SUM(CASE 
        WHEN status = 'resolved' AND registered_at IS NOT NULL 
        AND TIMESTAMPDIFF(HOUR, registered_at, resolved_at) <= 48 
        THEN 1 ELSE 0 
    END) as on_time_resolutions
FROM complaints
WHERE 1=1 " . ($date_condition ? str_replace('comp.', '', $date_condition) : "");

$stmt = $db->prepare($performance_query);
if ($date_params) {
    foreach ($date_params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
}
$stmt->execute();
$performance = $stmt->fetch(PDO::FETCH_ASSOC);

// Calculate metrics
$avg_resolution_hours = $performance['avg_resolution_hours'] ?? 0;
$avg_resolution_display = $avg_resolution_hours > 24 
    ? round($avg_resolution_hours / 24, 1) . ' days' 
    : round($avg_resolution_hours) . ' hours';

$registration_rate = $performance['total_complaints'] > 0 
    ? round(($performance['registered_complaints'] / $performance['total_complaints']) * 100, 1) 
    : 0;

$on_time_resolutions = $performance['on_time_resolutions'] ?? 0;
$total_resolved = $stats['resolved'] ?? 0;
$on_time_percentage = $total_resolved > 0 
    ? round(($on_time_resolutions / $total_resolved) * 100, 1) 
    : 0;

$total_complaints = $stats['total'] ?? 0;
$resolved_complaints = $stats['resolved'] ?? 0;
$resolution_rate = $total_complaints > 0 
    ? round(($resolved_complaints / $total_complaints) * 100, 0) 
    : 0;

// Get categories with complaint counts
$category_query = "SELECT 
    c.id, c.name, c.priority,
    COALESCE(COUNT(comp.id), 0) as total,
    COALESCE(SUM(CASE WHEN comp.status = 'resolved' THEN 1 ELSE 0 END), 0) as resolved,
    COALESCE(SUM(CASE WHEN comp.status = 'work_in_progress' THEN 1 ELSE 0 END), 0) as in_progress,
    COALESCE(SUM(CASE WHEN comp.status = 'unresolved' THEN 1 ELSE 0 END), 0) as unresolved,
    COALESCE(AVG(CASE 
        WHEN comp.status = 'resolved' AND comp.registered_at IS NOT NULL 
        THEN TIMESTAMPDIFF(HOUR, comp.registered_at, comp.resolved_at) 
    END), 0) as avg_resolution_hours,
    COALESCE(SUM(CASE WHEN comp.is_registered = 1 THEN 1 ELSE 0 END), 0) as registered_count,
    ROUND(COALESCE(AVG(CASE WHEN comp.status = 'resolved' THEN 100 ELSE 0 END), 0), 1) as resolution_rate
FROM categories c
LEFT JOIN complaints comp ON c.id = comp.category_id " . 
    ($date_condition ? " AND DATE(comp.created_at) BETWEEN :start_date AND :end_date " : "") . "
WHERE c.is_active = 1
GROUP BY c.id, c.name, c.priority
ORDER BY total DESC, c.name ASC";

$stmt = $db->prepare($category_query);
if ($date_params) {
    foreach ($date_params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
}
$stmt->execute();
$category_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get complaints by user (top 10 for display)
$user_complaints_query = "SELECT 
    u.id, u.name, u.department, u.email,
    COUNT(c.id) as total_complaints,
    SUM(CASE WHEN c.status = 'resolved' THEN 1 ELSE 0 END) as resolved,
    SUM(CASE WHEN c.status = 'work_in_progress' THEN 1 ELSE 0 END) as in_progress,
    SUM(CASE WHEN c.status = 'unresolved' THEN 1 ELSE 0 END) as unresolved,
    AVG(CASE 
        WHEN c.status = 'resolved' AND c.registered_at IS NOT NULL 
        THEN TIMESTAMPDIFF(HOUR, c.registered_at, c.resolved_at) 
    END) as avg_resolution_hours
FROM users u
LEFT JOIN complaints c ON u.id = c.user_id " . 
    ($date_condition ? " AND DATE(c.created_at) BETWEEN :start_date AND :end_date " : "") . "
WHERE u.role = 'user'
GROUP BY u.id, u.name, u.department, u.email
HAVING total_complaints > 0
ORDER BY total_complaints DESC
LIMIT 10";

$stmt = $db->prepare($user_complaints_query);
if ($date_params) {
    foreach ($date_params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
}
$stmt->execute();
$user_complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get complaints by department
$dept_complaints_query = "SELECT 
    u.department,
    COUNT(DISTINCT u.id) as users,
    COUNT(c.id) as total_complaints,
    SUM(CASE WHEN c.status = 'resolved' THEN 1 ELSE 0 END) as resolved,
    SUM(CASE WHEN c.status = 'work_in_progress' THEN 1 ELSE 0 END) as in_progress,
    SUM(CASE WHEN c.status = 'unresolved' THEN 1 ELSE 0 END) as unresolved,
    AVG(CASE 
        WHEN c.status = 'resolved' AND c.registered_at IS NOT NULL 
        THEN TIMESTAMPDIFF(HOUR, c.registered_at, c.resolved_at) 
    END) as avg_resolution_hours
FROM users u
LEFT JOIN complaints c ON u.id = c.user_id " . 
    ($date_condition ? " AND DATE(c.created_at) BETWEEN :start_date AND :end_date " : "") . "
WHERE u.role = 'user'
GROUP BY u.department
HAVING total_complaints > 0
ORDER BY total_complaints DESC";

$stmt = $db->prepare($dept_complaints_query);
if ($date_params) {
    foreach ($date_params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
}
$stmt->execute();
$dept_complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get efficiency metrics
$efficiency_query = "SELECT 
    DATE_FORMAT(created_at, '%b %Y') as month,
    COUNT(*) as total,
    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
    SUM(CASE WHEN status = 'unresolved' THEN 1 ELSE 0 END) as unresolved,
    SUM(CASE WHEN status = 'work_in_progress' THEN 1 ELSE 0 END) as in_progress,
    AVG(CASE 
        WHEN status = 'resolved' AND registered_at IS NOT NULL 
        THEN TIMESTAMPDIFF(HOUR, registered_at, resolved_at) 
    END) as avg_resolution_hours
FROM complaints
WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
GROUP BY YEAR(created_at), MONTH(created_at)
ORDER BY MIN(created_at) DESC
LIMIT 6";

$stmt = $db->prepare($efficiency_query);
$stmt->execute();
$efficiency_data = array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC));

// Get resolution time trends
$daily_resolution_query = "SELECT 
    DATE(resolved_at) as date,
    DATE_FORMAT(resolved_at, '%d %b') as date_label,
    AVG(TIMESTAMPDIFF(HOUR, registered_at, resolved_at)) as avg_hours,
    COUNT(*) as resolved_count
FROM complaints
WHERE status = 'resolved' 
    AND registered_at IS NOT NULL 
    AND resolved_at IS NOT NULL
    AND resolved_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
GROUP BY DATE(resolved_at)
ORDER BY date";

$stmt = $db->prepare($daily_resolution_query);
$stmt->execute();
$daily_resolution = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get weekly trends
$weekly_query = "SELECT 
    DATE_FORMAT(MIN(created_at), '%d %b') as week_start,
    COUNT(*) as total,
    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved
FROM complaints
WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 WEEK)
GROUP BY YEARWEEK(created_at)
ORDER BY MIN(created_at) DESC
LIMIT 12";

$stmt = $db->prepare($weekly_query);
$stmt->execute();
$weekly_trends = array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC));

// Get monthly trends
$monthly_query = "SELECT 
    DATE_FORMAT(created_at, '%b %Y') as month_name,
    COUNT(*) as total,
    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
    SUM(CASE WHEN is_registered = 1 THEN 1 ELSE 0 END) as registered
FROM complaints
WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) " . 
    ($date_condition ? " AND DATE(created_at) BETWEEN :start_date AND :end_date " : "") . "
GROUP BY YEAR(created_at), MONTH(created_at)
ORDER BY MIN(created_at) DESC
LIMIT 12";

$stmt = $db->prepare($monthly_query);
if ($date_params) {
    foreach ($date_params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
}
$stmt->execute();
$monthly_trends = array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Dashboard - PowerBI Style CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* PowerBI-Style Dashboard */
        body {
            background: #f0f2f5;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        
        .main-content {
            padding: 0;
            background: transparent;
            max-width: 100%;
        }
        
        /* Dashboard Header */
        .dashboard-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.2);
        }
        
        .dashboard-header h1 {
            font-size: 2rem;
            font-weight: 300;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .dashboard-header .subtitle {
            opacity: 0.9;
            font-size: 0.95rem;
        }
        
        /* Filter Bar */
        .filter-bar {
            background: white;
            padding: 1rem 2rem;
            margin: -1rem 2rem 1.5rem;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
            position: relative;
            z-index: 10;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            flex: 1;
            min-width: 150px;
            max-width: 200px;
        }
        
        .filter-group label {
            font-size: 0.75rem;
            color: #718096;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }
        
        .filter-group input {
            padding: 0.5rem;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            font-size: 0.9rem;
            transition: all 0.3s;
        }
        
        .filter-group input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            outline: none;
        }
        
        /* KPI Cards */
        .kpi-section {
            padding: 0 2rem;
            margin-bottom: 2rem;
        }
        
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .kpi-card {
            background: white;
            padding: 1.75rem;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            position: relative;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .kpi-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .kpi-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(180deg, #667eea, #764ba2);
        }
        
        .kpi-card.success::before {
            background: linear-gradient(180deg, #48bb78, #38a169);
        }
        
        .kpi-card.warning::before {
            background: linear-gradient(180deg, #ed8936, #dd6b20);
        }
        
        .kpi-card.danger::before {
            background: linear-gradient(180deg, #fc8181, #f56565);
        }
        
        .kpi-icon {
            position: absolute;
            right: 1.5rem;
            top: 1.5rem;
            font-size: 2rem;
            opacity: 0.15;
        }
        
        .kpi-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: #2d3748;
            margin: 0.5rem 0;
            line-height: 1;
        }
        
        .kpi-label {
            font-size: 0.75rem;
            color: #718096;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }
        
        .kpi-trend {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.75rem;
            font-size: 0.85rem;
        }
        
        .trend-up {
            color: #48bb78;
        }
        
        .trend-down {
            color: #f56565;
        }
        
        /* Chart Containers */
        .charts-section {
            padding: 0 2rem;
        }
        
        .chart-grid {
            display: grid;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .chart-grid-2 {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .chart-grid-3 {
            grid-template-columns: repeat(3, 1fr);
        }
        
        .chart-full {
            grid-column: 1 / -1;
        }
        
        .chart-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            position: relative;
        }
        
        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .chart-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2d3748;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .chart-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .chart-action-btn {
            padding: 0.4rem 0.8rem;
            background: #f7fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            font-size: 0.75rem;
            color: #4a5568;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .chart-action-btn:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .chart-container {
            position: relative;
            height: 400px;
        }
        
        .chart-container-medium {
            height: 300px;
        }
        
        .chart-container-large {
            height: 500px;
        }
        
        /* Data Tables */
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table thead {
            background: #f7fafc;
        }
        
        .data-table th {
            padding: 0.75rem;
            text-align: left;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #718096;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .data-table td {
            padding: 0.75rem;
            font-size: 0.9rem;
            color: #4a5568;
            border-bottom: 1px solid #f7fafc;
        }
        
        .data-table tbody tr {
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .data-table tbody tr:hover {
            background: #f7fafc;
        }
        
        /* Progress Bars */
        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 0.5rem;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea, #764ba2);
            border-radius: 10px;
            transition: width 1s ease;
        }
        
        /* Badges */
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .badge-primary {
            background: #edf2ff;
            color: #667eea;
        }
        
        .badge-success {
            background: #d4f8e8;
            color: #38a169;
        }
        
        .badge-warning {
            background: #fef5e7;
            color: #dd6b20;
        }
        
        .badge-danger {
            background: #fee;
            color: #f56565;
        }
        
        /* Export Actions */
        .export-actions {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            z-index: 100;
        }
        
        .export-btn {
            padding: 1rem;
            background: white;
            border-radius: 50%;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 50px;
            height: 50px;
        }
        
        .export-btn:hover {
            transform: scale(1.1);
            background: #667eea;
            color: white;
        }
        
        /* Responsive Design */
        @media (max-width: 1200px) {
            .chart-grid-3 {
                grid-template-columns: 1fr;
            }
            
            .chart-grid-2 {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .kpi-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-bar {
                flex-direction: column;
                align-items: stretch;
            }
            
            .dashboard-header {
                padding: 1rem;
            }
            
            .kpi-section,
            .charts-section {
                padding: 0 1rem;
            }
        }
        
        @media print {
            .sidebar,
            .header,
            .filter-bar,
            .export-actions {
                display: none !important;
            }
            
            .chart-card {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <!-- Dashboard Header -->
            <div class="dashboard-header">
                <h1>
                    <i class="fas fa-chart-line"></i>
                    Analytics Dashboard
                </h1>
                <div class="subtitle">
                    Real-time complaint management insights and performance metrics
                </div>
            </div>
            
            <!-- Filter Bar -->
            <div class="filter-bar">
                <form method="GET" action="" style="display: flex; gap: 1rem; align-items: flex-end; width: 100%;">
                    <div class="filter-group">
                        <label>Start Date</label>
                        <input type="date" name="start_date" id="startDate" value="<?php echo $start_date; ?>">
                    </div>
                    <div class="filter-group">
                        <label>End Date</label>
                        <input type="date" name="end_date" id="endDate" value="<?php echo $end_date; ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <a href="?" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                </form>
            </div>
            
            <!-- KPI Section -->
            <div class="kpi-section">
                <div class="kpi-grid">
                    <div class="kpi-card">
                        <i class="fas fa-clipboard-list kpi-icon"></i>
                        <div class="kpi-label">Total Complaints</div>
                        <div class="kpi-value" data-target="<?php echo $total_complaints; ?>">0</div>
                        <div class="kpi-trend trend-up">
                            <i class="fas fa-arrow-up"></i>
                            <span><?php echo $registration_rate; ?>% registered</span>
                        </div>
                    </div>
                    
                    <div class="kpi-card <?php echo $resolution_rate > 70 ? 'success' : 'warning'; ?>">
                        <i class="fas fa-check-circle kpi-icon"></i>
                        <div class="kpi-label">Resolution Rate</div>
                        <div class="kpi-value"><?php echo $resolution_rate; ?>%</div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $resolution_rate; ?>%"></div>
                        </div>
                    </div>
                    
                    <div class="kpi-card">
                        <i class="fas fa-clock kpi-icon"></i>
                        <div class="kpi-label">Avg Resolution Time</div>
                        <div class="kpi-value"><?php echo $avg_resolution_display; ?></div>
                        <div class="kpi-trend <?php echo $on_time_percentage > 80 ? 'trend-up' : 'trend-down'; ?>">
                            <i class="fas fa-<?php echo $on_time_percentage > 80 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                            <span><?php echo $on_time_percentage; ?>% on-time</span>
                        </div>
                    </div>
                    
                    <div class="kpi-card">
                        <i class="fas fa-star kpi-icon"></i>
                        <div class="kpi-label">User Satisfaction</div>
                        <div class="kpi-value"><?php echo number_format($feedback_stats['avg_rating'] ?? 0, 1); ?>/5</div>
                        <div class="kpi-trend">
                            <?php 
                            $rating = $feedback_stats['avg_rating'] ?? 0;
                            for($i = 1; $i <= 5; $i++) {
                                echo $i <= $rating ? '<i class="fas fa-star" style="color: #f6ad55;"></i>' : '<i class="far fa-star" style="color: #cbd5e0;"></i>';
                            }
                            ?>
                        </div>
                    </div>
                    
                    <div class="kpi-card">
                        <i class="fas fa-users kpi-icon"></i>
                        <div class="kpi-label">Active Users</div>
                        <div class="kpi-value" data-target="<?php echo count($all_users); ?>">0</div>
                        <div class="kpi-trend">
                            <span><?php echo count($dept_complaints); ?> departments</span>
                        </div>
                    </div>
                    
                    <div class="kpi-card <?php echo $performance['registered_complaints'] > 0 ? 'success' : 'danger'; ?>">
                        <i class="fas fa-file-alt kpi-icon"></i>
                        <div class="kpi-label">Registered Complaints</div>
                        <div class="kpi-value"><?php echo $performance['registered_complaints'] ?? 0; ?></div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $registration_rate; ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Charts Section -->
            <div class="charts-section">
                <!-- Primary Charts Row -->
                <div class="chart-grid chart-grid-2">
                    <!-- 1. Complaints by Category -->
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3 class="chart-title">
                                <i class="fas fa-tags"></i>
                                Complaints by Category
                            </h3>
                            <div class="chart-actions">
                                <button class="chart-action-btn" onclick="toggleChartType('categoryChart', 'bar')">Bar</button>
                                <button class="chart-action-btn" onclick="toggleChartType('categoryChart', 'pie')">Pie</button>
                                <button class="chart-action-btn" onclick="toggleChartType('categoryChart', 'doughnut')">Donut</button>
                            </div>
                        </div>
                        <div class="chart-container">
                            <canvas id="categoryChart"></canvas>
                        </div>
                    </div>
                    
                    <!-- 2. Complaints by User - HORIZONTAL BAR ONLY -->
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3 class="chart-title">
                                <i class="fas fa-user-chart"></i>
                                Top Users by Complaints
                            </h3>
                        </div>
                        <div class="chart-container">
                            <canvas id="userChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Second Row Charts -->
                <div class="chart-grid chart-grid-2">
                    <!-- 3. Complaints by Department -->
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3 class="chart-title">
                                <i class="fas fa-building"></i>
                                Complaints by Department
                            </h3>
                            <div class="chart-actions">
                                <button class="chart-action-btn" onclick="toggleChartType('deptChart', 'bar')">Bar</button>
                                <button class="chart-action-btn" onclick="toggleChartType('deptChart', 'pie')">Pie</button>
                                <button class="chart-action-btn" onclick="toggleChartType('deptChart', 'doughnut')">Donut</button>
                            </div>
                        </div>
                        <div class="chart-container">
                            <canvas id="deptChart"></canvas>
                        </div>
                    </div>
                    
                    <!-- 4. Average Resolution Time -->
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3 class="chart-title">
                                <i class="fas fa-history"></i>
                                Average Resolution Time Trend
                            </h3>
                            <div class="chart-actions">
                                <button class="chart-action-btn" onclick="toggleChartType('resolutionTimeChart', 'line')">Line</button>
                                <button class="chart-action-btn" onclick="toggleChartType('resolutionTimeChart', 'bar')">Bar</button>
                            </div>
                        </div>
                        <div class="chart-container">
                            <canvas id="resolutionTimeChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- General Resolution Efficiency -->
                <div class="chart-grid">
                    <div class="chart-card chart-full">
                        <div class="chart-header">
                            <h3 class="chart-title">
                                <i class="fas fa-tachometer-alt"></i>
                                Resolution Efficiency Overview
                            </h3>
                        </div>
                        <div class="chart-container-large">
                            <canvas id="efficiencyChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Monthly Trends Full Width -->
                <div class="chart-grid">
                    <div class="chart-card chart-full">
                        <div class="chart-header">
                            <h3 class="chart-title">
                                <i class="fas fa-calendar-alt"></i>
                                Monthly Complaint Trends (12 Months)
                            </h3>
                        </div>
                        <div class="chart-container-large">
                            <canvas id="monthlyTrendsChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Additional Analytics Row -->
                <div class="chart-grid chart-grid-2">
                    <!-- Status Distribution -->
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3 class="chart-title">
                                <i class="fas fa-chart-pie"></i>
                                Status Distribution
                            </h3>
                        </div>
                        <div class="chart-container-medium">
                            <canvas id="statusDistributionChart"></canvas>
                        </div>
                    </div>
                    
                    <!-- Weekly Trends -->
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3 class="chart-title">
                                <i class="fas fa-calendar-week"></i>
                                Weekly Trends
                            </h3>
                        </div>
                        <div class="chart-container-medium">
                            <canvas id="weeklyTrendsChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Department Analysis Table -->
                <div class="chart-grid">
                    <div class="chart-card chart-full">
                        <div class="chart-header">
                            <h3 class="chart-title">
                                <i class="fas fa-table"></i>
                                Department-wise Performance Analysis
                            </h3>
                            <div class="chart-actions">
                                <button class="chart-action-btn" onclick="exportTableToCSV('deptTable')">
                                    <i class="fas fa-download"></i> Export
                                </button>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="data-table" id="deptTable">
                                <thead>
                                    <tr>
                                        <th>Department</th>
                                        <th>Users</th>
                                        <th>Total Complaints</th>
                                        <th>Resolved</th>
                                        <th>In Progress</th>
                                        <th>Unresolved</th>
                                        <th>Avg Resolution (Hours)</th>
                                        <th>Performance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($dept_complaints as $dept): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($dept['department']); ?></strong>
                                            </td>
                                            <td><?php echo $dept['users']; ?></td>
                                            <td>
                                                <span class="badge badge-primary"><?php echo $dept['total_complaints']; ?></span>
                                            </td>
                                            <td><?php echo $dept['resolved']; ?></td>
                                            <td><?php echo $dept['in_progress']; ?></td>
                                            <td><?php echo $dept['unresolved']; ?></td>
                                            <td>
                                                <?php 
                                                $hours = $dept['avg_resolution_hours'] ?? 0;
                                                echo $hours > 0 ? round($hours) . ' hrs' : 'N/A';
                                                ?>
                                            </td>
                                            <td>
                                                <?php
                                                $dept_resolution_rate = $dept['total_complaints'] > 0 
                                                    ? round(($dept['resolved'] / $dept['total_complaints']) * 100) 
                                                    : 0;
                                                
                                                $performance = $dept_resolution_rate >= 80 ? 'Excellent' : 
                                                              ($dept_resolution_rate >= 60 ? 'Good' : 
                                                              ($dept_resolution_rate >= 40 ? 'Average' : 'Needs Improvement'));
                                                
                                                $badgeClass = $performance == 'Excellent' ? 'success' : 
                                                             ($performance == 'Good' ? 'primary' : 
                                                             ($performance == 'Average' ? 'warning' : 'danger'));
                                                ?>
                                                <span class="badge badge-<?php echo $badgeClass; ?>">
                                                    <?php echo $performance; ?> (<?php echo $dept_resolution_rate; ?>%)
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Export Actions -->
            <div class="export-actions">
                <div class="export-btn" onclick="window.print()" title="Print Report">
                    <i class="fas fa-print"></i>
                </div>
                <div class="export-btn" onclick="window.location.href='?export=excel&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>'" title="Export to Excel">
                    <i class="fas fa-file-excel"></i>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Chart instances storage
        let chartInstances = {};
        
        // Define category-specific colors
        const categoryColors = {
            'Administrator': '#DC143C',
            'Finance': '#32CD32',
            'IT Support': '#1E90FF',
            'Maintenance': '#FF8C00',
            'Security': '#4B0082',
            'HR': '#FF1493',
            'Operations': '#00CED1',
            'Legal': '#8B4513',
            'Marketing': '#FFD700',
            'Sales': '#9370DB'
        };
        
        // Department colors
        const deptColors = {
            'IT': '#1E90FF',
            'HR': '#FF1493',
            'Finance': '#32CD32',
            'Operations': '#00CED1',
            'Marketing': '#FFD700',
            'Sales': '#9370DB',
            'Admin': '#DC143C',
            'Support': '#FF8C00',
            'Legal': '#8B4513',
            'Research': '#4B0082'
        };
        
        // Chart color palette
        const chartColors = {
            primary: '#667eea',
            secondary: '#764ba2',
            success: '#48bb78',
            warning: '#ed8936',
            danger: '#fc8181',
            info: '#4299e1',
            palette: [
                '#FF6B6B', '#4ECDC4', '#45B7D1', '#96CEB4', '#FFEAA7',
                '#DDA0DD', '#98D8C8', '#FFA07A', '#20B2AA', '#87CEEB'
            ]
        };
        
        // Initialize all charts
        document.addEventListener('DOMContentLoaded', function() {
            initializeKPIAnimations();
            initializeCategoryChart();
            initializeUserChart();
            initializeDeptChart();
            initializeEfficiencyChart();
            initializeResolutionTimeChart();
            initializeMonthlyTrendsChart();
            initializeStatusChart();
            initializeWeeklyTrendsChart();
        });
        
        // 1. COMPLAINTS BY CATEGORY CHART
        function initializeCategoryChart() {
            const ctx = document.getElementById('categoryChart').getContext('2d');
            const categoryData = <?php echo json_encode($category_stats); ?>;
            
            const backgroundColors = categoryData.map(c => {
                return categoryColors[c.name] || '#' + Math.floor(Math.random()*16777215).toString(16);
            });
            
            chartInstances.categoryChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: categoryData.map(c => c.name),
                    datasets: [{
                        label: 'Total Complaints',
                        data: categoryData.map(c => parseInt(c.total)),
                        backgroundColor: backgroundColors,
                        borderColor: backgroundColors,
                        borderWidth: 2,
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0,0,0,0.9)',
                            callbacks: {
                                afterLabel: function(context) {
                                    const category = categoryData[context.dataIndex];
                                    return [
                                        `Resolved: ${category.resolved}`,
                                        `In Progress: ${category.in_progress}`,
                                        `Resolution Rate: ${category.resolution_rate}%`
                                    ];
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
        
        // 2. COMPLAINTS BY USER CHART - HORIZONTAL BAR ONLY
        function initializeUserChart() {
            const ctx = document.getElementById('userChart').getContext('2d');
            const userData = <?php echo json_encode($user_complaints); ?>;
            
            if (!userData || userData.length === 0) {
                console.log('No user data available');
                return;
            }
            
            chartInstances.userChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: userData.map(u => u.name ? u.name.split(' ')[0] : 'Unknown'),
                    datasets: [{
                        label: 'Total Complaints',
                        data: userData.map(u => parseInt(u.total_complaints) || 0),
                        backgroundColor: chartColors.palette,
                        borderRadius: 6
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                title: function(context) {
                                    return userData[context[0].dataIndex].name || 'Unknown User';
                                },
                                afterLabel: function(context) {
                                    const user = userData[context.dataIndex];
                                    return [
                                        `Department: ${user.department || 'N/A'}`,
                                        `Resolved: ${user.resolved || 0}`,
                                        `In Progress: ${user.in_progress || 0}`,
                                        `Unresolved: ${user.unresolved || 0}`
                                    ];
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });
        }
        
        // 3. COMPLAINTS BY DEPARTMENT CHART
        function initializeDeptChart() {
            const ctx = document.getElementById('deptChart').getContext('2d');
            const deptData = <?php echo json_encode($dept_complaints); ?>;
            
            const backgroundColors = deptData.map(d => {
                return deptColors[d.department] || '#' + Math.floor(Math.random()*16777215).toString(16);
            });
            
            chartInstances.deptChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: deptData.map(d => d.department),
                    datasets: [{
                        label: 'Total Complaints',
                        data: deptData.map(d => parseInt(d.total_complaints)),
                        backgroundColor: backgroundColors,
                        borderColor: backgroundColors,
                        borderWidth: 2,
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0,0,0,0.9)',
                            callbacks: {
                                afterLabel: function(context) {
                                    const dept = deptData[context.dataIndex];
                                    const resolutionRate = dept.total_complaints > 0 
                                        ? Math.round((dept.resolved / dept.total_complaints) * 100) 
                                        : 0;
                                    return [
                                        `Users: ${dept.users}`,
                                        `Resolved: ${dept.resolved}`,
                                        `In Progress: ${dept.in_progress}`,
                                        `Resolution Rate: ${resolutionRate}%`
                                    ];
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
        
        // 4. GENERAL RESOLUTION EFFICIENCY CHART
        function initializeEfficiencyChart() {
            const ctx = document.getElementById('efficiencyChart').getContext('2d');
            const efficiencyData = <?php echo json_encode($efficiency_data); ?>;
            
            chartInstances.efficiencyChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: efficiencyData.map(e => e.month),
                    datasets: [{
                        label: 'Total Complaints',
                        data: efficiencyData.map(e => parseInt(e.total)),
                        borderColor: '#FF6B6B',
                        backgroundColor: 'rgba(255, 107, 107, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        yAxisID: 'y'
                    }, {
                        label: 'Resolved',
                        data: efficiencyData.map(e => parseInt(e.resolved)),
                        borderColor: '#4ECDC4',
                        backgroundColor: 'rgba(78, 205, 196, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        yAxisID: 'y'
                    }, {
                        label: 'Resolution Rate (%)',
                        data: efficiencyData.map(e => {
                            return e.total > 0 ? Math.round((e.resolved / e.total) * 100) : 0;
                        }),
                        borderColor: '#45B7D1',
                        backgroundColor: 'rgba(69, 183, 209, 0.1)',
                        borderWidth: 3,
                        fill: false,
                        tension: 0.4,
                        yAxisID: 'y1'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        tooltip: {
                            callbacks: {
                                afterLabel: function(context) {
                                    if (context.datasetIndex === 2) return [];
                                    const data = efficiencyData[context.dataIndex];
                                    const rate = data.total > 0 ? Math.round((data.resolved / data.total) * 100) : 0;
                                    return [
                                        `In Progress: ${data.in_progress}`,
                                        `Unresolved: ${data.unresolved}`,
                                        `Efficiency: ${rate}%`
                                    ];
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Number of Complaints'
                            }
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            beginAtZero: true,
                            max: 100,
                            grid: {
                                drawOnChartArea: false
                            },
                            title: {
                                display: true,
                                text: 'Resolution Rate (%)'
                            },
                            ticks: {
                                callback: function(value) {
                                    return value + '%';
                                }
                            }
                        }
                    }
                }
            });
        }
        
        // 5. AVERAGE RESOLUTION TIME CHART
        function initializeResolutionTimeChart() {
            const ctx = document.getElementById('resolutionTimeChart').getContext('2d');
            const resolutionData = <?php echo json_encode($daily_resolution); ?>;
            
            if (resolutionData && resolutionData.length > 0) {
                chartInstances.resolutionTimeChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: resolutionData.map(r => r.date_label),
                        datasets: [{
                            label: 'Average Resolution Time (Hours)',
                            data: resolutionData.map(r => Math.round(parseFloat(r.avg_hours) || 0)),
                            borderColor: '#45B7D1',
                            backgroundColor: 'rgba(69, 183, 209, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4,
                            pointRadius: 4,
                            pointBackgroundColor: '#45B7D1',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top'
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return `Avg Time: ${context.parsed.y} hours`;
                                    },
                                    afterLabel: function(context) {
                                        const data = resolutionData[context.dataIndex];
                                        return `Resolved: ${data.resolved_count} complaints`;
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: 'Hours'
                                },
                                ticks: {
                                    callback: function(value) {
                                        return value + 'h';
                                    }
                                }
                            }
                        }
                    }
                });
            } else {
                ctx.font = '14px Arial';
                ctx.fillStyle = '#999';
                ctx.textAlign = 'center';
                ctx.fillText('No resolution time data available', ctx.canvas.width / 2, ctx.canvas.height / 2);
            }
        }
        
        // 6. MONTHLY TRENDS CHART
        function initializeMonthlyTrendsChart() {
            const ctx = document.getElementById('monthlyTrendsChart').getContext('2d');
            const monthlyData = <?php echo json_encode($monthly_trends); ?>;
            
            chartInstances.monthlyTrendsChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: monthlyData.map(m => m.month_name),
                    datasets: [{
                        label: 'Total Complaints',
                        data: monthlyData.map(m => parseInt(m.total)),
                        borderColor: '#FF6B6B',
                        backgroundColor: 'rgba(255, 107, 107, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4
                    }, {
                        label: 'Resolved',
                        data: monthlyData.map(m => parseInt(m.resolved)),
                        borderColor: '#4ECDC4',
                        backgroundColor: 'rgba(78, 205, 196, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4
                    }, {
                        label: 'Registered',
                        data: monthlyData.map(m => parseInt(m.registered)),
                        borderColor: '#45B7D1',
                        backgroundColor: 'rgba(69, 183, 209, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        intersect: false,
                        mode: 'index'
                    },
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
        
        // 7. STATUS DISTRIBUTION CHART
        function initializeStatusChart() {
            const ctx = document.getElementById('statusDistributionChart').getContext('2d');
            const statusData = {
                unresolved: <?php echo $stats['unresolved'] ?? 0; ?>,
                in_progress: <?php echo $stats['work_in_progress'] ?? 0; ?>,
                resolved: <?php echo $stats['resolved'] ?? 0; ?>
            };
            
            chartInstances.statusChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Unresolved', 'In Progress', 'Resolved'],
                    datasets: [{
                        data: [statusData.unresolved, statusData.in_progress, statusData.resolved],
                        backgroundColor: ['#FF6B6B', '#FFEAA7', '#4ECDC4'],
                        borderWidth: 0,
                        hoverOffset: 10
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'bottom'
                        }
                    }
                }
            });
        }
        
        // 8. WEEKLY TRENDS CHART
        function initializeWeeklyTrendsChart() {
            const ctx = document.getElementById('weeklyTrendsChart').getContext('2d');
            const weeklyData = <?php echo json_encode($weekly_trends); ?>;
            
            chartInstances.weeklyChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: weeklyData.map(w => w.week_start),
                    datasets: [{
                        label: 'Total',
                        data: weeklyData.map(w => parseInt(w.total)),
                        backgroundColor: '#96CEB4',
                        borderRadius: 6
                    }, {
                        label: 'Resolved',
                        data: weeklyData.map(w => parseInt(w.resolved)),
                        backgroundColor: '#DDA0DD',
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
        
        // Interactive Functions
        function toggleChartType(chartId, type) {
            const chart = chartInstances[chartId];
            if (!chart) return;
            
            if (chartId === 'userChart') return;
            
            if (type === 'horizontalBar') {
                chart.options.indexAxis = 'y';
                chart.config.type = 'bar';
            } else {
                chart.config.type = type;
                if (type === 'bar') {
                    chart.options.indexAxis = 'x';
                }
            }
            
            chart.update();
        }
        
        // KPI Animations
        function initializeKPIAnimations() {
            const counters = document.querySelectorAll('.kpi-value[data-target]');
            
            counters.forEach(counter => {
                const target = parseInt(counter.getAttribute('data-target'));
                const duration = 1500;
                const increment = target / (duration / 50);
                let current = 0;
                
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= target) {
                        current = target;
                        clearInterval(timer);
                    }
                    counter.textContent = Math.round(current).toLocaleString();
                }, 50);
            });
        }
        
        function exportTableToCSV(tableId) {
            const table = document.getElementById(tableId);
            const rows = table.querySelectorAll('tr');
            let csv = [];
            
            rows.forEach(row => {
                const cols = row.querySelectorAll('td, th');
                const rowData = Array.from(cols).map(col => {
                    const text = col.textContent.replace(/[\n\r]+/g, ' ').trim();
                    return '"' + text.replace(/"/g, '""') + '"';
                });
                csv.push(rowData.join(','));
            });
            
            const csvContent = csv.join('\n');
            const blob = new Blob([csvContent], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = 'Department_Report_' + new Date().toISOString().split('T')[0] + '.csv';
            link.click();
        }
    </script>

    <script src="../assets/js/script.js"></script>
</body>
</html>