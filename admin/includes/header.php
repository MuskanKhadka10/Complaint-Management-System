<?php
// admin/includes/header.php - Updated with correct profile photo path handling

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get database connection to fetch profile photo and whistleblowing stats
require_once __DIR__ . '/../../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get admin details including profile photo
$admin_profile_photo = null;
$session_admin_name = 'Administrator';
$session_admin_email = '';

if (isset($_SESSION['user_id'])) {
    $query = "SELECT name, email, profile_photo FROM users WHERE id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $admin_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin_info) {
        $session_admin_name = $admin_info['name'];
        $session_admin_email = $admin_info['email'];
        $admin_profile_photo = $admin_info['profile_photo'];
    }
}

// Get initials for fallback
$names = explode(' ', $session_admin_name);
$initials = strtoupper(substr($names[0], 0, 1) . (isset($names[1]) ? substr($names[1], 0, 1) : ''));

// Build the correct URL for the profile photo - MATCHING USER HEADER LOGIC
$show_photo = false;
$photo_url = '';

if ($admin_profile_photo) {
    // Check if the file exists in the OLD location (outside project root)
    $old_location = __DIR__ . '/../../../' . $admin_profile_photo;
    // Check if file exists in the NEW location (inside project at root level)
    $new_location = __DIR__ . '/../../' . $admin_profile_photo;
    
    if (file_exists($old_location)) {
        // File is in old location - use absolute URL
        $photo_url = '/uploads/profile_photos/' . basename($admin_profile_photo);
        $show_photo = true;
    } elseif (file_exists($new_location)) {
        // File is in new location - build correct relative path
        // From admin/includes/ we need to go up two levels
        $photo_url = '../../' . $admin_profile_photo;
        $show_photo = true;
    }
}

// Get whistleblowing stats for notification
$wb_file = dirname(__DIR__) . '/../whistleblowing/classes/Whistleblowing.php';
$newReports = 0;
if (file_exists($wb_file)) {
    require_once $wb_file;
    $wb = new Whistleblowing();
    $wbStats = $wb->getStatistics();
    $newReports = $wbStats['new'] ?? 0;
}
?>
<header class="header">
    <div class="header-content">
        <div class="logo">
            <span>CMS Admin</span>
            <span class="admin-badge">ADMIN</span>
        </div>
        <div class="header-actions">
            <!-- Whistleblowing Quick Access -->
            <?php if (file_exists($wb_file)): ?>
            <a href="whistleblowing-reports.php" class="wb-quick-access" title="Whistleblowing Reports">
                <span class="wb-icon">🔒</span>
                <span class="wb-text">Whistleblowing</span>
                <?php if ($newReports > 0): ?>
                    <span class="wb-badge"><?php echo $newReports; ?></span>
                <?php endif; ?>
            </a>
            <?php endif; ?>
            
            <div class="user-info">
                <span class="welcome-text">Welcome, <?php echo htmlspecialchars($session_admin_name); ?></span>
                
                <div class="user-menu-container">
                    <div class="user-avatar" onclick="toggleUserMenu(event)" role="button" aria-haspopup="true" aria-expanded="false" tabindex="0">
                        <?php if ($show_photo): ?>
                            <img src="<?php echo htmlspecialchars($photo_url); ?>?t=<?php echo time(); ?>" 
                                 alt="Profile Photo" 
                                 class="avatar-img"
                                 onerror="this.style.display='none'; this.parentElement.innerHTML='<span class=\'avatar-initials\'><?php echo $initials; ?></span>';">
                        <?php else: ?>
                            <span class="avatar-initials"><?php echo $initials; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="user-dropdown" id="userDropdown">
                        <div class="dropdown-header">
                            <div class="dropdown-avatar">
                                <?php if ($show_photo): ?>
                                    <img src="<?php echo htmlspecialchars($photo_url); ?>?t=<?php echo time(); ?>" 
                                         alt="Profile Photo" 
                                         class="dropdown-avatar-img"
                                         onerror="this.style.display='none'; this.parentElement.innerHTML='<span class=\'avatar-initials-large\'><?php echo $initials; ?></span>';">
                                <?php else: ?>
                                    <span class="avatar-initials-large"><?php echo $initials; ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="dropdown-info">
                                <div class="dropdown-name"><?php echo htmlspecialchars($session_admin_name); ?></div>
                                <div class="dropdown-email"><?php echo htmlspecialchars($session_admin_email); ?></div>
                                <div class="dropdown-role">System Administrator</div>
                            </div>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a href="profile.php" class="dropdown-item">
                            <svg class="dropdown-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            My Profile
                        </a>
                        <a href="change-password.php" class="dropdown-item">
                            <svg class="dropdown-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                            Change Password
                        </a>
                        
                        
                        <div class="dropdown-divider"></div>
                        <a href="../logout.php" class="dropdown-item logout-item">
                            <svg class="dropdown-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                <polyline points="16 17 21 12 16 7"></polyline>
                                <line x1="21" y1="12" x2="9" y2="12"></line>
                            </svg>
                            Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<style>
