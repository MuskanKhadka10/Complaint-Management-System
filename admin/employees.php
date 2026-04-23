<?php
// admin/employees.php
// Version with working delete functionality

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/EmployeeDatabase.php';
require_once '../classes/Employee.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Check if user is admin
$auth->requireAdmin();

// Initialize variables
$employees = [];
$error_message = '';
$success_message = '';
$emp_db = null;
$employee = null;
$search_term = '';

// Connect to employee database with error handling
try {
    $emp_database = new EmployeeDatabase();
    $emp_db = $emp_database->getConnection();
    
    if (!$emp_db) {
        throw new Exception("Failed to connect to employee database. Please check database configuration.");
    }
    
    $employee = new Employee($emp_db, $db);
} catch (Exception $e) {
    $error_message = "Database connection error: " . $e->getMessage();
}

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'delete') {
        $employee_id = $_POST['employee_id'] ?? '';
        if ($employee_id && $employee) {
            // Check if employee has CMS account
            if ($employee->hasUserAccount($employee_id)) {
                $error_message = "Cannot delete employee with active CMS account. Please delete the CMS account first.";
            } else {
                try {
                    // Delete from employee database
                    $delete_query = "DELETE FROM employees WHERE employee_id = :employee_id";
                    $delete_stmt = $emp_db->prepare($delete_query);
                    $delete_stmt->bindParam(':employee_id', $employee_id);
                    
                    if ($delete_stmt->execute()) {
                        $success_message = "Employee deleted successfully.";
                    } else {
                        $error_message = "Failed to delete employee.";
                    }
                } catch (PDOException $e) {
                    $error_message = "Error deleting employee: " . $e->getMessage();
                }
            }
        }
    }
}

// Handle search
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['search_action'])) {
    $search_term = trim($_POST['search_term'] ?? '');
}

