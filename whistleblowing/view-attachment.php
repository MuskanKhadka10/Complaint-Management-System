<?php
// whistleblowing/view-attachment.php
// Securely serve encrypted attachments

require_once 'classes/Whistleblowing.php';
require_once 'classes/Encryption.php';
require_once 'classes/SecureDatabase.php';

// Get parameters
$reportId = $_GET['report_id'] ?? '';
$accessCode = $_GET['access_code'] ?? '';
$attachmentId = $_GET['id'] ?? '';

if (empty($reportId) || empty($accessCode) || empty($attachmentId)) {
    http_response_code(403);
    die('Access denied');
}

$encryption = new Encryption();
$secureDb = new SecureDatabase();
$conn = $secureDb->getConnection();

// Verify access code
$query = "SELECT access_code FROM whistleblowing_reports WHERE report_id = :report_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':report_id', $reportId);
$stmt->execute();

if ($stmt->rowCount() === 0) {
    http_response_code(404);
    die('Report not found');
}

$report = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$encryption->verifyAccessCode($accessCode, $report['access_code'])) {
    http_response_code(403);
    die('Invalid access code');
}

// Get attachment details
$query = "SELECT * FROM whistleblowing_attachments WHERE id = :id AND report_id = :report_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id', $attachmentId);
$stmt->bindParam(':report_id', $reportId);
$stmt->execute();

if ($stmt->rowCount() === 0) {
    http_response_code(404);
    die('Attachment not found');
}

$attachment = $stmt->fetch(PDO::FETCH_ASSOC);

// Decrypt file path and name
$filePath = $encryption->decrypt($attachment['file_path_encrypted']);
$fileName = $encryption->decrypt($attachment['file_name_encrypted']);

// Full path to encrypted file - it's in whistleblowing/uploads/
$fullPath = __DIR__ . '/' . $filePath;

if (!file_exists($fullPath)) {
    error_log("File not found: " . $fullPath);
    http_response_code(404);
    die('File not found on server');
}

// Read and decrypt file
$encryptedContent = file_get_contents($fullPath);
$decryptedContent = $encryption->decrypt($encryptedContent);

if ($decryptedContent === false || $decryptedContent === null) {
    error_log("Failed to decrypt file: " . $fullPath);
    http_response_code(500);
    die('Failed to decrypt file');
}

// Determine content type
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_buffer($finfo, $decryptedContent);
finfo_close($finfo);

// Use detected MIME type or fall back to stored type
$contentType = $mimeType ?: $attachment['mime_type'];

// Send headers
header('Content-Type: ' . $contentType);
header('Content-Length: ' . strlen($decryptedContent));
header('Cache-Control: no-cache, must-revalidate');

// For images, display inline; for others, download
if (strpos($contentType, 'image/') === 0) {
    header('Content-Disposition: inline; filename="' . $fileName . '"');
} else {
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
}

// Output content
echo $decryptedContent;
exit();
?>