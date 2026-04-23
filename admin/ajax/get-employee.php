<?php
// admin/ajax/get-employee.php
// AJAX endpoint to fetch employee data

require_once '../../config/database.php';
require_once '../../classes/Auth.php';
require_once '../../classes/EmployeeDatabase.php';
require_once '../../classes/Employee.php';

header('Content-Type: application/json');

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$response = ['success' => false, 'data' => null, 'message' => ''];

if (isset($_GET['employee_id']) && !empty($_GET['employee_id'])) {
    $employee_id = $_GET['employee_id'];
    
    // Connect to databases
    $database = new Database();
    $db = $database->getConnection();
    
    $emp_database = new EmployeeDatabase();
    $emp_db = $emp_database->getConnection();
    
    $employee = new Employee($emp_db, $db);
    
    // Fetch employee data
    $employee_data = $employee->getByEmployeeId($employee_id);
    
    if ($employee_data) {
        // Check if employee already has CMS account
        if ($employee->hasUserAccount($employee_id)) {
            $response['success'] = false;
            $response['message'] = 'This employee already has a CMS account';
        } else {
            $response['success'] = true;
            $response['data'] = [
                'employee_id' => $employee_data['employee_id'],
                'full_name' => $employee_data['full_name'],
                'email' => $employee_data['email'],
                'phone' => $employee_data['phone'],
                'department' => $employee_data['department'],
                'designation' => $employee_data['designation'],
                'joining_date' => $employee_data['joining_date'],
                'employment_status' => $employee_data['employment_status']
            ];
            $response['message'] = 'Employee found';
        }
    } else {
        $response['success'] = false;
        $response['message'] = 'Employee not found with ID: ' . $employee_id;
    }
} else {
    $response['success'] = false;
    $response['message'] = 'Employee ID is required';
}

echo json_encode($response);
exit();

// JavaScript to use with this endpoint (add to create-user.php)
?>
<script>
function fetchEmployeeData() {
    const employeeId = document.getElementById('employee_id').value;
    
    if (!employeeId) {
        alert('Please enter an Employee ID');
        return;
    }
    
    // Show loading state
    const button = event.target;
    button.disabled = true;
    button.textContent = 'Fetching...';
    
    fetch('ajax/get-employee.php?employee_id=' + encodeURIComponent(employeeId))
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Populate form fields
                document.getElementById('name').value = data.data.full_name;
                document.getElementById('email').value = data.data.email;
                document.getElementById('phone').value = data.data.phone;
                document.getElementById('department').value = data.data.department;
                
                // Show employee info
                document.getElementById('employee-info').style.display = 'block';
                document.getElementById('employee-name').textContent = data.data.full_name;
                document.getElementById('employee-designation').textContent = data.data.designation;
                document.getElementById('employee-department').textContent = data.data.department;
                
                // Enable form submission
                document.getElementById('create-account-btn').disabled = false;
                
                // Show success message
                showNotification('Employee data loaded successfully', 'success');
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Failed to fetch employee data', 'error');
        })
        .finally(() => {
            button.disabled = false;
            button.textContent = 'Fetch Employee Data';
        });
}
</script>