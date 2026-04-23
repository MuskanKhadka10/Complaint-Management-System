<?php
// admin/ajax/get-employee-data.php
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
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$response = ['success' => false, 'data' => null, 'message' => ''];

if (isset($_GET['employee_id']) && !empty($_GET['employee_id'])) {
    $employee_id = trim($_GET['employee_id']);
    
    try {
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
                // Extract full name
                $full_name = '';
                if (isset($employee_data['full_name']) && !empty($employee_data['full_name'])) {
                    $full_name = $employee_data['full_name'];
                } elseif (isset($employee_data['first_name']) && isset($employee_data['last_name'])) {
                    $full_name = $employee_data['first_name'] . ' ' . $employee_data['last_name'];
                }
                
                $response['success'] = true;
                $response['data'] = [
                    'employee_id' => $employee_data['employee_id'],
                    'full_name' => $full_name,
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
    } catch (Exception $e) {
        $response['success'] = false;
        $response['message'] = 'Error: ' . $e->getMessage();
    }
} else {
    $response['success'] = false;
    $response['message'] = 'Employee ID is required';
}

echo json_encode($response);
exit();
?>