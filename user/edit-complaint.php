<?php
// user/edit-complaint.php

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/Complaint.php';
require_once '../classes/Category.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$complaint = new Complaint($db);
$category = new Category($db);

// Check if user is logged in
$auth->requireLogin();

$complaint_id = $_GET['id'] ?? 0;

// Get complaint details
$complaint_data = $complaint->getComplaintById($complaint_id);

// Verify complaint exists and belongs to user
if (!$complaint_data || $complaint_data['user_id'] != $_SESSION['user_id']) {
    header('Location: dashboard.php');
    exit();
}

// Check if complaint can be edited
if (!$complaint->canEdit($complaint_id, $_SESSION['user_id'])) {
    header('Location: dashboard.php?error=cannot_edit');
    exit();
}

// Get categories
$categories = $category->getActiveCategories();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $category_id = $_POST['category_id'] ?? '';
    
    if (empty($title) || empty($description) || empty($category_id)) {
        $error = 'All fields are required.';
    } else {
        if ($complaint->update($complaint_id, $_SESSION['user_id'], $title, $description, $category_id)) {
            $success = 'Complaint updated successfully!';
            // Refresh complaint data
            $complaint_data = $complaint->getComplaintById($complaint_id);
        } else {
            $error = 'Error updating complaint. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Complaint - CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/user-style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Edit Complaint #<?php echo str_pad($complaint_id, 5, '0', STR_PAD_LEFT); ?></h1>
                <a href="dashboard.php" class="btn btn-secondary">
                    Back to Complaints
                </a>
            </div>
            
            <div class="content-card">
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <div class="warning-box">
                    <img src="https://cdn-icons-png.flaticon.com/16/564/564619.png" alt="Warning">
                    <p>You can only edit complaints that have not been processed yet (Unresolved status).</p>
                </div>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label class="form-label" for="title">Complaint Title *</label>
                        <input type="text" 
                               id="title" 
                               name="title" 
                               class="form-control" 
                               value="<?php echo htmlspecialchars($complaint_data['title']); ?>"
                               placeholder="Brief title of your complaint"
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="category_id">Category *</label>
                        <select id="category_id" name="category_id" class="form-control" required>
                            <option value="">Select a category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" 
                                        <?php echo ($complaint_data['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="description">Description *</label>
                        <textarea id="description" 
                                  name="description" 
                                  class="form-control" 
                                  rows="6"
                                  placeholder="Please provide detailed information about your complaint"
                                  required><?php echo htmlspecialchars($complaint_data['description']); ?></textarea>
                    </div>
                    
                    <?php if ($complaint_data['attachment_name']): ?>
                        <div class="attachment-info">
                            <label>Current Attachment:</label>
                            <div class="attachment-display">
                                <img src="https://cdn-icons-png.flaticon.com/16/2521/2521820.png" alt="Attachment">
                                <span><?php echo htmlspecialchars($complaint_data['attachment_name']); ?></span>
                                <small>(Attachments cannot be changed after submission)</small>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <img src="https://cdn-icons-png.flaticon.com/16/1688/1688988.png" alt="Save" style="width: 16px; height: 16px;">
                            Update Complaint
                        </button>
                        <a href="view-complaint.php?id=<?php echo $complaint_id; ?>" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
            
            <div class="info-card">
                <h3>Edit Guidelines</h3>
                <ul>
                    <li>You can only edit complaints with "Unresolved" status</li>
                    <li>Once an admin starts processing your complaint, it cannot be edited</li>
                    <li>Attachments cannot be changed after submission</li>
                    <li>All changes are tracked with timestamps</li>
                </ul>
            </div>
        </main>
    </div>
    
    <style>
        .warning-box {
            background-color: #fef3c7;
            border: 1px solid #fcd34d;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        
        .warning-box p {
            margin: 0;
            color: #92400e;
        }
        
        .attachment-info {
            margin-bottom: 1.5rem;
        }
        
        .attachment-info label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-secondary);
            font-weight: 500;
        }
        
        .attachment-display {
            background-color: #f9fafb;
            padding: 1rem;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .attachment-display small {
            color: #6b7280;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .form-actions .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
    </style>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>