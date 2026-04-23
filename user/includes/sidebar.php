<?php
// user/includes/sidebar.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF']);

// Get database connection
require_once __DIR__ . '/../../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Create notifications table if it doesn't exist (ensure table exists before handler)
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

try {
    $db->exec($create_table);
} catch (PDOException $e) {
    // Table might already exist
}

// Include notification handler to create/check notifications on every page load
if (isset($_SESSION['user_id'])) {
    // Function to create notification
    function createNotificationIfNotExists($db, $user_id, $complaint_id, $type, $title, $message, $icon, $event_time = null) {
        // Check if notification already exists
        $check_query = "SELECT id FROM notifications 
                       WHERE user_id = :user_id 
                       AND complaint_id = :complaint_id 
                       AND type = :type";
        
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':user_id', $user_id);
        $check_stmt->bindParam(':complaint_id', $complaint_id);
        $check_stmt->bindParam(':type', $type);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() > 0) {
            return false; // Notification already exists
        }
        
        $query = "INSERT INTO notifications (user_id, complaint_id, type, title, message, icon, created_at, event_timestamp) 
                  VALUES (:user_id, :complaint_id, :type, :title, :message, :icon, NOW(), :event_time)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':complaint_id', $complaint_id);
        $stmt->bindParam(':type', $type);
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':message', $message);
        $stmt->bindParam(':icon', $icon);
        $event_time = $event_time ?: null;
        $stmt->bindParam(':event_time', $event_time, PDO::PARAM_STR | PDO::PARAM_NULL);
        
        try {
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error creating notification: " . $e->getMessage());
            return false;
        }
    }
    
    // Check and create notifications for user's complaints
    try {
        $track_query = "SELECT 
            c.id, c.title, c.status, c.created_at, c.last_status_change,
            c.is_registered, c.registered_at, c.work_started_at, c.resolved_at,
            c.is_rejected, c.rejected_at, c.rejection_reason,
            c.estimated_resolution_hours, c.last_extension_at, c.last_extension_hours,
            c.extension_reason,
            reg_user.name as registered_by_name,
            ext_user.name as extended_by_name
        FROM complaints c
        LEFT JOIN users reg_user ON c.registered_by = reg_user.id
        LEFT JOIN users ext_user ON c.extended_by = ext_user.id
        WHERE c.user_id = :user_id AND c.is_deleted = 0";
        
        $track_stmt = $db->prepare($track_query);
        $track_stmt->bindParam(':user_id', $_SESSION['user_id']);
        $track_stmt->execute();
        $complaints = $track_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($complaints as $comp) {
            $complaint_id = $comp['id'];
            $complaint_title = $comp['title'];
            
            // Create submission notification
            if ($comp['created_at']) {
                $message = "Your complaint \"{$complaint_title}\" has been submitted successfully. ID: #" . str_pad($complaint_id, 5, '0', STR_PAD_LEFT);
                createNotificationIfNotExists($db, $_SESSION['user_id'], $complaint_id, 'submitted', 
                    'Complaint Submitted', $message, '📝', $comp['created_at']);
            }
            
            // Create registration notification
            if ($comp['is_registered'] && $comp['registered_at']) {
                $registered_by = $comp['registered_by_name'] ?? 'Administrator';
                createNotificationIfNotExists($db, $_SESSION['user_id'], $complaint_id, 'registered',
                    'Complaint Registered',
                    "Your complaint \"{$complaint_title}\" has been registered by {$registered_by}.",
                    '✅', $comp['registered_at']);
            }
            
            // Create work in progress notification
            if ($comp['status'] == 'work_in_progress' && $comp['work_started_at']) {
                createNotificationIfNotExists($db, $_SESSION['user_id'], $complaint_id, 'work_in_progress',
                    'Work In Progress',
                    "Your complaint \"{$complaint_title}\" is now being actively worked on.",
                    '🔄', $comp['work_started_at']);
            }
            
            // Create resolved notification
            if ($comp['status'] == 'resolved' && $comp['resolved_at']) {
                createNotificationIfNotExists($db, $_SESSION['user_id'], $complaint_id, 'resolved',
                    'Complaint Resolved',
                    "Your complaint \"{$complaint_title}\" has been resolved. Please provide your feedback.",
                    '✅', $comp['resolved_at']);
            }
            
            // Create rejected notification
            if ($comp['is_rejected'] && $comp['rejected_at']) {
                $message = "Your complaint \"{$complaint_title}\" has been rejected.";
                if ($comp['rejection_reason']) {
                    $message .= " Reason: {$comp['rejection_reason']}";
                }
                createNotificationIfNotExists($db, $_SESSION['user_id'], $complaint_id, 'rejected',
                    'Complaint Rejected', $message, '❌', $comp['rejected_at']);
            }
            
            // Create time extension notification
            if ($comp['last_extension_at']) {
                $extended_by = $comp['extended_by_name'] ?? 'Administrator';
                $hours = $comp['last_extension_hours'] ?? 'additional';
                $reason = $comp['extension_reason'] ? " Reason: {$comp['extension_reason']}" : "";
                createNotificationIfNotExists($db, $_SESSION['user_id'], $complaint_id, 'time_extended',
                    'Resolution Time Extended',
                    "Resolution time for \"{$complaint_title}\" has been extended by {$hours} hours by {$extended_by}.{$reason}",
                    '⏰', $comp['last_extension_at']);
            }
        }
    } catch (PDOException $e) {
        error_log("Error tracking complaints: " . $e->getMessage());
    }
}