/* Header Styles */
.header {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 70px;
    background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
    color: white;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    z-index: 1000;
}

.header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    height: 100%;
    padding: 0 2rem;
    max-width: 100%;
}

.logo {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.logo span:first-child {
    font-size: 1.5rem;
    font-weight: bold;
}

.admin-badge {
    background-color: #ef4444;
    color: white;
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
}

.header-actions {
    display: flex;
    align-items: center;
    gap: 1.5rem;
}

/* Whistleblowing Quick Access */
.wb-quick-access {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    background: rgba(255,255,255,0.15);
    padding: 0.5rem 1rem;
    border-radius: 8px;
    text-decoration: none;
    color: white;
    transition: all 0.3s ease;
    position: relative;
    border: 1px solid rgba(255,255,255,0.2);
}

.wb-quick-access:hover {
    background: rgba(255,255,255,0.25);
    transform: translateY(-1px);
}

.wb-icon {
    font-size: 1.25rem;
}

.wb-text {
    font-weight: 500;
}

.wb-badge {
    position: absolute;
    top: -8px;
    right: -8px;
    background: #ef4444;
    color: white;
    font-size: 0.7rem;
    font-weight: bold;
    padding: 0.2rem 0.5rem;
    border-radius: 10px;
    min-width: 20px;
    text-align: center;
    animation: pulse 2s infinite;
    border: 2px solid #1e3c72;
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

/* User Info and Dropdown */
.user-info {
    display: flex;
    align-items: center;
    gap: 1rem;
    position: relative;
}

.welcome-text {
    font-size: 0.875rem;
    color: white;
    font-weight: 500;
}

.user-menu-container {
    position: relative;
}

.user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.2);
    border: 2px solid rgba(255, 255, 255, 0.3);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.875rem;
    backdrop-filter: blur(10px);
    cursor: pointer;
    transition: all 0.2s;
    overflow: hidden;
    position: relative;
}

.user-avatar:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: scale(1.05);
}

.user-avatar:focus {
    outline: 2px solid white;
    outline-offset: 2px;
}

.avatar-img {
    position: absolute !important;
    top: 0 !important;
    left: 0 !important;
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
}

.avatar-initials {
    pointer-events: none;
    position: relative;
    z-index: 1;
}

.user-dropdown {
    position: absolute;
    top: calc(100% + 10px);
    right: 0;
    width: 280px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
    opacity: 0;
    visibility: hidden;
    transform: translateY(-10px);
    transition: all 0.3s ease;
    z-index: 1001;
}

.user-dropdown::before {
    content: '';
    position: absolute;
    top: -8px;
    right: 15px;
    width: 16px;
    height: 16px;
    background: white;
    transform: rotate(45deg);
    border-radius: 3px;
}

.user-dropdown.active {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

.dropdown-header {
    padding: 1.25rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
    border-radius: 12px 12px 0 0;
    position: relative;
}

.dropdown-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.2);
    border: 2px solid rgba(255, 255, 255, 0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    flex-shrink: 0;
    position: relative;
}

.dropdown-avatar-img {
    position: absolute !important;
    top: 0 !important;
    left: 0 !important;
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
}

.avatar-initials-large {
    color: white;
    font-weight: 700;
    font-size: 1.25rem;
    position: relative;
    z-index: 1;
}

.dropdown-info {
    flex: 1;
    overflow: hidden;
}

