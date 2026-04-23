<?php
// user/new-complaint.php - Updated with multi-file upload support and faster complaint submission

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/Complaint.php';
require_once '../classes/Category.php';
require_once '../classes/PureRuleEngine.php';
require_once '../init/initialize-rule-engine.php';
require_once '../classes/PriorityClassifier/PriorityIntegration.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$complaint = new Complaint($db);
$category = new Category($db);

// Check if user is logged in
$auth->requireLogin();

// Get categories
$categories = $category->getActiveCategories();

$success = '';
$error = '';
$upload_errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category_id = $_POST['category_id'] ?? '';
    
    if (empty($title) || empty($description) || empty($category_id)) {
        $error = 'All required fields must be filled.';
    } else {
        // Start transaction
        $db->beginTransaction();
        
        try {
            // Create complaint without AI classification (faster)
            $complaint_id = $complaint->createWithRuleEngine(
                $_SESSION['user_id'], 
                $title, 
                $description, 
                $category_id, 
                null, 
                null
            );
            
            if ($complaint_id) {
                // Handle file uploads (existing code)
                $uploaded_count = 0;
                if (isset($_FILES['attachments']) && !empty($_FILES['attachments']['name'][0])) {
                    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 
                                    'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
                    $max_size = 10 * 1024 * 1024; // 10MB per file
                    $max_files = 10; // Maximum 10 files
                    
                    // Create upload directory if it doesn't exist
                    $upload_dir = '../uploads/complaints/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    $file_count = count($_FILES['attachments']['name']);
                    
                    if ($file_count > $max_files) {
                        $upload_errors[] = "Maximum $max_files files allowed. Only first $max_files files will be uploaded.";
                        $file_count = $max_files;
                    }
                    
                    for ($i = 0; $i < $file_count; $i++) {
                        if ($_FILES['attachments']['error'][$i] == 0) {
                            $file_name = $_FILES['attachments']['name'][$i];
                            $file_type = $_FILES['attachments']['type'][$i];
                            $file_size = $_FILES['attachments']['size'][$i];
                            $file_tmp = $_FILES['attachments']['tmp_name'][$i];
                            
                            // Validate file type
                            if (!in_array($file_type, $allowed_types)) {
                                $upload_errors[] = "File '$file_name': Invalid file type.";
                                continue;
                            }
                            
                            // Validate file size
                            if ($file_size > $max_size) {
                                $upload_errors[] = "File '$file_name': Exceeds 10MB limit.";
                                continue;
                            }
                            
                            // Generate unique filename
                            $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
                            $unique_filename = uniqid() . '_' . time() . '_' . $i . '.' . $file_extension;
                            $upload_path = $upload_dir . $unique_filename;
                            
                            // Move uploaded file
                            if (move_uploaded_file($file_tmp, $upload_path)) {
                                // Save attachment info to database
                                $relative_path = 'Uploads/complaints/' . $unique_filename;
                                
                                $attach_query = "INSERT INTO complaint_attachments 
                                               (complaint_id, file_name, file_path, file_type, file_size) 
                                               VALUES (:complaint_id, :file_name, :file_path, :file_type, :file_size)";
                                
                                $attach_stmt = $db->prepare($attach_query);
                                $attach_stmt->bindParam(':complaint_id', $complaint_id);
                                $attach_stmt->bindParam(':file_name', $file_name);
                                $attach_stmt->bindParam(':file_path', $relative_path);
                                $attach_stmt->bindParam(':file_type', $file_type);
                                $attach_stmt->bindParam(':file_size', $file_size);
                                
                                if ($attach_stmt->execute()) {
                                    $uploaded_count++;
                                } else {
                                    $upload_errors[] = "File '$file_name': Database error.";
                                    // Delete the uploaded file if DB insert fails
                                    unlink($upload_path);
                                }
                            } else {
                                $upload_errors[] = "File '$file_name': Upload failed.";
                            }
                        }
                    }
                }
                
                // Commit transaction
                $db->commit();
                
                // Store complaint ID in session for async classification
                $_SESSION['pending_classification'] = $complaint_id;
                
                // Redirect immediately (fast response)
                header('Location: dashboard.php?success=complaint_submitted&id=' . $complaint_id);
                exit();
            } else {
                $db->rollBack();
                $error = 'Error submitting complaint. Please try again.';
            }
        } catch (Exception $e) {
            $db->rollBack();
            $error = 'Error: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Complaint - CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/user-style.css">
    <style>
        .file-upload-container {
            margin-top: 1rem;
        }
        
        .file-upload-area {
            border: 2px dashed #cbd5e0;
            border-radius: 8px;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s ease;
            background: #f8fafc;
            cursor: pointer;
            position: relative;
        }
        
        .file-upload-area:hover {
            border-color: #667eea;
            background: #f0f4ff;
        }
        
        .file-upload-area.dragover {
            border-color: #667eea;
            background: #e0e7ff;
        }
        
        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
        }
        
        .file-input-button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: transform 0.2s;
            display: inline-block;
        }
        
        .file-input-button:hover {
            transform: translateY(-2px);
        }
        
        input[type="file"] {
            position: absolute;
            left: -9999px;
        }
        
        .file-upload-text {
            margin-top: 1rem;
            color: #718096;
        }
        
        .file-list {
            margin-top: 1.5rem;
            max-height: 300px;
            overflow-y: auto;
        }
        
        .file-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.75rem;
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            margin-bottom: 0.5rem;
        }
        
        .file-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex: 1;
        }
        
        .file-icon {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f7fafc;
            border-radius: 6px;
            font-size: 1.2rem;
        }
        
        .file-details {
            flex: 1;
        }
        
        .file-name {
            font-weight: 500;
            color: #2d3748;
            display: block;
            word-break: break-word;
        }
        
        .file-size {
            font-size: 0.875rem;
            color: #718096;
        }
        
        .file-preview {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 4px;
        }
        
        .remove-file {
            background: #fed7d7;
            color: #c53030;
            border: none;
            padding: 0.5rem;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.2s;
            font-size: 1.2rem;
            line-height: 1;
        }
        
        .remove-file:hover {
            background: #fc8181;
            color: white;
        }
        
        .file-count-info {
            background: #edf2f7;
            padding: 0.75rem;
            border-radius: 6px;
            margin-top: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .file-count {
            font-weight: 600;
            color: #2d3748;
        }
        
        .max-files-warning {
            color: #e53e3e;
            font-size: 0.875rem;
        }
        
        .upload-errors {
            background: #fed7d7;
            border: 1px solid #fc8181;
            color: #c53030;
            padding: 1rem;
            border-radius: 6px;
            margin-top: 1rem;
        }
        
        .upload-error-item {
            margin-bottom: 0.25rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <h1 class="page-title">Submit New Complaint</h1>
            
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
                
                <?php if (!empty($upload_errors)): ?>
                    <div class="upload-errors">
                        <strong>Some files could not be uploaded:</strong>
                        <?php foreach ($upload_errors as $err): ?>
                            <div class="upload-error-item">• <?php echo htmlspecialchars($err); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" enctype="multipart/form-data" id="complaintForm">
                    <div class="form-group">
                        <label class="form-label" for="title">Complaint Title *</label>
                        <input type="text" 
                               id="title" 
                               name="title" 
                               class="form-control" 
                               value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>"
                               placeholder="Brief title of your complaint"
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="category_id">Category *</label>
                        <select id="category_id" name="category_id" class="form-control" required onchange="showPriority(this)">
                            <option value="">Select a category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" 
                                        data-priority="<?php echo $cat['priority']; ?>"
                                        <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="priority-indicator" style="display: none; margin-top: 0.5rem;">
                            <span class="priority-label">Priority Level:</span>
                            <span id="priority-badge" class="priority-badge"></span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="description">Description *</label>
                        <textarea id="description" 
                                  name="description" 
                                  class="form-control" 
                                  rows="6"
                                  placeholder="Please provide detailed information about your complaint"
                                  required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Upload Files (Optional)</label>
                        <div class="file-upload-container">
                            <div class="file-upload-area" id="fileUploadArea">
                                <div class="file-input-wrapper">
                                    <label for="attachments" class="file-input-button">
                                        📁 Choose Files
                                    </label>
                                    <input type="file" 
                                           id="attachments" 
                                           name="attachments[]" 
                                           multiple
                                           accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx">
                                </div>
                                <div class="file-upload-text">
                                    or drag and drop files here
                                </div>
                                <small class="form-text">
                                    Max 10MB per file. Accepted: PDF, Images (JPG, PNG, GIF), Documents
                                </small>
                            </div>
                            
                            <div id="fileList" class="file-list" style="display: none;"></div>
                            
                            <div id="fileCountInfo" class="file-count-info" style="display: none;">
                                <span class="file-count">Files selected: <span id="fileCount">0</span>/10</span>
                                <span id="maxFilesWarning" class="max-files-warning" style="display: none;">
                                    Maximum 10 files allowed
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Submit Complaint</button>
                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
            
    <script>
        // Priority display function
        function showPriority(select) {
            const selectedOption = select.options[select.selectedIndex];
            const priority = selectedOption.getAttribute('data-priority');
            const indicator = document.getElementById('priority-indicator');
            const badge = document.getElementById('priority-badge');
            
            if (priority) {
                indicator.style.display = 'flex';
                badge.className = 'priority-badge ' + priority;
                badge.textContent = priority.charAt(0).toUpperCase() + priority.slice(1);
                
                let position = '';
                switch(priority) {
                    case 'high':
                        position = ' (Will be positioned at TOP)';
                        break;
                    case 'medium':
                        position = ' (Will be positioned in MIDDLE)';
                        break;
                    case 'low':
                        position = ' (Will be positioned at BOTTOM)';
                        break;
                }
                badge.textContent += position;
            } else {
                indicator.style.display = 'none';
            }
        }
        
        // File upload handling
        let selectedFiles = [];
        const maxFiles = 10;
        const maxFileSize = 10 * 1024 * 1024; // 10MB
        
        const fileInput = document.getElementById('attachments');
        const fileUploadArea = document.getElementById('fileUploadArea');
        const fileList = document.getElementById('fileList');
        const fileCountInfo = document.getElementById('fileCountInfo');
        const fileCount = document.getElementById('fileCount');
        const maxFilesWarning = document.getElementById('maxFilesWarning');
        
        // File type icons
        const fileIcons = {
            'pdf': '📄',
            'doc': '📝',
            'docx': '📝',
            'jpg': '🖼️',
            'jpeg': '🖼️',
            'png': '🖼️',
            'gif': '🖼️'
        };
        
        // Handle file selection
        fileInput.addEventListener('change', handleFileSelect);
        
        function handleFileSelect(e) {
            const files = Array.from(e.target.files);
            addFiles(files);
        }
        
        function addFiles(files) {
            const remainingSlots = maxFiles - selectedFiles.length;
            
            if (remainingSlots <= 0) {
                showMaxFilesWarning();
                return;
            }
            
            const filesToAdd = files.slice(0, remainingSlots);
            
            filesToAdd.forEach(file => {
                if (validateFile(file)) {
                    selectedFiles.push(file);
                }
            });
            
            updateFileList();
            updateFileInput();
            
            if (files.length > remainingSlots) {
                showMaxFilesWarning();
            }
        }
        
        function validateFile(file) {
            // Check file size
            if (file.size > maxFileSize) {
                alert(`File "${file.name}" exceeds 10MB limit`);
                return false;
            }
            
            // Check file type
            const extension = file.name.split('.').pop().toLowerCase();
            const allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx'];
            
            if (!allowedExtensions.includes(extension)) {
                alert(`File "${file.name}" has invalid format`);
                return false;
            }
            
            // Check for duplicates
            if (selectedFiles.some(f => f.name === file.name && f.size === file.size)) {
                alert(`File "${file.name}" is already selected`);
                return false;
            }
            
            return true;
        }
        
        function updateFileList() {
            if (selectedFiles.length === 0) {
                fileList.style.display = 'none';
                fileCountInfo.style.display = 'none';
                return;
            }
            
            fileList.innerHTML = '';
            fileList.style.display = 'block';
            fileCountInfo.style.display = 'flex';
            fileCount.textContent = selectedFiles.length;
            
            selectedFiles.forEach((file, index) => {
                const fileItem = createFileItem(file, index);
                fileList.appendChild(fileItem);
            });
            
            maxFilesWarning.style.display = selectedFiles.length >= maxFiles ? 'inline' : 'none';
        }
        
        function createFileItem(file, index) {
            const div = document.createElement('div');
            div.className = 'file-item';
            
            const extension = file.name.split('.').pop().toLowerCase();
            const icon = fileIcons[extension] || '📎';
            const isImage = ['jpg', 'jpeg', 'png', 'gif'].includes(extension);
            
            let previewHtml = '';
            if (isImage) {
                const url = URL.createObjectURL(file);
                previewHtml = `<img src="${url}" class="file-preview" alt="${file.name}">`;
            } else {
                previewHtml = `<div class="file-icon">${icon}</div>`;
            }
            
            div.innerHTML = `
                <div class="file-info">
                    ${previewHtml}
                    <div class="file-details">
                        <span class="file-name">${file.name}</span>
                        <span class="file-size">${formatFileSize(file.size)}</span>
                    </div>
                </div>
                <button type="button" class="remove-file" onclick="removeFile(${index})">×</button>
            `;
            
            return div;
        }
        
        function removeFile(index) {
            selectedFiles.splice(index, 1);
            updateFileList();
            updateFileInput();
        }
        
        function updateFileInput() {
            // Create a new DataTransfer object
            const dataTransfer = new DataTransfer();
            
            // Add selected files to the DataTransfer object
            selectedFiles.forEach(file => {
                dataTransfer.items.add(file);
            });
            
            // Update the file input's files
            fileInput.files = dataTransfer.files;
        }
        
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
        }
        
        function showMaxFilesWarning() {
            maxFilesWarning.style.display = 'inline';
            setTimeout(() => {
                maxFilesWarning.style.display = selectedFiles.length >= maxFiles ? 'inline' : 'none';
            }, 3000);
        }
        
        // Drag and drop functionality
        fileUploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            fileUploadArea.classList.add('dragover');
        });
        
        fileUploadArea.addEventListener('dragleave', () => {
            fileUploadArea.classList.remove('dragover');
        });
        
        fileUploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            fileUploadArea.classList.remove('dragover');
            
            const files = Array.from(e.dataTransfer.files);
            addFiles(files);
        });
        
        // Form submission validation
        document.getElementById('complaintForm').addEventListener('submit', (e) => {
            if (selectedFiles.length > maxFiles) {
                e.preventDefault();
                alert(`Maximum ${maxFiles} files allowed. Please remove some files.`);
            }
        });
    </script>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>