<?php
/**
 * Script to check actual table structures
 */

// Include your configuration files
require_once 'config/database.php';
require_once 'config/classifier_config.php';

// Get database connection
if (class_exists('Database')) {
    $database = new Database();
    $conn = $database->getConnection();
} else {
    die("Database class not found\n");
}

echo "=== DATABASE TABLE STRUCTURE CHECK ===\n\n";

// Tables to check
$tables = ['complaints', 'complaint_training_data', 'priority_classification_log'];

foreach ($tables as $table) {
    echo "Table: $table\n";
    echo str_repeat('-', 50) . "\n";
    
    try {
        // Check if table exists
        $sql = "SHOW TABLES LIKE '$table'";
        $stmt = $conn->query($sql);
        
        if ($stmt->rowCount() > 0) {
            // Get table structure
            $sql = "DESCRIBE $table";
            $stmt = $conn->query($sql);
            
            echo "Columns:\n";
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                echo "  - {$row['Field']} ({$row['Type']})";
                if ($row['Key'] == 'PRI') echo " [PRIMARY KEY]";
                echo "\n";
            }
            
            // Get sample data
            $sql = "SELECT * FROM $table LIMIT 1";
            $stmt = $conn->query($sql);
            
            if ($stmt->rowCount() > 0) {
                echo "\nSample row:\n";
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                foreach ($row as $key => $value) {
                    $displayValue = $value;
                    if (strlen($value) > 50) {
                        $displayValue = substr($value, 0, 50) . '...';
                    }
                    echo "  $key: $displayValue\n";
                }
            } else {
                echo "\nNo data in table\n";
            }
        } else {
            echo "Table does not exist\n";
        }
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
    
    echo "\n";
}

// Check for priority-related columns
echo "=== SEARCHING FOR PRIORITY-RELATED COLUMNS ===\n\n";

foreach ($tables as $table) {
    try {
        $sql = "SHOW COLUMNS FROM $table";
        $stmt = $conn->query($sql);
        
        $priorityColumns = [];
        $dateColumns = [];
        $scoreColumns = [];
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $field = strtolower($row['Field']);
            
            // Look for priority-related columns
            if (strpos($field, 'priority') !== false || 
                strpos($field, 'level') !== false || 
                strpos($field, 'urgency') !== false ||
                strpos($field, 'severity') !== false ||
                $field == 'status') {
                $priorityColumns[] = $row['Field'];
            }
            
            // Look for date columns
            if (strpos($field, 'date') !== false || 
                strpos($field, 'time') !== false || 
                strpos($field, 'created') !== false ||
                strpos($field, 'updated') !== false ||
                strpos($field, 'at') !== false) {
                $dateColumns[] = $row['Field'];
            }
            
            // Look for score/confidence columns
            if (strpos($field, 'score') !== false || 
                strpos($field, 'confidence') !== false || 
                strpos($field, 'weight') !== false ||
                strpos($field, 'probability') !== false) {
                $scoreColumns[] = $row['Field'];
            }
        }
        
        echo "Table: $table\n";
        if (!empty($priorityColumns)) {
            echo "  Priority-related columns: " . implode(', ', $priorityColumns) . "\n";
        }
        if (!empty($dateColumns)) {
            echo "  Date columns: " . implode(', ', $dateColumns) . "\n";
        }
        if (!empty($scoreColumns)) {
            echo "  Score columns: " . implode(', ', $scoreColumns) . "\n";
        }
        echo "\n";
        
    } catch (Exception $e) {
        echo "Error checking $table: " . $e->getMessage() . "\n";
    }
}

echo "=== END OF CHECK ===\n";
?>