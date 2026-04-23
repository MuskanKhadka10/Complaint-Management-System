<?php
// admin/includes/sidebar.php - Fixed with proper notification handling for Forwarded Complaints
$current_page = basename($_SERVER['PHP_SELF']);

// Initialize database connection if not already set
if (!isset($db)) {
    require_once dirname(__DIR__) . '/../config/database.php';
    $database = new Database();
    $db = $database->getConnection();
}
?>
<aside class="sidebar">
    <nav>
        <div class="nav-section">
            <div class="nav-title">MAIN</div>
            <a href="dashboard.php" class="nav-item <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                Dashboard
            </a>
            <a href="complaints.php" class="nav-item <?php echo $current_page == 'complaints.php' && !isset($_GET['status']) ? 'active' : ''; ?>">
                All Complaints
            </a>
            <a href="complaints.php?status=unresolved" class="nav-item <?php echo $current_page == 'complaints.php' && isset($_GET['status']) && $_GET['status'] == 'unresolved' ? 'active' : ''; ?>">
                Unresolved
            </a>
            <a href="complaints.php?status=work_in_progress" class="nav-item <?php echo $current_page == 'complaints.php' && isset($_GET['status']) && $_GET['status'] == 'work_in_progress' ? 'active' : ''; ?>">
                Pending Review
            </a>
            <a href="complaints.php?status=resolved" class="nav-item <?php echo $current_page == 'complaints.php' && isset($_GET['status']) && $_GET['status'] == 'resolved' ? 'active' : ''; ?>">
                Resolved
            </a>
            <a href="forwarded-complaints.php" class="nav-item <?php echo $current_page == 'forwarded-complaints.php' ? 'active' : ''; ?>" style="position: relative;">
                <span style="display: inline-flex; align-items: center; gap: 0.5rem;">
                    <span style="font-size: 1.1rem;">↗</span> Forwarded Complaints
                </span>
                <?php 
                // Get count of unseen forwarded complaints
                try {
                    // First check if notification_seen column exists
                    $check_column = "SHOW COLUMNS FROM complaint_forwards LIKE 'notification_seen'";
                    $check_stmt = $db->prepare($check_column);
                    $check_stmt->execute();
                    $column_exists = $check_stmt->rowCount() > 0;
                    
                    if ($column_exists) {
                        // Check for unseen forwarded complaints
                        $count_query = "SELECT COUNT(DISTINCT c.id) as total 
                                        FROM complaints c 
                                        INNER JOIN complaint_forwards cf ON c.id = cf.complaint_id 
                                        WHERE c.assigned_to IS NOT NULL 
                                        AND c.is_deleted = 0 
                                        AND cf.is_active = 1
                                        AND (cf.notification_seen = 0 OR cf.notification_seen IS NULL)";
                        $count_stmt = $db->prepare($count_query);
                        $count_stmt->execute();
                        $unseen_count = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
                        
                        if ($unseen_count > 0): ?>
                            <span class="nav-badge"><?php echo $unseen_count; ?></span>
                        <?php endif;
                    } else {
                        // Fallback: show total count if column doesn't exist yet
                        $count_query = "SELECT COUNT(*) as total FROM complaints WHERE assigned_to IS NOT NULL AND is_deleted = 0";
                        $count_stmt = $db->prepare($count_query);
                        $count_stmt->execute();
                        $forwarded_count = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
                        
                        if ($forwarded_count > 0): ?>
                            <span class="nav-badge"><?php echo $forwarded_count; ?></span>
                        <?php endif;
                    }
                } catch (Exception $e) {
                    // Silently fail if there's an error
                }
                ?>
            </a>
        </div>
        
        <div class="nav-section">
            <div class="nav-title">EMPLOYEE MANAGEMENT</div>
            <a href="employees.php" class="nav-item <?php echo $current_page == 'employees.php' ? 'active' : ''; ?>">
                Employees
            </a>
            <a href="add-employee.php" class="nav-item <?php echo $current_page == 'add-employee.php' ? 'active' : ''; ?>">
                Add Employee
            </a>
        </div>
        
        <div class="nav-section">
            <div class="nav-title">SUB-ADMIN MANAGEMENT</div>
            <a href="manage-subadmins.php" class="nav-item <?php echo $current_page == 'manage-subadmins.php' ? 'active' : ''; ?>">
                Manage Sub-Admins
            </a>
            <a href="create-subadmin.php" class="nav-item <?php echo $current_page == 'create-subadmin.php' ? 'active' : ''; ?>">
                Create Sub-Admin
            </a>
        </div>
        
        <div class="nav-section">
            <div class="nav-title">MANAGEMENT</div>
            <a href="users.php" class="nav-item <?php echo in_array($current_page, ['users.php', 'create-user.php', 'edit-user.php']) ? 'active' : ''; ?>">
                CMS Users
            </a>
            <a href="categories.php" class="nav-item <?php echo $current_page == 'categories.php' ? 'active' : ''; ?>">
                Categories
            </a>
            <a href="feedbacks.php" class="nav-item <?php echo $current_page == 'feedbacks.php' ? 'active' : ''; ?>">
                Feedbacks
            </a>
            <a href="reports.php" class="nav-item <?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                Reports
            </a>
        </div>
        

    </nav>
