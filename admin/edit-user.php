<?php
// admin/edit-user.php

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/User.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$user = new User($db);

// Check if user is admin
$auth->requireAdmin();

// Get user ID from URL
$user_id = $_GET['id'] ?? 0;

// Get user details
$user_data = $user->getUserById($user_id);

// If user not found or is admin, redirect
if (!$user_data || $user_data['role'] === UserRole::ADMIN) {
    header('Location: users.php');
    exit();
}

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = [
        'name' => $_POST['name'] ?? '',
        'email' => $_POST['email'] ?? '',
        'department' => $_POST['department'] ?? '',
        'phone' => $_POST['phone'] ?? '',
        'employee_id' => $_POST['employee_id'] ?? '',
        'password' => $_POST['password'] ?? ''
    ];
    
    // Validation
    if (empty($data['name']) || empty($data['email']) || empty($data['department']) || empty($data['employee_id'])) {
        $error = 'All required fields must be filled.';
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } elseif (!empty($data['password']) && strlen($data['password']) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        // Check if email is already taken by another user
        if ($data['email'] != $user_data['email'] && $user->emailExists($data['email'])) {
            $error = 'Email is already in use by another user.';
        } 
        // Check if employee ID is already taken by another user
        elseif ($data['employee_id'] != $user_data['employee_id'] && $user->employeeIdExists($data['employee_id'])) {
            $error = 'Employee ID is already in use by another user.';
        } else {
            if ($user->update($user_id, $data)) {
                $success = 'User updated successfully!';
                // Refresh user data
                $user_data = $user->getUserById($user_id);
            } else {
                $error = 'Error updating user. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - Admin CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Edit User</h1>
                <a href="users.php" class="btn btn-secondary">← Back to Users</a>
            </div>
            
            <div class="content-card">
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="user-form">
                    <div class="user-info-header">
                        <div class="user-avatar-large">
                            <?php 
                            $names = explode(' ', $user_data['name']);
                            echo strtoupper(substr($names[0], 0, 1) . (isset($names[1]) ? substr($names[1], 0, 1) : ''));
                            ?>
                        </div>
                        <div>
                            <h2><?php echo htmlspecialchars($user_data['name']); ?></h2>
                            <p class="user-meta">Employee ID: <?php echo htmlspecialchars($user_data['employee_id']); ?></p>
                            <p class="user-meta">
                                Status: 
                                <?php if ($user_data['is_active']): ?>
                                    <span class="status-badge status-active">Active</span>
                                <?php else: ?>
                                    <span class="status-badge status-inactive">Inactive</span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="name">Full Name *</label>
                            <input type="text" 
                                   id="name" 
                                   name="name" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($user_data['name']); ?>"
                                   placeholder="Enter full name"
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="employee_id">Employee ID *</label>
                            <input type="text" 
                                   id="employee_id" 
                                   name="employee_id" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($user_data['employee_id']); ?>"
                                   placeholder="e.g., EMP001"
                                   required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="email">Email Address *</label>
                            <input type="email" 
                                   id="email" 
                                   name="email" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($user_data['email']); ?>"
                                   placeholder="user@company.com"
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="password">New Password (leave blank to keep current)</label>
                            <input type="password" 
                                   id="password" 
                                   name="password" 
                                   class="form-control" 
                                   placeholder="Minimum 6 characters">
                            <small class="form-hint">Only fill this if you want to change the user's password</small>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="department">Department *</label>
                            <select id="department" name="department" class="form-control" required>
                                <option value="">Select Department</option>
                                <option value="IT" <?php echo $user_data['department'] == 'IT' ? 'selected' : ''; ?>>IT</option>
                                <option value="HR" <?php echo $user_data['department'] == 'HR' ? 'selected' : ''; ?>>Human Resources</option>
                                <option value="Finance" <?php echo $user_data['department'] == 'Finance' ? 'selected' : ''; ?>>Finance</option>
                                <option value="Marketing" <?php echo $user_data['department'] == 'Marketing' ? 'selected' : ''; ?>>Marketing</option>
                                <option value="Operations" <?php echo $user_data['department'] == 'Operations' ? 'selected' : ''; ?>>Operations</option>
                                <option value="Sales" <?php echo $user_data['department'] == 'Sales' ? 'selected' : ''; ?>>Sales</option>
                                <option value="Customer Service" <?php echo $user_data['department'] == 'Customer Service' ? 'selected' : ''; ?>>Customer Service</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="phone">Phone Number</label>
                            <input type="tel" 
                                   id="phone" 
                                   name="phone" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($user_data['phone'] ?? ''); ?>"
                                   placeholder="+1234567890">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Update User</button>
                        <a href="users.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
            
            <div class="content-card">
                <h3>Quick Actions</h3>
                <div class="quick-actions">
                    <form method="POST" action="users.php" style="display: inline;">
                        <input type="hidden" name="action" value="toggle_status">
                        <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                        <button type="submit" class="btn btn-warning">
                            <?php echo $user_data['is_active'] ? 'Deactivate User' : 'Activate User'; ?>
                        </button>
                    </form>
                    
                    <form method="POST" action="users.php" style="display: inline;" 
                          onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                        <button type="submit" class="btn btn-danger">Delete User</button>
                    </form>
                </div>
            </div>
        </main>
    </div>
    
    <style>
        .user-form {
            max-width: 800px;
        }
        
        .user-info-header {
            display: flex;
            align-items: center;
            gap: 2rem;
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .user-avatar-large {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--admin-primary) 0%, var(--admin-secondary) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            font-weight: bold;
        }
        
        .user-meta {
            color: var(--text-secondary);
            margin: 0.25rem 0;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }
        
        .form-hint {
            display: block;
            margin-top: 0.25rem;
            color: #6b7280;
            font-size: 0.875rem;
        }
        
        .form-actions {
            margin-top: 2rem;
            display: flex;
            gap: 1rem;
        }
        
        .quick-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .status-active {
            background-color: #d1fae5;
            color: #065f46;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
        }
        
        .status-inactive {
            background-color: #fee2e2;
            color: #991b1b;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .user-info-header {
                flex-direction: column;
                text-align: center;
            }
            
            .quick-actions {
                flex-direction: column;
            }
            
            .quick-actions button {
                width: 100%;
            }
        }
    </style>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>