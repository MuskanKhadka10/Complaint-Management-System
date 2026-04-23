<?php
// user/notifications.php - Complete notification system with proper event tracking
require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/Complaint.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$complaint = new Complaint($db);

// Check if user is logged in
$auth->requireLogin();

// Create notifications table if it doesn't exist
$create_table = "CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    complaint_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    icon VARCHAR(10),
    is_read BOOLEAN DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,
    event_timestamp TIMESTAMP NULL,
    INDEX idx_user_read (user_id, is_read),
    INDEX idx_complaint (complaint_id),
    INDEX idx_created (created_at)
)";
$db->exec($create_table);

// Add event_timestamp column if it doesn't exist
try {
    $check_column = "SELECT COLUMN_NAME 
                     FROM INFORMATION_SCHEMA.COLUMNS 
                     WHERE TABLE_SCHEMA = DATABASE() 
                     AND TABLE_NAME = 'notifications' 
                     AND COLUMN_NAME = 'event_timestamp'";
    $stmt = $db->query($check_column);
    
    if ($stmt->rowCount() == 0) {
        $alter_query = "ALTER TABLE notifications ADD COLUMN event_timestamp TIMESTAMP NULL";
        $db->exec($alter_query);
    }
} catch (PDOException $e) {
    // Column might already exist
}

// Create event tracking table
$create_events = "CREATE TABLE IF NOT EXISTS complaint_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    complaint_id INT NOT NULL,
    event_type VARCHAR(50) NOT NULL,
    event_data TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed BOOLEAN DEFAULT 0,
    INDEX idx_complaint_processed (complaint_id, processed)
)";
$db->exec($create_events);

// Handle AJAX requests
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    if ($_GET['action'] === 'mark_read' && isset($_GET['notification_id'])) {
        $notification_id = $_GET['notification_id'];
        
        // Check if already read
        $check_query = "SELECT is_read FROM notifications WHERE id = :id AND user_id = :user_id";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':id', $notification_id);
        $check_stmt->bindParam(':user_id', $_SESSION['user_id']);
        $check_stmt->execute();
        $notification = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($notification && !$notification['is_read']) {
            $query = "UPDATE notifications SET is_read = 1, read_at = NOW() 
                      WHERE id = :id AND user_id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $notification_id);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $result = $stmt->execute();
        } else {
            $result = true;
        }
        
        // Get new count
        $count_query = "SELECT COUNT(*) as count FROM notifications 
                       WHERE user_id = :user_id AND is_read = 0";
        $count_stmt = $db->prepare($count_query);
        $count_stmt->bindParam(':user_id', $_SESSION['user_id']);
        $count_stmt->execute();
        $count_result = $count_stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => $result, 'new_count' => $count_result['count']]);
        exit();
    }
    
    if ($_GET['action'] === 'mark_all_read') {
        $query = "UPDATE notifications SET is_read = 1, read_at = NOW() 
                  WHERE user_id = :user_id AND is_read = 0";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $result = $stmt->execute();
        
        // Update session
        $_SESSION['notification_count'] = 0;
        
        echo json_encode(['success' => $result, 'new_count' => 0]);
        exit();
    }
    
    if ($_GET['action'] === 'get_count') {
        $query = "SELECT COUNT(*) as count FROM notifications 
                  WHERE user_id = :user_id AND is_read = 0";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode(['count' => $result['count']]);
        exit();
    }
}

// Include notification handler
require_once 'includes/notification_handler.php';

// Get filter type
$filter_type = $_GET['type'] ?? '';

// Get all notifications
$notif_query = "SELECT * FROM notifications WHERE user_id = :user_id";
if ($filter_type) {
    $notif_query .= " AND type = :type";
}
$notif_query .= " ORDER BY is_read ASC, created_at DESC";

$notif_stmt = $db->prepare($notif_query);
$notif_stmt->bindParam(':user_id', $_SESSION['user_id']);
if ($filter_type) {
    $notif_stmt->bindParam(':type', $filter_type);
}
$notif_stmt->execute();
$notifications = $notif_stmt->fetchAll(PDO::FETCH_ASSOC);

// Count unread
$unread_count = count(array_filter($notifications, function($n) { 
    return !$n['is_read']; 
}));

