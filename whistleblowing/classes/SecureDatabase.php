<?php
// whistleblowing/classes/SecureDatabase.php
// Secure database connection for whistleblowing

class SecureDatabase {
    private $host = "localhost";
    private $db_name = "whistleblowing_secure";
    private $username = "root";  // Use dedicated user in production
    private $password = "";       // Use strong password in production
    private $conn;
    
    public function __construct() {
        // Additional security checks can be added here
    }
    
    /**
     * Get secure database connection
     */
    public function getConnection() {
        $this->conn = null;
        
        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4";
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
                PDO::ATTR_PERSISTENT => false,
                // Additional security options
                PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ];
            
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
            
            // Set additional security parameters
            $this->conn->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
            
        } catch(PDOException $exception) {
            // Log error securely (don't expose details to user)
            error_log("Secure Database Connection Error: " . $exception->getMessage());
            throw new Exception("Secure connection failed");
        }
        
        return $this->conn;
    }
    
    /**
     * Close connection
     */
    public function closeConnection() {
        $this->conn = null;
    }
    
    /**
     * Begin transaction
     */
    public function beginTransaction() {
        return $this->conn->beginTransaction();
    }
    
    /**
     * Commit transaction
     */
    public function commit() {
        return $this->conn->commit();
    }
    
    /**
     * Rollback transaction
     */
    public function rollback() {
        return $this->conn->rollback();
    }
    
    /**
     * Check if database exists and create if not
     */
    public function initializeDatabase() {
        try {
            // Connect without database name
            $dsn = "mysql:host=" . $this->host . ";charset=utf8mb4";
            $conn = new PDO($dsn, $this->username, $this->password);
            
            // Create database if not exists
            $sql = "CREATE DATABASE IF NOT EXISTS `" . $this->db_name . "` 
                    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
            $conn->exec($sql);
            
            return true;
        } catch(PDOException $e) {
            error_log("Database initialization error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Check if tables exist
     */
    public function tablesExist() {
        try {
            $conn = $this->getConnection();
            $sql = "SHOW TABLES LIKE 'whistleblowing_reports'";
            $stmt = $conn->prepare($sql);
            $stmt->execute();
            
            return $stmt->rowCount() > 0;
        } catch(Exception $e) {
            return false;
        }
    }
}