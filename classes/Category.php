<?php
// classes/Category.php - Updated without priority parameter

require_once __DIR__ . '/../config/database.php';

class Category {
    private $conn;
    private $table_name = "categories";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create($name, $description) {
        // Priority will be determined by sentiment analysis, not stored in categories
        $query = "INSERT INTO " . $this->table_name . " 
                  (name, description, is_active, created_at) 
                  VALUES (:name, :description, 1, NOW())";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':description', $description);

        return $stmt->execute();
    }

    public function getAll() {
        // Get categories without priority ordering since priority is now dynamic
        $query = "SELECT * FROM " . $this->table_name . " 
                  ORDER BY name ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActiveCategories() {
        $query = "SELECT * FROM " . $this->table_name . " 
                  WHERE is_active = 1 
                  ORDER BY name ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCategoryById($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function update($id, $name, $description) {
        // Update without priority
        $query = "UPDATE " . $this->table_name . " 
                  SET name = :name, description = :description 
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':description', $description);

        return $stmt->execute();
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
        // Check if category has complaints
        $check_query = "SELECT COUNT(*) as count FROM complaints WHERE category_id = :id";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bindParam(':id', $id);
        $check_stmt->execute();
        $result = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            return false; // Cannot delete category with complaints
        }
        
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    public function getCategoryStats() {
        // Get category statistics without priority field
        $query = "SELECT c.id, c.name, c.description, c.is_active, 
                  COUNT(comp.id) as complaint_count 
                  FROM " . $this->table_name . " c
                  LEFT JOIN complaints comp ON c.id = comp.category_id
                  GROUP BY c.id, c.name, c.description, c.is_active
                  ORDER BY c.name ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get category stats with dynamic priority distribution
     * This shows how many complaints of each priority are in each category
     */
    public function getCategoryPriorityDistribution($category_id = null) {
        $query = "SELECT 
                    c.id, 
                    c.name,
                    SUM(CASE WHEN comp.sentiment_priority = 'high' THEN 1 ELSE 0 END) as high_priority_count,
                    SUM(CASE WHEN comp.sentiment_priority = 'medium' THEN 1 ELSE 0 END) as medium_priority_count,
                    SUM(CASE WHEN comp.sentiment_priority = 'low' THEN 1 ELSE 0 END) as low_priority_count,
                    COUNT(comp.id) as total_complaints
                  FROM " . $this->table_name . " c
                  LEFT JOIN complaints comp ON c.id = comp.category_id
                  WHERE c.is_active = 1";
        
        if ($category_id) {
            $query .= " AND c.id = :category_id";
        }
        
        $query .= " GROUP BY c.id, c.name
                    ORDER BY c.name ASC";
        
        $stmt = $this->conn->prepare($query);
        
        if ($category_id) {
            $stmt->bindParam(':category_id', $category_id);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}