<?php
// admin/retrain-model.php - Endpoint for retraining the AI model

session_start();
require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/PriorityClassifier/PriorityIntegration.php';

// Set header for JSON response
header('Content-Type: application/json');

// Check if user is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

try {
    // Initialize the priority integration
    $priorityIntegration = new PriorityIntegration();
    
    // Retrain the model
    $result = $priorityIntegration->retrainModel();
    
    // Return success with new accuracy
    echo json_encode([
        'success' => true,
        'accuracy' => $result['overall_accuracy'],
        'message' => 'Model retrained successfully'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>