.dropdown-name {
    color: white;
    font-weight: 600;
    font-size: 0.95rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.dropdown-email {
    color: rgba(255, 255, 255, 0.9);
    font-size: 0.8rem;
    margin-top: 0.25rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.dropdown-role {
    background: rgba(255, 255, 255, 0.2);
    color: white;
    font-size: 0.7rem;
    font-weight: 600;
    padding: 0.15rem 0.5rem;
    border-radius: 4px;
    display: inline-block;
    margin-top: 0.35rem;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

.dropdown-divider {
    height: 1px;
    background: #e5e7eb;
}

.dropdown-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem 1.25rem;
    color: #374151;
    text-decoration: none;
    font-size: 0.875rem;
    transition: all 0.2s;
}

.dropdown-item:hover {
    background: #f9fafb;
    color: #1e3c72;
}

.dropdown-item:focus {
    background: #f9fafb;
    outline: 2px solid #1e3c72;
    outline-offset: -2px;
}

.dropdown-icon {
    width: 18px;
    height: 18px;
    opacity: 0.6;
    flex-shrink: 0;
}

.dropdown-item:hover .dropdown-icon {
    opacity: 1;
    color: #1e3c72;
}

.logout-item {
    color: #ef4444;
}

.logout-item:hover {
    background: #fee;
    color: #dc2626;
}

.logout-item:hover .dropdown-icon {
    color: #dc2626;
}

/* Body adjustment for fixed header */
body {
    padding-top: 70px;
}

@keyframes dropdownSlide {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.user-dropdown.active {
    animation: dropdownSlide 0.3s ease forwards;
}

/* Responsive */
@media (max-width: 768px) {
    .header-content {
        padding: 0 1rem;
    }
    
    .logo span:first-child {
        font-size: 1.25rem;
    }
    
    .wb-text {
        display: none;
    }
    
    .welcome-text {
        display: none;
    }
    
    .user-dropdown {
        width: 240px;
        right: -10px;
    }
    
    .user-dropdown::before {
        right: 25px;
    }
    
    .dropdown-header {
        padding: 1rem;
    }
    
    .dropdown-avatar {
        width: 40px;
        height: 40px;
    }
    
    .avatar-initials-large {
        font-size: 1rem;
    }
    
    .dropdown-name {
        font-size: 0.875rem;
    }
    
    .dropdown-email {
        font-size: 0.75rem;
    }
}

@media (max-width: 480px) {
    .admin-badge {
        display: none;
    }
    
    .header {
        height: 60px;
    }
    
    body {
        padding-top: 60px;
    }
    
    .logo span:first-child {
        font-size: 1.1rem;
    }
    
    .user-avatar {
        width: 36px;
        height: 36px;
        font-size: 0.75rem;
    }
    
    .user-dropdown {
        width: 220px;
        right: -5px;
    }
    
    .dropdown-item {
        padding: 0.625rem 1rem;
        font-size: 0.813rem;
    }
    
    .dropdown-icon {
        width: 16px;
        height: 16px;
    }
}
</style>

<script>
function toggleUserMenu(event) {
    event.stopPropagation();
    const dropdown = document.getElementById('userDropdown');
    dropdown.classList.toggle('active');
    
    const isActive = dropdown.classList.contains('active');
    event.currentTarget.setAttribute('aria-expanded', isActive);
}

document.addEventListener('click', function(event) {
    const dropdown = document.getElementById('userDropdown');
    const userAvatar = document.querySelector('.user-avatar');
    
    if (dropdown && !dropdown.contains(event.target) && event.target !== userAvatar) {
        dropdown.classList.remove('active');
        if (userAvatar) {
            userAvatar.setAttribute('aria-expanded', 'false');
        }
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const userDropdown = document.getElementById('userDropdown');
    if (userDropdown) {
        userDropdown.addEventListener('click', function(event) {
            event.stopPropagation();
        });
    }
    
    const userAvatar = document.querySelector('.user-avatar');
    if (userAvatar) {
        userAvatar.addEventListener('keydown', function(event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                toggleUserMenu(event);
            }
        });
    }
});

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        const dropdown = document.getElementById('userDropdown');
        const userAvatar = document.querySelector('.user-avatar');
        if (dropdown) {
            dropdown.classList.remove('active');
        }
        if (userAvatar) {
            userAvatar.setAttribute('aria-expanded', 'false');
        }
    }
});
</script>