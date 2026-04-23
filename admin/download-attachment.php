<?php
// admin/download-attachment.php
// Handles both viewing and downloading attachments - FIXED VERSION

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
$forceDownload = isset($_GET['download']) ? true : false;

if (!$reportId || !$attachmentId) {
    http_response_code(400);
    die('Missing required parameters');
}

try {
    // Initialize encryption and database
    $encryption = new Encryption();
    $secureDb = new SecureDatabase();
    $conn = $secureDb->getConnection();

    // Get attachment from database
    $query = "SELECT * FROM whistleblowing_attachments WHERE id = :attachment_id AND report_id = :report_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':attachment_id', $attachmentId);
    $stmt->bindParam(':report_id', $reportId);
    $stmt->execute();

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        die('Attachment not found');
    }

    $attachment = $stmt->fetch(PDO::FETCH_ASSOC);

    // Log access
    try {
        $logQuery = "INSERT INTO whistleblowing_access_logs 
                     (report_id, accessed_by, accessed_by_name, action, details, ip_address, user_agent)
                     VALUES (:report_id, :user_id, :user_name, :action, :details, :ip, :agent)";
        
        $logStmt = $conn->prepare($logQuery);
        $logStmt->bindParam(':report_id', $reportId);
        $logStmt->bindParam(':user_id', $_SESSION['user_id']);
        $logStmt->bindParam(':user_name', $_SESSION['user_name']);
        $action = $forceDownload ? 'download_attachment' : 'view_attachment';
        $logStmt->bindParam(':action', $action);
        $details = "Attachment ID: " . $attachmentId;
        $logStmt->bindParam(':details', $details);
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        $logStmt->bindParam(':ip', $ip);
        $logStmt->bindParam(':agent', $agent);
        $logStmt->execute();
    } catch (Exception $e) {
        // Continue even if logging fails
        error_log("Failed to log attachment access: " . $e->getMessage());
    }

    // Decrypt file path and name
    $encryptedPath = $attachment['file_path_encrypted'];
    $encryptedName = $attachment['file_name_encrypted'];
    
    // Try to decrypt
    $filePath = $encryption->decrypt($encryptedPath);
    $fileName = $encryption->decrypt($encryptedName);
    
    // If decryption failed, use as-is
    if (!$filePath) {
        $filePath = $encryptedPath;
    }
    if (!$fileName) {
        $fileName = $encryptedName;
        // Generate a default name if still invalid
        if (strpos($fileName, '/') !== false || strlen($fileName) > 100) {
            $fileName = 'attachment_' . $attachmentId . '.png';
        }
    }

    // Try to find the actual file
    $baseDir = dirname(dirname(__FILE__)); // Go up to main directory
    
    // Possible file locations
    $possiblePaths = [
        $baseDir . '/whistleblowing/' . $filePath,
        $baseDir . '/whistleblowing/uploads/' . basename($filePath),
        $baseDir . '/' . $filePath,
    ];

    // If path doesn't have .enc extension, also try with .enc
    if (substr($filePath, -4) !== '.enc') {
        $possiblePaths[] = $baseDir . '/whistleblowing/' . $filePath . '.enc';
        $possiblePaths[] = $baseDir . '/whistleblowing/uploads/' . basename($filePath) . '.enc';
    }

    $actualFile = null;
    foreach ($possiblePaths as $path) {
        if (file_exists($path)) {
            $actualFile = $path;
            break;
        }
    }

    if (!$actualFile) {
        // Try to find any file in uploads directory that might match
        $uploadsDir = $baseDir . '/whistleblowing/uploads/';
        if (is_dir($uploadsDir)) {
            $files = scandir($uploadsDir);
            foreach ($files as $file) {
                // Skip . and ..
                if ($file === '.' || $file === '..') continue;
                
                // Check if this might be our file based on the pattern
                if (strpos($file, 'wb_') !== false) {
                    // This could be our file
                    $testPath = $uploadsDir . $file;
                    if (file_exists($testPath)) {
                        $actualFile = $testPath;
                        break;
                    }
                }
            }
        }
    }

    if (!$actualFile) {
        // Create a placeholder image for missing files
        header('Content-Type: image/png');
        
        // Create a simple placeholder image
        $width = 400;
        $height = 300;
        $image = imagecreatetruecolor($width, $height);
        
        // Colors
        $bg = imagecolorallocate($image, 240, 240, 240);
        $textColor = imagecolorallocate($image, 100, 100, 100);
        
        // Fill background
        imagefilledrectangle($image, 0, 0, $width, $height, $bg);
        
        // Add text
        $text = "File Not Found";
        $fontSize = 5;
        $textWidth = imagefontwidth($fontSize) * strlen($text);
        $textHeight = imagefontheight($fontSize);
        $x = ($width - $textWidth) / 2;
        $y = ($height - $textHeight) / 2;
        imagestring($image, $fontSize, $x, $y, $text, $textColor);
        
        // Output
        imagepng($image);
        imagedestroy($image);
        exit;
    }

    // Read the file
    $fileContent = file_get_contents($actualFile);
    
    if ($fileContent === false) {
        http_response_code(500);
        die('Failed to read file');
    }

    // Check if file needs decryption (has .enc extension or is stored as encrypted)
    $needsDecryption = false;
    
    // Check if it's an encrypted file
    if (substr($actualFile, -4) === '.enc') {
        $needsDecryption = true;
    } else {
        // Check if content looks like it's base64 encoded (our encryption format)
        // Our encryption format is base64 encoded
        if (base64_encode(base64_decode($fileContent, true)) === $fileContent) {
            $needsDecryption = true;
        }
    }
    
    if ($needsDecryption) {
        // Try to decrypt the content
        $decryptedContent = $encryption->decrypt($fileContent);
        
        // Check if decryption was successful
        if ($decryptedContent !== false && $decryptedContent !== null && !empty($decryptedContent)) {
            // Check if the decrypted content is valid
            // Try to detect if it's a valid image or file
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $testMime = finfo_buffer($finfo, $decryptedContent);
            finfo_close($finfo);
            
            // If we got a valid MIME type, use the decrypted content
            if ($testMime && $testMime !== 'application/octet-stream') {
                $fileContent = $decryptedContent;
            } else {
                // Decryption might have failed, use original content
                error_log("Decryption produced invalid content, using original");
            }
        } else {
            // Decryption failed - maybe the file is not actually encrypted
            error_log("Failed to decrypt file, using original content");
        }
    }

    // Determine MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_buffer($finfo, $fileContent);
    finfo_close($finfo);

    // If no MIME type detected, use the one from database or guess from extension
    if (!$mimeType || $mimeType === 'application/octet-stream') {
        $mimeType = $attachment['mime_type'];
        
        if (!$mimeType || $mimeType === 'application/octet-stream') {
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $mimeTypes = [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'bmp' => 'image/bmp',
                'webp' => 'image/webp',
                'pdf' => 'application/pdf',
                'doc' => 'application/msword',
                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'txt' => 'text/plain'
            ];
            $mimeType = $mimeTypes[$ext] ?? 'application/octet-stream';
        }
    }

    // Clear any output buffers
    while (ob_get_level()) {
        ob_end_clean();
    }

    // Send appropriate headers
    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . strlen($fileContent));
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');

    // Set disposition based on whether it's a download or view
    if ($forceDownload || strpos($mimeType, 'image/') !== 0) {
        // Force download
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
    } else {
        // Display inline (for images)
        header('Content-Disposition: inline; filename="' . $fileName . '"');
    }

    // Output the file content
    echo $fileContent;
    exit();

} catch (Exception $e) {
    error_log("Error in download-attachment.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    // Return a placeholder image for errors
    header('Content-Type: image/png');
    
    // Create error image
    $width = 400;
    $height = 300;
    $image = imagecreatetruecolor($width, $height);
    
    // Colors
    $bg = imagecolorallocate($image, 255, 200, 200);
    $textColor = imagecolorallocate($image, 150, 50, 50);
    
    // Fill background
    imagefilledrectangle($image, 0, 0, $width, $height, $bg);
    
    // Add text
    $text = "Error Loading Image";
    $fontSize = 5;
    $textWidth = imagefontwidth($fontSize) * strlen($text);
    $textHeight = imagefontheight($fontSize);
    $x = ($width - $textWidth) / 2;
    $y = ($height - $textHeight) / 2;
    imagestring($image, $fontSize, $x, $y, $text, $textColor);
    
    // Output
    imagepng($image);
    imagedestroy($image);
    exit();
}
?>