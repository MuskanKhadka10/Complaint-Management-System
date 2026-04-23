<?php
// admin/view-employee.php
// View detailed employee information

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/EmployeeDatabase.php';
require_once '../classes/Employee.php';
require_once '../classes/User.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$user = new User($db);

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

// Check if employee has CMS account
$has_cms_account = $employee->hasUserAccount($employee_id);

// Get CMS user data if account exists
$cms_user_data = null;
if ($has_cms_account) {
    $query = "SELECT id, name, email, last_login, is_active, created_at 
              FROM users WHERE employee_id = :employee_id LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':employee_id', $employee_id);
    $stmt->execute();
    $cms_user_data = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Calculate age from date of birth
$dob = new DateTime($employee_data['date_of_birth']);
$now = new DateTime();
$age = $now->diff($dob)->y;

// Calculate tenure
$joining_date = new DateTime($employee_data['joining_date']);
$tenure = $now->diff($joining_date);
$tenure_string = '';
if ($tenure->y > 0) {
    $tenure_string .= $tenure->y . ' year' . ($tenure->y > 1 ? 's' : '');
}
if ($tenure->m > 0) {
    if ($tenure_string) $tenure_string .= ', ';
    $tenure_string .= $tenure->m . ' month' . ($tenure->m > 1 ? 's' : '');
}
if (empty($tenure_string)) {
    $tenure_string = 'Less than a month';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Employee - <?php echo htmlspecialchars($employee_data['full_name']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
    <style>
        .employee-header {
            background: linear-gradient(135deg, var(--admin-primary) 0%, var(--admin-secondary) 100%);
            color: white;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
        }
        
        .employee-header-content {
            display: flex;
            align-items: center;
            gap: 2rem;
        }
        
        .employee-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            font-weight: bold;
            border: 4px solid rgba(255, 255, 255, 0.3);
        }
        
        .employee-header-info h2 {
            margin: 0 0 0.5rem 0;
            font-size: 2rem;
        }
        
        .employee-header-info p {
            margin: 0.25rem 0;
            opacity: 0.9;
        }
        
        .status-badges {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .info-section {
            background: var(--bg-secondary);
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .info-section h3 {
            color: var(--admin-primary);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--border-color);
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            color: var(--text-secondary);
            font-weight: 500;
        }
        
        .info-value {
            color: var(--text-primary);
            text-align: right;
        }
        
        .cms-account-section {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
        }
        
        .cms-account-section h3 {
            color: #0369a1;
            margin-bottom: 1rem;
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 500;
            display: inline-block;
        }
        
        .badge-active {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }
        
        .badge-inactive {
            background: rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.7);
        }
        
        @media (max-width: 768px) {
            .employee-header-content {
                flex-direction: column;
                text-align: center;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .info-row {
                flex-direction: column;
                gap: 0.25rem;
            }
            
            .info-value {
                text-align: left;
                font-weight: 600;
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
                <h1 class="page-title">Employee Details</h1>
                <a href="employees.php" class="btn btn-secondary">← Back to Employees</a>
            </div>
            
            <!-- Employee Header -->
            <div class="employee-header">
                <div class="employee-header-content">
                    <div class="employee-avatar">
                        <?php 
                        $names = explode(' ', $employee_data['full_name']);
                        echo strtoupper(substr($names[0], 0, 1) . (isset($names[1]) ? substr($names[1], 0, 1) : ''));
                        ?>
                    </div>
                    <div class="employee-header-info">
                        <h2><?php echo htmlspecialchars($employee_data['full_name']); ?></h2>
                        <p><strong><?php echo htmlspecialchars($employee_data['designation']); ?></strong></p>
                        <p><?php echo htmlspecialchars($employee_data['department']); ?></p>
                        <div class="status-badges">
                            <span class="badge <?php echo $employee_data['employment_status'] == 'Active' ? 'badge-active' : 'badge-inactive'; ?>">
                                <?php echo htmlspecialchars($employee_data['employment_status']); ?>
                            </span>
                            <span class="badge badge-active">
                                <?php echo htmlspecialchars($employee_data['employee_type']); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- CMS Account Status -->
            <?php if ($has_cms_account && $cms_user_data): ?>
                <div class="cms-account-section">
                    <h3>CMS Account Information</h3>
                    <div class="info-row">
                        <span class="info-label">Account Status:</span>
                        <span class="info-value">
                            <?php if ($cms_user_data['is_active']): ?>
                                <span class="status-badge status-active">Active</span>
                            <?php else: ?>
                                <span class="status-badge status-inactive">Inactive</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Account Created:</span>
                        <span class="info-value"><?php echo date('M d, Y', strtotime($cms_user_data['created_at'])); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Last Login:</span>
                        <span class="info-value">
                            <?php echo $cms_user_data['last_login'] ? date('M d, Y h:i A', strtotime($cms_user_data['last_login'])) : 'Never'; ?>
                        </span>
                    </div>
                </div>
            <?php else: ?>
                <div class="cms-account-section">
                    <h3>CMS Account Information</h3>
                    <p>No CMS account exists for this employee.</p>
                    <a href="create-user.php?employee_id=<?php echo urlencode($employee_id); ?>" class="btn btn-primary">
                        Create CMS Account
                    </a>
                </div>
            <?php endif; ?>
            
            <!-- Employee Information Grid -->
            <div class="info-grid">
                <!-- Personal Information -->
                <div class="info-section">
                    <h3>Personal Information</h3>
                    <div class="info-row">
                        <span class="info-label">Employee ID:</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee_data['employee_id']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Full Name:</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee_data['full_name']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Date of Birth:</span>
                        <span class="info-value"><?php echo date('M d, Y', strtotime($employee_data['date_of_birth'])); ?> (<?php echo $age; ?> years)</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Gender:</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee_data['gender']); ?></span>
                    </div>
                </div>
                
                <!-- Professional Information -->
                <div class="info-section">
                    <h3>Professional Information</h3>
                    <div class="info-row">
                        <span class="info-label">Department:</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee_data['department']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Designation:</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee_data['designation']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Employee Type:</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee_data['employee_type']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Joining Date:</span>
                        <span class="info-value"><?php echo date('M d, Y', strtotime($employee_data['joining_date'])); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Tenure:</span>
                        <span class="info-value"><?php echo $tenure_string; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Employment Status:</span>
                        <span class="info-value">
                            <span class="status-badge status-<?php echo strtolower($employee_data['employment_status']); ?>">
                                <?php echo htmlspecialchars($employee_data['employment_status']); ?>
                            </span>
                        </span>
                    </div>
                </div>
                
                <!-- Contact Information -->
                <div class="info-section">
                    <h3>Contact Information</h3>
                    <div class="info-row">
                        <span class="info-label">Email:</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee_data['email']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Phone:</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee_data['phone']); ?></span>
                    </div>
                </div>
                
                <!-- Address Information -->
                <div class="info-section">
                    <h3>Address Information</h3>
                    <div class="info-row">
                        <span class="info-label">Address:</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee_data['address']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">City:</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee_data['city']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">State/Province:</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee_data['state']); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="action-buttons">
                <a href="edit-employee.php?id=<?php echo urlencode($employee_id); ?>" class="btn btn-primary">
                    Edit Employee
                </a>
                <?php if (!$has_cms_account): ?>
                    <a href="create-user.php?employee_id=<?php echo urlencode($employee_id); ?>" class="btn btn-success">
                        Create CMS Account
                    </a>
                <?php endif; ?>
                <a href="employees.php" class="btn btn-secondary">
                    Back to List
                </a>
            </div>
        </main>
    </div>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>