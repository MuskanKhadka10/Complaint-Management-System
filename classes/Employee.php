<?php
// classes/Employee.php
// Purpose: Handle all employee-related operations

require_once __DIR__ . '/../config/database.php';

// Prevent multiple declarations
if (!class_exists('Employee')) {

class Employee {
    private $conn;          // Employee database connection
    private $cms_conn;      // CMS database connection (optional)
    private $table_name = "employees";

    /**
     * Constructor
     * @param PDO $emp_db Employee database connection
     * @param PDO $cms_db CMS database connection (optional)
     */
    public function __construct($emp_db, $cms_db = null) {
        $this->conn = $emp_db;
        $this->cms_conn = $cms_db;
    }

    /**
     * Get employee by employee ID
     * @param string $employee_id
     * @return array|false Employee data or false if not found
     */
    public function getByEmployeeId($employee_id) {
        try {
            $query = "SELECT * FROM " . $this->table_name . " 
                      WHERE employee_id = :employee_id 
                      LIMIT 1";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':employee_id', $employee_id);
            $stmt->execute();

            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting employee by ID: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Search employees
     * @param string $search_term Search keyword
     * @return array Array of employees
     */
    public function searchEmployees($search_term = '') {
        try {
            $query = "SELECT employee_id, first_name, last_name, full_name, 
                             email, department, designation, phone, 
                             employment_status, joining_date, employee_type 
                      FROM " . $this->table_name;
            
            if (!empty($search_term)) {
                $query .= " WHERE (employee_id LIKE :search 
                            OR first_name LIKE :search 
                            OR last_name LIKE :search 
                            OR full_name LIKE :search 
                            OR email LIKE :search 
                            OR department LIKE :search
                            OR designation LIKE :search)";
            }
            
            $query .= " ORDER BY employee_id ASC";

            $stmt = $this->conn->prepare($query);
            
            if (!empty($search_term)) {
                $search_param = "%{$search_term}%";
                $stmt->bindParam(':search', $search_param);
            }
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error searching employees: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all active employees
     * @return array Array of all active employees
     */
    public function getAllActiveEmployees() {
        try {
            $query = "SELECT * FROM " . $this->table_name . " 
                      WHERE employment_status = 'Active' 
                      ORDER BY employee_id ASC";

            $stmt = $this->conn->prepare($query);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting active employees: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all employees (including inactive)
     * @return array Array of all employees
     */
    public function getAllEmployees() {
        try {
            $query = "SELECT * FROM " . $this->table_name . " 
                      ORDER BY employee_id ASC";

            $stmt = $this->conn->prepare($query);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting all employees: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Check if employee ID exists
     * @param string $employee_id
     * @return boolean
     */
    public function employeeExists($employee_id) {
        try {
            $query = "SELECT COUNT(*) as count FROM " . $this->table_name . " 
                      WHERE employee_id = :employee_id 
                      LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':employee_id', $employee_id, PDO::PARAM_STR);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (PDOException $e) {
            error_log("Error checking employee existence: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if email exists
     * @param string $email
     * @param string $exclude_id Optional employee ID to exclude from check
     * @return boolean
     */
    public function emailExists($email, $exclude_id = null) {
        try {
            $query = "SELECT COUNT(*) as count FROM " . $this->table_name . " 
                      WHERE email = :email";
            
            if ($exclude_id) {
                $query .= " AND employee_id != :exclude_id";
            }
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $email, PDO::PARAM_STR);
            if ($exclude_id) {
                $stmt->bindParam(':exclude_id', $exclude_id, PDO::PARAM_STR);
            }
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (PDOException $e) {
            error_log("Error checking email existence: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if phone number exists
     * @param string $phone
     * @param string $exclude_id Optional employee ID to exclude from check
     * @return boolean
     */
    public function phoneExists($phone, $exclude_id = null) {
        try {
            $query = "SELECT COUNT(*) as count FROM " . $this->table_name . " 
                      WHERE phone = :phone";
            
            if ($exclude_id) {
                $query .= " AND employee_id != :exclude_id";
            }
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':phone', $phone, PDO::PARAM_STR);
            if ($exclude_id) {
                $stmt->bindParam(':exclude_id', $exclude_id, PDO::PARAM_STR);
            }
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (PDOException $e) {
            error_log("Error checking phone existence: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if employee already has CMS account
     * @param string $employee_id
     * @return boolean
     */
    public function hasUserAccount($employee_id) {
        if (!$this->cms_conn) {
            return false;
        }
        
        try {
            $query = "SELECT COUNT(*) as count FROM users 
                      WHERE employee_id = :employee_id";
            
            $stmt = $this->cms_conn->prepare($query);
            $stmt->bindParam(':employee_id', $employee_id);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (PDOException $e) {
            error_log("Error checking user account: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get departments
     * @return array Array of departments
     */
    public function getDepartments() {
        try {
            $query = "SELECT DISTINCT department 
                      FROM " . $this->table_name . " 
                      WHERE employment_status = 'Active' 
                      ORDER BY department ASC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting departments: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Create new employee
     * @param array $data Employee data
     * @return array Result with 'success' boolean and 'message' string
     */
    public function create($data) {
        try {
            // Double-check uniqueness before insert
            if ($this->employeeExists($data['employee_id'])) {
                return ['success' => false, 'message' => 'Employee ID already exists in the database.'];
            }
            
            if ($this->emailExists($data['email'])) {
                return ['success' => false, 'message' => 'Email address is already registered to another employee.'];
            }
            
            if ($this->phoneExists($data['phone'])) {
                return ['success' => false, 'message' => 'Phone number is already registered to another employee.'];
            }
            
            // Create full name
            $full_name = trim($data['first_name'] . ' ' . $data['last_name']);
            
            // Prepare INSERT query with only the columns that exist in the database
            $query = "INSERT INTO " . $this->table_name . " 
                      (employee_id, first_name, last_name, full_name, email, phone, 
                       department, designation, date_of_birth, 
                       gender, address, city, 
                       state, joining_date, employment_status, employee_type,
                       created_at, updated_at) 
                      VALUES 
                      (:employee_id, :first_name, :last_name, :full_name, :email, :phone, 
                       :department, :designation, :date_of_birth, 
                       :gender, :address, :city, 
                       :state, :joining_date, :employment_status, :employee_type,
                       NOW(), NOW())";

            $stmt = $this->conn->prepare($query);
            
            // Bind parameters
            $stmt->bindParam(':employee_id', $data['employee_id'], PDO::PARAM_STR);
            $stmt->bindParam(':first_name', $data['first_name'], PDO::PARAM_STR);
            $stmt->bindParam(':last_name', $data['last_name'], PDO::PARAM_STR);
            $stmt->bindParam(':full_name', $full_name, PDO::PARAM_STR);
            $stmt->bindParam(':email', $data['email'], PDO::PARAM_STR);
            $stmt->bindParam(':phone', $data['phone'], PDO::PARAM_STR);
            $stmt->bindParam(':department', $data['department'], PDO::PARAM_STR);
            $stmt->bindParam(':designation', $data['designation'], PDO::PARAM_STR);
            $stmt->bindParam(':date_of_birth', $data['date_of_birth']);
            $stmt->bindParam(':gender', $data['gender'], PDO::PARAM_STR);
            $stmt->bindParam(':address', $data['address'], PDO::PARAM_STR);
            $stmt->bindParam(':city', $data['city'], PDO::PARAM_STR);
            $stmt->bindParam(':state', $data['state'], PDO::PARAM_STR);
            $stmt->bindParam(':joining_date', $data['joining_date']);
            $stmt->bindParam(':employment_status', $data['employment_status'], PDO::PARAM_STR);
            $stmt->bindParam(':employee_type', $data['employee_type'], PDO::PARAM_STR);

            if ($stmt->execute()) {
                return ['success' => true, 'message' => 'Employee added successfully!'];
            } else {
                $errorInfo = $stmt->errorInfo();
                error_log("SQL Error: " . print_r($errorInfo, true));
                return ['success' => false, 'message' => 'Failed to add employee to database.'];
            }
            
        } catch (PDOException $e) {
            error_log("Error creating employee: " . $e->getMessage());
            error_log("Error code: " . $e->getCode());
            error_log("Stack trace: " . $e->getTraceAsString());
            
            // Handle specific duplicate entry errors
            if ($e->getCode() == 23000) {
                if (strpos($e->getMessage(), 'employee_id') !== false) {
                    return ['success' => false, 'message' => 'Employee ID already exists.'];
                } elseif (strpos($e->getMessage(), 'email') !== false) {
                    return ['success' => false, 'message' => 'Email address already exists.'];
                } elseif (strpos($e->getMessage(), 'phone') !== false) {
                    return ['success' => false, 'message' => 'Phone number already exists.'];
                } else {
                    return ['success' => false, 'message' => 'Duplicate entry found. Please check the employee details.'];
                }
            }
            
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    /**
     * Update employee
     * @param string $employee_id
     * @param array $data Employee data
     * @return array Result with 'success' boolean and 'message' string
     */
    public function update($employee_id, $data) {
        try {
            // Check uniqueness for email and phone (excluding current employee)
            if (isset($data['email']) && $this->emailExists($data['email'], $employee_id)) {
                return ['success' => false, 'message' => 'Email address already exists for another employee.'];
            }
            
            if (isset($data['phone']) && $this->phoneExists($data['phone'], $employee_id)) {
                return ['success' => false, 'message' => 'Phone number already exists for another employee.'];
            }
            
            $query = "UPDATE " . $this->table_name . " 
                      SET first_name = :first_name,
                          last_name = :last_name,
                          full_name = :full_name,
                          email = :email,
                          phone = :phone,
                          department = :department,
                          designation = :designation,
                          address = :address,
                          city = :city,
                          state = :state,
                          employment_status = :employment_status,
                          updated_at = NOW()
                      WHERE employee_id = :employee_id";

            $stmt = $this->conn->prepare($query);
            
            // Create full name
            $full_name = trim($data['first_name'] . ' ' . $data['last_name']);
            
            $stmt->bindParam(':employee_id', $employee_id);
            $stmt->bindParam(':first_name', $data['first_name']);
            $stmt->bindParam(':last_name', $data['last_name']);
            $stmt->bindParam(':full_name', $full_name);
            $stmt->bindParam(':email', $data['email']);
            $stmt->bindParam(':phone', $data['phone']);
            $stmt->bindParam(':department', $data['department']);
            $stmt->bindParam(':designation', $data['designation']);
            $stmt->bindParam(':address', $data['address']);
            $stmt->bindParam(':city', $data['city']);
            $stmt->bindParam(':state', $data['state']);
            
            $employment_status = $data['employment_status'] ?? 'Active';
            $stmt->bindParam(':employment_status', $employment_status);

            if ($stmt->execute()) {
                return ['success' => true, 'message' => 'Employee updated successfully!'];
            } else {
                return ['success' => false, 'message' => 'Failed to update employee.'];
            }
            
        } catch (PDOException $e) {
            error_log("Error updating employee: " . $e->getMessage());
            
            if ($e->getCode() == 23000) {
                if (strpos($e->getMessage(), 'email') !== false) {
                    return ['success' => false, 'message' => 'Email address already exists.'];
                } elseif (strpos($e->getMessage(), 'phone') !== false) {
                    return ['success' => false, 'message' => 'Phone number already exists.'];
                }
            }
            
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    /**
     * Delete employee
     * @param string $employee_id
     * @return boolean Success status
     */
    public function delete($employee_id) {
        try {
            // Check if employee has CMS account first
            if ($this->hasUserAccount($employee_id)) {
                return false;
            }
            
            $query = "DELETE FROM " . $this->table_name . " 
                      WHERE employee_id = :employee_id";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':employee_id', $employee_id);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error deleting employee: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update employment status
     * @param string $employee_id
     * @param string $status
     * @return boolean Success status
     */
    public function updateEmploymentStatus($employee_id, $status) {
        try {
            $query = "UPDATE " . $this->table_name . " 
                      SET employment_status = :status,
                          updated_at = NOW()
                      WHERE employee_id = :employee_id";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':employee_id', $employee_id);
            $stmt->bindParam(':status', $status);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error updating employment status: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get employee statistics
     * @return array Statistics data
     */
    public function getStatistics() {
        $stats = [];
        
        try {
            // Total employees
            $query = "SELECT COUNT(*) as total FROM " . $this->table_name;
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Active employees
            $query = "SELECT COUNT(*) as active FROM " . $this->table_name . " 
                      WHERE employment_status = 'Active'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['active'] = $stmt->fetch(PDO::FETCH_ASSOC)['active'];
            
            // Inactive employees
            $query = "SELECT COUNT(*) as inactive FROM " . $this->table_name . " 
                      WHERE employment_status = 'Inactive'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['inactive'] = $stmt->fetch(PDO::FETCH_ASSOC)['inactive'];
            
            // By department
            $query = "SELECT department, COUNT(*) as count 
                      FROM " . $this->table_name . " 
                      WHERE employment_status = 'Active' 
                      GROUP BY department 
                      ORDER BY count DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['by_department'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // By employee type
            $query = "SELECT employee_type, COUNT(*) as count 
                      FROM " . $this->table_name . " 
                      WHERE employment_status = 'Active' 
                      GROUP BY employee_type";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['by_type'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error getting statistics: " . $e->getMessage());
        }
        
        return $stats;
    }

    /**
     * Get employees by department
     * @param string $department
     * @return array Array of employees
     */
    public function getByDepartment($department) {
        try {
            $query = "SELECT * FROM " . $this->table_name . " 
                      WHERE department = :department 
                      AND employment_status = 'Active' 
                      ORDER BY employee_id ASC";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':department', $department);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting employees by department: " . $e->getMessage());
            return [];
        }
    }
}

} // End of class_exists check
?>