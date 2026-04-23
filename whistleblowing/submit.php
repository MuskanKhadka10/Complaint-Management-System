<?php
// whistleblowing/submit.php
// Handle anonymous whistleblowing submission

require_once 'classes/Whistleblowing.php';
require_once 'classes/Encryption.php';

// No session required for anonymous submission

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

$whistleblowing = new Whistleblowing();
$encryption = new Encryption();

// Validate required fields
$required = ['title', 'description', 'severity', 'terms'];
foreach ($required as $field) {
    if (empty($_POST[$field])) {
        die('Required field missing: ' . $field);
    }
}

// Sanitize input
$data = [
    'title' => $encryption->sanitize($_POST['title']),
    'description' => $encryption->sanitize($_POST['description']),
    'severity' => $encryption->sanitize($_POST['severity']),
    'department_involved' => $encryption->sanitize($_POST['department_involved'] ?? ''),
    'persons_involved' => $encryption->sanitize($_POST['persons_involved'] ?? ''),
    'evidence' => $encryption->sanitize($_POST['evidence'] ?? ''),
    'contact' => $encryption->sanitize($_POST['contact'] ?? '')
];

// Submit report
$result = $whistleblowing->submitReport($data);

if ($result['success']) {
    $reportId = $result['report_id'];
    $accessCode = $result['access_code'];
    
    // Handle file uploads if any
    if (!empty($_FILES['attachments']['name'][0])) {
        foreach ($_FILES['attachments']['name'] as $key => $filename) {
            if ($_FILES['attachments']['error'][$key] === UPLOAD_ERR_OK) {
                $file = [
                    'name' => $filename,
                    'type' => $_FILES['attachments']['type'][$key],
                    'tmp_name' => $_FILES['attachments']['tmp_name'][$key],
                    'error' => $_FILES['attachments']['error'][$key],
                    'size' => $_FILES['attachments']['size'][$key]
                ];
                
                $whistleblowing->uploadAttachment($reportId, $file);
            }
        }
    }
    
    // Display success page with credentials
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Report Submitted Successfully</title>
        <link rel="stylesheet" href="assets/css/whistleblowing.css">
        <style>
            .success-container {
                max-width: 600px;
                margin: 50px auto;
                padding: 2rem;
                background: white;
                border-radius: 10px;
                box-shadow: 0 0 20px rgba(0,0,0,0.1);
            }
            .success-header {
                text-align: center;
                color: #10b981;
                margin-bottom: 2rem;
            }
            .success-icon {
                font-size: 4rem;
                margin-bottom: 1rem;
            }
            .credentials-box {
                background: #f0fdf4;
                border: 2px solid #86efac;
                border-radius: 8px;
                padding: 1.5rem;
                margin: 2rem 0;
            }
            .credential-item {
                margin: 1rem 0;
                padding: 1rem;
                background: white;
                border-radius: 5px;
                border: 1px solid #d1fae5;
            }
            .credential-label {
                font-weight: 600;
                color: #166534;
                margin-bottom: 0.5rem;
            }
            .credential-value {
                font-size: 1.25rem;
                font-family: monospace;
                color: #333;
                background: #f9fafb;
                padding: 0.5rem;
                border-radius: 4px;
                word-break: break-all;
                user-select: all;
            }
            .important-notice {
                background: #fef3c7;
                border: 1px solid #fde68a;
                border-radius: 8px;
                padding: 1rem;
                margin-top: 2rem;
            }
            .important-notice h3 {
                color: #92400e;
                margin-bottom: 0.5rem;
            }
            .action-buttons {
                display: flex;
                gap: 1rem;
                margin-top: 2rem;
            }
            .btn {
                padding: 0.75rem 1.5rem;
                border: none;
                border-radius: 6px;
                font-size: 1rem;
                cursor: pointer;
                text-decoration: none;
                display: inline-block;
                text-align: center;
                flex: 1;
            }
            .btn-primary {
                background: #10b981;
                color: white;
            }
            .btn-secondary {
                background: #6b7280;
                color: white;
            }
            @media print {
                .action-buttons { display: none; }
            }
        </style>
    </head>
    <body>
        <div class="success-container">
            <div class="success-header">
                <div class="success-icon">✅</div>
                <h1>Report Submitted Successfully</h1>
                <p>Your whistleblowing report has been securely submitted</p>
            </div>
            
            <div class="credentials-box">
                <h2 style="text-align: center; margin-bottom: 1.5rem;">Your Access Credentials</h2>
                
                <div class="credential-item">
                    <div class="credential-label">Report ID:</div>
                    <div class="credential-value"><?php echo htmlspecialchars($reportId); ?></div>
                </div>
                
                <div class="credential-item">
                    <div class="credential-label">Access Code:</div>
                    <div class="credential-value"><?php echo htmlspecialchars($accessCode); ?></div>
                </div>
            </div>
            
            <div class="important-notice">
                <h3>⚠️ Important - Save These Credentials</h3>
                <ul>
                    <li>Write down or securely save both the Report ID and Access Code</li>
                    <li>You will need both to check your report status</li>
                    <li>These credentials cannot be recovered if lost</li>
                    <li>Do not share these with anyone you don't trust</li>
                </ul>
            </div>
            
            <div class="action-buttons">
                <button onclick="window.print()" class="btn btn-primary">Print This Page</button>
                <a href="check-status.php" class="btn btn-secondary">Check Status</a>
            </div>
            
            <div style="margin-top: 2rem; padding-top: 2rem; border-top: 2px solid #e5e7eb; text-align: center;">
                <div style="display: flex; justify-content: center; gap: 1rem; flex-wrap: wrap;">
                    <a href="index.php" class="btn-back-portal">
                        <span>🔒</span> Back to Whistleblowing Portal
                    </a>
                    <a href="../index.php" class="btn-back-home">
                        <span></span> Back to Home
                    </a>
                </div>
            </div>
        </div>
        
        <style>
            .btn-back-portal, .btn-back-home {
                display: inline-flex;
                align-items: center;
                gap: 0.5rem;
                padding: 0.75rem 1.5rem;
                border-radius: 6px;
                text-decoration: none;
                font-weight: 600;
                transition: all 0.3s ease;
            }
            
            .btn-back-portal {
                background: #8b5cf6;
                color: white;
            }
            
            .btn-back-portal:hover {
                background: #7c3aed;
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(139, 92, 246, 0.3);
            }
            
            .btn-back-home {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
            }
            
            .btn-back-home:hover {
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
            }
        </style>
    </body>
    </html>
    <?php
} else {
    // Display error
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Submission Failed</title>
        <link rel="stylesheet" href="assets/css/whistleblowing.css">
    </head>
    <body>
        <div class="error-container" style="max-width: 600px; margin: 50px auto; padding: 2rem; background: white; border-radius: 10px;">
            <h1 style="color: #ef4444;">Submission Failed</h1>
            <p><?php echo htmlspecialchars($result['message']); ?></p>
            <div style="margin-top: 2rem; display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                <a href="index.php" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1.5rem; background: #667eea; color: white; text-decoration: none; border-radius: 6px;">
                    <span></span> Try Again
                </a>
                <a href="../index.php" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1.5rem; background: #6b7280; color: white; text-decoration: none; border-radius: 6px;">
                    <span></span> Back to Home
                </a>
            </div>
        </div>
    </body>
    </html>
    <?php
}
?>