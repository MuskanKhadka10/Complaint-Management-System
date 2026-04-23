<?php
// complaint-image-viewer.php
// Fixed version with proper session handling across directories

// IMPORTANT: Set session cookie parameters before starting session
// This ensures session is shared across all directories
ini_set('session.cookie_path', '/');

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If session doesn't have user_id, try to get it from the referrer context
if (!isset($_SESSION['user_id']) && isset($_SERVER['HTTP_REFERER'])) {
    // Check if coming from admin or user directory
    if (strpos($_SERVER['HTTP_REFERER'], '/admin/') !== false) {
        // Coming from admin, but session might not be shared
        // This is a fallback - the proper fix is the session.cookie_path above
    }
}

require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die('Please login to view attachments. <a href="login.php">Login</a>');
}

// Get parameters
$complaintId = $_GET['complaint_id'] ?? '';
$attachmentId = $_GET['attachment_id'] ?? '';

if (!$complaintId || !$attachmentId) {
    die('Missing required parameters');
}

// Connect to database
$database = new Database();
$db = $database->getConnection();

// Get attachment info with complaint details
$query = "SELECT ca.*, c.user_id, c.title as complaint_title, c.assigned_to
          FROM complaint_attachments ca
          JOIN complaints c ON ca.complaint_id = c.id
          WHERE ca.id = :attachment_id AND ca.complaint_id = :complaint_id";

$stmt = $db->prepare($query);
$stmt->bindParam(':attachment_id', $attachmentId);
$stmt->bindParam(':complaint_id', $complaintId);
$stmt->execute();

$attachment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$attachment) {
    die('Attachment not found');
}

// Get user role - with fallback check
$userRole = $_SESSION['role'] ?? null;
$userId = $_SESSION['user_id'];

// If role is not set, check the database
if (!$userRole) {
    $userQuery = "SELECT role FROM users WHERE id = :user_id";
    $userStmt = $db->prepare($userQuery);
    $userStmt->bindParam(':user_id', $userId);
    $userStmt->execute();
    $userData = $userStmt->fetch(PDO::FETCH_ASSOC);
    if ($userData) {
        $userRole = $userData['role'];
        $_SESSION['role'] = $userRole; // Update session
    } else {
        $userRole = 'user'; // Default fallback
    }
}

// Permission check
$canView = false;

if ($userRole === 'admin') {
    // Admins can view everything
    $canView = true;
} elseif ($userRole === 'subadmin') {
    // Subadmins can view everything (modify if needed)
    $canView = true;
} elseif ($userRole === 'user') {
    // Users can only view their own complaints
    $canView = ($attachment['user_id'] == $userId);
}

if (!$canView) {
    die('Access denied - You do not have permission to view this attachment. Role: ' . htmlspecialchars($userRole) . ', UserID: ' . htmlspecialchars($userId) . ', ComplaintUserID: ' . htmlspecialchars($attachment['user_id']));
}

// Get all image attachments for navigation
$allAttachmentsQuery = "SELECT id, file_name, file_type, file_path 
                        FROM complaint_attachments 
                        WHERE complaint_id = :complaint_id 
                        ORDER BY id";

$allStmt = $db->prepare($allAttachmentsQuery);
$allStmt->bindParam(':complaint_id', $complaintId);
$allStmt->execute();
$allAttachments = $allStmt->fetchAll(PDO::FETCH_ASSOC);

// Filter for images only
$currentIndex = 0;
$imageAttachments = [];
foreach ($allAttachments as $index => $att) {
    if (strpos($att['file_type'], 'image/') === 0) {
        $imageAttachments[] = $att;
        if ($att['id'] == $attachmentId) {
            $currentIndex = count($imageAttachments) - 1;
        }
    }
}

$totalImages = count($imageAttachments);
$prevAttachment = $currentIndex > 0 ? $imageAttachments[$currentIndex - 1] : null;
$nextAttachment = $currentIndex < $totalImages - 1 ? $imageAttachments[$currentIndex + 1] : null;

// Determine return URL based on user role and referrer
$returnUrl = 'user/view-complaint.php?id=' . $complaintId; // Default

if ($userRole === 'admin') {
    $returnUrl = 'admin/view-complaint.php?id=' . $complaintId;
} elseif ($userRole === 'subadmin') {
    $returnUrl = 'subadmin/view-complaint.php?id=' . $complaintId;
} elseif ($userRole === 'user') {
    $returnUrl = 'user/view-complaint.php?id=' . $complaintId;
}

// Alternative: Check HTTP referrer as fallback
if (isset($_SERVER['HTTP_REFERER'])) {
    if (strpos($_SERVER['HTTP_REFERER'], '/subadmin/') !== false) {
        $returnUrl = 'subadmin/view-complaint.php?id=' . $complaintId;
    } elseif (strpos($_SERVER['HTTP_REFERER'], '/admin/') !== false) {
        $returnUrl = 'admin/view-complaint.php?id=' . $complaintId;
    } elseif (strpos($_SERVER['HTTP_REFERER'], '/user/') !== false) {
        $returnUrl = 'user/view-complaint.php?id=' . $complaintId;
    }
}

