<?php
// user/includes/notification_handler.php
// This file creates notifications automatically

if (!isset($db) || !isset($_SESSION['user_id'])) {
    return;
}

// Function to create notification
function createNotification($db, $user_id, $complaint_id, $type, $title, $message, $icon, $event_time = null) {
    // Check if notification already exists
    $check_query = "SELECT id FROM notifications 
                   WHERE user_id = :user_id 
                   AND complaint_id = :complaint_id 
                   AND type = :type 
                   AND DATE(created_at) = DATE(NOW())";
    
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(':user_id', $user_id);
    $check_stmt->bindParam(':complaint_id', $complaint_id);
    $check_stmt->bindParam(':type', $type);
    $check_stmt->execute();
    
    if ($check_stmt->rowCount() > 0) {
        return false; // Notification already exists
    }
    
    $query = "INSERT INTO notifications (user_id, complaint_id, type, title, message, icon, created_at, event_timestamp) 
              VALUES (:user_id, :complaint_id, :type, :title, :message, :icon, NOW(), :event_time)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':complaint_id', $complaint_id);
    $stmt->bindParam(':type', $type);
    $stmt->bindParam(':title', $title);
    $stmt->bindParam(':message', $message);
    $stmt->bindParam(':icon', $icon);
    $event_time = $event_time ?: null;
    $stmt->bindParam(':event_time', $event_time, PDO::PARAM_STR | PDO::PARAM_NULL);
    
    try {
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error creating notification: " . $e->getMessage());
        return false;
    }
}

// Track status changes
$track_query = "SELECT 
    c.id, c.title, c.status, c.created_at, c.last_status_change,
    c.is_registered, c.registered_at, c.work_started_at, c.resolved_at,
    c.is_rejected, c.rejected_at, c.rejection_reason,
    c.estimated_resolution_hours, c.last_extension_at, c.last_extension_hours,
    c.extension_reason,
    reg_user.name as registered_by_name,
    ext_user.name as extended_by_name
FROM complaints c
LEFT JOIN users reg_user ON c.registered_by = reg_user.id
LEFT JOIN users ext_user ON c.extended_by = ext_user.id
WHERE c.user_id = :user_id AND c.is_deleted = 0";

$track_stmt = $db->prepare($track_query);
$track_stmt->bindParam(':user_id', $_SESSION['user_id']);
$track_stmt->execute();
$complaints = $track_stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($complaints as $comp) {
    $complaint_id = $comp['id'];
    $complaint_title = $comp['title'];
    
    // Always create submission notification if not exists
    $check_sub = "SELECT id FROM notifications 
                 WHERE user_id = :user_id AND complaint_id = :complaint_id AND type = 'submitted'";
    $check_stmt = $db->prepare($check_sub);
    $check_stmt->bindParam(':user_id', $_SESSION['user_id']);
    $check_stmt->bindParam(':complaint_id', $complaint_id);
    $check_stmt->execute();
    
    if ($check_stmt->rowCount() == 0) {
        $message = "Your complaint \"{$complaint_title}\" has been submitted successfully. ID: #" . str_pad($complaint_id, 5, '0', STR_PAD_LEFT);
        createNotification($db, $_SESSION['user_id'], $complaint_id, 'submitted', 
            'Complaint Submitted', $message, '📝', $comp['created_at']);
    }
    
    // Check for other status updates
    if ($comp['is_registered'] && $comp['registered_at']) {
        $registered_by = $comp['registered_by_name'] ?? 'Administrator';
        createNotification($db, $_SESSION['user_id'], $complaint_id, 'registered',
            'Complaint Registered',
            "Your complaint \"{$complaint_title}\" has been registered by {$registered_by}.",
            '✅', $comp['registered_at']);
    }
    
    if ($comp['status'] == 'work_in_progress' && $comp['work_started_at']) {
        createNotification($db, $_SESSION['user_id'], $complaint_id, 'work_in_progress',
            'Work In Progress',
            "Your complaint \"{$complaint_title}\" is now being actively worked on.",
            '🔄', $comp['work_started_at']);
    }
    
    if ($comp['status'] == 'resolved' && $comp['resolved_at']) {
        createNotification($db, $_SESSION['user_id'], $complaint_id, 'resolved',
            'Complaint Resolved',
            "Your complaint \"{$complaint_title}\" has been resolved. Please provide your feedback.",
            '✅', $comp['resolved_at']);
    }
    
    if ($comp['is_rejected'] && $comp['rejected_at']) {
        $message = "Your complaint \"{$complaint_title}\" has been rejected.";
        if ($comp['rejection_reason']) {
            $message .= " Reason: {$comp['rejection_reason']}";
        }
        createNotification($db, $_SESSION['user_id'], $complaint_id, 'rejected',
            'Complaint Rejected', $message, '❌', $comp['rejected_at']);
    }
}
?>