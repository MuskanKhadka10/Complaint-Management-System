<?php
// classes/Auth.php - Fixed version with correct redirects and session handling

require_once __DIR__ . '/../config/database.php';

class Auth {
    private $conn;
    private $table_name = "users";
    
    public function __construct($db) {
        $this->conn = $db;
        // Start session if not already started
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    public function login($email, $password) {
        $query = "SELECT id, name, email, password, role, department, is_active, employee_id 
                  FROM " . $this->table_name . " 
                  WHERE email = :email AND is_active = 1 
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (password_verify($password, $row['password'])) {
                // Set session variables - using both for compatibility
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['user_name'] = $row['name'];
                $_SESSION['user_email'] = $row['email'];
                $_SESSION['user_role'] = $row['role'];  // Keep this for compatibility
                $_SESSION['role'] = $row['role'];        // Add this for dashboard.php
                $_SESSION['department'] = $row['department'];
                $_SESSION['employee_id'] = $row['employee_id'];
                $_SESSION['logged_in'] = true;
                
                // Update last login
                $this->updateLastLogin($row['id']);
                
                return true;
            }
        }
        
        return false;
    }
    
    private function updateLastLogin($user_id) {
        $query = "UPDATE " . $this->table_name . " 
                  SET last_login = NOW() 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $user_id);
        $stmt->execute();
    }
    
    public function logout() {
        session_unset();
        session_destroy();
        return true;
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    public function isAdmin() {
        // Check both session variables for compatibility
        return (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') ||
               (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
    }
    
    public function isSubAdmin() {
        // Check both session variables for compatibility
        return (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'subadmin') ||
               (isset($_SESSION['role']) && $_SESSION['role'] === 'subadmin');
    }
    
    public function isUser() {
        // Check both session variables for compatibility
        return (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'user') ||
               (isset($_SESSION['role']) && $_SESSION['role'] === 'user');
    }
    
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            // Determine correct login page based on current path
            $current_path = $_SERVER['REQUEST_URI'];
            
            if (strpos($current_path, '/admin/') !== false) {
                header("Location: ../admin-login.php");
            } elseif (strpos($current_path, '/subadmin/') !== false) {
                header("Location: ../subadmin-login.php");
            } else {
                header("Location: ../login.php");
            }
            exit();
        }
    }
    
    public function requireAdmin() {
        $this->requireLogin();
        if (!$this->isAdmin()) {
            // Redirect to appropriate dashboard based on role
            if ($this->isSubAdmin()) {
                header("Location: ../subadmin/dashboard.php");
            } elseif ($this->isUser()) {
                header("Location: ../user/dashboard.php");
            } else {
                header("Location: ../login.php");
            }
            exit();
        }
    }
    
    public function requireSubAdmin() {
        $this->requireLogin();
        if (!$this->isSubAdmin()) {
            // FIXED: Redirect to appropriate location instead of /index.php
            if ($this->isAdmin()) {
                header("Location: ../admin/dashboard.php");
            } elseif ($this->isUser()) {
                header("Location: ../user/dashboard.php");
            } else {
                header("Location: ../subadmin-login.php");
            }
            exit();
        }
    }
    
    public function requireUser() {
        $this->requireLogin();
        if (!$this->isUser()) {
            // Redirect to appropriate dashboard based on role
            if ($this->isAdmin()) {
                header("Location: ../admin/dashboard.php");
            } elseif ($this->isSubAdmin()) {
                header("Location: ../subadmin/dashboard.php");
            } else {
                header("Location: ../login.php");
            }
            exit();
        }
    }
    
    public function getCurrentUserRole() {
        return $_SESSION['role'] ?? $_SESSION['user_role'] ?? null;
    }
    
    public function getCurrentUserId() {
        return $_SESSION['user_id'] ?? null;
    }
    
    public function getCurrentUserName() {
        return $_SESSION['user_name'] ?? null;
    }
}

// Define UserRole constants if not already defined
if (!class_exists('UserRole')) {
    class UserRole {
        const ADMIN = 'admin';
        const SUBADMIN = 'subadmin';
        const USER = 'user';
    }
}
?>