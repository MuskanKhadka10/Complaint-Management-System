<?php
// view-attachment.php - Place this in the root directory

require_once 'config/database.php';
require_once 'classes/Auth.php';

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
$auth = new Auth(null);
if (!$auth->isLoggedIn()) {
    http_response_code(403);
    die('Access denied. Please login to view attachments.');
}

// Get the file path from query parameter
$file = $_GET['file'] ?? '';

// Security: Prevent directory traversal attacks
$file = str_replace(['../', '..\\'], '', $file);

// Construct full file path
$filepath = __DIR__ . '/' . $file;

// Check if file exists and is within uploads directory
if (!file_exists($filepath) || !str_starts_with(realpath($filepath), realpath(__DIR__ . '/uploads/'))) {
    http_response_code(404);
    die('File not found.');
}

// Get file info
$filename = basename($filepath);
$filesize = filesize($filepath);
$file_extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

// Set appropriate headers based on file type
$content_types = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
];

$content_type = $content_types[$file_extension] ?? 'application/octet-stream';

// Send headers
header('Content-Type: ' . $content_type);
header('Content-Length: ' . $filesize);
header('Content-Disposition: inline; filename="' . $filename . '"');
header('Cache-Control: private, max-age=3600');

// Output file
readfile($filepath);
exit();
?>