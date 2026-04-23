<?php
// admin/ajax/search-employees.php
// Fixed AJAX endpoint with proper parameter binding

// Prevent any output before JSON
error_reporting(0);
ini_set('display_errors', 0);

// Start output buffering
ob_start();

require_once '../../config/database.php';
require_once '../../classes/EmployeeDatabase.php';

// Set JSON header
header('Content-Type: application/json');

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    ob_clean();
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$search_term = $_GET['term'] ?? '';
$response = [];

try {
    if (strlen($search_term) >= 1) {
        // Connect to databases
        $database = new Database();
        $db = $database->getConnection();
        
        $emp_database = new EmployeeDatabase();
        $emp_db = $emp_database->getConnection();
        
        if (!$emp_db) {
            throw new Exception("Failed to connect to employee database");
        }
        
        // Fixed query with proper parameter binding
        $query = "SELECT 
                    employee_id, 
                    first_name,
                    last_name,
                    full_name,
                    email, 
                    department,
                    phone,
                    employment_status
                  FROM employees 
                  WHERE employment_status = 'Active' 
                  AND (
                    employee_id LIKE :search1 
                    OR first_name LIKE :search2 
                    OR last_name LIKE :search3 
                    OR full_name LIKE :search4
                    OR email LIKE :search5
                  )
                  ORDER BY 
                    CASE 
                        WHEN employee_id LIKE :exact1 THEN 1
                        WHEN first_name LIKE :exact2 THEN 2
                        WHEN last_name LIKE :exact3 THEN 3
                        ELSE 4
                    END,
                    employee_id ASC
                  LIMIT 10";
        
        $stmt = $emp_db->prepare($query);
        
        // Bind all parameters with unique names
        $search_param = '%' . $search_term . '%';
        $exact_param = $search_term . '%';
        
        // Bind search parameters
        $stmt->bindParam(':search1', $search_param);
        $stmt->bindParam(':search2', $search_param);
        $stmt->bindParam(':search3', $search_param);
        $stmt->bindParam(':search4', $search_param);
        $stmt->bindParam(':search5', $search_param);
        
        // Bind exact match parameters
        $stmt->bindParam(':exact1', $exact_param);
        $stmt->bindParam(':exact2', $exact_param);
        $stmt->bindParam(':exact3', $exact_param);
        
        $stmt->execute();
        
        $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Process each employee
        foreach ($employees as &$emp) {
            // Ensure full_name exists
            if (empty($emp['full_name'])) {
                $emp['full_name'] = trim($emp['first_name'] . ' ' . $emp['last_name']);
            }
            
            // Check if user exists in CMS
            $check_query = "SELECT id FROM users WHERE employee_id = :emp_id LIMIT 1";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->bindParam(':emp_id', $emp['employee_id']);
            $check_stmt->execute();
            $emp['has_account'] = $check_stmt->rowCount() > 0;
        }
        
        $response = $employees;
    } else {
        $response = [];
    }
} catch (Exception $e) {
    // Log error but don't expose it
    error_log("Employee search error: " . $e->getMessage());
    ob_clean();
    echo json_encode(['error' => 'Search failed']);
    exit();
}

// Clean output buffer and send JSON
ob_clean();
echo json_encode($response);
exit();
?>