$fileName = $attachment['file_name'];
$fileSize = $attachment['file_size'];
$imageUrl = 'serve-image.php?id=' . $attachmentId;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($fileName); ?> - Complaint #<?php echo str_pad($complaintId, 5, '0', STR_PAD_LEFT); ?></title>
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
        
        .image-counter {
            background: rgba(255, 255, 255, 0.1);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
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
        
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .btn:disabled:hover {
            transform: none;
            background: rgba(255, 255, 255, 0.1);
        }
        
        .btn-nav {
            background: rgba(99, 102, 241, 0.2);
            border-color: rgba(99, 102, 241, 0.5);
        }
        
        .btn-nav:hover:not(:disabled) {
            background: rgba(99, 102, 241, 0.3);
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
    </style>
</head>
<body>
    <div class="viewer-header">
        <div class="file-info">
            <span class="file-name"><?php echo htmlspecialchars($fileName); ?></span>
            <span class="file-size">
                <?php 
                if ($fileSize < 1024) {
                    echo '(' . $fileSize . ' B)';
                } elseif ($fileSize < 1048576) {
                    echo '(' . round($fileSize / 1024, 2) . ' KB)';
                } else {
                    echo '(' . round($fileSize / 1048576, 2) . ' MB)';
                }
                ?>
            </span>
            <?php if ($totalImages > 1): ?>
                <span class="image-counter">
                    Image <?php echo $currentIndex + 1; ?> of <?php echo $totalImages; ?>
                </span>
            <?php endif; ?>
        </div>
        
        <div class="viewer-controls">
            <?php if ($totalImages > 1): ?>
                <button onclick="navigateTo(<?php echo $prevAttachment ? $prevAttachment['id'] : 'null'; ?>)" 
                        class="btn btn-nav" 
                        <?php echo !$prevAttachment ? 'disabled' : ''; ?>>
                    ← Previous
                </button>
                <button onclick="navigateTo(<?php echo $nextAttachment ? $nextAttachment['id'] : 'null'; ?>)" 
                        class="btn btn-nav"
                        <?php echo !$nextAttachment ? 'disabled' : ''; ?>>
                    Next →
                </button>
            <?php endif; ?>
            
            <a href="serve-image.php?id=<?php echo $attachmentId; ?>&download=1" 
               class="btn btn-download">
                <span>⬇</span> Download
            </a>
            <a href="<?php echo $returnUrl; ?>" 
               class="btn btn-back">
                <span>←</span> Back to Complaint
            </a>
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
            <a href="serve-image.php?id=<?php echo $attachmentId; ?>&download=1" 
               class="btn btn-download" style="margin-top: 1rem; display: inline-flex;">
                Download File
            </a>
        </div>
        
        <div class="image-wrapper" id="imageWrapper" style="display: none;">
            <img id="mainImage" 
                 class="main-image"
                 src="<?php echo htmlspecialchars($imageUrl); ?>" 
                 alt="<?php echo htmlspecialchars($fileName); ?>"
                 onload="imageLoaded()"
                 onerror="imageError()">
        </div>
    </div>
    
    <div class="zoom-controls" id="zoomControls" style="display: none;">
        <button class="zoom-btn" onclick="zoomIn()" title="Zoom In (+)">+</button>
        <button class="zoom-btn" onclick="resetZoom()" title="Reset (0)">⟲</button>
        <button class="zoom-btn" onclick="zoomOut()" title="Zoom Out (-)">−</button>
    </div>
    
    <!-- Thumbnail strip removed for cleaner interface -->
    
    <script>
        let currentZoom = 1;
        const zoomStep = 0.25;
        const maxZoom = 3;
        const minZoom = 0.5;
        
        function imageLoaded() {
            document.getElementById('loading').style.display = 'none';
            document.getElementById('imageWrapper').style.display = 'block';
            document.getElementById('zoomControls').style.display = 'flex';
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
        
        function navigateTo(attachmentId) {
            if (attachmentId) {
                window.location.href = 'complaint-image-viewer.php?complaint_id=<?php echo $complaintId; ?>&attachment_id=' + attachmentId;
            }
        }
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            switch(e.key) {
                case 'Escape':
                    window.location.href = '<?php echo $returnUrl; ?>';
                    break;
                case 'ArrowLeft':
                    <?php if ($prevAttachment): ?>
                    navigateTo(<?php echo $prevAttachment['id']; ?>);
                    <?php endif; ?>
                    break;
                case 'ArrowRight':
                    <?php if ($nextAttachment): ?>
                    navigateTo(<?php echo $nextAttachment['id']; ?>);
                    <?php endif; ?>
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
    </script>
</body>
</html>