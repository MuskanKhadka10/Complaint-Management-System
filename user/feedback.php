<?php
// user/feedback.php

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/Complaint.php';
require_once '../classes/Feedback.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$complaint = new Complaint($db);
$feedback = new Feedback($db);

// Check if user is logged in
$auth->requireLogin();

$complaint_id = $_GET['complaint_id'] ?? 0;
$complaint_data = $complaint->getComplaintById($complaint_id);

// Verify complaint exists and belongs to user
if (!$complaint_data || $complaint_data['user_id'] != $_SESSION['user_id']) {
    header('Location: my-complaints.php');
    exit();
}

// Check if complaint is resolved
if ($complaint_data['status'] !== ComplaintStatus::RESOLVED) {
    header('Location: my-complaints.php');
    exit();
}

// Check if feedback already exists
if ($feedback->feedbackExists($complaint_id)) {
    header('Location: view-complaint.php?id=' . $complaint_id);
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $rating = $_POST['rating'] ?? 0;
    $comments = $_POST['comments'] ?? '';
    
    if ($rating < 1 || $rating > 5) {
        $error = 'Please select a rating between 1 and 5 stars.';
    } elseif (empty($comments)) {
        $error = 'Please provide your feedback comments.';
    } else {
        if ($feedback->create($complaint_id, $_SESSION['user_id'], $rating, $comments)) {
            header('Location: view-complaint.php?id=' . $complaint_id . '&feedback=success');
            exit();
        } else {
            $error = 'Error submitting feedback. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Provide Feedback - CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/user-style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <h1 class="page-title">Provide Feedback</h1>
            
            <div class="content-card">
                <div class="complaint-summary">
                    <h3>Complaint: <?php echo htmlspecialchars($complaint_data['title']); ?></h3>
                    <p class="complaint-id">ID: #<?php echo str_pad($complaint_id, 5, '0', STR_PAD_LEFT); ?></p>
                    <p class="resolved-date">Resolved on: <?php echo date('M d, Y', strtotime($complaint_data['resolved_at'])); ?></p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="feedback-form">
                    <div class="form-group">
                        <label class="form-label">How satisfied are you with the resolution? *</label>
                        <div class="rating-input">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>">
                                <label for="star<?php echo $i; ?>" class="star-label">★</label>
                            <?php endfor; ?>
                        </div>
                        <div class="rating-labels">
                            <span>Poor</span>
                            <span>Fair</span>
                            <span>Good</span>
                            <span>Very Good</span>
                            <span>Excellent</span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="comments">Your Feedback Comments *</label>
                        <textarea id="comments" 
                                  name="comments" 
                                  class="form-control" 
                                  rows="6"
                                  placeholder="Please share your experience with how your complaint was handled..."
                                  required><?php echo htmlspecialchars($_POST['comments'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Submit Feedback</button>
                        <a href="view-complaint.php?id=<?php echo $complaint_id; ?>" class="btn btn-secondary">Skip</a>
                    </div>
                </form>
            </div>
            
            <div class="info-card">
                <h3>Why Your Feedback Matters</h3>
                <ul>
                    <li>Helps us improve our complaint resolution process</li>
                    <li>Ensures quality service for all employees</li>
                    <li>Identifies areas that need improvement</li>
                    <li>Recognizes good performance by our support team</li>
                </ul>
            </div>
        </main>
    </div>
    
    <style>
        .complaint-summary {
            background-color: #f0f9ff;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            border: 1px solid #bae6fd;
        }
        
        .complaint-id {
            color: #6b7280;
            margin: 0.5rem 0;
        }
        
        .resolved-date {
            color: #059669;
            font-weight: 500;
        }
        
        .rating-input {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
            margin: 1rem 0;
        }
        
        .rating-input input[type="radio"] {
            display: none;
        }
        
        .star-label {
            font-size: 2.5rem;
            color: #d1d5db;
            cursor: pointer;
            transition: color 0.3s ease;
            padding: 0 0.25rem;
        }
        
        .star-label:hover,
        .star-label:hover ~ .star-label,
        .rating-input input[type="radio"]:checked ~ .star-label {
            color: #fbbf24;
        }
        
        .rating-labels {
            display: flex;
            justify-content: space-between;
            max-width: 300px;
            font-size: 0.875rem;
            color: #6b7280;
            margin-top: 0.5rem;
        }
        
        .feedback-form {
            max-width: 600px;
        }
        
        .info-card {
            background-color: #f0fdf4;
            border: 1px solid #86efac;
            border-radius: 8px;
            padding: 1.5rem;
            margin-top: 2rem;
        }
        
        .info-card h3 {
            color: #166534;
            margin-bottom: 1rem;
        }
        
        .info-card ul {
            list-style: none;
            padding-left: 0;
        }
        
        .info-card li {
            padding-left: 1.5rem;
            position: relative;
            margin-bottom: 0.5rem;
            color: #166534;
        }
        
        .info-card li:before {
            content: "✓";
            position: absolute;
            left: 0;
            color: #22c55e;
            font-weight: bold;
        }
    </style>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>