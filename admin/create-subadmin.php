<?php
// admin/create-subadmin.php

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/User.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$user = new User($db);

// Check if user is admin
$auth->requireAdmin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    
    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'All required fields must be filled.';
    }
    // Name validation - only letters and spaces
    elseif (!preg_match('/^[a-zA-Z][a-zA-Z\s]{2,49}$/', $name)) {
        $error = 'Name must contain only letters and spaces (3-50 characters).';
    }
    // Email validation
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    }
    // Password validation
    elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    }
    elseif (strlen($password) > 20) {
        $error = 'Password must not exceed 20 characters.';
    }
    elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{6,20}$/', $password)) {
        $error = 'Password must contain at least one uppercase letter, one lowercase letter, and one number.';
    }
    // Phone validation (optional field, but if provided must be valid Nepali number)
    elseif (!empty($phone) && !preg_match('/^9[78][0-9]{8}$/', $phone)) {
        $error = 'Phone number must be a valid Nepali mobile number (10 digits starting with 97 or 98).';
    }
    elseif ($user->emailExists($email)) {
        $error = 'Email already exists.';
    } 
    else {
        // Format name properly
        $name = ucwords(strtolower($name));
        
        // Create sub-admin account
        $data = [
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'department' => 'All Departments', // Fixed value since we removed department selection
            'phone' => $phone,
            'employee_id' => 'SUB' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT), // Generate sub-admin ID
            'role' => 'subadmin'
        ];
        
        if ($user->createSubAdmin($data)) {
            $success = 'Sub-admin account created successfully!';
            // Clear form
            $_POST = [];
        } else {
            $error = 'Error creating sub-admin account. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Sub-Admin - Admin CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Create Sub-Admin</h1>
                <a href="manage-subadmins.php" class="btn btn-secondary">← View All Sub-Admins</a>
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
                
                <form method="POST" action="" class="subadmin-form" id="subadminForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="name">Full Name *</label>
                            <input type="text" 
                                   id="name" 
                                   name="name" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                                   placeholder="Enter full name"
                                   pattern="^[a-zA-Z][a-zA-Z\s]{2,49}$"
                                   title="Only letters and spaces allowed (3-50 characters)"
                                   minlength="3"
                                   maxlength="50"
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="email">Email Address *</label>
                            <input type="email" 
                                   id="email" 
                                   name="email" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                   placeholder="subadmin@cms.com"
                                   required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="password">Password *</label>
                            <input type="password" 
                                   id="password" 
                                   name="password" 
                                   class="form-control" 
                                   placeholder="Minimum 6 characters"
                                   pattern="^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{6,20}$"
                                   title="Must contain uppercase, lowercase, and number (6-20 characters)"
                                   minlength="6"
                                   maxlength="20"
                                   required>
                            <small class="form-hint">Password will be sent to the sub-admin's email</small>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="phone">Phone Number</label>
                            <input type="tel" 
                                   id="phone" 
                                   name="phone" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                                   placeholder="9841234567"
                                   pattern="^9[78][0-9]{8}$"
                                   title="Nepali mobile number (10 digits starting with 97 or 98)"
                                   maxlength="10">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Create Sub-Admin Account</button>
                        <button type="reset" class="btn btn-secondary">Reset Form</button>
                    </div>
                </form>
            </div>
        </main>
    </div>
    
    <style>
        .subadmin-form {
            max-width: 800px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 1.5rem;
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
        
        /* Input validation styles */
        input:invalid {
            border-color: #ef4444;
        }
        
        input:valid {
            border-color: #10b981;
        }
        
        /* Alert styles */
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border: 1px solid;
        }
        
        .alert-success {
            background-color: #d1fae5;
            color: #065f46;
            border-color: #a7f3d0;
        }
        
        .alert-danger {
            background-color: #fee2e2;
            color: #991b1b;
            border-color: #fecaca;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
    
    <script>
        // Form validation
        document.getElementById('subadminForm').addEventListener('submit', function(e) {
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            const phone = document.getElementById('phone').value.trim();
            
            // Name validation
            if (!/^[a-zA-Z][a-zA-Z\s]{2,49}$/.test(name)) {
                e.preventDefault();
                alert('Name must contain only letters and spaces (3-50 characters)');
                return false;
            }
            
            // Email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                alert('Please enter a valid email address');
                return false;
            }
            
            // Password validation
            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long');
                return false;
            }
            
            if (password.length > 20) {
                e.preventDefault();
                alert('Password must not exceed 20 characters');
                return false;
            }
            
            if (!/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{6,20}$/.test(password)) {
                e.preventDefault();
                alert('Password must contain at least one uppercase letter, one lowercase letter, and one number');
                return false;
            }
            
            // Phone validation (optional but if provided must be valid)
            if (phone && !/^9[78][0-9]{8}$/.test(phone)) {
                e.preventDefault();
                alert('Phone number must be a valid Nepali mobile number (10 digits starting with 97 or 98)');
                return false;
            }
            
            return true;
        });
        
        // Phone number formatting (only allow numbers)
        document.getElementById('phone').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
            if (this.value.length > 10) {
                this.value = this.value.slice(0, 10);
            }
        });
        
        // Auto-format name
        document.getElementById('name').addEventListener('blur', function() {
            this.value = this.value.trim().replace(/\s+/g, ' ');
        });
        
        // Show password strength
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            let strength = 'Weak';
            
            if (password.length >= 6) {
                if (/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{6,}$/.test(password)) {
                    strength = 'Medium';
                }
                if (/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&]).{8,}$/.test(password)) {
                    strength = 'Strong';
                }
            }
            
            // You can display this strength indicator if needed
            console.log('Password strength:', strength);
        });
    </script>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>