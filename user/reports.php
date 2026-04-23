<?php
// user/reports.php - Enhanced version with date filters and improved design
require_once '../config/database.php';
require_once '../classes/Auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$auth->requireLogin();

$user_id = $_SESSION['user_id'];

// Get date filters
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-d', strtotime('-30 days'));
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');

// Handle Excel Export Request
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="complaint_reports_' . date('Y-m-d') . '.xls"');
    header('Cache-Control: max-age=0');
    
    generateExcelReport($db, $user_id, $from_date, $to_date);
    exit();
}

// Fetch report data with date filters
function fetchReportData($db, $user_id, $from_date, $to_date) {
    $data = [];
    
    // Status Summary
    $status_query = "SELECT status, COUNT(*) as count 
                    FROM complaints 
                    WHERE user_id = :user_id 
                    AND permanently_deleted = 0
                    AND DATE(created_at) BETWEEN :from_date AND :to_date
                    GROUP BY status";
    $status_stmt = $db->prepare($status_query);
    $status_stmt->bindParam(':user_id', $user_id);
    $status_stmt->bindParam(':from_date', $from_date);
    $status_stmt->bindParam(':to_date', $to_date);
    $status_stmt->execute();
    $data['status_summary'] = $status_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Category Distribution
    $category_query = "SELECT c.name as category, COUNT(comp.id) as count
                      FROM complaints comp
                      LEFT JOIN categories c ON comp.category_id = c.id
                      WHERE comp.user_id = :user_id 
                      AND comp.permanently_deleted = 0
                      AND DATE(comp.created_at) BETWEEN :from_date AND :to_date
                      GROUP BY c.id, c.name";
    $category_stmt = $db->prepare($category_query);
    $category_stmt->bindParam(':user_id', $user_id);
    $category_stmt->bindParam(':from_date', $from_date);
    $category_stmt->bindParam(':to_date', $to_date);
    $category_stmt->execute();
    $data['category_distribution'] = $category_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Monthly Trends
    $monthly_query = "SELECT 
                        DATE_FORMAT(created_at, '%Y-%m') as month,
                        COUNT(*) as total,
                        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
                        SUM(CASE WHEN status = 'unresolved' THEN 1 ELSE 0 END) as unresolved,
                        SUM(CASE WHEN status = 'work_in_progress' THEN 1 ELSE 0 END) as in_progress,
                        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
                      FROM complaints
                      WHERE user_id = :user_id 
                        AND permanently_deleted = 0
                        AND DATE(created_at) BETWEEN :from_date AND :to_date
                      GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                      ORDER BY month";
    $monthly_stmt = $db->prepare($monthly_query);
    $monthly_stmt->bindParam(':user_id', $user_id);
    $monthly_stmt->bindParam(':from_date', $from_date);
    $monthly_stmt->bindParam(':to_date', $to_date);
    $monthly_stmt->execute();
    $data['monthly_trends'] = $monthly_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Resolution Performance - Fixed with resolved_at
    $resolution_query = "SELECT 
                          COUNT(*) as total_resolved,
                          AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_resolution_hours,
                          MIN(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as min_resolution_hours,
                          MAX(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as max_resolution_hours
                        FROM complaints
                        WHERE user_id = :user_id 
                          AND status = 'resolved' 
                          AND resolved_at IS NOT NULL
                          AND permanently_deleted = 0
                          AND DATE(created_at) BETWEEN :from_date AND :to_date";
    $resolution_stmt = $db->prepare($resolution_query);
    $resolution_stmt->bindParam(':user_id', $user_id);
    $resolution_stmt->bindParam(':from_date', $from_date);
    $resolution_stmt->bindParam(':to_date', $to_date);
    $resolution_stmt->execute();
    $data['resolution_stats'] = $resolution_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Daily Activity
    $activity_query = "SELECT 
                        DATE(created_at) as date,
                        COUNT(*) as complaints_filed,
                        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved
                      FROM complaints
                      WHERE user_id = :user_id 
                        AND permanently_deleted = 0
                        AND DATE(created_at) BETWEEN :from_date AND :to_date
                      GROUP BY DATE(created_at)
                      ORDER BY date";
    $activity_stmt = $db->prepare($activity_query);
    $activity_stmt->bindParam(':user_id', $user_id);
    $activity_stmt->bindParam(':from_date', $from_date);
    $activity_stmt->bindParam(':to_date', $to_date);
    $activity_stmt->execute();
    $data['recent_activity'] = $activity_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Feedback Summary
    $feedback_query = "SELECT 
                        AVG(f.rating) as avg_rating,
                        COUNT(f.id) as total_feedbacks
                      FROM feedbacks f
                      JOIN complaints c ON f.complaint_id = c.id
                      WHERE c.user_id = :user_id
                      AND DATE(c.created_at) BETWEEN :from_date AND :to_date";
    $feedback_stmt = $db->prepare($feedback_query);
    $feedback_stmt->bindParam(':user_id', $user_id);
    $feedback_stmt->bindParam(':from_date', $from_date);
    $feedback_stmt->bindParam(':to_date', $to_date);
    $feedback_stmt->execute();
    $data['feedback_summary'] = $feedback_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Top Issues
    $top_issues_query = "SELECT 
                          comp.title,
                          comp.status,
                          c.name as category
                        FROM complaints comp
                        LEFT JOIN categories c ON comp.category_id = c.id
                        WHERE comp.user_id = :user_id 
                        AND comp.permanently_deleted = 0
                        AND DATE(comp.created_at) BETWEEN :from_date AND :to_date
                        ORDER BY comp.created_at DESC
                        LIMIT 5";
    $top_issues_stmt = $db->prepare($top_issues_query);
    $top_issues_stmt->bindParam(':user_id', $user_id);
    $top_issues_stmt->bindParam(':from_date', $from_date);
    $top_issues_stmt->bindParam(':to_date', $to_date);
    $top_issues_stmt->execute();
    $data['top_issues'] = $top_issues_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return $data;
}

function generateExcelReport($db, $user_id, $from_date, $to_date) {
    $data = fetchReportData($db, $user_id, $from_date, $to_date);
    
    echo "<html><head><meta charset='UTF-8'></head><body>";
    echo "<h1>Complaint Management System - Reports</h1>";
    echo "<p>Report Period: " . $from_date . " to " . $to_date . "</p>";
    echo "<p>Generated on: " . date('Y-m-d H:i:s') . "</p>";
    
    // Status Summary Table
    echo "<h2>Status Summary</h2>";
    echo "<table border='1'>";
    echo "<tr><th>Status</th><th>Count</th></tr>";
    foreach ($data['status_summary'] as $row) {
        echo "<tr><td>" . ucfirst(str_replace('_', ' ', $row['status'])) . "</td><td>{$row['count']}</td></tr>";
    }
    echo "</table><br>";
    
    // Category Distribution Table
    echo "<h2>Category Distribution</h2>";
    echo "<table border='1'>";
    echo "<tr><th>Category</th><th>Count</th></tr>";
    foreach ($data['category_distribution'] as $row) {
        echo "<tr><td>{$row['category']}</td><td>{$row['count']}</td></tr>";
    }
    echo "</table><br>";
    
    // Monthly Trends Table
    echo "<h2>Monthly Trends</h2>";
    echo "<table border='1'>";
    echo "<tr><th>Month</th><th>Total</th><th>Resolved</th><th>Unresolved</th><th>In Progress</th><th>Rejected</th></tr>";
    foreach ($data['monthly_trends'] as $row) {
        echo "<tr>";
        echo "<td>{$row['month']}</td>";
        echo "<td>{$row['total']}</td>";
        echo "<td>{$row['resolved']}</td>";
        echo "<td>{$row['unresolved']}</td>";
        echo "<td>{$row['in_progress']}</td>";
        echo "<td>{$row['rejected']}</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    echo "</body></html>";
}

$reportData = fetchReportData($db, $user_id, $from_date, $to_date);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics & Reports - CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/user-style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Modern Dashboard Design - Professional Colors */
        :root {
            --primary: #2c3e50;
            --primary-dark: #1a252f;
            --secondary: #7f8c8d;
            --success: #27ae60;
            --warning: #f39c12;
            --danger: #e74c3c;
            --info: #3498db;
            --light: #f8f9fa;
            --dark: #2c3e50;
            --white: #ffffff;
            --gradient-1: linear-gradient(135deg, #34495e 0%, #2c3e50 100%);
            --gradient-2: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            --gradient-3: linear-gradient(135deg, #27ae60 0%, #229954 100%);
            --gradient-4: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            --gradient-5: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%);
            --shadow-sm: 0 2px 4px rgba(0,0,0,0.05);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 15px rgba(0,0,0,0.1);
            --shadow-xl: 0 20px 25px rgba(0,0,0,0.1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #ecf0f1 100%);
            min-height: 100vh;
        }
        
        .main-content {
            padding: 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        /* Header Section */
        .report-header {
            background: var(--gradient-1);
            border-radius: 12px;
            padding: 2.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-lg);
            position: relative;
            overflow: hidden;
        }
        
        .report-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 50%;
            height: 200%;
            background: rgba(255,255,255,0.05);
            transform: rotate(35deg);
        }
        
        .report-header h1 {
            color: var(--white);
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            position: relative;
        }
        
        .report-header p {
            color: rgba(255,255,255,0.85);
            font-size: 1.1rem;
            margin-bottom: 1.5rem;
            position: relative;
        }
        
        /* Date Filter Section */
        .filter-section {
            background: var(--white);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-md);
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
        
        .filter-label {
            font-weight: 600;
            color: var(--secondary);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .filter-input {
            padding: 0.75rem 1rem;
            border: 1px solid #dce0e6;
            border-radius: 6px;
            font-size: 1rem;
            transition: all 0.3s;
            background: var(--white);
        }
        
        .filter-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(44,62,80,0.1);
        }
        
        /* Action Buttons */
        .report-actions {
            display: flex;
            gap: 1rem;
            position: relative;
        }
        
        .btn-report {
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            border: none;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            box-shadow: var(--shadow-sm);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .btn-apply {
            background: var(--primary);
            color: var(--white);
        }
        
        .btn-print {
            background: var(--white);
            color: var(--dark);
            border: 1px solid #dce0e6;
        }
        
        .btn-excel {
            background: var(--success);
            color: var(--white);
        }
        
        .btn-refresh {
            background: var(--secondary);
            color: var(--white);
        }
        
        .btn-report:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        
        /* KPI Cards */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .kpi-card {
            background: var(--white);
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: var(--shadow-md);
            position: relative;
            overflow: hidden;
            transition: all 0.3s;
            border-top: 3px solid var(--primary);
        }
        
        .kpi-card.success {
            border-top-color: var(--success);
        }
        
        .kpi-card.warning {
            border-top-color: var(--warning);
        }
        
        .kpi-card.info {
            border-top-color: var(--info);
        }
        
        .kpi-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }
        
        .kpi-value {
            font-size: 2.25rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.5rem;
            line-height: 1;
        }
        
        .kpi-label {
            color: var(--secondary);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .kpi-change {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            margin-top: 0.5rem;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
            background: var(--light);
            color: var(--secondary);
        }
        
        .kpi-change.positive {
            color: var(--success);
            background: rgba(39,174,96,0.1);
        }
        
        .kpi-change.negative {
            color: var(--danger);
            background: rgba(231,76,60,0.1);
        }
        
        /* Report Cards */
        .report-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(550px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .report-card {
            background: var(--white);
            border-radius: 10px;
            padding: 2rem;
            box-shadow: var(--shadow-md);
            transition: all 0.3s;
        }
        
        .report-card:hover {
            box-shadow: var(--shadow-lg);
        }
        
        .report-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e5e8eb;
        }
        
        .report-card-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .chart-container {
            position: relative;
            height: 350px;
        }
        
        /* Data Tables */
        .data-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: 1rem;
        }
        
        .data-table th {
            background: #f8f9fa;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--secondary);
            border-bottom: 1px solid #e5e8eb;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid #f0f2f5;
            color: var(--dark);
            font-size: 0.95rem;
        }
        
        .data-table tbody tr {
            transition: all 0.3s;
        }
        
        .data-table tbody tr:hover {
            background: #fafbfc;
        }
        
        /* Status Badge */
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-badge.resolved {
            background: rgba(39,174,96,0.1);
            color: var(--success);
        }
        
        .status-badge.unresolved {
            background: rgba(243,156,18,0.1);
            color: var(--warning);
        }
        
        .status-badge.work_in_progress {
            background: rgba(52,152,219,0.1);
            color: var(--info);
        }
        
        .status-badge.rejected {
            background: rgba(231,76,60,0.1);
            color: var(--danger);
        }
        
        /* Footer */
        .report-footer {
            text-align: center;
            padding: 2rem;
            color: var(--secondary);
            font-size: 0.9rem;
            margin-top: 3rem;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .report-grid {
                grid-template-columns: 1fr;
            }
            
            .kpi-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-section {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filter-group {
                flex-direction: column;
                align-items: stretch;
            }
            
            .report-header h1 {
                font-size: 1.75rem;
            }
        }
        
        @media print {
            .no-print {
                display: none !important;
            }
            
            body {
                background: white !important;
            }
            
            .report-card {
                page-break-inside: avoid;
                box-shadow: none !important;
                border: 1px solid #ddd;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="report-header no-print">
                <h1>Analytics & Reports Dashboard</h1>
                <p>Comprehensive insights and analytics for your complaint management</p>
            </div>
            
            <!-- Date Filter Section -->
            <div class="filter-section no-print">
                <form method="GET" action="" style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap; width: 100%;">
                    <div class="filter-group">
                        <label class="filter-label">From Date</label>
                        <input type="date" name="from_date" class="filter-input" value="<?php echo $from_date; ?>" max="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">To Date</label>
                        <input type="date" name="to_date" class="filter-input" value="<?php echo $to_date; ?>" max="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="report-actions">
                        <button type="submit" class="btn-report btn-apply">Apply Filter</button>
                        <button onclick="window.print()" type="button" class="btn-report btn-print">Print Report</button>
                        <a href="?export=excel&from_date=<?php echo $from_date; ?>&to_date=<?php echo $to_date; ?>" class="btn-report btn-excel">Export Excel</a>
                        <button onclick="location.reload()" type="button" class="btn-report btn-refresh">Refresh</button>
                    </div>
                </form>
            </div>
            
            <!-- KPI Dashboard -->
            <div class="kpi-grid">
                <?php
                $total_complaints = array_sum(array_column($reportData['status_summary'], 'count'));
                $resolved_count = 0;
                $unresolved_count = 0;
                $in_progress_count = 0;
                
                foreach ($reportData['status_summary'] as $status) {
                    if ($status['status'] == 'resolved') $resolved_count = $status['count'];
                    if ($status['status'] == 'unresolved') $unresolved_count = $status['count'];
                    if ($status['status'] == 'work_in_progress') $in_progress_count = $status['count'];
                }
                
                $resolution_rate = $total_complaints > 0 ? round(($resolved_count / $total_complaints) * 100, 1) : 0;
                ?>
                
                <div class="kpi-card">
                    <div class="kpi-value"><?php echo $total_complaints; ?></div>
                    <div class="kpi-label">Total Complaints</div>
                    <?php if ($total_complaints > 0): ?>
                    <div class="kpi-change positive">
                        <span>Active Period: <?php echo date('M d', strtotime($from_date)); ?> - <?php echo date('M d', strtotime($to_date)); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="kpi-card success">
                    <div class="kpi-value"><?php echo $resolved_count; ?></div>
                    <div class="kpi-label">Resolved</div>
                    <div class="kpi-change positive">
                        <span><?php echo $resolution_rate; ?>% Resolution Rate</span>
                    </div>
                </div>
                
                <div class="kpi-card warning">
                    <div class="kpi-value"><?php echo $unresolved_count; ?></div>
                    <div class="kpi-label">Pending Resolution</div>
                    <?php if ($unresolved_count > 0): ?>
                    <div class="kpi-change negative">
                        <span>Requires Attention</span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="kpi-card info">
                    <div class="kpi-value"><?php echo $in_progress_count; ?></div>
                    <div class="kpi-label">Work In Progress</div>
                    <div class="kpi-change positive">
                        <span>Being Processed</span>
                    </div>
                </div>
                
                <div class="kpi-card">
                    <div class="kpi-value">
                        <?php 
                        $avg_resolution = $reportData['resolution_stats']['avg_resolution_hours'] ?? 0;
                        if ($avg_resolution > 24) {
                            echo round($avg_resolution / 24, 1) . ' days';
                        } else {
                            echo round($avg_resolution, 1) . ' hrs';
                        }
                        ?>
                    </div>
                    <div class="kpi-label">Avg Resolution Time</div>
                    <div class="kpi-change positive">
                        <span>Performance Metric</span>
                    </div>
                </div>
                
                <div class="kpi-card">
                    <div class="kpi-value">
                        <?php 
                        $avg_rating = $reportData['feedback_summary']['avg_rating'] ?? 0;
                        echo number_format($avg_rating, 1);
                        ?>/5
                    </div>
                    <div class="kpi-label">Average Rating</div>
                    <div class="kpi-change positive">
                        <span><?php echo $reportData['feedback_summary']['total_feedbacks'] ?? 0; ?> Reviews</span>
                    </div>
                </div>
            </div>
            
            <!-- Report Cards -->
            <div class="report-grid">
                <!-- Status Distribution Chart -->
                <div class="report-card">
                    <div class="report-card-header">
                        <div class="report-card-title">
                            Status Distribution
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
                
                <!-- Category Analysis -->
                <div class="report-card">
                    <div class="report-card-header">
                        <div class="report-card-title">
                            Category Analysis
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>
                
                <!-- Monthly Trends -->
                <div class="report-card" style="grid-column: 1 / -1;">
                    <div class="report-card-header">
                        <div class="report-card-title">
                            Complaint Trends Analysis
                        </div>
                    </div>
                    <div class="chart-container" style="height: 400px;">
                        <canvas id="trendsChart"></canvas>
                    </div>
                </div>
                
                <!-- Resolution Performance Table -->
                <div class="report-card">
                    <div class="report-card-header">
                        <div class="report-card-title">
                            Resolution Performance Metrics
                        </div>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Performance Metric</th>
                                <th>Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Total Resolved</td>
                                <td><strong><?php echo $reportData['resolution_stats']['total_resolved'] ?? 0; ?> complaints</strong></td>
                            </tr>
                            <tr>
                                <td>Average Resolution Time</td>
                                <td><strong><?php 
                                    $avg_hours = $reportData['resolution_stats']['avg_resolution_hours'] ?? 0;
                                    if ($avg_hours > 24) {
                                        echo round($avg_hours / 24, 1) . ' days';
                                    } else {
                                        echo round($avg_hours, 1) . ' hours';
                                    }
                                ?></strong></td>
                            </tr>
                            <tr>
                                <td>Fastest Resolution</td>
                                <td><strong><?php 
                                    $min_hours = $reportData['resolution_stats']['min_resolution_hours'] ?? 0;
                                    if ($min_hours > 24) {
                                        echo round($min_hours / 24, 1) . ' days';
                                    } else {
                                        echo round($min_hours, 1) . ' hours';
                                    }
                                ?></strong></td>
                            </tr>
                            <tr>
                                <td>Longest Resolution</td>
                                <td><strong><?php 
                                    $max_hours = $reportData['resolution_stats']['max_resolution_hours'] ?? 0;
                                    if ($max_hours > 24) {
                                        echo round($max_hours / 24, 1) . ' days';
                                    } else {
                                        echo round($max_hours, 1) . ' hours';
                                    }
                                ?></strong></td>
                            </tr>
                            <tr>
                                <td>Success Rate</td>
                                <td><strong><?php echo $resolution_rate; ?>%</strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <!-- Recent Complaints Table -->
                <div class="report-card">
                    <div class="report-card-header">
                        <div class="report-card-title">
                            Recent Complaints
                        </div>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reportData['top_issues'] as $issue): ?>
                            <tr>
                                <td><?php echo substr(htmlspecialchars($issue['title']), 0, 30) . '...'; ?></td>
                                <td><?php echo htmlspecialchars($issue['category'] ?? 'General'); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $issue['status']; ?>">
                                        <?php echo str_replace('_', ' ', $issue['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Daily Activity Chart -->
                <div class="report-card" style="grid-column: 1 / -1;">
                    <div class="report-card-header">
                        <div class="report-card-title">
                            Daily Activity Overview
                        </div>
                    </div>
                    <div class="chart-container" style="height: 300px;">
                        <canvas id="activityChart"></canvas>
                    </div>
                </div>
            </div>
            
            <div class="report-footer">
                <p><strong>Report Period:</strong> <?php echo date('F d, Y', strtotime($from_date)); ?> to <?php echo date('F d, Y', strtotime($to_date)); ?></p>
                <p>Generated on <?php echo date('F d, Y \a\t h:i A'); ?></p>
                <p>© 2024 Complaint Management System - All Rights Reserved</p>
            </div>
        </main>
    </div>
    
    <script>
        // Chart.js Configuration with Professional Colors
        Chart.defaults.font.family = 'Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';
        Chart.defaults.font.size = 13;
        
        // Professional Color Schemes
        const colors = {
            primary: '#2c3e50',
            success: '#27ae60',
            warning: '#f39c12',
            danger: '#e74c3c',
            info: '#3498db',
            secondary: '#95a5a6',
            dark: '#34495e',
            light: '#ecf0f1'
        };
        
        // Status Distribution Doughnut Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        const statusData = <?php echo json_encode($reportData['status_summary']); ?>;
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: statusData.map(s => s.status.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase())),
                datasets: [{
                    data: statusData.map(s => s.count),
                    backgroundColor: [
                        colors.warning,
                        colors.info,
                        colors.success,
                        colors.danger
                    ],
                    borderWidth: 2,
                    borderColor: '#fff',
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            usePointStyle: true,
                            font: {
                                size: 11,
                                weight: '500'
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.7)',
                        padding: 10,
                        titleFont: {
                            size: 13,
                            weight: '600'
                        },
                        bodyFont: {
                            size: 12
                        },
                        callbacks: {
                            label: function(context) {
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((context.raw / total) * 100).toFixed(1);
                                return context.label + ': ' + context.raw + ' (' + percentage + '%)';
                            }
                        }
                    }
                }
            }
        });
        
        // Category Distribution Bar Chart
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        const categoryData = <?php echo json_encode($reportData['category_distribution']); ?>;
        new Chart(categoryCtx, {
            type: 'bar',
            data: {
                labels: categoryData.map(c => c.category || 'General'),
                datasets: [{
                    label: 'Number of Complaints',
                    data: categoryData.map(c => c.count),
                    backgroundColor: colors.primary,
                    borderRadius: 4,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.7)',
                        padding: 10
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            font: {
                                size: 11
                            }
                        },
                        grid: {
                            borderDash: [3, 3],
                            color: 'rgba(0,0,0,0.05)'
                        }
                    },
                    x: {
                        ticks: {
                            font: {
                                size: 11
                            }
                        },
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
        
        // Monthly Trends Line Chart
        const trendsCtx = document.getElementById('trendsChart').getContext('2d');
        const monthlyData = <?php echo json_encode($reportData['monthly_trends']); ?>;
        new Chart(trendsCtx, {
            type: 'line',
            data: {
                labels: monthlyData.map(m => {
                    const date = new Date(m.month + '-01');
                    return date.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
                }),
                datasets: [
                    {
                        label: 'Total',
                        data: monthlyData.map(m => m.total),
                        borderColor: colors.primary,
                        backgroundColor: colors.primary + '15',
                        tension: 0.3,
                        borderWidth: 2,
                        pointRadius: 4,
                        pointBackgroundColor: colors.primary,
                        fill: true
                    },
                    {
                        label: 'Resolved',
                        data: monthlyData.map(m => m.resolved),
                        borderColor: colors.success,
                        backgroundColor: colors.success + '15',
                        tension: 0.3,
                        borderWidth: 2,
                        pointRadius: 4,
                        pointBackgroundColor: colors.success,
                        fill: false
                    },
                    {
                        label: 'Unresolved',
                        data: monthlyData.map(m => m.unresolved),
                        borderColor: colors.warning,
                        backgroundColor: colors.warning + '15',
                        tension: 0.3,
                        borderWidth: 2,
                        pointRadius: 4,
                        pointBackgroundColor: colors.warning,
                        fill: false
                    },
                    {
                        label: 'In Progress',
                        data: monthlyData.map(m => m.in_progress),
                        borderColor: colors.info,
                        backgroundColor: colors.info + '15',
                        tension: 0.3,
                        borderWidth: 2,
                        pointRadius: 4,
                        pointBackgroundColor: colors.info,
                        fill: false
                    }
                ]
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
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 15,
                            font: {
                                size: 11,
                                weight: '500'
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.7)',
                        padding: 10
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            font: {
                                size: 11
                            }
                        },
                        grid: {
                            borderDash: [3, 3],
                            color: 'rgba(0,0,0,0.05)'
                        }
                    },
                    x: {
                        ticks: {
                            font: {
                                size: 11
                            }
                        },
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
        
        // Daily Activity Bar Chart
        const activityCtx = document.getElementById('activityChart').getContext('2d');
        const activityData = <?php echo json_encode($reportData['recent_activity']); ?>;
        new Chart(activityCtx, {
            type: 'bar',
            data: {
                labels: activityData.map(a => {
                    const date = new Date(a.date);
                    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                }),
                datasets: [
                    {
                        label: 'Complaints Filed',
                        data: activityData.map(a => a.complaints_filed),
                        backgroundColor: colors.primary,
                        borderRadius: 4,
                        borderSkipped: false
                    },
                    {
                        label: 'Resolved',
                        data: activityData.map(a => a.resolved),
                        backgroundColor: colors.success,
                        borderRadius: 4,
                        borderSkipped: false
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 15,
                            font: {
                                size: 11,
                                weight: '500'
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.7)',
                        padding: 10
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            font: {
                                size: 11
                            }
                        },
                        grid: {
                            borderDash: [3, 3],
                            color: 'rgba(0,0,0,0.05)'
                        }
                    },
                    x: {
                        ticks: {
                            font: {
                                size: 10
                            },
                            maxRotation: 45,
                            minRotation: 45
                        },
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    </script>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>