// Get unread notification count
$notification_count = 0;
try {
    if (isset($_SESSION['user_id'])) {
        $count_query = "SELECT COUNT(*) as count FROM notifications 
                       WHERE user_id = :user_id AND is_read = 0";
        $count_stmt = $db->prepare($count_query);
        $count_stmt->bindParam(':user_id', $_SESSION['user_id']);
        $count_stmt->execute();
        $result = $count_stmt->fetch(PDO::FETCH_ASSOC);
        $notification_count = $result['count'];
    }
} catch (Exception $e) {
    $notification_count = 0;
}
?>

<aside class="sidebar">
    <nav>
        <a href="complaint.php" class="nav-item <?php echo $current_page == 'complaint.php' ? 'active' : ''; ?>">
            Dashboard
        </a>
        <a href="dashboard.php" class="nav-item <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
            My Complaints
        </a>
        <a href="new-complaint.php" class="nav-item <?php echo $current_page == 'new-complaint.php' ? 'active' : ''; ?>">
            New Complaint
        </a>
        <a href="complaint-history.php" class="nav-item <?php echo $current_page == 'complaint-history.php' ? 'active' : ''; ?>">
            History
        </a>
       
        <a href="notifications.php" class="nav-item <?php echo $current_page == 'notifications.php' ? 'active' : ''; ?>">
            Notifications
            <?php if ($notification_count > 0): ?>
                <span class="notification-badge" id="sidebar-notification-badge"><?php echo $notification_count; ?></span>
            <?php endif; ?>
        </a>
          <a href="reports.php" class="nav-item <?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
             Reports
        </a>
        <a href="help.php" class="nav-item <?php echo $current_page == 'help.php' ? 'active' : ''; ?>">
            Help & Support
        </a>
    </nav>
</aside>

<style>
.sidebar {
    position: fixed;
    left: 0;
    top: 70px;
    width: 250px;
    height: calc(100vh - 70px);
    background: #ffffff;
    border-right: 1px solid #e5e7eb;
    overflow-y: auto;
    z-index: 100;
}

.sidebar::-webkit-scrollbar {
    width: 6px;
}

.sidebar::-webkit-scrollbar-track {
    background: #f9fafb;
}

.sidebar::-webkit-scrollbar-thumb {
    background: #d1d5db;
    border-radius: 3px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: #9ca3af;
}

.sidebar nav {
    padding: 1rem 0;
}

.nav-item {
    position: relative;
    display: block;
    padding: 0.875rem 1.5rem;
    color: #4b5563;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.2s;
    border-left: 3px solid transparent;
}

.nav-item:hover {
    background: #f9fafb;
    color: #667eea;
    border-left-color: #667eea;
}

.nav-item.active {
    background: linear-gradient(90deg, #f3f4f6 0%, #ffffff 100%);
    color: #667eea;
    border-left-color: #667eea;
    font-weight: 600;
}

.notification-badge {
    position: absolute;
    top: 50%;
    right: 20px;
    transform: translateY(-50%);
    background-color: #ef4444;
    color: white;
    font-size: 0.75rem;
    font-weight: bold;
    padding: 0.125rem 0.5rem;
    border-radius: 10px;
    min-width: 20px;
    text-align: center;
    animation: badgePulse 2s infinite;
}

@keyframes badgePulse {
    0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.4); }
    70% { box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); }
    100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
}

.nav-item.active .notification-badge {
    background-color: white;
    color: #ef4444;
    border: 2px solid #ef4444;
}

.main-content {
    flex: 1;
    margin-left: 250px;
    padding: 2rem;
    background: #f9fafb;
    min-height: calc(100vh - 70px);
}

@media (max-width: 1024px) {
    .sidebar {
        transform: translateX(-100%);
        transition: transform 0.3s ease;
    }
    
    .sidebar.active {
        transform: translateX(0);
    }
    
    .main-content {
        margin-left: 0;
    }
}
</style>

<script>
// Update notification count from localStorage
function updateSidebarNotificationCount() {
    const storedCount = localStorage.getItem('notification_count');
    if (storedCount !== null) {
        const count = parseInt(storedCount) || 0;
        const badge = document.getElementById('sidebar-notification-badge');
        
        if (count > 0) {
            if (badge) {
                badge.textContent = count;
                badge.style.display = 'inline-block';
            } else {
                const notifLink = document.querySelector('.nav-item[href="notifications.php"]');
                if (notifLink && !notifLink.querySelector('.notification-badge')) {
                    const newBadge = document.createElement('span');
                    newBadge.className = 'notification-badge';
                    newBadge.id = 'sidebar-notification-badge';
                    newBadge.textContent = count;
                    notifLink.appendChild(newBadge);
                }
            }
        } else {
            if (badge) {
                badge.remove();
            }
        }
    }
}

// Listen for storage events from other tabs
window.addEventListener('storage', function(e) {
    if (e.key === 'notification_count' || e.key === 'notification_trigger') {
        updateSidebarNotificationCount();
    }
});

// Set initial count in localStorage
localStorage.setItem('notification_count', '<?php echo $notification_count; ?>');

// Update on page load
document.addEventListener('DOMContentLoaded', updateSidebarNotificationCount);
</script>