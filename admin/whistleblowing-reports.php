<?php
// admin/whistleblowing-reports.php
// Admin dashboard for managing whistleblowing reports

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../whistleblowing/classes/Whistleblowing.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Check if user is admin
$auth->requireAdmin();

$whistleblowing = new Whistleblowing();

// Get filter
$statusFilter = $_GET['status'] ?? '';
$searchTerm = $_GET['search'] ?? '';

// Get reports
if ($searchTerm) {
    $reports = $whistleblowing->searchReports($searchTerm);
} else {
    $reports = $whistleblowing->getAllReports($statusFilter);
}

// Get statistics
$stats = $whistleblowing->getStatistics();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Whistleblowing Reports - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
    <link rel="stylesheet" href="../whistleblowing/assets/css/whistleblowing.css">
    <style>
        * {
            box-sizing: border-box;
        }
        
        body {
            background: #f3f4f6;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
        }
        
        /* Override container styles for no sidebar */
        .container {
            display: block;
        }
        
        .main-content-full {
            padding: 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .back-to-dashboard {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            margin-bottom: 2rem;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        
        .back-to-dashboard:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }
        
        .whistleblowing-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .page-title {
            font-size: 1.75rem;
            color: #1f2937;
            margin: 0;
        }
        
        .header-actions .btn-secondary {
            padding: 0.75rem 1.5rem;
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .header-actions .btn-secondary:hover {
            background: #f8f7ff;
            transform: translateY(-2px);
        }
        
        /* Statistics Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 1.75rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            border-left: 4px solid;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 80px;
            height: 80px;
            border-radius: 50%;
            transform: translate(30%, -30%);
            opacity: 0.1;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .stat-card.total {
            border-left-color: #667eea;
        }
        
        .stat-card.total::before {
            background: #667eea;
        }
        
        .stat-card.new {
            border-left-color: #3b82f6;
        }
        
        .stat-card.new::before {
            background: #3b82f6;
        }
        
        .stat-card.investigating {
            border-left-color: #f59e0b;
        }
        
        .stat-card.investigating::before {
            background: #f59e0b;
        }
        
        .stat-card.resolved {
            border-left-color: #10b981;
        }
        
        .stat-card.resolved::before {
            background: #10b981;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        
        .stat-value {
            font-size: 2.25rem;
            font-weight: 700;
            color: #1f2937;
        }
        
        .stat-card.total .stat-value { color: #667eea; }
        .stat-card.new .stat-value { color: #3b82f6; }
        .stat-card.investigating .stat-value { color: #f59e0b; }
        .stat-card.resolved .stat-value { color: #10b981; }
        
        /* Reports Table */
        .reports-table {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem 2rem;
            border-bottom: 2px solid #f3f4f6;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .table-header h2 {
            margin: 0;
            font-size: 1.25rem;
            color: #1f2937;
        }
        
        .search-filters {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .search-filters form {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .search-input {
            padding: 0.75rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 0.95rem;
            min-width: 220px;
            transition: all 0.3s ease;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }
        
        .filter-select {
            padding: 0.75rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 0.95rem;
            min-width: 150px;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .filter-select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }
        
        .btn-primary {
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table thead {
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
        }
        
        .data-table th {
            padding: 1rem 1.5rem;
            text-align: left;
            font-weight: 600;
            color: #374151;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #e5e7eb;
        }
        
        .data-table td {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid #f3f4f6;
            color: #4b5563;
            vertical-align: middle;
        }
        
        .data-table tbody tr {
            transition: all 0.2s ease;
        }
        
        .data-table tbody tr:hover {
            background: #f9fafb;
        }
        
        .data-table tbody tr:last-child td {
            border-bottom: none;
        }
        
        .text-center {
            text-align: center;
            color: #9ca3af;
            padding: 3rem !important;
        }
        
        /* Status Badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        
        .status-new {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            color: #1e40af;
        }
        
        .status-under_review {
            background: linear-gradient(135deg, #fed7aa 0%, #fdba74 100%);
            color: #9a3412;
        }
        
        .status-investigating {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            color: #92400e;
        }
        
        .status-resolved {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
        }
        
        .status-dismissed {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
        }
        
        /* Severity Badges */
        .severity-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.4rem 0.875rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .severity-low {
            background: #d1fae5;
            color: #065f46;
        }
        
        .severity-medium {
            background: #fef3c7;
            color: #92400e;
        }
        
        .severity-high {
            background: #fed7aa;
            color: #9a3412;
        }
        
        .severity-critical {
            background: #fee2e2;
            color: #991b1b;
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-view {
            padding: 0.5rem 1.25rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.3);
        }
        
        .btn-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .main-content-full {
                padding: 1rem;
            }
            
            .whistleblowing-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .table-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .search-filters form {
                flex-direction: column;
                width: 100%;
            }
            
            .search-input,
            .filter-select {
                width: 100%;
            }
            
            .data-table th,
            .data-table td {
                padding: 0.875rem 1rem;
                font-size: 0.875rem;
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <main class="main-content-full">
            <a href="dashboard.php" class="back-to-dashboard">
                <span>&larr;</span> Back to Dashboard
            </a>
            
            <div class="whistleblowing-header">
                <h1 class="page-title">Whistleblowing Reports</h1>
                <div class="header-actions">
                    <button onclick="exportReports()" class="btn-secondary">Export Reports</button>
                </div>
            </div>
            
            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card total">
                    <div class="stat-label">Total Reports</div>
                    <div class="stat-value"><?php echo $stats['total'] ?? 0; ?></div>
                </div>
                
                <div class="stat-card new">
                    <div class="stat-label">New Reports</div>
                    <div class="stat-value"><?php echo $stats['new'] ?? 0; ?></div>
                </div>
                
                <div class="stat-card investigating">
                    <div class="stat-label">Under Investigation</div>
                    <div class="stat-value"><?php echo ($stats['under_review'] ?? 0) + ($stats['investigating'] ?? 0); ?></div>
                </div>
                
                <div class="stat-card resolved">
                    <div class="stat-label">Resolved</div>
                    <div class="stat-value"><?php echo $stats['resolved'] ?? 0; ?></div>
                </div>
            </div>
            
            <!-- Reports Table -->
            <div class="reports-table">
                <div class="table-header">
                    <h2>All Reports</h2>
                    <div class="search-filters">
                        <form method="GET" action="">
                            <input type="text" name="search" class="search-input" 
                                   placeholder="Search reports..." 
                                   value="<?php echo htmlspecialchars($searchTerm); ?>">
                            
                            <select name="status" class="filter-select" onchange="this.form.submit()">
                                <option value="">All Status</option>
                                <option value="new" <?php echo $statusFilter === 'new' ? 'selected' : ''; ?>>New</option>
                                <option value="under_review" <?php echo $statusFilter === 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                                <option value="investigating" <?php echo $statusFilter === 'investigating' ? 'selected' : ''; ?>>Investigating</option>
                                <option value="resolved" <?php echo $statusFilter === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                <option value="dismissed" <?php echo $statusFilter === 'dismissed' ? 'selected' : ''; ?>>Dismissed</option>
                            </select>
                            
                            <button type="submit" class="btn-primary">Search</button>
                        </form>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Report ID</th>
                                <th>Title</th>
                                <th>Severity</th>
                                <th>Department</th>
                                <th>Status</th>
                                <th>Submitted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($reports)): ?>
                                <tr>
                                    <td colspan="7" class="text-center">No reports found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($reports as $report): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($report['report_id']); ?></strong>
                                        </td>
                                        <td>
                                            <?php 
                                            $title = htmlspecialchars($report['title']);
                                            echo strlen($title) > 50 ? substr($title, 0, 50) . '...' : $title;
                                            ?>
                                        </td>
                                        <td>
                                            <span class="severity-badge severity-<?php echo $report['severity']; ?>">
                                                <?php echo ucfirst($report['severity']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($report['department_involved'] ?? 'N/A'); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $report['status']; ?>">
                                                <?php echo str_replace('_', ' ', ucfirst($report['status'])); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($report['submission_timestamp'])); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="whistleblowing-details.php?id=<?php echo $report['report_id']; ?>" 
                                                   class="btn-view">View</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        function exportReports() {
            if (confirm('Export all whistleblowing reports to CSV?')) {
                window.location.href = 'export-whistleblowing.php';
            }
        }
    </script>
</body>
</html>