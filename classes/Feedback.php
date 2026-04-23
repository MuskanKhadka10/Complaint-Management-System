<?php
// classes/Feedback.php

require_once __DIR__ . '/../config/database.php';

class Feedback {
    private $conn;
    private $table_name = "feedbacks";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create($complaint_id, $user_id, $rating, $comments) {
        // Check if feedback already exists
        if ($this->feedbackExists($complaint_id)) {
            return false;
        }

        $query = "INSERT INTO " . $this->table_name . " 
                  (complaint_id, user_id, rating, comments, created_at) 
                  VALUES (:complaint_id, :user_id, :rating, :comments, NOW())";

        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':complaint_id', $complaint_id);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':rating', $rating);
        $stmt->bindParam(':comments', $comments);

        return $stmt->execute();
    }

    public function feedbackExists($complaint_id) {
        $query = "SELECT id FROM " . $this->table_name . " 
                  WHERE complaint_id = :complaint_id LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':complaint_id', $complaint_id);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }

    public function getFeedbackByComplaint($complaint_id) {
        $query = "SELECT f.*, u.name as user_name 
                  FROM " . $this->table_name . " f
                  LEFT JOIN users u ON f.user_id = u.id
                  WHERE f.complaint_id = :complaint_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':complaint_id', $complaint_id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getAllFeedbacks() {
        $query = "SELECT f.*, u.name as user_name, c.title as complaint_title
                  FROM " . $this->table_name . " f
                  LEFT JOIN users u ON f.user_id = u.id
                  LEFT JOIN complaints c ON f.complaint_id = c.id
                  ORDER BY f.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAverageRating() {
        $query = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_feedbacks 
                  FROM " . $this->table_name;

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getRatingDistribution() {
        $query = "SELECT rating, COUNT(*) as count 
                  FROM " . $this->table_name . " 
                  GROUP BY rating 
                  ORDER BY rating DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}