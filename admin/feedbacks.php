<?php
// admin/feedbacks.php

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/Feedback.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$feedback = new Feedback($db);

// Check if user is admin
$auth->requireAdmin();

// Get all feedbacks
$feedbacks = $feedback->getAllFeedbacks();

// Get average rating and statistics
$stats = $feedback->getAverageRating();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedbacks - Admin CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">User Feedbacks</h1>
            </div>
            
            <!-- Feedback Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Total Feedbacks</div>
                    <div class="stat-value"><?php echo $stats['total_feedbacks'] ?? 0; ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-label">Average Rating</div>
                    <div class="stat-value">
                        <?php echo number_format($stats['avg_rating'] ?? 0, 1); ?>
                        <span class="stat-stars">
                            <?php 
                            $avg = $stats['avg_rating'] ?? 0;
                            for ($i = 1; $i <= 5; $i++): 
                            ?>
                                <span class="star <?php echo $i <= round($avg) ? 'filled' : ''; ?>">★</span>
                            <?php endfor; ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Feedbacks Table -->
            <div class="content-card compact-table">
                <h2>All Feedbacks</h2>
                
                <?php if (empty($feedbacks)): ?>
                    <p class="no-data">No feedbacks received yet.</p>
                <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th class="col-id">#</th>
                                    <th class="col-user">User</th>
                                    <th class="col-complaint">Complaint</th>
                                    <th class="col-rating">Rating</th>
                                    <th class="col-date">Date</th>
                                    <th class="col-action">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $counter = 1; ?>
                                <?php foreach ($feedbacks as $fb): ?>
                                    <tr>
                                        <td class="text-center"><?php echo $counter++; ?></td>
                                        <td class="user-cell text-center"><?php echo htmlspecialchars($fb['user_name']); ?></td>
                                        <td class="complaint-cell text-center" title="<?php echo htmlspecialchars($fb['complaint_title']); ?>">
                                            <?php echo htmlspecialchars($fb['complaint_title']); ?>
                                        </td>
                                        <td class="rating-cell text-center">
                                            <div class="rating-display">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <span class="star <?php echo $i <= $fb['rating'] ? 'filled' : ''; ?>">★</span>
                                                <?php endfor; ?>
                                            </div>
                                        </td>
                                        <td class="date-cell text-center">
                                            <?php echo date('M d, Y', strtotime($fb['created_at'])); ?>
                                        </td>
                                        <td class="action-cell text-center">
                                            <a href="view-complaint.php?id=<?php echo $fb['complaint_id']; ?>&from=feedback" 
                                               class="btn-action btn-view-sm">
                                                View
                                            </a>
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
    
    <style>
        /* Statistics Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-stars {
            display: block;
            font-size: 1.2rem;
            margin-top: 0.5rem;
        }
        
        /* Compact Table Styles */
        .compact-table {
            padding: 1.5rem !important;
        }
        
        .compact-table h2 {
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }
        
        /* Table Layout */
        .table-container {
            width: 100%;
            overflow: hidden;
        }
        
        .data-table {
            width: 100%;
            table-layout: fixed;
            font-size: 1rem;
            border-collapse: collapse;
        }
        
        /* Center align all table cells */
        .data-table th,
        .data-table td {
            padding: 0.75rem 0.5rem;
            border-bottom: 1px solid #e5e7eb;
            text-align: center;
            vertical-align: middle;
        }
        
        .data-table th {
            font-size: 0.95rem;
            font-weight: 600;
            background: #f9fafb;
        }
        
        /* Optimized Column Widths without Comments */
        .col-id { width: 5%; }
        .col-user { width: 20%; }
        .col-complaint { width: 40%; }
        .col-rating { width: 15%; }
        .col-date { width: 12%; }
        .col-action { width: 8%; }
        
        /* Cell Styling */
        .text-center {
            text-align: center !important;
        }
        
        .user-cell,
        .complaint-cell {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-weight: 500;
            font-size: 1rem;
        }
        
        .date-cell {
            font-size: 0.95rem;
        }
        
        .rating-cell {
            text-align: center;
        }
        
        .action-cell {
            padding: 0.5rem !important;
        }
        
        /* Rating Display */
        .rating-display {
            display: inline-flex;
            align-items: center;
            gap: 2px;
            justify-content: center;
        }
        
        .star {
            color: #d1d5db;
            font-size: 1.1rem;
        }
        
        .star.filled {
            color: #fbbf24;
        }
        
        /* Button Styling */
        .btn-view-sm {
            display: inline-block;
            padding: 0.35rem 0.7rem !important;
            font-size: 0.85rem !important;
            background-color: #3b82f6;
            color: white;
            border: none;
            border-radius: 4px;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
            line-height: 1.2;
        }
        
        .btn-view-sm:hover {
            background-color: #2563eb;
            color: white;
        }
        
        /* Responsive */
        @media (max-width: 1400px) {
            .comment-preview {
                font-size: 0.8rem;
            }
        }
        
        @media (max-width: 1200px) {
            .col-comments { width: 30%; }
            .col-complaint { width: 18%; }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
            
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