</aside>

<script>
// Sidebar Scroll Position Holder
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.querySelector('.sidebar');
    if (!sidebar) return;
    
    const scrollKey = 'adminSidebarScrollPosition';
    
    // Restore scroll position
    const savedScrollPosition = sessionStorage.getItem(scrollKey);
    if (savedScrollPosition !== null) {
        sidebar.scrollTop = parseInt(savedScrollPosition);
    }
    
    // Save scroll position on scroll
    let scrollTimeout;
    sidebar.addEventListener('scroll', function() {
        clearTimeout(scrollTimeout);
        scrollTimeout = setTimeout(function() {
            sessionStorage.setItem(scrollKey, sidebar.scrollTop);
        }, 100);
    });
    
    // Save scroll position before page unload
    window.addEventListener('beforeunload', function() {
        sessionStorage.setItem(scrollKey, sidebar.scrollTop);
    });
});
</script>

<style>
.sidebar {
    position: fixed;
    left: 0;
    top: 70px;
    width: 250px;
    background: var(--bg-secondary);
    box-shadow: 2px 0 10px rgba(0,0,0,0.05);
    overflow-y: auto;
    overflow-x: hidden;
    height: calc(100vh - 70px);
    z-index: 100;
}

/* Custom Scrollbar */
.sidebar::-webkit-scrollbar {
    width: 6px;
}

.sidebar::-webkit-scrollbar-track {
    background: rgba(0,0,0,0.05);
}

.sidebar::-webkit-scrollbar-thumb {
    background: rgba(0,0,0,0.2);
    border-radius: 3px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: rgba(0,0,0,0.3);
}

.sidebar nav {
    padding: 1rem 0;
}

.nav-section {
    margin-bottom: 2rem;
}

.nav-title {
    font-size: 0.75rem;
    font-weight: 600;
    color: #9ca3af;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    padding: 0 1.5rem;
    margin-bottom: 0.5rem;
}

.nav-item {
    display: flex;
    align-items: center;
    padding: 0.875rem 1.5rem;
    color: var(--text-secondary);
    transition: all 0.3s ease;
    font-weight: 500;
    text-decoration: none;
    position: relative;
}

.nav-item:hover {
    background-color: var(--bg-primary);
    color: var(--primary-color);
    padding-left: 2rem;
}

.nav-item.active {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    color: white;
}

.nav-item.active::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: var(--primary-color);
}

/* Badge for forwarded count */
.nav-badge {
    position: absolute;
    right: 1.5rem;
    background: #ef4444;
    color: white;
    font-size: 0.7rem;
    padding: 0.15rem 0.4rem;
    border-radius: 10px;
    font-weight: 600;
    min-width: 20px;
    text-align: center;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% {
        box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(239, 68, 68, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(239, 68, 68, 0);
    }
}

/* For admin-specific colors */
:root {
    --admin-primary: #1e3c72;
    --admin-secondary: #2a5298;
}

/* Override primary colors for admin */
.nav-item.active {
    background: linear-gradient(135deg, var(--admin-primary) 0%, var(--admin-secondary) 100%);
}

.nav-item.active::before {
    background: var(--admin-primary);
}

.nav-item:hover {
    color: var(--admin-primary);
}

/* Main content adjustment - CRITICAL for layout */
body > *:not(.header):not(.sidebar) {
    margin-left: 250px;
}

/* Responsive */
@media (max-width: 768px) {
    .sidebar {
        position: fixed;
        left: -250px;
        top: 70px;
        height: calc(100vh - 70px);
        z-index: 1000;
        transition: left 0.3s ease;
    }
    
    .sidebar.active {
        left: 0;
    }
    
    body > *:not(.header):not(.sidebar) {
        margin-left: 0;
    }
}
</style>