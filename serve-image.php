<?php
// serve-image.php
// Place this file in the root directory (same level as admin/ and user/ folders)
// This script serves images with proper headers and handles permissions

require_once 'config/database.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.0 403 Forbidden');
    die('Access denied. Please login to view attachments.');
}

// Get attachment ID
$attachmentId = $_GET['id'] ?? '';
$isDownload = isset($_GET['download']) && $_GET['download'] == '1';
$isThumbnail = isset($_GET['thumbnail']) && $_GET['thumbnail'] == '1';

if (!$attachmentId) {
    header('HTTP/1.0 400 Bad Request');
    die('Missing attachment ID');
}

// Connect to database
$database = new Database();
$db = $database->getConnection();

// Get attachment details with complaint info
$query = "SELECT ca.*, c.user_id 
          FROM complaint_attachments ca
          JOIN complaints c ON ca.complaint_id = c.id
          WHERE ca.id = :attachment_id";

$stmt = $db->prepare($query);
$stmt->bindParam(':attachment_id', $attachmentId);
$stmt->execute();

$attachment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$attachment) {
    header('HTTP/1.0 404 Not Found');
    die('Attachment not found');
}

// Check permissions
$userRole = $_SESSION['role'] ?? 'user';
if ($userRole === 'user' && $attachment['user_id'] != $_SESSION['user_id']) {
    header('HTTP/1.0 403 Forbidden');
    die('Access denied');
}
// Admins and subadmins can view all attachments

// Get file path
$filePath = $attachment['file_path'];

// Remove any leading slashes or ../
$filePath = ltrim($filePath, '/');
$filePath = str_replace('../', '', $filePath);

// Try different path combinations
$possiblePaths = [
    __DIR__ . '/' . $filePath,
    __DIR__ . '/../' . $filePath,
    $filePath,
    './' . $filePath,
    '../' . $filePath
];

$actualFilePath = null;
foreach ($possiblePaths as $path) {
    if (file_exists($path) && is_file($path)) {
        $actualFilePath = $path;
        break;
    }
}

if (!$actualFilePath) {
    // Log error for debugging
    error_log("Image file not found for attachment ID: $attachmentId. Tried paths: " . implode(', ', $possiblePaths));
    header('HTTP/1.0 404 Not Found');
    die('File not found on server');
}

// Get file info
$fileName = $attachment['file_name'];
$fileSize = filesize($actualFilePath);
$fileType = $attachment['file_type'];

// If thumbnail requested and it's an image, create thumbnail
if ($isThumbnail && strpos($fileType, 'image/') === 0) {
    serveImageThumbnail($actualFilePath, $fileType);
    exit;
}

// Set appropriate headers
if ($isDownload) {
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
} else {
    header('Content-Type: ' . $fileType);
    header('Content-Disposition: inline; filename="' . $fileName . '"');
}

header('Content-Length: ' . $fileSize);
header('Cache-Control: private, max-age=3600');
header('Pragma: private');
header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 3600) . ' GMT');

// Prevent output buffering issues
if (ob_get_level()) {
    ob_end_clean();
}

// Output file content
readfile($actualFilePath);
exit;

/**
 * Serve a thumbnail version of the image
 */
function serveImageThumbnail($filePath, $mimeType) {
    $maxWidth = 150;
    $maxHeight = 150;
    
    // Get image info
    list($width, $height, $type) = getimagesize($filePath);
    
    // Calculate new dimensions
    $ratio = min($maxWidth / $width, $maxHeight / $height);
    $newWidth = round($width * $ratio);
    $newHeight = round($height * $ratio);
    
    // Create image resource based on type
    switch ($type) {
        case IMAGETYPE_JPEG:
            $source = imagecreatefromjpeg($filePath);
            break;
        case IMAGETYPE_PNG:
            $source = imagecreatefrompng($filePath);
            break;
        case IMAGETYPE_GIF:
            $source = imagecreatefromgif($filePath);
            break;
        default:
            // If can't create thumbnail, serve original
            header('Content-Type: ' . $mimeType);
            readfile($filePath);
            return;
    }
    
    // Create thumbnail
    $thumb = imagecreatetruecolor($newWidth, $newHeight);
    
    // Preserve transparency for PNG and GIF
    if ($type == IMAGETYPE_PNG || $type == IMAGETYPE_GIF) {
        imagecolortransparent($thumb, imagecolorallocatealpha($thumb, 0, 0, 0, 127));
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
    }
    
    // Resize image
    imagecopyresampled($thumb, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
    
    // Output thumbnail
    header('Content-Type: ' . $mimeType);
    header('Cache-Control: private, max-age=86400');
    
    switch ($type) {
        case IMAGETYPE_JPEG:
            imagejpeg($thumb, null, 85);
            break;
        case IMAGETYPE_PNG:
            imagepng($thumb, null, 8);
            break;
        case IMAGETYPE_GIF:
            imagegif($thumb);
            break;
    }
    
    // Clean up
    imagedestroy($source);
    imagedestroy($thumb);
}
?>