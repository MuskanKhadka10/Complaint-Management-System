<?php
// admin/image-viewer.php
// Image viewer with navigation controls

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../whistleblowing/classes/Encryption.php';
require_once '../whistleblowing/classes/SecureDatabase.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check admin auth
$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$auth->requireAdmin();

// Get parameters
$reportId = $_GET['report_id'] ?? '';
$attachmentId = $_GET['attachment_id'] ?? '';

if (!$reportId || !$attachmentId) {
    die('Missing required parameters');
}

// Get attachment info for the filename
$encryption = new Encryption();
$secureDb = new SecureDatabase();
$conn = $secureDb->getConnection();

$query = "SELECT * FROM whistleblowing_attachments WHERE id = :attachment_id AND report_id = :report_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':attachment_id', $attachmentId);
$stmt->bindParam(':report_id', $reportId);
$stmt->execute();

$attachment = $stmt->fetch(PDO::FETCH_ASSOC);
$fileName = $encryption->decrypt($attachment['file_name_encrypted']);
if (!$fileName) {
    $fileName = 'Attachment_' . $attachmentId;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($fileName); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #1a1a1a;
            color: white;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        
        .viewer-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: rgba(0, 0, 0, 0.9);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 1000;
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .file-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .file-name {
            font-size: 1.1rem;
            font-weight: 500;
        }
        
        .file-size {
            color: #9ca3af;
            font-size: 0.9rem;
        }
        
        .viewer-controls {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            text-decoration: none;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 6px;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-1px);
        }
        
        .btn-close {
            background: rgba(239, 68, 68, 0.2);
            border-color: rgba(239, 68, 68, 0.5);
            font-size: 1.2rem;
            padding: 0.5rem 0.75rem;
            position: relative;
        }
        
        .btn-close:hover {
            background: rgba(239, 68, 68, 0.3);
        }
        
        .btn-download {
            background: rgba(16, 185, 129, 0.2);
            border-color: rgba(16, 185, 129, 0.5);
        }
        
        .btn-download:hover {
            background: rgba(16, 185, 129, 0.3);
        }
        
        .btn-back {
            background: rgba(74, 93, 191, 0.2);
            border-color: rgba(74, 93, 191, 0.5);
        }
        
        .btn-back:hover {
            background: rgba(74, 93, 191, 0.3);
        }
        
        .image-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 5rem 2rem 2rem;
            overflow: auto;
        }
        
        .image-wrapper {
            max-width: 100%;
            max-height: 100%;
            position: relative;
        }
        
        .main-image {
            max-width: 100%;
            max-height: calc(100vh - 100px);
            object-fit: contain;
            display: block;
            margin: 0 auto;
            box-shadow: 0 10px 50px rgba(0, 0, 0, 0.5);
            border-radius: 8px;
        }
        
        .loading {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
        }
        
        .spinner {
            width: 50px;
            height: 50px;
            border: 3px solid rgba(255, 255, 255, 0.2);
            border-top-color: #4a5dbf;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 1rem;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .error-message {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(254, 226, 226, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.5);
            color: #fca5a5;
            padding: 2rem;
            border-radius: 8px;
            text-align: center;
            max-width: 400px;
        }
        
        .zoom-controls {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            background: rgba(0, 0, 0, 0.8);
            padding: 0.5rem;
            border-radius: 8px;
            backdrop-filter: blur(10px);
        }
        
        .zoom-btn {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 6px;
            color: white;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 1.2rem;
        }
        
        .zoom-btn:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        /* Keyboard shortcut hints */
        .shortcuts {
            position: fixed;
            bottom: 2rem;
            left: 2rem;
            background: rgba(0, 0, 0, 0.8);
            padding: 1rem;
            border-radius: 8px;
            font-size: 0.8rem;
            color: #9ca3af;
            backdrop-filter: blur(10px);
            display: none;
        }
        
        .shortcuts.show {
            display: block;
        }
        
        .shortcut-item {
            margin-bottom: 0.5rem;
        }
        
        .shortcut-key {
            background: rgba(255, 255, 255, 0.1);
            padding: 0.2rem 0.4rem;
            border-radius: 4px;
            font-family: monospace;
            color: white;
        }
    </style>