// Get employees based on search
try {
    if ($emp_db) {
        if (!empty($search_term)) {
            // Search for employees - fetch all columns explicitly
            $search_pattern = '%' . $search_term . '%';
            $query = "SELECT DISTINCT 
                        employee_id,
                        first_name,
                        last_name,
                        full_name,
                        email,
                        phone,
                        department,
                        designation,
                        employment_status,
                        joining_date,
                        employee_type
                      FROM employees 
                      WHERE employment_status = 'Active' 
                      AND (employee_id LIKE :search 
                           OR first_name LIKE :search 
                           OR last_name LIKE :search 
                           OR full_name LIKE :search
                           OR email LIKE :search 
                           OR department LIKE :search)
                      ORDER BY employee_id ASC";
            
            $stmt = $emp_db->prepare($query);
            $stmt->bindParam(':search', $search_pattern, PDO::PARAM_STR);
            $stmt->execute();
            $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            // Get all employees - fetch all columns explicitly  
            $query = "SELECT DISTINCT
                        employee_id,
                        first_name,
                        last_name,
                        full_name,
                        email,
                        phone,
                        department,
                        designation,
                        employment_status,
                        joining_date,
                        employee_type
                      FROM employees 
                      ORDER BY employee_id ASC";
            $stmt = $emp_db->prepare($query);
            $stmt->execute();
            $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        // Debug: Log the fetched data
        error_log("Fetched " . count($employees) . " employees from database");
        
        // Process employees and ensure full_name exists
        foreach ($employees as &$emp) {
            // Debug each employee
            error_log("Processing employee: " . $emp['employee_id'] . " - " . $emp['first_name'] . " " . $emp['last_name']);
            
            // Create full_name if not exists or empty
            if (!isset($emp['full_name']) || empty($emp['full_name'])) {
                $emp['full_name'] = trim(($emp['first_name'] ?? '') . ' ' . ($emp['last_name'] ?? ''));
            }
        }
        unset($emp); // Break the reference
    }
} catch (Exception $e) {
    $employees = [];
    $error_message = "Error fetching employees: " . $e->getMessage();
    error_log("Employee fetch error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Management - Admin CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
    <style>
        /* Page header styling */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .page-title {
            font-size: 1.75rem;
            color: #1e3c72;
            margin: 0;
        }
        
        /* Search form styling */
        .search-form {
            display: flex;
            gap: 1rem;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .search-input {
            flex: 1;
            max-width: 500px;
            padding: 0.75rem;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 1rem;
        }
        
        /* Table styling */
        .table-container {
            overflow-x: auto;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        
        .data-table th,
        .data-table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .data-table th {
            background-color: #f9fafb;
            font-weight: 600;
            color: #374151;
            white-space: nowrap;
        }
        
        /* Adjusted column widths */
        .data-table th:nth-child(1),
        .data-table td:nth-child(1) { width: 12%; } /* Employee ID */
        .data-table th:nth-child(2),
        .data-table td:nth-child(2) { width: 20%; } /* Name */
        .data-table th:nth-child(3),
        .data-table td:nth-child(3) { width: 25%; } /* Email */
        .data-table th:nth-child(4),
        .data-table td:nth-child(4) { width: 20%; } /* Department */
        .data-table th:nth-child(5),
        .data-table td:nth-child(5) { width: 23%; } /* Actions */
        
        .text-center {
            text-align: center !important;
        }
        
        .btn-sm {
            padding: 0.3rem 0.6rem !important;
            font-size: 0.8rem !important;
        }
        
        .no-data {
            text-align: center;
            padding: 3rem;
            color: #6b7280;
            font-size: 1.1rem;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.3rem;
            flex-wrap: wrap;
            justify-content: center;
        }
        
        /* Status badges */
        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
            display: inline-block;
        }
        
        .status-badge.created {
            background-color: #dbeafe;
            color: #1e40af;
        }
        
        /* Add Employee Button */
        .btn-add-employee {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-add-employee:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        /* Alert messages */
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border: 1px solid;
        }
        
        .alert-danger {
            background-color: #fee2e2;
            color: #991b1b;
            border-color: #fecaca;
        }
        
        .alert-success {
            background-color: #d1fae5;
            color: #065f46;
            border-color: #a7f3d0;
        }
        
        /* Action buttons styling */
        .btn-action {
            padding: 0.3rem 0.6rem;
            font-size: 0.8rem;
            border-radius: 4px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            color: white;
        }
        
        .btn-view {
            background-color: #3b82f6;
        }
        
        .btn-view:hover {
            background-color: #2563eb;
        }
        
        .btn-edit {
            background-color: #f59e0b;
        }
        
        .btn-edit:hover {
            background-color: #d97706;
        }
        
        .btn-delete {
            background-color: #ef4444;
        }
        
        .btn-delete:hover {
            background-color: #dc2626;
        }
        
        .btn-clear {
            background-color: #6b7280;
        }
        
        .btn-clear:hover {
            background-color: #4b5563;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Employee Management</h1>
                <a href="add-employee.php" class="btn-add-employee">
                    <span>+</span> Add New Employee
                </a>
            </div>
            
            <?php if ($error_message): ?>
                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            
            <!-- Search Bar -->
            <div class="content-card">
                <form method="POST" action="" class="search-form">
                    <input type="hidden" name="search_action" value="1">
                    <input type="text" 
                           name="search_term" 
                           placeholder="Search by employee ID, name, email, or department..." 
                           value="<?php echo htmlspecialchars($search_term); ?>"
                           class="form-control search-input">
                    <button type="submit" class="btn btn-primary">Search</button>
                    <?php if (!empty($search_term)): ?>
                        <a href="employees.php" class="btn btn-secondary btn-clear">Clear</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <!-- Employees Table -->
            <div class="content-card">
                <div class="card-header">
                    <h2>
                        Employee List (<?php echo count($employees); ?>)
                        <?php if (!empty($search_term)): ?>
                            - Search results for "<?php echo htmlspecialchars($search_term); ?>"
                        <?php endif; ?>
                    </h2>
                </div>
                
                <?php if (empty($employees)): ?>
                    <p class="no-data">
                        <?php if (!empty($search_term)): ?>
                            No employees found matching "<?php echo htmlspecialchars($search_term); ?>"
                        <?php else: ?>
                            No employees found in the database.
                        <?php endif; ?>
                    </p>
                <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th class="text-center">Employee ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Department</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($employees as $emp): ?>
                                    <?php
                                    // Debug output
                                    error_log("Displaying employee: " . print_r($emp, true));
                                    
                                    // Get full name - handle all cases
                                    $full_name = '';
                                    if (isset($emp['full_name']) && !empty($emp['full_name'])) {
                                        $full_name = $emp['full_name'];
                                    } else {
                                        // Build from first and last name
                                        $first = $emp['first_name'] ?? '';
                                        $last = $emp['last_name'] ?? '';
                                        $full_name = trim($first . ' ' . $last);
                                    }
                                    
                                    // Get employee ID
                                    $emp_id = $emp['employee_id'] ?? '';
                                    
                                    // Check if employee has CMS account
                                    $has_cms_account = false;
                                    if ($employee && $emp_id) {
                                        $has_cms_account = $employee->hasUserAccount($emp_id);
                                    }
                                    ?>
                                    <tr>
                                        <td class="text-center"><?php echo htmlspecialchars($emp_id); ?></td>
                                        <td><?php echo htmlspecialchars($full_name); ?></td>
                                        <td><?php echo htmlspecialchars($emp['email'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($emp['department'] ?? ''); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="view-employee.php?id=<?php echo urlencode($emp_id); ?>" 
                                                   class="btn-action btn-view">View</a>
                                                <a href="edit-employee.php?id=<?php echo urlencode($emp_id); ?>" 
                                                   class="btn-action btn-edit">Edit</a>
                                                <?php if ($has_cms_account): ?>
                                                    <span class="status-badge created">Created</span>
                                                <?php else: ?>
                                                    <form method="POST" action="" style="display: inline;" 
                                                          onsubmit="return confirmDelete('<?php echo htmlspecialchars(addslashes($full_name)); ?>');">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="employee_id" value="<?php echo htmlspecialchars($emp_id); ?>">
                                                        <button type="submit" class="btn-action btn-delete">Delete</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script>
        function confirmDelete(employeeName) {
            return confirm('Are you sure you want to delete employee "' + employeeName + '"? This action cannot be undone.');
        }
    </script>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>