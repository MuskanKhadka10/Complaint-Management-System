<?php
// classes/EmployeeDatabase.php
// Purpose: Handle connection to the employee management database

class EmployeeDatabase {
    // Database configuration
    private $host = "localhost";
    private $db_name = "employee_management";
    private $username = "root";  // Change this to your database username
    private $password = "";      // Change this to your database password
    private $conn;

    /**
     * Get database connection
     * @return PDO|null Database connection object
     */
    public function getConnection() {
        $this->conn = null;

        try {
            // Create DSN (Data Source Name)
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4";
            
            // PDO options for better performance and security
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,              // Enable exceptions
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // Fetch associative arrays
                PDO::ATTR_EMULATE_PREPARES => false,                      // Use real prepared statements
                PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,               // Use buffered queries
                PDO::ATTR_PERSISTENT => false                             // Don't use persistent connections
            ];
            
            // Create PDO instance
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
            
        } catch(PDOException $exception) {
            // Log error (in production, log to file instead of displaying)
            error_log("Employee Database Connection Error: " . $exception->getMessage());
            
            // For development, you can uncomment the line below to see errors
            // echo "Connection error: " . $exception->getMessage();
            
            // Or throw the exception to handle it in the calling code
            throw new Exception("Employee Database Connection Error: " . $exception->getMessage());
        }

        return $this->conn;
    }
    
    /**
     * Close database connection
     */
    public function closeConnection() {
        $this->conn = null;
    }
    
    /**
     * Check if connected to database
     * @return boolean
     */
    public function isConnected() {
        try {
            if ($this->conn === null) {
                return false;
            }
            $this->conn->query('SELECT 1');
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
}