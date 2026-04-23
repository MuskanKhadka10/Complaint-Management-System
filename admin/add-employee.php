<?php
// admin/add-employee.php

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/EmployeeDatabase.php';
require_once '../classes/Employee.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Check if user is admin
$auth->requireAdmin();

// Connect to employee database
try {
    $emp_database = new EmployeeDatabase();
    $emp_db = $emp_database->getConnection();
    $employee = new Employee($emp_db, $db);
} catch (Exception $e) {
    die("Database connection error: " . $e->getMessage());
}

$error = '';
$success = '';
$data = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = [
        'employee_id' => trim($_POST['employee_id'] ?? ''),
        'first_name' => trim($_POST['first_name'] ?? ''),
        'last_name' => trim($_POST['last_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'department' => $_POST['department'] ?? '',
        'designation' => trim($_POST['designation'] ?? ''),
        'date_of_birth' => $_POST['date_of_birth'] ?? '',
        'gender' => $_POST['gender'] ?? '',
        'address' => trim($_POST['address'] ?? ''),
        'city' => trim($_POST['city'] ?? ''),
        'state' => trim($_POST['state'] ?? ''),
        'joining_date' => $_POST['joining_date'] ?? '',
        'employment_status' => 'Active',
        'employee_type' => $_POST['employee_type'] ?? 'Full Time'
    ];
    
    // Validation
    $required_fields = ['employee_id', 'first_name', 'last_name', 'email', 'phone', 
                       'department', 'designation', 'date_of_birth', 'gender', 
                       'address', 'city', 'state', 'joining_date'];
    
    $missing_fields = [];
    foreach ($required_fields as $field) {
        if (empty($data[$field])) {
            $missing_fields[] = str_replace('_', ' ', ucfirst($field));
        }
    }
    
    if (!empty($missing_fields)) {
        $error = 'Required fields missing: ' . implode(', ', $missing_fields);
    } 
    // Employee ID validation - alphanumeric with optional hyphens/underscores
    elseif (!preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{2,19}$/', $data['employee_id'])) {
        $error = 'Employee ID must be 3-20 characters (letters, numbers, hyphens, underscores only) and start with letter or number.';
    }
    // Check for duplicate Employee ID
    elseif ($employee->employeeExists($data['employee_id'])) {
        $error = 'Employee ID "' . htmlspecialchars($data['employee_id']) . '" already exists. Please use a different ID.';
    }
    // Name validations
    elseif (!preg_match('/^[a-zA-Z][a-zA-Z\s]{1,49}$/', $data['first_name'])) {
        $error = 'First name must contain only letters and spaces (2-50 characters).';
    }
    elseif (!preg_match('/^[a-zA-Z][a-zA-Z\s]{1,49}$/', $data['last_name'])) {
        $error = 'Last name must contain only letters and spaces (2-50 characters).';
    }
    // Email validation
    elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    }
    // Check for duplicate Email
    elseif ($employee->emailExists($data['email'])) {
        $error = 'Email "' . htmlspecialchars($data['email']) . '" is already registered to another employee.';
    }
    // Nepali phone number validation (98/97 + 8 digits = 10 total)
    elseif (!preg_match('/^9[78][0-9]{8}$/', $data['phone'])) {
        $error = 'Phone number must be a valid Nepali mobile number (10 digits starting with 97 or 98).';
    }
    // Check for duplicate Phone
    elseif ($employee->phoneExists($data['phone'])) {
        $error = 'Phone number "' . htmlspecialchars($data['phone']) . '" is already registered to another employee.';
    }
    // Designation validation
    elseif (!preg_match('/^[a-zA-Z][a-zA-Z\s\-&\.]{2,49}$/', $data['designation'])) {
        $error = 'Designation must contain only letters, spaces, hyphens, periods (3-50 characters).';
    }
    // Date validations
    elseif (strtotime($data['date_of_birth']) > strtotime('-18 years')) {
        $error = 'Employee must be at least 18 years old.';
    }
    elseif (strtotime($data['date_of_birth']) < strtotime('-65 years')) {
        $error = 'Invalid date of birth (employee age cannot exceed 65 years).';
    }
    elseif (strtotime($data['joining_date']) > strtotime('today')) {
        $error = 'Joining date cannot be in the future.';
    }
    elseif (strtotime($data['joining_date']) < strtotime($data['date_of_birth'] . ' +18 years')) {
        $error = 'Invalid joining date (employee must be at least 18 years old when joining).';
    }
    // Address validations
    elseif (strlen($data['address']) < 5 || strlen($data['address']) > 200) {
        $error = 'Address must be between 5 and 200 characters.';
    }
    elseif (!preg_match('/^[a-zA-Z][a-zA-Z\s\-]{2,49}$/', $data['city'])) {
        $error = 'City name must contain only letters, spaces, and hyphens (3-50 characters).';
    }
    elseif (!preg_match('/^[a-zA-Z][a-zA-Z\s\-]{2,49}$/', $data['state'])) {
        $error = 'State/Province name must contain only letters, spaces, and hyphens (3-50 characters).';
    }
    else {
        // Format names properly
        $data['first_name'] = ucwords(strtolower($data['first_name']));
        $data['last_name'] = ucwords(strtolower($data['last_name']));
        $data['city'] = ucwords(strtolower($data['city']));
        $data['state'] = ucwords(strtolower($data['state']));
        
        // Attempt to create employee
        $result = $employee->create($data);
        
        if ($result['success']) {
            $success = $result['message'];
            // Clear form data after successful submission
            $data = array_fill_keys(array_keys($data), '');
        } else {
            $error = $result['message'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Employee - Admin CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Add New Employee</h1>
                <a href="employees.php" class="btn btn-secondary">← Back to Employees</a>
            </div>
            
            <div class="content-card">
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <strong>✓</strong> <?php echo $success; ?>
                        <div style="margin-top: 0.5rem;">
                            <a href="employees.php" class="btn btn-sm btn-primary">View All Employees</a>
                            <a href="add-employee.php" class="btn btn-sm btn-secondary">Add Another Employee</a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <strong>✗</strong> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="employee-form" id="employeeForm">
                    <h3>Basic Information</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="employee_id">Employee ID *</label>
                            <input type="text" 
                                   id="employee_id" 
                                   name="employee_id" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($data['employee_id'] ?? ''); ?>"
                                   placeholder="e.g., EMP001, E12345"
                                   pattern="^[A-Za-z0-9][A-Za-z0-9_-]{2,19}$"
                                   title="3-20 characters, start with letter/number, can include hyphens and underscores"
                                   minlength="3"
                                   maxlength="20"
                                   required>
                            <small class="form-text">Unique identifier for the employee (3-20 characters)</small>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="email">Email Address *</label>
                            <input type="email" 
                                   id="email" 
                                   name="email" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($data['email'] ?? ''); ?>"
                                   placeholder="employee@example.com"
                                   required>
                            <small class="form-text">Official email address</small>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="first_name">First Name *</label>
                            <input type="text" 
                                   id="first_name" 
                                   name="first_name" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($data['first_name'] ?? ''); ?>"
                                   pattern="^[a-zA-Z][a-zA-Z\s]{1,49}$"
                                   title="Only letters and spaces allowed (2-50 characters)"
                                   required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="last_name">Last Name *</label>
                            <input type="text" 
                                   id="last_name" 
                                   name="last_name" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($data['last_name'] ?? ''); ?>"
                                   pattern="^[a-zA-Z][a-zA-Z\s]{1,49}$"
                                   title="Only letters and spaces allowed (2-50 characters)"
                                   required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="phone">Phone Number *</label>
                            <input type="tel" 
                                   id="phone" 
                                   name="phone" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($data['phone'] ?? ''); ?>"
                                   placeholder="9841234567"
                                   pattern="^9[78][0-9]{8}$"
                                   title="Nepali mobile number (10 digits starting with 97 or 98)"
                                   maxlength="10"
                                   required>
                            <small class="form-text">Nepali mobile number (97XXXXXXXX or 98XXXXXXXX)</small>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="date_of_birth">Date of Birth *</label>
                            <input type="date" 
                                   id="date_of_birth" 
                                   name="date_of_birth" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($data['date_of_birth'] ?? ''); ?>"
                                   max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>"
                                   min="<?php echo date('Y-m-d', strtotime('-65 years')); ?>"
                                   required>
                            <small class="form-text">Employee must be between 18-65 years old</small>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="gender">Gender *</label>
                            <select id="gender" name="gender" class="form-control" required>
                                <option value="">Select Gender</option>
                                <option value="Male" <?php echo (isset($data['gender']) && $data['gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo (isset($data['gender']) && $data['gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo (isset($data['gender']) && $data['gender'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="joining_date">Joining Date *</label>
                            <input type="date" 
                                   id="joining_date" 
                                   name="joining_date" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($data['joining_date'] ?? date('Y-m-d')); ?>"
                                   max="<?php echo date('Y-m-d'); ?>"
                                   required>
                            <small class="form-text">Cannot be in the future</small>
                        </div>
                    </div>
                    
                    <h3>Professional Information</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="department">Department *</label>
                            <select id="department" name="department" class="form-control" required>
                                <option value="">Select Department</option>
                                <option value="Information Technology" <?php echo (isset($data['department']) && $data['department'] == 'Information Technology') ? 'selected' : ''; ?>>Information Technology</option>
                                <option value="Human Resources" <?php echo (isset($data['department']) && $data['department'] == 'Human Resources') ? 'selected' : ''; ?>>Human Resources</option>
                                <option value="Finance" <?php echo (isset($data['department']) && $data['department'] == 'Finance') ? 'selected' : ''; ?>>Finance</option>
                                <option value="Marketing" <?php echo (isset($data['department']) && $data['department'] == 'Marketing') ? 'selected' : ''; ?>>Marketing</option>
                                <option value="Operations" <?php echo (isset($data['department']) && $data['department'] == 'Operations') ? 'selected' : ''; ?>>Operations</option>
                                <option value="Sales" <?php echo (isset($data['department']) && $data['department'] == 'Sales') ? 'selected' : ''; ?>>Sales</option>
                                <option value="Customer Service" <?php echo (isset($data['department']) && $data['department'] == 'Customer Service') ? 'selected' : ''; ?>>Customer Service</option>
                                <option value="Administration" <?php echo (isset($data['department']) && $data['department'] == 'Administration') ? 'selected' : ''; ?>>Administration</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="designation">Designation *</label>
                            <input type="text" 
                                   id="designation" 
                                   name="designation" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($data['designation'] ?? ''); ?>"
                                   placeholder="e.g., Senior Developer, Manager"
                                   pattern="^[a-zA-Z][a-zA-Z\s\-&\.]{2,49}$"
                                   title="Letters, spaces, hyphens, and periods only (3-50 characters)"
                                   required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="employee_type">Employee Type *</label>
                            <select id="employee_type" name="employee_type" class="form-control" required>
                                <option value="Full Time" <?php echo (isset($data['employee_type']) && $data['employee_type'] == 'Full Time') ? 'selected' : ''; ?>>Full Time</option>
                                <option value="Part Time" <?php echo (isset($data['employee_type']) && $data['employee_type'] == 'Part Time') ? 'selected' : ''; ?>>Part Time</option>
                                <option value="Contract" <?php echo (isset($data['employee_type']) && $data['employee_type'] == 'Contract') ? 'selected' : ''; ?>>Contract</option>
                                <option value="Intern" <?php echo (isset($data['employee_type']) && $data['employee_type'] == 'Intern') ? 'selected' : ''; ?>>Intern</option>
                            </select>
                        </div>
                    </div>
                    
                    <h3>Address Information</h3>
                    <div class="form-group">
                        <label class="form-label" for="address">Address *</label>
                        <textarea id="address" 
                                  name="address" 
                                  class="form-control" 
                                  rows="3"
                                  placeholder="Street address"
                                  minlength="5"
                                  maxlength="200"
                                  required><?php echo htmlspecialchars($data['address'] ?? ''); ?></textarea>
                        <small class="form-text">5-200 characters</small>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="city">City *</label>
                            <input type="text" 
                                   id="city" 
                                   name="city" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($data['city'] ?? ''); ?>"
                                   placeholder="e.g., Kathmandu"
                                   pattern="^[a-zA-Z][a-zA-Z\s\-]{2,49}$"
                                   title="Only letters, spaces, and hyphens allowed (3-50 characters)"
                                   required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="state">State/Province *</label>
                            <input type="text" 
                                   id="state" 
                                   name="state" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($data['state'] ?? ''); ?>"
                                   placeholder="e.g., Bagmati"
                                   pattern="^[a-zA-Z][a-zA-Z\s\-]{2,49}$"
                                   title="Only letters, spaces, and hyphens allowed (3-50 characters)"
                                   required>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Add Employee</button>
                        <button type="reset" class="btn btn-secondary">Reset Form</button>
                    </div>
                </form>
            </div>
        </main>
    </div>
    
    <style>
        .employee-form {
            max-width: 900px;
        }
        
        .employee-form h3 {
            color: var(--primary-color);
            margin-top: 2rem;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--border-color);
        }
        
        .employee-form h3:first-child {
            margin-top: 0;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }
        
        .form-text {
            display: block;
            margin-top: 0.25rem;
            font-size: 0.875rem;
            color: #6b7280;
        }
        
        .form-actions {
            margin-top: 2rem;
            display: flex;
            gap: 1rem;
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
        
        .alert strong {
            font-weight: 600;
            margin-right: 0.5rem;
        }
        
        /* Input validation styles */
        input:invalid:not(:placeholder-shown),
        select:invalid:not(:placeholder-shown),
        textarea:invalid:not(:placeholder-shown) {
            border-color: #ef4444;
        }
        
        input:valid:not(:placeholder-shown),
        select:valid:not(:placeholder-shown),
        textarea:valid:not(:placeholder-shown) {
            border-color: #10b981;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
    
    <script>
        // Real-time validation
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('employeeForm');
            
            // Phone number formatting (only allow numbers)
            const phoneInput = document.getElementById('phone');
            phoneInput.addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '');
                if (this.value.length > 10) {
                    this.value = this.value.slice(0, 10);
                }
            });
            
            // Employee ID formatting
            const employeeIdInput = document.getElementById('employee_id');
            employeeIdInput.addEventListener('input', function(e) {
                this.value = this.value.toUpperCase().replace(/[^A-Z0-9_-]/g, '');
            });
            
            // Auto-format names
            const nameInputs = ['first_name', 'last_name', 'city', 'state'];
            nameInputs.forEach(id => {
                const input = document.getElementById(id);
                input.addEventListener('blur', function() {
                    this.value = this.value.trim().replace(/\s+/g, ' ');
                });
            });
            
            // Form submission validation
            form.addEventListener('submit', function(e) {
                const employeeId = document.getElementById('employee_id').value;
                const firstName = document.getElementById('first_name').value;
                const lastName = document.getElementById('last_name').value;
                const email = document.getElementById('email').value;
                const phone = document.getElementById('phone').value;
                const designation = document.getElementById('designation').value;
                const dob = new Date(document.getElementById('date_of_birth').value);
                const joiningDate = new Date(document.getElementById('joining_date').value);
                const today = new Date();
                
                // Employee ID validation
                if (!/^[A-Za-z0-9][A-Za-z0-9_-]{2,19}$/.test(employeeId)) {
                    e.preventDefault();
                    alert('Employee ID must be 3-20 characters, start with letter/number, and can include hyphens and underscores');
                    return false;
                }
                
                // Name validations
                if (!/^[a-zA-Z][a-zA-Z\s]{1,49}$/.test(firstName)) {
                    e.preventDefault();
                    alert('First name must contain only letters and spaces (2-50 characters)');
                    return false;
                }
                
                if (!/^[a-zA-Z][a-zA-Z\s]{1,49}$/.test(lastName)) {
                    e.preventDefault();
                    alert('Last name must contain only letters and spaces (2-50 characters)');
                    return false;
                }
                
                // Email validation
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(email)) {
                    e.preventDefault();
                    alert('Please enter a valid email address');
                    return false;
                }
                
                // Nepali phone validation
                if (!/^9[78][0-9]{8}$/.test(phone)) {
                    e.preventDefault();
                    alert('Phone number must be a valid Nepali mobile number (10 digits starting with 97 or 98)');
                    return false;
                }
                
                // Designation validation
                if (!/^[a-zA-Z][a-zA-Z\s\-&\.]{2,49}$/.test(designation)) {
                    e.preventDefault();
                    alert('Designation must contain only letters, spaces, hyphens, and periods (3-50 characters)');
                    return false;
                }
                
                // Age validation
                const age = Math.floor((today - dob) / (365.25 * 24 * 60 * 60 * 1000));
                if (age < 18) {
                    e.preventDefault();
                    alert('Employee must be at least 18 years old');
                    return false;
                }
                
                if (age > 65) {
                    e.preventDefault();
                    alert('Invalid date of birth (age cannot exceed 65 years)');
                    return false;
                }
                
                // Joining date validation
                if (joiningDate > today) {
                    e.preventDefault();
                    alert('Joining date cannot be in the future');
                    return false;
                }
                
                const minJoiningAge = new Date(dob);
                minJoiningAge.setFullYear(minJoiningAge.getFullYear() + 18);
                if (joiningDate < minJoiningAge) {
                    e.preventDefault();
                    alert('Employee must be at least 18 years old when joining');
                    return false;
                }
                
                return true;
            });
        });
    </script>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>