// Update session
$_SESSION['notification_count'] = $unread_count;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications <?php echo $unread_count > 0 ? "({$unread_count})" : ""; ?> - CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/user-style.css">
    <style>
        .notifications-container {
            max-width: 900px;
            margin: 0 auto;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .page-title {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .unread-count-badge {
            background: #ef4444;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
            min-width: 30px;
            text-align: center;
        }
        
        .header-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        
        .filter-dropdown {
            padding: 0.5rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: white;
            cursor: pointer;
            font-size: 0.95rem;
        }
        
        .mark-all-read {
            color: #6366f1;
            cursor: pointer;
            font-size: 0.9rem;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border: 1px solid #6366f1;
            border-radius: 8px;
            transition: all 0.3s;
            background: white;
        }
        
        .mark-all-read:hover {
            background: #6366f1;
            color: white;
        }
        
        .notification-item {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            display: flex;
            gap: 1rem;
            border-left: 4px solid #e5e7eb;
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .notification-item[data-type="registered"] { border-left-color: #10b981; }
        .notification-item[data-type="work_in_progress"] { border-left-color: #3b82f6; }
        .notification-item[data-type="resolved"] { border-left-color: #10b981; }
        .notification-item[data-type="rejected"] { border-left-color: #ef4444; }
        .notification-item[data-type="time_extended"] { border-left-color: #f59e0b; }
        .notification-item[data-type="submitted"] { border-left-color: #8b5cf6; }
        .notification-item[data-type="status_unresolved"] { border-left-color: #f59e0b; }
        
        .notification-item.unread {
            background: #f8fafc;
        }
        
        .notification-item.unread::after {
            content: '';
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
            width: 10px;
            height: 10px;
            background: #ef4444;
            border-radius: 50%;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.2);
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); }
            100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
        }
        
        .notification-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .notification-icon {
            font-size: 2rem;
            flex-shrink: 0;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f3f4f6;
            border-radius: 50%;
        }
        
        .notification-content {
            flex: 1;
        }
        
        .notification-content h4 {
            margin-bottom: 0.5rem;
            color: #111827;
            font-size: 1rem;
            font-weight: 600;
        }
        
        .notification-item.unread .notification-content h4 {
            font-weight: 700;
        }
        
        .notification-content p {
            color: #6b7280;
            margin-bottom: 1rem;
            line-height: 1.5;
        }
        
        .notification-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.875rem;
        }
        
        .notification-date {
            color: #9ca3af;
        }
        
        .notification-link {
            color: #6366f1;
            text-decoration: none;
            font-weight: 500;
            padding: 0.25rem 0.75rem;
            border: 1px solid #6366f1;
            border-radius: 6px;
            transition: all 0.3s;
        }
        
        .notification-link:hover {
            background: #6366f1;
            color: white;
        }
        
        .notification-type-badge {
            display: inline-block;
            padding: 0.125rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-left: 0.5rem;
            text-transform: uppercase;
        }
        
        .type-submitted { background: #ede9fe; color: #6d28d9; }
        .type-registered { background: #d1fae5; color: #065f46; }
        .type-work_in_progress { background: #dbeafe; color: #1e40af; }
        .type-resolved { background: #d1fae5; color: #065f46; }
        .type-rejected { background: #fee2e2; color: #991b1b; }
        .type-time_extended { background: #fef3c7; color: #92400e; }
        .type-status_unresolved { background: #fef3c7; color: #92400e; }
        
        .no-notifications {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 10px;
            color: #6b7280;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .no-notifications .icon {
            font-size: 4rem;
            display: block;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 2rem;
            background: #f9fafb;
            min-height: calc(100vh - 70px);
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">
                    Notifications
                    <?php if ($unread_count > 0): ?>
                        <span class="unread-count-badge" id="page-unread-badge"><?php echo $unread_count; ?> New</span>
                    <?php endif; ?>
                </h1>
                <div class="header-actions">
                    <?php if ($unread_count > 0): ?>
                        <button class="mark-all-read" id="mark-all-btn" onclick="markAllAsRead(event)">Mark all as read</button>
                    <?php endif; ?>
                    <select class="filter-dropdown" onchange="window.location.href='notifications.php' + (this.value ? '?type=' + this.value : '')">
                        <option value="">All Notifications</option>
                        <option value="submitted" <?php echo $filter_type == 'submitted' ? 'selected' : ''; ?>>Submitted</option>
                        <option value="registered" <?php echo $filter_type == 'registered' ? 'selected' : ''; ?>>Registered</option>
                        <option value="work_in_progress" <?php echo $filter_type == 'work_in_progress' ? 'selected' : ''; ?>>Work in Progress</option>
                        <option value="status_unresolved" <?php echo $filter_type == 'status_unresolved' ? 'selected' : ''; ?>>Unresolved</option>
                        <option value="time_extended" <?php echo $filter_type == 'time_extended' ? 'selected' : ''; ?>>Time Extended</option>
                        <option value="resolved" <?php echo $filter_type == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                        <option value="rejected" <?php echo $filter_type == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
            </div>
            
            <div class="notifications-container">
                <?php if (empty($notifications)): ?>
                    <div class="no-notifications">
                        <span class="icon">🔔</span>
                        <h3>No notifications</h3>
                        <p>You'll see updates about your complaints here</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($notifications as $notif): ?>
                        <div class="notification-item <?php echo !$notif['is_read'] ? 'unread' : ''; ?>" 
                             data-notification-id="<?php echo $notif['id']; ?>"
                             data-complaint-id="<?php echo $notif['complaint_id']; ?>"
                             data-type="<?php echo $notif['type']; ?>"
                             onclick="viewComplaint(<?php echo $notif['id']; ?>, <?php echo $notif['complaint_id']; ?>)">
                            
                            <div class="notification-icon">
                                <?php echo $notif['icon']; ?>
                            </div>
                            <div class="notification-content">
                                <h4>
                                    <?php echo htmlspecialchars($notif['title']); ?>
                                    <span class="notification-type-badge type-<?php echo $notif['type']; ?>">
                                        <?php echo str_replace('_', ' ', $notif['type']); ?>
                                    </span>
                                </h4>
                                <p><?php echo htmlspecialchars($notif['message']); ?></p>
                                <div class="notification-meta">
                                    <span class="notification-date">
                                        <?php 
                                        $created_time = strtotime($notif['created_at']);
                                        $current_time = time();
                                        $time_diff = $current_time - $created_time;
                                        
                                        if ($time_diff < 60) {
                                            echo 'Just now';
                                        } elseif ($time_diff < 3600) {
                                            $minutes = round($time_diff / 60);
                                            echo $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
                                        } elseif ($time_diff < 86400) {
                                            $hours = round($time_diff / 3600);
                                            echo $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
                                        } elseif ($time_diff < 604800) {
                                            $days = round($time_diff / 86400);
                                            echo $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
                                        } else {
                                            echo date('M d, Y', $created_time);
                                        }
                                        ?>
                                    </span>
                                    <a href="view-complaint.php?id=<?php echo $notif['complaint_id']; ?>" 
                                       class="notification-link"
                                       onclick="event.stopPropagation();">
                                        View Details →
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script>
        function viewComplaint(notificationId, complaintId) {
            // Mark notification as read
            fetch('notifications.php?action=mark_read&notification_id=' + notificationId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update UI
                        const notifElement = document.querySelector(`[data-notification-id="${notificationId}"]`);
                        if (notifElement) {
                            notifElement.classList.remove('unread');
                        }
                        
                        // Update all counts
                        updateNotificationCount(data.new_count);
                    }
                })
                .catch(error => console.error('Error:', error));
            
            // Navigate to complaint
            setTimeout(() => {
                window.location.href = 'view-complaint.php?id=' + complaintId + '&from=notifications';
            }, 300);
        }
        
        function markAllAsRead(event) {
            event.preventDefault();
            
            if (confirm('Mark all notifications as read?')) {
                fetch('notifications.php?action=mark_all_read')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Remove unread class from all notifications
                            document.querySelectorAll('.notification-item.unread').forEach(item => {
                                item.classList.remove('unread');
                            });
                            
                            // Update count to 0
                            updateNotificationCount(0);
                        }
                    })
                    .catch(error => console.error('Error:', error));
            }
        }
        
        function updateNotificationCount(count) {
            // Force count to be 0 or positive integer
            count = Math.max(0, parseInt(count) || 0);
            
            // Update page title and badge
            const pageBadge = document.getElementById('page-unread-badge');
            const markAllBtn = document.getElementById('mark-all-btn');
            
            if (count > 0) {
                if (pageBadge) {
                    pageBadge.textContent = count + ' New';
                } else {
                    const title = document.querySelector('.page-title');
                    if (title) {
                        const newBadge = document.createElement('span');
                        newBadge.className = 'unread-count-badge';
                        newBadge.id = 'page-unread-badge';
                        newBadge.textContent = count + ' New';
                        title.appendChild(newBadge);
                    }
                }
                
                // Show mark all button
                if (markAllBtn) {
                    markAllBtn.style.display = 'inline-block';
                }
                
                document.title = `Notifications (${count}) - CMS`;
            } else {
                // Remove badge when count is 0
                if (pageBadge) {
                    pageBadge.remove();
                }
                
                // Remove mark all button
                if (markAllBtn) {
                    markAllBtn.remove();
                }
                
                document.title = 'Notifications - CMS';
            }
            
            // Update sidebar badge
            const sidebarBadge = document.getElementById('sidebar-notification-badge');
            if (count > 0) {
                if (sidebarBadge) {
                    sidebarBadge.textContent = count;
                    sidebarBadge.style.display = 'inline-block';
                } else {
                    // Create new badge if it doesn't exist
                    const notifLink = document.querySelector('.nav-item[href="notifications.php"]');
                    if (notifLink) {
                        const newBadge = document.createElement('span');
                        newBadge.className = 'notification-badge';
                        newBadge.id = 'sidebar-notification-badge';
                        newBadge.textContent = count;
                        notifLink.appendChild(newBadge);
                    }
                }
            } else {
                // Remove sidebar badge when count is 0
                if (sidebarBadge) {
                    sidebarBadge.remove();
                }
            }
            
            // Update localStorage for cross-tab sync
            localStorage.setItem('notification_count', count.toString());
            localStorage.setItem('notification_update_time', Date.now().toString());
            
            // Trigger storage event for other tabs/windows
            try {
                // Create a custom event for same-tab updates
                window.dispatchEvent(new CustomEvent('notificationCountUpdate', { 
                    detail: { count: count } 
                }));
                
                // For cross-tab updates
                window.localStorage.setItem('notification_trigger', Date.now() + ':' + count);
            } catch (e) {
                console.error('Error dispatching event:', e);
            }
        }
        
        // Listen for storage events from other tabs
        window.addEventListener('storage', function(e) {
            if (e.key === 'notification_trigger' || e.key === 'notification_count') {
                const newCount = e.key === 'notification_trigger' 
                    ? parseInt(e.newValue.split(':')[1]) 
                    : parseInt(e.newValue);
                    
                if (!isNaN(newCount)) {
                    // Update sidebar badge only (don't reload page)
                    const sidebarBadge = document.getElementById('sidebar-notification-badge');
                    if (newCount > 0) {
                        if (sidebarBadge) {
                            sidebarBadge.textContent = newCount;
                            sidebarBadge.style.display = 'inline-block';
                        } else {
                            const notifLink = document.querySelector('.nav-item[href="notifications.php"]');
                            if (notifLink) {
                                const newBadge = document.createElement('span');
                                newBadge.className = 'notification-badge';
                                newBadge.id = 'sidebar-notification-badge';
                                newBadge.textContent = newCount;
                                notifLink.appendChild(newBadge);
                            }
                        }
                    } else {
                        if (sidebarBadge) {
                            sidebarBadge.remove();
                        }
                    }
                }
            }
        });
        
        // Listen for custom events (same tab)
        window.addEventListener('notificationCountUpdate', function(e) {
            const count = e.detail.count;
            localStorage.setItem('notification_count', count.toString());
        });
        
        // Initialize count on page load
        document.addEventListener('DOMContentLoaded', function() {
            localStorage.setItem('notification_count', '<?php echo $unread_count; ?>');
        });
        
      
    </script>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>