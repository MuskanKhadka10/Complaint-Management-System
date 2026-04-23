<?php
// admin/profile.php - Updated to match user profile design

// Error reporting settings for production
error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);
ini_set('display_errors', 0);

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/User.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$user = new User($db);

// Check if user is admin
$auth->requireAdmin();

// Get admin user details
$admin_data = $user->getUserById($_SESSION['user_id']);

$success = '';
$error = '';

// Handle profile photo upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['profile_photo'])) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
    $max_size = 2 * 1024 * 1024; // 2MB
    
    $file = $_FILES['profile_photo'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        if (!in_array($file['type'], $allowed_types)) {
            $error = 'Please upload a valid image file (JPG, PNG, GIF).';
        } elseif ($file['size'] > $max_size) {
            $error = 'File size must be less than 2MB.';
        } else {
            // Create upload directory if it doesn't exist
            $upload_dir = '../../uploads/profile_photos/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'admin_' . $_SESSION['user_id'] . '_' . time() . '.' . $extension;
            $upload_path = $upload_dir . $filename;
            
            // Delete old profile photo if exists
            if ($admin_data['profile_photo']) {
                $old_photo_path = '../../' . $admin_data['profile_photo'];
                if (file_exists($old_photo_path)) {
                    unlink($old_photo_path);
                }
            }
            
            // Upload new photo
            if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                // Store relative path in database
                $db_path = 'uploads/profile_photos/' . $filename;
                
                if ($user->updateProfilePhoto($_SESSION['user_id'], $db_path)) {
                    $success = 'Profile photo updated successfully!';
                    header("Location: profile.php?success=1");
                    exit();
                } else {
                    $error = 'Error updating profile photo in database.';
                    unlink($upload_path);
                }
            } else {
                $error = 'Error uploading file. Please try again.';
            }
        }
    }
}

// Handle profile photo removal
if (isset($_POST['remove_photo'])) {
    if ($admin_data['profile_photo']) {
        $photo_path = '../../' . $admin_data['profile_photo'];
        if (file_exists($photo_path)) {
            unlink($photo_path);
        }
    }
    
    if ($user->removeProfilePhoto($_SESSION['user_id'])) {
        header("Location: profile.php?removed=1");
        exit();
    }
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $data = [
        'name' => $_POST['name'] ?? '',
        'email' => $_POST['email'] ?? '',
        'phone' => $_POST['phone'] ?? '',
        'department' => $_POST['department'] ?? $admin_data['department']
    ];
    
    // Validation
    if (empty($data['name']) || empty($data['email'])) {
        $error = 'Name and email are required.';
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        // Check if email is already taken by another user
        if ($data['email'] != $admin_data['email'] && $user->emailExists($data['email'])) {
            $error = 'Email is already in use.';
        } else {
            // Update without password
            $update_query = "UPDATE users SET name = :name, email = :email, phone = :phone, department = :department WHERE id = :id";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->bindParam(':name', $data['name']);
            $update_stmt->bindParam(':email', $data['email']);
            $update_stmt->bindParam(':phone', $data['phone']);
            $update_stmt->bindParam(':department', $data['department']);
            $update_stmt->bindParam(':id', $_SESSION['user_id']);
            
            if ($update_stmt->execute()) {
                $success = 'Profile updated successfully!';
                $_SESSION['user_name'] = $data['name'];
                $_SESSION['user_email'] = $data['email'];
                header("Location: profile.php?updated=1");
                exit();
            } else {
                $error = 'Error updating profile.';
            }
        }
    }
}

