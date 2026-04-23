<?php
// admin/ajax/extend-resolution-time.php - Fixed version

session_start();
require_once '../../config/database.php';
require_once '../../classes/Auth.php';
require_once '../../classes/Complaint.php';

header('Content-Type: application/json');

try {
    $database = new Database();
    $db = $database->getConnection();
    $auth = new Auth($db);
    $complaint = new Complaint($db);

    // Check if user is admin or subadmin
    if (!$auth->isLoggedIn() || (!$auth->isAdmin() && !$auth->isSubAdmin())) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
        exit();
    }

    // Handle POST request for extending time
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $complaint_id = isset($_POST['complaint_id']) ? intval($_POST['complaint_id']) : 0;
        $additional_hours = isset($_POST['additional_hours']) ? intval($_POST['additional_hours']) : 0;
        $extension_reason = isset($_POST['extension_reason']) ? trim($_POST['extension_reason']) : '';
        
        // Validate input
        if (!$complaint_id || $additional_hours <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid input. Please provide valid hours.']);
            exit();
        }
        
        // Get current complaint data
        $query = "SELECT status, work_started_at, estimated_resolution_hours 
                  FROM complaints 
                  WHERE id = :id AND status = 'work_in_progress'";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $complaint_id);
        $stmt->execute();
        
        $complaint_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$complaint_data) {
            echo json_encode(['success' => false, 'message' => 'Complaint not found or not in progress.']);
            exit();
        }
        
        if (!$complaint_data['work_started_at']) {
            echo json_encode(['success' => false, 'message' => 'Work has not started on this complaint.']);
            exit();
        }
        
        // Calculate new total hours
        $current_hours = $complaint_data['estimated_resolution_hours'] ?? 0;
        $new_total_hours = $current_hours + $additional_hours;
        
        // Calculate new deadline from work_started_at
        $work_start_timestamp = strtotime($complaint_data['work_started_at']);
        $new_deadline_timestamp = $work_start_timestamp + ($new_total_hours * 3600);
        $new_deadline = date('Y-m-d H:i:s', $new_deadline_timestamp);
        
        // Update the complaint
        $update_query = "UPDATE complaints 
                        SET estimated_resolution_hours = :new_hours,
                            estimated_resolution_date = :new_date,
                            last_extension_hours = :additional_hours,
                            last_extension_at = NOW(),
                            extension_reason = :reason,
                            extended_by = :admin_id
                        WHERE id = :id";
        
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(':new_hours', $new_total_hours);
        $update_stmt->bindParam(':new_date', $new_deadline);
        $update_stmt->bindParam(':additional_hours', $additional_hours);
        $update_stmt->bindParam(':reason', $extension_reason);
        $update_stmt->bindParam(':admin_id', $_SESSION['user_id']);
        $update_stmt->bindParam(':id', $complaint_id);
        
        if ($update_stmt->execute()) {
            // Calculate time elapsed for response
            $elapsed_seconds = time() - $work_start_timestamp;
            $elapsed_hours = round($elapsed_seconds / 3600, 1);
            $remaining_hours = $new_total_hours - $elapsed_hours;
            
            echo json_encode([
                'success' => true,
                'message' => 'Resolution time extended successfully by ' . $additional_hours . ' hours.',
                'new_total_hours' => $new_total_hours,
                'new_deadline' => date('M d, Y h:i A', $new_deadline_timestamp),
                'elapsed_hours' => $elapsed_hours,
                'remaining_hours' => round($remaining_hours, 1)
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update resolution time.']);
        }
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    }
    
} catch (Exception $e) {
    error_log("Error in extend-resolution-time.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}
?>