<?php
// config/database.php

class Database {
    private $host = "localhost";
    private $db_name = "complaint_management_system";
    private $username = "root";
    private $password = "";
    private $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
                PDO::ATTR_PERSISTENT => false
            ];
            
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
            
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }

        return $this->conn;
    }
}

// Enum for User Roles
abstract class UserRole {
    const ADMIN = 'admin';
    const SUBADMIN = 'subadmin';
    const USER = 'user';
}

// Enum for Complaint Status
abstract class ComplaintStatus {
    const UNRESOLVED = 'unresolved';
    const WORK_IN_PROGRESS = 'work_in_progress';
    const RESOLVED = 'resolved';
}

// Session configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}