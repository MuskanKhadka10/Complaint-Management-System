<?php
// whistleblowing/index.php
// Anonymous whistleblowing submission page with multiple file upload support

// No session required for anonymous access
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anonymous Whistleblowing System</title>
    <link rel="stylesheet" href="assets/css/whistleblowing.css">
    <style>
        * {
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
        }
        
        .anonymous-container {
            max-width: 900px;
            margin: 30px auto;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
            overflow: hidden;
            animation: slideUp 0.5s ease-out;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .header-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 2.5rem;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .header-banner::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            opacity: 0.5;
        }
        
        .header-banner h1 {
            margin: 0 0 0.5rem 0;
            font-size: 2.25rem;
            position: relative;
            z-index: 1;
        }
        
        .header-banner .subtitle {
            margin: 0;
            opacity: 0.9;
            font-size: 1.1rem;
            position: relative;
            z-index: 1;
        }
        
        .security-badge {
            display: inline-block;
            background: rgba(255,255,255,0.2);
            padding: 0.5rem 1.25rem;
            border-radius: 25px;
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 1rem;
            position: relative;
            z-index: 1;
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255,255,255,0.3);
        }
        
        .info-section {
            padding: 2rem;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .info-card {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border: 1px solid #bae6fd;
            border-radius: 12px;
            padding: 1.5rem;
        }
        
        .info-card h3 {
            color: #0c4a6e;
            margin: 0 0 1rem 0;
            font-size: 1.1rem;
        }
        
        .info-card ul {
            margin: 0;
            padding-left: 1.5rem;
            color: #0369a1;
        }
        
        .info-card li {
            margin-bottom: 0.5rem;
            line-height: 1.5;
        }
        
        .info-card li:last-child {
            margin-bottom: 0;
        }
        
        .submission-form-container {
            padding: 2rem;
        }
        
        .form-section {
            margin-bottom: 2rem;
            padding: 1.75rem;
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            border-radius: 12px;
            border: 1px solid #e5e7eb;
        }
        
        .form-section h3 {
            margin: 0 0 1.5rem 0;
            color: #1f2937;
            font-size: 1.25rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #e5e7eb;
        }
        
        .section-note {
            color: #6b7280;
            font-size: 0.9rem;
            margin: -1rem 0 1.5rem 0;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group:last-child {
            margin-bottom: 0;
        }
        
        .form-group label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }
        
        .form-group input[type="text"],
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 1rem;
            font-family: inherit;
            transition: all 0.3s ease;
            background: white;
        }
        
        .form-group input[type="text"]:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }
        
        .form-group input::placeholder,
        .form-group textarea::placeholder {
            color: #9ca3af;
        }
        
        .form-group small {
            display: block;
            color: #6b7280;
            font-size: 0.8rem;
            margin-top: 0.5rem;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }
        
        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        
        /* File upload styles */
        .file-upload-container {
            border: 2px dashed #d1d5db;
            border-radius: 12px;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s ease;
            background: white;
            margin-top: 0.5rem;
        }
        
        .file-upload-container:hover {
            border-color: #667eea;
            background: #f8f7ff;
        }
        
        .file-upload-container.drag-over {
            border-color: #667eea;
            background: #e0e7ff;
            transform: scale(1.01);
        }
        
        .file-input-label {
            display: inline-block;
            padding: 0.875rem 1.75rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        
        .file-input-label:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }
        
        .file-upload-text {
            margin: 1rem 0;
            color: #6b7280;
        }
        
        .file-upload-hint {
            color: #9ca3af;
            font-size: 0.875rem;
        }
        
        .file-list {
            margin-top: 1rem;
            text-align: left;
        }
        
        .file-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            margin-bottom: 0.75rem;
            transition: all 0.2s ease;
        }
        
        .file-item:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            transform: translateY(-1px);
        }
        
        .file-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex: 1;
        }
        
        .file-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
            color: white;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
        }
        
        .file-details {
            flex: 1;
        }
        
        .file-name {
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.25rem;
            word-break: break-word;
        }
        
        .file-size {
            font-size: 0.875rem;
            color: #6b7280;
        }
        
        .file-remove {
            padding: 0.5rem 1rem;
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.875rem;
            transition: all 0.2s;
        }
        
        .file-remove:hover {
            background: linear-gradient(135deg, #fecaca 0%, #fca5a5 100%);
            transform: translateY(-1px);
        }
        
        .file-limit-info {
            margin-bottom: 0.75rem;
            padding: 0.875rem 1rem;
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border: 1px solid #fcd34d;
            border-radius: 10px;
            font-size: 0.9rem;
            color: #92400e;
            font-weight: 500;
        }
        
        .upload-progress {
            margin-top: 1rem;
            display: none;
        }
        
        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            width: 0%;
            transition: width 0.3s ease;
        }
        
        .file-preview-img {
            width: 48px;
            height: 48px;
            object-fit: cover;
            border-radius: 10px;
        }
        
        /* Terms section */
        .terms-section {
            margin: 1.5rem 0;
            padding: 1.5rem;
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 50%, #fef3c7 100%);
            border: 1px solid #fcd34d;
            border-radius: 12px;
        }
        
        .checkbox-label {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            cursor: pointer;
            color: #92400e;
            line-height: 1.6;
        }
        
        .checkbox-label input[type="checkbox"] {
            width: 20px;
            height: 20px;
            margin-top: 2px;
            cursor: pointer;
            accent-color: #667eea;
        }
        
        /* Form actions */
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        
        .btn-submit,
        .btn-check {
            flex: 1;
            min-width: 200px;
            padding: 1rem 2rem;
            font-size: 1rem;
            font-weight: 600;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
        }
        
        .btn-check {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }
        
        .btn-check:hover {
            background: #f8f7ff;
            transform: translateY(-2px);
        }
        
        .lock-icon::before {
            content: 'Secure';
            font-weight: 700;
            margin-right: 0.25rem;
        }
        
        /* Footer */
        .footer-info {
            padding: 2rem;
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            border-top: 1px solid #e5e7eb;
        }
        
        .footer-info p {
            margin: 0;
            color: #4b5563;
            line-height: 1.6;
        }
        
        .footer-info strong {
            color: #1f2937;
        }
        
        .btn-home {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-home:hover {
            background: rgba(102, 126, 234, 0.2);
            transform: translateY(-2px);
        }
        
        /* Alert styles */
        .alert {
            padding: 1rem 1.25rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
        }
        
        .alert-error {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
            border: 1px solid #6ee7b7;
        }
    </style>
</head>
<body>
    <div class="anonymous-container">
        <div class="header-banner">
            <div class="security-badge">Secure and Anonymous</div>
            <h1>Whistleblowing Portal</h1>
            <p class="subtitle">Report concerns safely and anonymously</p>
        </div>
        
        <div class="info-section">
            <div class="info-card">
                <h3>Your Privacy is Protected</h3>
                <ul>
                    <li>No login required</li>
                    <li>End-to-end encryption</li>
                    <li>Anonymous submission</li>
                    <li>Secure access code for tracking</li>
                </ul>
            </div>
        </div>
        
        <div class="submission-form-container">
            <form id="whistleblowingForm" action="submit.php" method="POST" enctype="multipart/form-data">
                <div class="form-section">
                    <h3>Report Details</h3>
                    
                    <div class="form-group">
                        <label for="title">Title of Report *</label>
                        <input type="text" id="title" name="title" required 
                               placeholder="Brief title of your concern">
                        <small>Provide a short, descriptive title</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Detailed Description *</label>
                        <textarea id="description" name="description" rows="8" required
                                  placeholder="Provide detailed information about your concern..."></textarea>
                        <small>Include what happened, when, where, and who was involved</small>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="severity">Severity Level *</label>
                            <select id="severity" name="severity" required>
                                <option value="">Select severity</option>
                                <option value="low">Low - Minor concern</option>
                                <option value="medium">Medium - Moderate issue</option>
                                <option value="high">High - Serious concern</option>
                                <option value="critical">Critical - Urgent action required</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="department_involved">Department Involved (Optional)</label>
                            <input type="text" id="department_involved" name="department_involved" 
                                   placeholder="e.g., HR, Finance, IT">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="persons_involved">Persons Involved (Optional)</label>
                        <textarea id="persons_involved" name="persons_involved" rows="3"
                                  placeholder="Names and roles of people involved (if you wish to disclose)"></textarea>
                        <small>This information will be encrypted</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="evidence">Evidence/Documentation (Optional)</label>
                        <textarea id="evidence" name="evidence" rows="3"
                                  placeholder="Describe any evidence or documentation you have"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="attachments">Upload Files (Optional)</label>
                        <div class="file-upload-container" id="dropZone">
                            <input type="file" id="attachments" name="attachments[]" multiple 
                                   accept=".pdf,.jpg,.jpeg,.png,.gif,.bmp,.webp,.doc,.docx,.txt"
                                   style="display: none;">
                            <label for="attachments" class="file-input-label">
                                Choose Files
                            </label>
                            <p class="file-upload-text">or drag and drop files here</p>
                            <span class="file-upload-hint">Max 10MB per file. Accepted: PDF, Images (JPG, PNG, GIF), Documents</span>
                        </div>
                        
                        <div id="fileList" class="file-list"></div>
                        
                        <div id="uploadProgress" class="upload-progress">
                            <div class="progress-bar">
                                <div class="progress-fill" id="progressFill"></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>Contact Information (Optional)</h3>
                    <p class="section-note">Provide only if you want to be contacted for follow-up</p>
                    
                    <div class="form-group">
                        <label for="contact">Secure Contact Method</label>
                        <input type="text" id="contact" name="contact" 
                               placeholder="Email, phone, or other secure contact method">
                        <small>This will be encrypted and only used if necessary</small>
                    </div>
                </div>
                
                <div class="terms-section">
                    <label class="checkbox-label">
                        <input type="checkbox" id="terms" name="terms" required>
                        <span>I understand that false reports may have legal consequences, and I affirm that the information provided is true to the best of my knowledge.</span>
                    </label>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-submit">
                        <span class="lock-icon"></span> Submit Report
                    </button>
                    <button type="button" class="btn-check" onclick="window.location.href='check-status.php'">
                        Check Report Status
                    </button>
                </div>
            </form>
        </div>
        
        <div class="footer-info">
            <p><strong>Important:</strong> After submission, you will receive a unique Report ID and Access Code. Save these securely as they are the only way to check your report status.</p>
            <div style="text-align: center; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #e5e7eb;">
                <a href="../index.php" class="btn-home">
                    <span>&larr;</span> Back to Home
                </a>
            </div>
        </div>
    </div>
    
    <script>
        // File handling
        let selectedFiles = [];
        const maxFileSize = 10 * 1024 * 1024; // 10MB
        const maxFiles = 10; // Maximum number of files
        const fileInput = document.getElementById('attachments');
        const fileList = document.getElementById('fileList');
        const dropZone = document.getElementById('dropZone');
        
        // File type extensions
        const fileExtensions = {
            'pdf': 'PDF',
            'doc': 'DOC',
            'docx': 'DOCX',
            'txt': 'TXT',
            'jpg': 'JPG',
            'jpeg': 'JPEG',
            'png': 'PNG',
            'gif': 'GIF',
            'bmp': 'BMP',
            'webp': 'WEBP'
        };
        
        // Handle file selection
        fileInput.addEventListener('change', function(e) {
            handleFiles(e.target.files);
        });
        
        // Drag and drop
        dropZone.addEventListener('dragover', function(e) {
            e.preventDefault();
            dropZone.classList.add('drag-over');
        });
        
        dropZone.addEventListener('dragleave', function(e) {
            e.preventDefault();
            dropZone.classList.remove('drag-over');
        });
        
        dropZone.addEventListener('drop', function(e) {
            e.preventDefault();
            dropZone.classList.remove('drag-over');
            handleFiles(e.dataTransfer.files);
        });
        
        function handleFiles(files) {
            const newFiles = Array.from(files);
            
            // Check total number of files
            if (selectedFiles.length + newFiles.length > maxFiles) {
                alert('You can only upload a maximum of ' + maxFiles + ' files.');
                return;
            }
            
            for (let file of newFiles) {
                // Check file size
                if (file.size > maxFileSize) {
                    alert('File "' + file.name + '" exceeds 10MB limit.');
                    continue;
                }
                
                // Check if file already selected
                if (selectedFiles.some(f => f.name === file.name && f.size === file.size)) {
                    alert('File "' + file.name + '" is already selected.');
                    continue;
                }
                
                selectedFiles.push(file);
            }
            
            updateFileList();
            updateFileInput();
        }
        
        function removeFile(index) {
            selectedFiles.splice(index, 1);
            updateFileList();
            updateFileInput();
        }
        
        function updateFileList() {
            fileList.innerHTML = '';
            
            if (selectedFiles.length === 0) {
                return;
            }
            
            // Add file limit info
            const limitInfo = document.createElement('div');
            limitInfo.className = 'file-limit-info';
            limitInfo.innerHTML = selectedFiles.length + ' file(s) selected (Maximum: ' + maxFiles + ' files)';
            fileList.appendChild(limitInfo);
            
            selectedFiles.forEach((file, index) => {
                const fileExt = file.name.split('.').pop().toLowerCase();
                const extLabel = fileExtensions[fileExt] || 'FILE';
                
                const fileItem = document.createElement('div');
                fileItem.className = 'file-item';
                
                // Check if it's an image for preview
                const isImage = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'].includes(fileExt);
                let iconHtml = '<div class="file-icon">' + extLabel + '</div>';
                
                if (isImage) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const iconDiv = fileItem.querySelector('.file-icon');
                        if (iconDiv) {
                            iconDiv.innerHTML = '<img src="' + e.target.result + '" class="file-preview-img" alt="' + file.name + '">';
                        }
                    };
                    reader.readAsDataURL(file);
                }
                
                fileItem.innerHTML = 
                    '<div class="file-info">' +
                        iconHtml +
                        '<div class="file-details">' +
                            '<div class="file-name">' + file.name + '</div>' +
                            '<div class="file-size">' + formatFileSize(file.size) + '</div>' +
                        '</div>' +
                    '</div>' +
                    '<button type="button" class="file-remove" onclick="removeFile(' + index + ')">' +
                        'Remove' +
                    '</button>';
                
                fileList.appendChild(fileItem);
            });
        }
        
        function updateFileInput() {
            // Create a new DataTransfer object
            const dataTransfer = new DataTransfer();
            
            // Add selected files to DataTransfer
            selectedFiles.forEach(file => {
                dataTransfer.items.add(file);
            });
            
            // Update the file input
            fileInput.files = dataTransfer.files;
        }
        
        function formatFileSize(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1048576) return (bytes / 1024).toFixed(2) + ' KB';
            return (bytes / 1048576).toFixed(2) + ' MB';
        }
        
        // Form validation
        document.getElementById('whistleblowingForm').addEventListener('submit', function(e) {
            const title = document.getElementById('title').value.trim();
            const description = document.getElementById('description').value.trim();
            
            if (title.length < 5) {
                e.preventDefault();
                alert('Title must be at least 5 characters long');
                return false;
            }
            
            if (description.length < 20) {
                e.preventDefault();
                alert('Description must be at least 20 characters long');
                return false;
            }
            
            // Show upload progress if files are selected
            if (selectedFiles.length > 0) {
                document.getElementById('uploadProgress').style.display = 'block';
                // Note: Actual progress tracking would require AJAX upload
            }
        });
    </script>
</body>
</html>