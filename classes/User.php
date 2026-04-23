<?php
// classes/User.php - Updated with profile_photo support

require_once __DIR__ . '/../config/database.php';

class User {
    private $conn;
    private $table_name = "users";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create($data) {
        $query = "INSERT INTO " . $this->table_name . " 
                  (name, email, password, department, role, phone, employee_id, is_active, created_at) 
                  VALUES (:name, :email, :password, :department, :role, :phone, :employee_id, :is_active, NOW())";

        $stmt = $this->conn->prepare($query);
        
        // Hash password
        $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
        $is_active = 1;
        $role = 'user'; // Fixed: Use plain string instead of UserRole::USER
        
        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':email', $data['email']);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':department', $data['department']);
        $stmt->bindParam(':role', $role);
        $stmt->bindParam(':phone', $data['phone']);
        $stmt->bindParam(':employee_id', $data['employee_id']);
        $stmt->bindParam(':is_active', $is_active);

        return $stmt->execute();
    }

    public function createSubAdmin($data) {
        $query = "INSERT INTO " . $this->table_name . " 
                  (name, email, password, department, role, phone, employee_id, is_active, created_at) 
                  VALUES (:name, :email, :password, :department, :role, :phone, :employee_id, :is_active, NOW())";

        $stmt = $this->conn->prepare($query);
        
        // Hash password
        $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
        $is_active = 1;
        $role = 'subadmin'; // Set role as subadmin
        
        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':email', $data['email']);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':department', $data['department']);
        $stmt->bindParam(':role', $role);
        $stmt->bindParam(':phone', $data['phone']);
        $stmt->bindParam(':employee_id', $data['employee_id']);
        $stmt->bindParam(':is_active', $is_active);

        return $stmt->execute();
    }

    public function emailExists($email) {
        $query = "SELECT id FROM " . $this->table_name . " WHERE email = :email LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }

    public function employeeIdExists($employee_id) {
        $query = "SELECT id FROM " . $this->table_name . " WHERE employee_id = :employee_id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':employee_id', $employee_id);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }

    public function getAllUsers() {
        $query = "SELECT id, name, email, department, phone, employee_id, role, 
                  is_active, created_at, last_login, profile_photo 
                  FROM " . $this->table_name . " 
                  WHERE role = 'user'
                  ORDER BY created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllSubAdmins() {
        $query = "SELECT id, name, email, department, phone, employee_id, role, 
                  is_active, created_at, last_login, profile_photo 
                  FROM " . $this->table_name . " 
                  WHERE role = 'subadmin'
                  AND is_active = 1
                  ORDER BY created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUserById($id) {
        $query = "SELECT id, name, email, department, phone, employee_id, role, 
                  is_active, profile_photo, created_at, last_login 
                  FROM " . $this->table_name . " 
                  WHERE id = :id LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function update($id, $data) {
        $query = "UPDATE " . $this->table_name . " 
                  SET name = :name, 
                      email = :email, 
                      department = :department, 
                      phone = :phone,
                      employee_id = :employee_id";
        
        if (!empty($data['password'])) {
            $query .= ", password = :password";
        }
        
        $query .= " WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':email', $data['email']);
        $stmt->bindParam(':department', $data['department']);
        $stmt->bindParam(':phone', $data['phone']);
        $stmt->bindParam(':employee_id', $data['employee_id']);
        
        if (!empty($data['password'])) {
            $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
            $stmt->bindParam(':password', $hashed_password);
        }

        return $stmt->execute();
    }

    public function updateProfilePhoto($id, $photo_path) {
        $query = "UPDATE " . $this->table_name . " 
                  SET profile_photo = :photo 
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':photo', $photo_path);

        return $stmt->execute();
    }

    public function removeProfilePhoto($id) {
        $query = "UPDATE " . $this->table_name . " 
                  SET profile_photo = NULL 
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    public function updatePassword($id, $new_password) {
        $query = "UPDATE " . $this->table_name . " 
                  SET password = :password 
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':password', $hashed_password);

        return $stmt->execute();
    }

    public function verifyPassword($id, $password) {
        $query = "SELECT password FROM " . $this->table_name . " 
                  WHERE id = :id LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            return password_verify($password, $user['password']);
        }
        
        return false;
    }

    public function toggleStatus($id) {
        $query = "UPDATE " . $this->table_name . " 
                  SET is_active = NOT is_active 
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    public function delete($id) {
        // First, get user data to delete profile photo if exists
        $user = $this->getUserById($id);
        
        if ($user && $user['profile_photo']) {
            $photo_path = '../' . $user['profile_photo'];
            if (file_exists($photo_path)) {
                unlink($photo_path);
            }
        }
        
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    public function searchUsers($search_term) {
        $query = "SELECT id, name, email, department, phone, employee_id, is_active, profile_photo 
                  FROM " . $this->table_name . " 
                  WHERE role = 'user' AND 
                  (name LIKE :search OR 
                   email LIKE :search OR 
                   department LIKE :search OR 
                   employee_id LIKE :search)
                  ORDER BY name ASC";

        $stmt = $this->conn->prepare($query);
        $search_param = "%{$search_term}%";
        $stmt->bindParam(':search', $search_param);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function searchSubAdmins($search_term) {
        $query = "SELECT id, name, email, department, phone, employee_id, is_active, profile_photo 
                  FROM " . $this->table_name . " 
                  WHERE role = 'subadmin' AND 
                  (name LIKE :search OR 
                   email LIKE :search OR 
                   department LIKE :search OR 
                   employee_id LIKE :search)
                  ORDER BY name ASC";

        $stmt = $this->conn->prepare($query);
        $search_param = "%{$search_term}%";
        $stmt->bindParam(':search', $search_param);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get users with employee data joined
     */
    public function getUsersWithEmployeeData() {
        return $this->getAllUsers();
    }
    
    /**
     * Sync user data with employee database
     */
    public function syncWithEmployeeData($employee_id, $employee_data) {
        $query = "UPDATE " . $this->table_name . " 
                  SET name = :name,
                      department = :department,
                      phone = :phone
                  WHERE employee_id = :employee_id";

        $stmt = $this->conn->prepare($query);
        
        $full_name = $employee_data['full_name'] ?? $employee_data['first_name'] . ' ' . $employee_data['last_name'];
        
        $stmt->bindParam(':name', $full_name);
        $stmt->bindParam(':department', $employee_data['department']);
        $stmt->bindParam(':phone', $employee_data['phone']);
        $stmt->bindParam(':employee_id', $employee_id);

        return $stmt->execute();
    }
}
?>