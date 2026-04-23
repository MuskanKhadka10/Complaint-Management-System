<?php
// subadmin/includes/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
$current_status = $_GET['status'] ?? '';
?>
<aside class="sidebar">
    <nav>
        <div class="nav-section">
            <div class="nav-title">MAIN</div>
            <a href="dashboard.php" class="nav-item <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                All Complaints
            </a>
           
            <a href="complaints.php?status=unresolved" class="nav-item <?php echo ($current_page == 'complaints.php' && $current_status == 'unresolved') ? 'active' : ''; ?>">
                Unresolved
            </a>
            <a href="complaints.php?status=work_in_progress" class="nav-item <?php echo ($current_page == 'complaints.php' && $current_status == 'work_in_progress') ? 'active' : ''; ?>">
                In Progress
            </a>
            <a href="complaints.php?status=resolved" class="nav-item <?php echo ($current_page == 'complaints.php' && $current_status == 'resolved') ? 'active' : ''; ?>">
                Resolved
            </a>
        </div>
       
    </nav>
</aside>

<script>
// Sidebar Scroll Position Holder
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.querySelector('.sidebar');
    if (!sidebar) return;
    
    const scrollKey = 'subadminSidebarScrollPosition';
    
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
    color: var(--subadmin-primary);
    padding-left: 2rem;
}

.nav-item.active {
    background: linear-gradient(135deg, var(--subadmin-primary) 0%, var(--subadmin-secondary) 100%);
    color: white;
}

.nav-item.active::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: var(--subadmin-primary);
}

/* For subadmin-specific colors */
:root {
    --subadmin-primary: #00b4db;
    --subadmin-secondary: #0083b0;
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