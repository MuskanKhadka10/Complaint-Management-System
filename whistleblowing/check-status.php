<?php
// whistleblowing/check-status.php
// Check whistleblowing report status

require_once 'classes/Whistleblowing.php';
require_once 'classes/Encryption.php';
require_once 'classes/SecureDatabase.php';

$report = null;
$error = '';
$attachments = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reportId = trim($_POST['report_id'] ?? '');
    $accessCode = trim($_POST['access_code'] ?? '');
    
    if (empty($reportId) || empty($accessCode)) {
        $error = 'Both Report ID and Access Code are required';
    } else {
        $whistleblowing = new Whistleblowing();
        $report = $whistleblowing->getReportByAccessCode($reportId, $accessCode);
        
        if (!$report) {
            $error = 'Invalid Report ID or Access Code';
        } else {
            // Get attachments for this report
            $encryption = new Encryption();
            $secureDb = new SecureDatabase();
            $conn = $secureDb->getConnection();
            
            $attachQuery = "SELECT * FROM whistleblowing_attachments WHERE report_id = :report_id";
            $attachStmt = $conn->prepare($attachQuery);
            $attachStmt->bindParam(':report_id', $reportId);
            $attachStmt->execute();
            
            while ($row = $attachStmt->fetch(PDO::FETCH_ASSOC)) {
                $row['file_name'] = $encryption->decrypt($row['file_name_encrypted']);
                $attachments[] = $row;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Report Status</title>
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
        }
        
        .check-container {
            max-width: 900px;
            margin: 30px auto;
            padding: 2.5rem;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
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
        
        .page-header {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid #f3f4f6;
        }
        
        .page-header h1 {
            font-size: 2rem;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }
        
        .page-header p {
            color: #6b7280;
            margin: 0;
        }
        
        .status-form {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            padding: 2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            border: 1px solid #e2e8f0;
            transition: box-shadow 0.3s ease;
        }
        
        .status-form:hover {
            box-shadow: 0 4px 20px rgba(102, 126, 234, 0.1);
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
        
        .form-group {
            position: relative;
        }
        
        .form-group label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }
        
        .form-group input {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }
        
        .form-group input::placeholder {
            color: #9ca3af;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.875rem 2rem;
            font-size: 1rem;
            font-weight: 600;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
        }
        
        .btn-primary:active {
            transform: translateY(0);
        }
        
        .alert {
            padding: 1rem 1.25rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            animation: shake 0.5s ease-in-out;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        .alert-error {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        
        .alert-error::before {
            content: 'Error:';
            font-weight: 700;
        }
        
        .report-details {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 2rem;
            margin-top: 2rem;
            animation: fadeIn 0.5s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            border-bottom: 2px solid #f3f4f6;
            padding-bottom: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .report-header h2 {
            font-size: 1.5rem;
            color: #1f2937;
            margin: 0;
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.625rem 1.25rem;
            border-radius: 25px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .status-new {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            color: #1e40af;
        }
        
        .status-under_review {
            background: linear-gradient(135deg, #fed7aa 0%, #fdba74 100%);
            color: #9a3412;
        }
        
        .status-investigating {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            color: #92400e;
        }
        
        .status-resolved {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
        }
        
        .status-dismissed {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
        }
        
        .detail-section {
            margin: 1.5rem 0;
            padding: 1.5rem;
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        .detail-section:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        
        .detail-section h3 {
            margin: 0 0 1rem 0;
            color: #374151;
            font-size: 1.1rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .detail-section p {
            color: #4b5563;
            line-height: 1.6;
            margin: 0.5rem 0;
        }
        
        .detail-section p strong {
            color: #1f2937;
        }
        
        .content-box {
            background: white;
            padding: 1.25rem;
            border-radius: 8px;
            margin-top: 0.75rem;
            border: 1px solid #e5e7eb;
            line-height: 1.7;
            color: #4b5563;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .info-item {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }
        
        .info-item .label {
            font-size: 0.8rem;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.25rem;
        }
        
        .info-item .value {
            font-weight: 600;
            color: #1f2937;
        }
        
        .severity-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .severity-low {
            background: #d1fae5;
            color: #065f46;
        }
        
        .severity-medium {
            background: #fef3c7;
            color: #92400e;
        }
        
        .severity-high {
            background: #fed7aa;
            color: #9a3412;
        }
        
        .severity-critical {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .followup-section {
            margin-top: 2rem;
            border-top: 2px solid #e5e7eb;
            padding-top: 2rem;
        }
        
        .followup-section > h3 {
            font-size: 1.25rem;
            color: #1f2937;
            margin-bottom: 1.5rem;
        }
        
        .followup-message {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1.25rem;
            margin-bottom: 1rem;
            transition: box-shadow 0.2s ease;
            position: relative;
            border-left: 4px solid #667eea;
        }
        
        .followup-message:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        
        .followup-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
            font-size: 0.875rem;
            color: #6b7280;
        }
        
        .followup-header strong {
            color: #1f2937;
        }
        
        .admin-message {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 20%, #fef3c7 100%);
            border-color: #fde68a;
            border-left-color: #f59e0b;
        }
        
        .add-followup {
            margin-top: 1.5rem;
            padding: 1.75rem;
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border: 2px dashed #7dd3fc;
            border-radius: 12px;
        }
        
        .add-followup h3 {
            font-size: 1.1rem;
            color: #0c4a6e;
            margin: 0 0 1rem 0;
        }
        
        .add-followup textarea {
            width: 100%;
            padding: 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 1rem;
            font-family: inherit;
            resize: vertical;
            transition: all 0.3s ease;
            background: white;
        }
        
        .add-followup textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }
        
        .add-followup label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
        }
        
        /* Attachment styles */
        .attachments-list {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }
        
        .attachment-item {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1.25rem;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        .attachment-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
        }
        
        .attachment-preview {
            margin-bottom: 1rem;
            text-align: center;
            padding: 1rem;
            background: #f9fafb;
            border-radius: 8px;
        }
        
        .attachment-preview img {
            max-width: 100%;
            max-height: 400px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .attachment-preview img:hover {
            transform: scale(1.02);
        }
        
        .attachment-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            border-radius: 10px;
        }
        
        .attachment-info .file-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
        }
        
        .attachment-info .file-name {
            flex: 1;
            word-break: break-word;
            font-weight: 500;
            color: #374151;
        }
        
        .attachment-download {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.625rem 1.25rem;
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
        }
        
        .attachment-download:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
        }
        
        .resolution-section {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%) !important;
            border-color: #6ee7b7 !important;
        }
        
        .resolution-section h3 {
            color: #065f46 !important;
            border-bottom-color: #6ee7b7 !important;
        }
        
        .admin-response-section {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%) !important;
            border-color: #fcd34d !important;
        }
        
        .admin-response-section h3 {
            border-bottom-color: #fcd34d !important;
        }
        
        .timestamp {
            display: inline-block;
            font-size: 0.875rem;
            color: #6b7280;
            margin-top: 1rem;
        }
        
        .bottom-links {
            margin-top: 2.5rem;
            text-align: center;
            display: flex;
            justify-content: center;
            gap: 2rem;
            flex-wrap: wrap;
        }
        
        .bottom-links a {
            color: #667eea;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            transition: all 0.3s ease;
            font-weight: 500;
            background: rgba(102, 126, 234, 0.1);
        }
        
        .bottom-links a:hover {
            background: rgba(102, 126, 234, 0.2);
            transform: translateY(-2px);
        }
        
        .bottom-links a span {
            font-size: 1.1rem;
        }
    </style>
</head>
<body>
    <div class="check-container">
        <div class="page-header">
            <h1>Check Report Status</h1>
            <p>Enter your Report ID and Access Code to view your report status and communicate with administrators</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <div class="status-form">
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="report_id">Report ID</label>
                        <input type="text" id="report_id" name="report_id" required 
                               placeholder="e.g., WB-2025-XXXX"
                               value="<?php echo htmlspecialchars($_POST['report_id'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="access_code">Access Code</label>
                        <input type="text" id="access_code" name="access_code" required 
                               placeholder="XXXX-XXXX-XXXX"
                               value="<?php echo htmlspecialchars($_POST['access_code'] ?? ''); ?>">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary" style="margin-top: 1.25rem;">Check Status</button>
            </form>
        </div>
        
        <?php if ($report): ?>
        <div class="report-details">
            <div class="report-header">
                <h2>Report Details</h2>
                <span class="status-badge status-<?php echo $report['status']; ?>">
                    <?php echo str_replace('_', ' ', $report['status']); ?>
                </span>
            </div>
            
            <div class="detail-section">
                <h3>Report Information</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="label">Report ID</div>
                        <div class="value"><?php echo htmlspecialchars($report['report_id']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="label">Submitted</div>
                        <div class="value"><?php echo date('M d, Y h:i A', strtotime($report['submission_timestamp'])); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="label">Severity</div>
                        <div class="value">
                            <span class="severity-badge severity-<?php echo strtolower($report['severity']); ?>">
                                <?php echo ucfirst(htmlspecialchars($report['severity'])); ?>
                            </span>
                        </div>
                    </div>
                    <?php if ($report['department_involved']): ?>
                    <div class="info-item">
                        <div class="label">Department</div>
                        <div class="value"><?php echo htmlspecialchars($report['department_involved']); ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="detail-section">
                <h3>Your Report</h3>
                <p><strong>Title:</strong> <?php echo htmlspecialchars($report['title']); ?></p>
                <p><strong>Description:</strong></p>
                <div class="content-box">
                    <?php echo nl2br(htmlspecialchars($report['description'])); ?>
                </div>
            </div>
            
            <?php if ($report['persons_involved']): ?>
            <div class="detail-section">
                <h3>Persons Involved</h3>
                <div class="content-box">
                    <?php echo nl2br(htmlspecialchars($report['persons_involved'])); ?>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($report['evidence']): ?>
            <div class="detail-section">
                <h3>Evidence/Documentation</h3>
                <div class="content-box">
                    <?php echo nl2br(htmlspecialchars($report['evidence'])); ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Attachments Section -->
            <?php if (!empty($attachments)): ?>
            <div class="detail-section">
                <h3>Attached Files</h3>
                <div class="attachments-list">
                    <?php foreach ($attachments as $attachment): ?>
                        <div class="attachment-item">
                            <?php
                            $fileExt = strtolower(pathinfo($attachment['file_name'], PATHINFO_EXTENSION));
                            $isImage = in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif']);
                            ?>
                            
                            <?php if ($isImage): ?>
                                <div class="attachment-preview">
                                    <img src="view-attachment.php?report_id=<?php echo urlencode($reportId); ?>&access_code=<?php echo urlencode($accessCode); ?>&id=<?php echo $attachment['id']; ?>" 
                                         alt="<?php echo htmlspecialchars($attachment['file_name']); ?>">
                                </div>
                            <?php endif; ?>
                            
                            <div class="attachment-info">
                                <span class="file-icon"><?php echo strtoupper($fileExt); ?></span>
                                <span class="file-name"><?php echo htmlspecialchars($attachment['file_name']); ?></span>
                                <a href="view-attachment.php?report_id=<?php echo urlencode($reportId); ?>&access_code=<?php echo urlencode($accessCode); ?>&id=<?php echo $attachment['id']; ?>" 
                                   target="_blank" 
                                   class="attachment-download">
                                    <?php echo $isImage ? 'View Full Size' : 'Download'; ?>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($report['admin_notes']): ?>
            <div class="detail-section admin-response-section">
                <h3>Administrative Response</h3>
                <div class="content-box" style="background: white;">
                    <?php echo nl2br(htmlspecialchars($report['admin_notes'])); ?>
                </div>
                <?php if ($report['reviewed_at']): ?>
                    <div class="timestamp">
                        Last updated: <?php echo date('F d, Y h:i A', strtotime($report['reviewed_at'])); ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <?php if ($report['resolution']): ?>
            <div class="detail-section resolution-section">
                <h3>Resolution</h3>
                <div class="content-box" style="background: white;">
                    <?php echo nl2br(htmlspecialchars($report['resolution'])); ?>
                </div>
                <?php if ($report['resolved_at']): ?>
                    <div class="timestamp" style="color: #065f46;">
                        Resolved on: <?php echo date('F d, Y h:i A', strtotime($report['resolved_at'])); ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($report['followups'])): ?>
            <div class="followup-section">
                <h3>Communication History</h3>
                <?php foreach ($report['followups'] as $followup): ?>
                    <div class="followup-message <?php echo $followup['sender_type'] === 'admin' ? 'admin-message' : ''; ?>">
                        <div class="followup-header">
                            <strong><?php echo $followup['sender_type'] === 'admin' ? 'Administrator' : 'You'; ?></strong>
                            <span><?php echo date('M d, Y h:i A', strtotime($followup['created_at'])); ?></span>
                        </div>
                        <p><?php echo nl2br(htmlspecialchars($followup['message'])); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <?php if ($report['status'] !== 'resolved' && $report['status'] !== 'dismissed'): ?>
            <div class="add-followup">
                <h3>Add Follow-up Message</h3>
                <form method="POST" action="add-followup.php">
                    <input type="hidden" name="report_id" value="<?php echo htmlspecialchars($report['report_id']); ?>">
                    <input type="hidden" name="access_code" value="<?php echo htmlspecialchars($_POST['access_code']); ?>">
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label for="message">Your Message</label>
                        <textarea id="message" name="message" rows="4" required
                                  placeholder="Provide additional information or ask questions about your report..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Send Message</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <div class="bottom-links">
            <a href="index.php">
                <span>+</span> Submit New Report
            </a>
            <a href="../index.php">
                <span>&larr;</span> Back to Home
            </a>
        </div>
    </div>
</body>
</html>