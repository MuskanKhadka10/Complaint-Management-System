<?php
// admin/edit-employee.php
// Edit employee information

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/EmployeeDatabase.php';
require_once '../classes/Employee.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Check if user is admin
$auth->requireAdmin();

// Get employee ID from URL
$employee_id = $_GET['id'] ?? '';

if (empty($employee_id)) {
    header('Location: employees.php');
    exit();
}

// Connect to employee database
try {
    $emp_database = new EmployeeDatabase();
    $emp_db = $emp_database->getConnection();
    $employee = new Employee($emp_db, $db);
} catch (Exception $e) {
    die('Database connection error: ' . $e->getMessage());
}

// Get employee details
$employee_data = $employee->getByEmployeeId($employee_id);

if (!$employee_data) {
    header('Location: employees.php');
    exit();
}

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = [
        'first_name' => $_POST['first_name'] ?? '',
        'last_name' => $_POST['last_name'] ?? '',
        'email' => $_POST['email'] ?? '',
        'phone' => $_POST['phone'] ?? '',
        'department' => $_POST['department'] ?? '',
        'designation' => $_POST['designation'] ?? '',
        'address' => $_POST['address'] ?? '',
        'city' => $_POST['city'] ?? '',
        'state' => $_POST['state'] ?? '',
        'employment_status' => $_POST['employment_status'] ?? 'Active'
    ];
    
    // Validation
    $required_fields = ['first_name', 'last_name', 'email', 'phone', 'department', 'designation', 'address', 'city', 'state'];
    $missing_fields = [];
    
    foreach ($required_fields as $field) {
        if (empty($data[$field])) {
            $missing_fields[] = str_replace('_', ' ', ucfirst($field));
        }
    }
    
    if (!empty($missing_fields)) {
        $error = 'Required fields missing: ' . implode(', ', $missing_fields);
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        // Update employee
        if ($employee->update($employee_id, $data)) {
            $success = 'Employee information updated successfully!';
            // Refresh employee data
            $employee_data = $employee->getByEmployeeId($employee_id);
            
            // If employee has CMS account, sync the data
            if ($employee->hasUserAccount($employee_id)) {
                require_once '../classes/User.php';
                $user = new User($db);
                $user->syncWithEmployeeData($employee_id, $employee_data);
            }
        } else {
            $error = 'Error updating employee. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Employee - <?php echo htmlspecialchars($employee_data['full_name']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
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
        
        .form-actions {
            margin-top: 2rem;
            display: flex;
            gap: 1rem;
        }
        
        .employee-header {
            background: linear-gradient(135deg, var(--admin-primary) 0%, var(--admin-secondary) 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        
        .employee-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: bold;
            border: 3px solid rgba(255, 255, 255, 0.3);
        }
        
        .employee-info h2 {
            margin: 0;
            font-size: 1.5rem;
        }
        
        .employee-info p {
            margin: 0.25rem 0 0 0;
            opacity: 0.9;
        }
        
        .warning-box {
            background-color: #fef3c7;
            border: 1px solid #fcd34d;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            color: #92400e;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .employee-header {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Edit Employee</h1>
                <a href="employees.php" class="btn btn-secondary">← Back to Employees</a>
            </div>
            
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
            
            <!-- Employee Header -->
            <div class="employee-header">
                <div class="employee-avatar">
                    <?php 
                    $names = explode(' ', $employee_data['full_name']);
                    echo strtoupper(substr($names[0], 0, 1) . (isset($names[1]) ? substr($names[1], 0, 1) : ''));
                    ?>
                </div>
                <div class="employee-info">
                    <h2><?php echo htmlspecialchars($employee_data['full_name']); ?></h2>
                    <p>Employee ID: <?php echo htmlspecialchars($employee_data['employee_id']); ?></p>
                </div>
            </div>
            
            <?php if ($employee->hasUserAccount($employee_id)): ?>
                <div class="warning-box">
                    <strong>Note:</strong> This employee has a CMS account. Changes to name, email, department, and phone will be synced with their CMS account.
                </div>
            <?php endif; ?>
            
            <div class="content-card">
                <form method="POST" action="" class="employee-form">
                    <h3>Personal Information</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="first_name">First Name *</label>
                            <input type="text" 
                                   id="first_name" 
                                   name="first_name" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($employee_data['first_name']); ?>"
                                   required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="last_name">Last Name *</label>
                            <input type="text" 
                                   id="last_name" 
                                   name="last_name" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($employee_data['last_name']); ?>"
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
                                   value="<?php echo htmlspecialchars($employee_data['email']); ?>"
                                   required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="phone">Phone Number *</label>
                            <input type="tel" 
                                   id="phone" 
                                   name="phone" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($employee_data['phone']); ?>"
                                   required>
                        </div>
                    </div>
                    
                    <h3>Professional Information</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="department">Department *</label>
                            <select id="department" name="department" class="form-control" required>
                                <option value="">Select Department</option>
                                <option value="Information Technology" <?php echo $employee_data['department'] == 'Information Technology' ? 'selected' : ''; ?>>Information Technology</option>
                                <option value="Human Resources" <?php echo $employee_data['department'] == 'Human Resources' ? 'selected' : ''; ?>>Human Resources</option>
                                <option value="Finance" <?php echo $employee_data['department'] == 'Finance' ? 'selected' : ''; ?>>Finance</option>
                                <option value="Marketing" <?php echo $employee_data['department'] == 'Marketing' ? 'selected' : ''; ?>>Marketing</option>
                                <option value="Operations" <?php echo $employee_data['department'] == 'Operations' ? 'selected' : ''; ?>>Operations</option>
                                <option value="Sales" <?php echo $employee_data['department'] == 'Sales' ? 'selected' : ''; ?>>Sales</option>
                                <option value="Customer Service" <?php echo $employee_data['department'] == 'Customer Service' ? 'selected' : ''; ?>>Customer Service</option>
                                <option value="Administration" <?php echo $employee_data['department'] == 'Administration' ? 'selected' : ''; ?>>Administration</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="designation">Designation *</label>
                            <input type="text" 
                                   id="designation" 
                                   name="designation" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($employee_data['designation']); ?>"
                                   required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="employment_status">Employment Status *</label>
                            <select id="employment_status" name="employment_status" class="form-control" required>
                                <option value="Active" <?php echo $employee_data['employment_status'] == 'Active' ? 'selected' : ''; ?>>Active</option>
                                <option value="Inactive" <?php echo $employee_data['employment_status'] == 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                                <option value="On Leave" <?php echo $employee_data['employment_status'] == 'On Leave' ? 'selected' : ''; ?>>On Leave</option>
                                <option value="Terminated" <?php echo $employee_data['employment_status'] == 'Terminated' ? 'selected' : ''; ?>>Terminated</option>
                                <option value="Resigned" <?php echo $employee_data['employment_status'] == 'Resigned' ? 'selected' : ''; ?>>Resigned</option>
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
                                  required><?php echo htmlspecialchars($employee_data['address']); ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="city">City *</label>
                            <input type="text" 
                                   id="city" 
                                   name="city" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($employee_data['city']); ?>"
                                   required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="state">State/Province *</label>
                            <input type="text" 
                                   id="state" 
                                   name="state" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($employee_data['state']); ?>"
                                   required>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Update Employee</button>
                        <a href="view-employee.php?id=<?php echo urlencode($employee_id); ?>" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>