</head>
<body>
    <div class="viewer-header">
        <div class="file-info">
            <span class="file-name"><?php echo htmlspecialchars($fileName); ?></span>
            <span class="file-size">
                <?php 
                $size = $attachment['file_size'];
                if ($size < 1024) {
                    echo '(' . $size . ' B)';
                } elseif ($size < 1048576) {
                    echo '(' . round($size / 1024, 2) . ' KB)';
                } else {
                    echo '(' . round($size / 1048576, 2) . ' MB)';
                }
                ?>
            </span>
        </div>
        
        <div class="viewer-controls">
            <a href="download-attachment.php?report_id=<?php echo urlencode($reportId); ?>&attachment_id=<?php echo $attachmentId; ?>&download=1" 
               class="btn btn-download">
                <span>⬇</span> Download
            </a>
            <a href="whistleblowing-details.php?id=<?php echo urlencode($reportId); ?>" 
               class="btn btn-back">
                <span>←</span> Back to Report
            </a>
            <button onclick="window.history.back();" class="btn btn-close" title="Close (ESC)">
                ✕
            </button>
        </div>
    </div>
    
    <div class="image-container">
        <div id="loading" class="loading">
            <div class="spinner"></div>
            <div>Loading image...</div>
        </div>
        
        <div id="error" class="error-message" style="display: none;">
            <h3>Failed to load image</h3>
            <p style="margin-top: 1rem;">The image could not be displayed. Please try downloading it instead.</p>
            <a href="download-attachment.php?report_id=<?php echo urlencode($reportId); ?>&attachment_id=<?php echo $attachmentId; ?>&download=1" 
               class="btn btn-download" style="margin-top: 1rem; display: inline-flex;">
                Download File
            </a>
        </div>
        
        <div class="image-wrapper" id="imageWrapper" style="display: none;">
            <img id="mainImage" 
                 class="main-image"
                 src="download-attachment.php?report_id=<?php echo urlencode($reportId); ?>&attachment_id=<?php echo $attachmentId; ?>" 
                 alt="<?php echo htmlspecialchars($fileName); ?>"
                 onload="imageLoaded()"
                 onerror="imageError()">
        </div>
    </div>
    
    <div class="zoom-controls" id="zoomControls" style="display: none;">
        <button class="zoom-btn" onclick="zoomIn()" title="Zoom In">+</button>
        <button class="zoom-btn" onclick="resetZoom()" title="Reset">⟲</button>
        <button class="zoom-btn" onclick="zoomOut()" title="Zoom Out">−</button>
    </div>
    
    <div class="shortcuts" id="shortcuts">
        <div class="shortcut-item"><span class="shortcut-key">ESC</span> Close viewer</div>
        <div class="shortcut-item"><span class="shortcut-key">+</span> Zoom in</div>
        <div class="shortcut-item"><span class="shortcut-key">-</span> Zoom out</div>
        <div class="shortcut-item"><span class="shortcut-key">0</span> Reset zoom</div>
    </div>
    
    <script>
        let currentZoom = 1;
        const zoomStep = 0.25;
        const maxZoom = 3;
        const minZoom = 0.5;
        
        function imageLoaded() {
            document.getElementById('loading').style.display = 'none';
            document.getElementById('imageWrapper').style.display = 'block';
            document.getElementById('zoomControls').style.display = 'flex';
            
            // Show shortcuts briefly
            const shortcuts = document.getElementById('shortcuts');
            shortcuts.classList.add('show');
            setTimeout(() => {
                shortcuts.classList.remove('show');
            }, 3000);
        }
        
        function imageError() {
            document.getElementById('loading').style.display = 'none';
            document.getElementById('error').style.display = 'block';
        }
        
        function zoomIn() {
            if (currentZoom < maxZoom) {
                currentZoom += zoomStep;
                applyZoom();
            }
        }
        
        function zoomOut() {
            if (currentZoom > minZoom) {
                currentZoom -= zoomStep;
                applyZoom();
            }
        }
        
        function resetZoom() {
            currentZoom = 1;
            applyZoom();
        }
        
        function applyZoom() {
            const image = document.getElementById('mainImage');
            image.style.transform = `scale(${currentZoom})`;
            image.style.transition = 'transform 0.2s ease';
        }
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            switch(e.key) {
                case 'Escape':
                    window.history.back();
                    break;
                case '+':
                case '=':
                    zoomIn();
                    break;
                case '-':
                case '_':
                    zoomOut();
                    break;
                case '0':
                    resetZoom();
                    break;
            }
        });
        
        // Timeout for loading
        setTimeout(function() {
            if (document.getElementById('loading').style.display !== 'none') {
                imageError();
            }
        }, 10000);
    </script>
</body>
</html>