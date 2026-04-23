<?php
// ajax/classify-complaint.php
session_start();
require_once '../config/database.php';
require_once '../classes/PriorityClassifier/PriorityIntegration.php';

// Set JSON header
header('Content-Type: application/json');

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);
$complaint_id = $input['complaint_id'] ?? 0;

if (!$complaint_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid complaint ID']);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get complaint details
    $query = "SELECT title, description, category_id FROM complaints WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $complaint_id);
    $stmt->execute();
    $complaint = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$complaint) {
        echo json_encode(['success' => false, 'error' => 'Complaint not found']);
        exit;
    }
    
    // Perform classification
    $priorityIntegration = new PriorityIntegration();
    $result = $priorityIntegration->classifyComplaint(
        $complaint_id,
        $complaint['title'],
        $complaint['description'],
        $complaint['category_id']
    );
    
    echo json_encode([
        'success' => true,
        'priority' => $result['priority'] ?? 'medium',
        'confidence' => $result['confidence'] ?? 0,
        'message' => 'Complaint classified successfully'
    ]);
    
} catch (Exception $e) {
    error_log("Classification error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Classification failed',
        'details' => $e->getMessage()
    ]);
}
?>