// Check for success parameters
if (isset($_GET['success'])) {
    $success = 'Profile photo updated successfully!';
    $admin_data = $user->getUserById($_SESSION['user_id']);
}
if (isset($_GET['removed'])) {
    $success = 'Profile photo removed successfully!';
    $admin_data = $user->getUserById($_SESSION['user_id']);
}
if (isset($_GET['updated'])) {
    $success = 'Profile information updated successfully!';
    $admin_data = $user->getUserById($_SESSION['user_id']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Admin CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="profile-wrapper">
                <!-- Profile Header Card -->
                <div class="profile-header-card">
                    <div class="profile-cover"></div>
                    <div class="profile-header-content">
                        <div class="profile-photo-section">
                            <?php if ($admin_data['profile_photo'] && file_exists('../../' . $admin_data['profile_photo'])): ?>
                                <img src="../../<?php echo htmlspecialchars($admin_data['profile_photo']); ?>?t=<?php echo time(); ?>" 
                                     alt="Profile Photo" 
                                     class="profile-photo-img"
                                     onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'profile-photo-placeholder\'><?php echo strtoupper(substr($admin_data['name'], 0, 1) . (isset(explode(' ', $admin_data['name'])[1]) ? substr(explode(' ', $admin_data['name'])[1], 0, 1) : '')); ?></div>';">
                            <?php else: ?>
                                <div class="profile-photo-placeholder">
                                    <?php 
                                    $names = explode(' ', $admin_data['name']);
                                    echo strtoupper(substr($names[0], 0, 1) . (isset($names[1]) ? substr($names[1], 0, 1) : ''));
                                    ?>
                                </div>
                            <?php endif; ?>
                            
                            <button class="photo-edit-btn" onclick="document.getElementById('photoModal').style.display='flex'">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                                    <circle cx="12" cy="13" r="4"></circle>
                                </svg>
                            </button>
                        </div>
                        
                        <div class="profile-header-info">
                            <h1 class="profile-name"><?php echo htmlspecialchars($admin_data['name']); ?></h1>
                            <div class="admin-badge-container">
                                <span class="admin-role-badge">ADMINISTRATOR</span>
                            </div>
                            <p class="profile-role"><?php echo htmlspecialchars($admin_data['department']); ?></p>
                            <p class="profile-employee-id">Employee ID: <?php echo htmlspecialchars($admin_data['employee_id']); ?></p>
                        </div>
                        
                        <div class="profile-header-actions">
                            <button onclick="document.getElementById('editInfoModal').style.display='flex'" class="btn-action">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                </svg>
                                Edit Info
                            </button>
                            <a href="change-password.php" class="btn-action">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                                Change Password
                            </a>
                        </div>
                    </div>
                </div>

                <?php if ($success): ?>
                    <div class="alert-modern alert-success">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                        </svg>
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert-modern alert-danger">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <!-- Profile Information Cards -->
                <div class="profile-grid">
                    <!-- Personal Information Card -->
                    <div class="profile-card">
                        <div class="card-header">
                            <h2 class="card-title">Personal Information</h2>
                            <span class="card-badge">System Administrator</span>
                        </div>
                        <div class="card-body">
                            <div class="info-grid">
                                <div class="info-item">
                                    <label class="info-label">Full Name</label>
                                    <p class="info-value"><?php echo htmlspecialchars($admin_data['name']); ?></p>
                                </div>
                                <div class="info-item">
                                    <label class="info-label">Email Address</label>
                                    <p class="info-value"><?php echo htmlspecialchars($admin_data['email']); ?></p>
                                </div>
                                <div class="info-item">
                                    <label class="info-label">Phone Number</label>
                                    <p class="info-value"><?php echo htmlspecialchars($admin_data['phone'] ?: 'Not provided'); ?></p>
                                </div>
                                <div class="info-item">
                                    <label class="info-label">Department</label>
                                    <p class="info-value"><?php echo htmlspecialchars($admin_data['department']); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Account Status Card -->
                    <div class="profile-card">
                        <div class="card-header">
                            <h2 class="card-title">Account Status</h2>
                        </div>
                        <div class="card-body">
                            <div class="status-grid">
                                <div class="status-item">
                                    <span class="status-label">Status</span>
                                    <?php if ($admin_data['is_active']): ?>
                                        <span class="badge badge-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Inactive</span>
                                    <?php endif; ?>
                                </div>
                                <div class="status-item">
                                    <span class="status-label">Role</span>
                                    <span class="badge badge-admin">Admin</span>
                                </div>
                                <div class="status-item-inline">
                                    <span class="status-label">Member Since:</span>
                                    <span class="status-value"><?php echo date('F j, Y', strtotime($admin_data['created_at'])); ?></span>
                                </div>
                                <?php if ($admin_data['last_login']): ?>
                                <div class="status-item-inline">
                                    <span class="status-label">Last Login:</span>
                                    <span class="status-value"><?php echo date('F j, Y g:i A', strtotime($admin_data['last_login'])); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions Card -->
                    <div class="profile-card quick-actions-card">
                        <div class="card-header">
                            <h2 class="card-title">Quick Actions</h2>
                        </div>
                        <div class="card-body">
                            <div class="quick-actions-grid">
                                <a href="dashboard.php" class="quick-action-item">
                                    <div class="action-icon blue">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <rect x="3" y="3" width="7" height="7"></rect>
                                            <rect x="14" y="3" width="7" height="7"></rect>
                                            <rect x="14" y="14" width="7" height="7"></rect>
                                            <rect x="3" y="14" width="7" height="7"></rect>
                                        </svg>
                                    </div>
                                    <span>Dashboard</span>
                                </a>
                                <a href="complaints.php" class="quick-action-item">
                                    <div class="action-icon green">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                            <polyline points="14 2 14 8 20 8"></polyline>
                                            <line x1="16" y1="13" x2="8" y2="13"></line>
                                            <line x1="16" y1="17" x2="8" y2="17"></line>
                                        </svg>
                                    </div>
                                    <span>Complaints</span>
                                </a>
                                <a href="users.php" class="quick-action-item">
                                    <div class="action-icon purple">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                            <circle cx="9" cy="7" r="4"></circle>
                                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                        </svg>
                                    </div>
                                    <span>Users</span>
                                </a>
                                <a href="reports.php" class="quick-action-item">
                                    <div class="action-icon orange">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <line x1="18" y1="20" x2="18" y2="10"></line>
                                            <line x1="12" y1="20" x2="12" y2="4"></line>
                                            <line x1="6" y1="20" x2="6" y2="14"></line>
                                        </svg>
                                    </div>
                                    <span>Reports</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Photo Upload Modal -->
            <div id="photoModal" class="modal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2>Update Profile Photo</h2>
                        <button onclick="document.getElementById('photoModal').style.display='none'" class="modal-close">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="current-photo-preview">
                            <?php if ($admin_data['profile_photo'] && file_exists('../../' . $admin_data['profile_photo'])): ?>
                                <img src="../../<?php echo htmlspecialchars($admin_data['profile_photo']); ?>?t=<?php echo time(); ?>" alt="Current Photo">
                            <?php else: ?>
                                <div class="photo-placeholder-large">
                                    <?php 
                                    $names = explode(' ', $admin_data['name']);
                                    echo strtoupper(substr($names[0], 0, 1) . (isset($names[1]) ? substr($names[1], 0, 1) : ''));
                                    ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <form method="POST" enctype="multipart/form-data" class="upload-form">
                            <div class="upload-area">
                                <input type="file" name="profile_photo" id="profilePhotoInput" accept="image/*" style="display: none;" onchange="previewImage(this)">
                                <div class="upload-prompt" onclick="document.getElementById('profilePhotoInput').click()">
                                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                        <polyline points="17 8 12 3 7 8"></polyline>
                                        <line x1="12" y1="3" x2="12" y2="15"></line>
                                    </svg>
                                    <p>Click to upload new photo</p>
                                    <span>JPG, PNG, GIF - Max 2MB</span>
                                </div>
                                <div id="selectedFile" class="selected-file"></div>
                            </div>
                            
                            <div class="modal-actions">
                                <button type="submit" class="btn-primary" id="uploadBtn" style="display: none;">Upload Photo</button>
                                <?php if ($admin_data['profile_photo']): ?>
                                    <button type="submit" name="remove_photo" value="1" class="btn-danger">Remove Photo</button>
                                <?php endif; ?>
                                <button type="button" onclick="document.getElementById('photoModal').style.display='none'" class="btn-secondary">Cancel</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Edit Info Modal -->
            <div id="editInfoModal" class="modal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2>Edit Profile Information</h2>
                        <button onclick="document.getElementById('editInfoModal').style.display='none'" class="modal-close">&times;</button>
                    </div>
                    <div class="modal-body">
                        <form method="POST" action="" class="edit-form">
                            <input type="hidden" name="update_profile" value="1">
                            
                            <div class="form-group">
                                <label class="form-label" for="edit_name">Full Name *</label>
                                <input type="text" 
                                       id="edit_name" 
                                       name="name" 
                                       class="form-control" 
                                       value="<?php echo htmlspecialchars($admin_data['name']); ?>"
                                       required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="edit_email">Email Address *</label>
                                <input type="email" 
                                       id="edit_email" 
                                       name="email" 
                                       class="form-control" 
                                       value="<?php echo htmlspecialchars($admin_data['email']); ?>"
                                       required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="edit_phone">Phone Number</label>
                                <input type="tel" 
                                       id="edit_phone" 
                                       name="phone" 
                                       class="form-control" 
                                       value="<?php echo htmlspecialchars($admin_data['phone'] ?? ''); ?>"
                                       placeholder="+1234567890">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="edit_department">Department</label>
                                <input type="text" 
                                       id="edit_department" 
                                       name="department" 
                                       class="form-control" 
                                       value="<?php echo htmlspecialchars($admin_data['department']); ?>"
                                       placeholder="e.g., IT Department">
                            </div>
                            
                            <div class="modal-actions">
                                <button type="submit" class="btn-primary">Save Changes</button>
                                <button type="button" onclick="document.getElementById('editInfoModal').style.display='none'" class="btn-secondary">Cancel</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <style>
        * {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        .main-content {
            background: #f5f7fa;
            min-height: calc(100vh - 70px);
        }

        .profile-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* Profile Header Card */
        .profile-header-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            margin-bottom: 2rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .profile-cover {
            height: 150px;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
        }

        .profile-header-content {
            padding: 0 2rem 2rem;
            display: flex;
            align-items: flex-start;
            gap: 2rem;
            margin-top: -3rem;
        }

        .profile-photo-section {
            position: relative;
            flex-shrink: 0;
        }

        .profile-photo-img,
        .profile-photo-placeholder {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 4px solid white;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }

        .profile-photo-img {
            object-fit: cover;
            background: white;
        }

        .profile-photo-placeholder {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
            font-weight: 600;
        }

        .photo-edit-btn {
            position: absolute;
            bottom: 5px;
            right: 5px;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: white;
            border: 2px solid #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            color: #6b7280;
        }

        .photo-edit-btn:hover {
            background: #1e3c72;
            color: white;
            border-color: #1e3c72;
            transform: scale(1.1);
        }

        .profile-header-info {
            flex: 1;
            padding-top: 3rem;
        }

        .profile-name {
            font-size: 1.75rem;
            font-weight: 700;
            color: #111827;
            margin: 0 0 0.5rem 0;
        }

        .admin-badge-container {
            margin: 0.5rem 0;
        }

        .admin-role-badge {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            padding: 0.375rem 1rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
            letter-spacing: 0.5px;
        }

        .profile-role {
            font-size: 1.125rem;
            color: #6b7280;
            margin: 0.75rem 0 0.5rem 0;
        }

        .profile-employee-id {
            font-size: 0.875rem;
            color: #9ca3af;
            margin: 0;
        }

        .profile-header-actions {
            padding-top: 4rem;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.625rem 1.25rem;
            background: white;
            color: #1e3c72;
            border: 2px solid #1e3c72;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.875rem;
            transition: all 0.2s;
            cursor: pointer;
        }

        .btn-action:hover {
            background: #1e3c72;
            color: white;
        }

        /* Alert Styles */
        .alert-modern {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem 1.25rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .alert-danger {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        /* Profile Grid */
        .profile-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 1.5rem;
        }

        /* Profile Cards */
        .profile-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .card-header {
            padding: 1.5rem;
            border-bottom: 1px solid #f3f4f6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #111827;
            margin: 0;
        }

        .card-badge {
            padding: 0.25rem 0.75rem;
            background: #dbeafe;
            color: #1e3c72;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .card-body {
            padding: 1.5rem;
        }

        /* Info Grid */
        .info-grid {
            display: grid;
            gap: 1.5rem;
        }

        .info-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .info-label {
            font-size: 0.75rem;
            font-weight: 500;
            color: #9ca3af;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-value {
            font-size: 0.95rem;
            color: #374151;
            margin: 0;
        }

        /* Status Grid */
        .status-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        .status-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .status-item-inline {
            grid-column: span 2;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .status-label {
            font-size: 0.875rem;
            color: #6b7280;
        }

        .status-value {
            font-size: 0.875rem;
            color: #374151;
            font-weight: 500;
        }

        /* Badges */
        .badge {
            padding: 0.25rem 0.75rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge-success {
            background: #d1fae5;
            color: #065f46;
        }

        .badge-danger {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge-admin {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
        }

        /* Quick Actions */
        .quick-actions-card .card-body {
            padding: 1rem;
        }

        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
        }

        .quick-action-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.75rem;
            padding: 1.25rem;
            background: #f9fafb;
            border-radius: 10px;
            text-decoration: none;
            color: #374151;
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.2s;
            border: 2px solid transparent;
        }

        .quick-action-item:hover {
            background: white;
            border-color: #e5e7eb;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .action-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .action-icon.blue {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
        }

        .action-icon.green {
            background: linear-gradient(135deg, #10b981, #059669);
        }

        .action-icon.purple {
            background: linear-gradient(135deg, #8b5cf6, #7c3aed);
        }

        .action-icon.orange {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            align-items: center;
            justify-content: center;
            z-index: 9999;
            backdrop-filter: blur(4px);
        }

        .modal-content {
            background: white;
            border-radius: 16px;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow: auto;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        .modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 1.25rem;
            color: #111827;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #6b7280;
            cursor: pointer;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            transition: all 0.2s;
        }

        .modal-close:hover {
            background: #f3f4f6;
            color: #111827;
        }

        .modal-body {
            padding: 1.5rem;
        }

        .current-photo-preview {
            display: flex;
            justify-content: center;
            margin-bottom: 1.5rem;
        }

        .current-photo-preview img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #e5e7eb;
        }

        .photo-placeholder-large {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            font-weight: 600;
        }

        .upload-area {
            margin-bottom: 1.5rem;
        }

        .upload-prompt {
            border: 2px dashed #d1d5db;
            border-radius: 12px;
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            background: #f9fafb;
        }

        .upload-prompt:hover {
            border-color: #1e3c72;
            background: #f3f4f6;
        }

        .upload-prompt svg {
            color: #9ca3af;
            margin-bottom: 1rem;
        }

        .upload-prompt p {
            margin: 0.5rem 0;
            color: #374151;
            font-weight: 500;
        }

        .upload-prompt span {
            color: #9ca3af;
            font-size: 0.875rem;
        }

        .selected-file {
            margin-top: 1rem;
            padding: 0.75rem;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 8px;
            color: #166534;
            font-size: 0.875rem;
            display: none;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
            font-weight: 500;
            color: #374151;
        }

        .form-control {
            width: 100%;
            padding: 0.625rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.2s;
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: #1e3c72;
            box-shadow: 0 0 0 3px rgba(30, 60, 114, 0.1);
        }

        .modal-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }

        .btn-primary, .btn-secondary, .btn-danger {
            padding: 0.625rem 1.25rem;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.875rem;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-primary {
            background: #1e3c72;
            color: white;
        }

        .btn-primary:hover {
            background: #2a5298;
        }

        .btn-secondary {
            background: #e5e7eb;
            color: #374151;
        }

        .btn-secondary:hover {
            background: #d1d5db;
        }

        .btn-danger {
            background: #ef4444;
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .profile-wrapper {
                padding: 1rem;
            }

            .profile-header-content {
                flex-direction: column;
                align-items: center;
                text-align: center;
                padding: 0 1rem 1.5rem;
            }

            .profile-header-info {
                padding-top: 1rem;
            }

            .profile-header-actions {
                padding-top: 1rem;
                justify-content: center;
            }

            .profile-grid {
                grid-template-columns: 1fr;
            }

            .status-grid {
                grid-template-columns: 1fr;
            }

            .status-item-inline {
                grid-column: span 1;
            }

            .quick-actions-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
    
    <script>
        // Handle file selection and preview
        function previewImage(input) {
            const file = input.files[0];
            if (file) {
                const selectedFileDiv = document.getElementById('selectedFile');
                selectedFileDiv.textContent = `Selected: ${file.name}`;
                selectedFileDiv.style.display = 'block';
                document.getElementById('uploadBtn').style.display = 'inline-block';
                
                // Preview image
                const reader = new FileReader();
                reader.onload = function(event) {
                    const preview = document.querySelector('.current-photo-preview');
                    preview.innerHTML = `<img src="${event.target.result}" alt="Preview" style="width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 3px solid #e5e7eb;">`;
                };
                reader.readAsDataURL(file);
            }
        }

        // Close modal when clicking outside
        document.getElementById('photoModal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.style.display = 'none';
            }
        });

        document.getElementById('editInfoModal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.style.display = 'none';
            }
        });
    </script>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>