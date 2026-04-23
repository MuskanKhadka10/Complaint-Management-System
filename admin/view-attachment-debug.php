<?php
// admin/view-attachment-debug.php
// Debug version for viewing attachments with detailed error information

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../whistleblowing/classes/Encryption.php';
require_once '../whistleblowing/classes/SecureDatabase.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Check if user is admin
$auth->requireAdmin();

// Get parameters
$reportId = $_GET['report_id'] ?? '';
$attachmentId = $_GET['attachment_id'] ?? '';
$debug = isset($_GET['debug']) ? true : false;

if (empty($reportId) || empty($attachmentId)) {
    die('Missing required parameters');
}

$encryption = new Encryption();
$secureDb = new SecureDatabase();
$conn = $secureDb->getConnection();

// Get attachment info
$query = "SELECT * FROM whistleblowing_attachments WHERE id = :id AND report_id = :report_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id', $attachmentId);
$stmt->bindParam(':report_id', $reportId);
$stmt->execute();

if ($stmt->rowCount() === 0) {
    die('Attachment not found');
}

$attachment = $stmt->fetch(PDO::FETCH_ASSOC);

// Decrypt metadata
$filePath = $encryption->decrypt($attachment['file_path_encrypted']);
$fileName = $encryption->decrypt($attachment['file_name_encrypted']);

// If decryption failed, use original values
if (!$filePath) {
    $filePath = $attachment['file_path_encrypted'];
}
if (!$fileName) {
    $fileName = $attachment['file_name_encrypted'];
}

// Try multiple path combinations
$baseDir = dirname(dirname(__FILE__));
$possiblePaths = [
    $baseDir . '/whistleblowing/' . $filePath,
    $baseDir . '/' . $filePath,
    $baseDir . '/whistleblowing/uploads/' . basename($filePath),
    dirname(__FILE__) . '/../whistleblowing/' . $filePath,
    $_SERVER['DOCUMENT_ROOT'] . '/complaint_management_system/whistleblowing/' . $filePath
];

$fullPath = null;
foreach ($possiblePaths as $path) {
    if (file_exists($path)) {
        $fullPath = $path;
        break;
    }
}

if ($debug) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Attachment Debug Information</title>
        <style>
            body { font-family: monospace; padding: 20px; }
            pre { background: #f4f4f4; padding: 15px; border-radius: 5px; }
            .success { color: green; }
            .error { color: red; }
            .warning { color: orange; }
            img { max-width: 500px; border: 2px solid #ccc; margin: 10px 0; }
        </style>
    </head>
    <body>
        <h2>Debug Information for Attachment #<?php echo htmlspecialchars($attachmentId); ?></h2>
        
        <h3>Database Information:</h3>
        <pre>
Report ID: <?php echo htmlspecialchars($reportId); ?>
Attachment ID: <?php echo htmlspecialchars($attachmentId); ?>
Stored Path (encrypted): <?php echo htmlspecialchars($attachment['file_path_encrypted']); ?>
Stored Name (encrypted): <?php echo htmlspecialchars($attachment['file_name_encrypted']); ?>
Decrypted Path: <?php echo htmlspecialchars($filePath); ?>
Decrypted Name: <?php echo htmlspecialchars($fileName); ?>
MIME Type: <?php echo htmlspecialchars($attachment['mime_type']); ?>
File Size: <?php echo $attachment['file_size']; ?> bytes
        </pre>
        
        <h3>File System Check:</h3>
        <pre>
Base Directory: <?php echo $baseDir; ?>

Checking paths:
<?php foreach ($possiblePaths as $path): ?>
  <?php echo $path; ?> [<?php echo file_exists($path) ? '<span class="success">EXISTS</span>' : '<span class="error">NOT FOUND</span>'; ?>]
<?php endforeach; ?>
        </pre>
        
        <?php if ($fullPath): ?>
            <h3 class="success">âœ“ File Found!</h3>
            <pre>
Location: <?php echo $fullPath; ?>
File Size: <?php echo filesize($fullPath); ?> bytes
Is Encrypted (.enc): <?php echo substr($fullPath, -4) === '.enc' ? 'Yes' : 'No'; ?>
            </pre>
            
            <?php
            // Try to read and decrypt
            $encryptedContent = file_get_contents($fullPath);
            $decryptedContent = null;
            
            if (substr($fullPath, -4) === '.enc') {
                $decryptedContent = $encryption->decrypt($encryptedContent);
                if ($decryptedContent) {
                    echo '<h3 class="success">âœ“ Decryption Successful!</h3>';
                    echo '<pre>Decrypted size: ' . strlen($decryptedContent) . ' bytes</pre>';
                } else {
                    echo '<h3 class="error">âœ— Decryption Failed!</h3>';
                    echo '<pre>The file appears to be encrypted but could not be decrypted.
This might be because:
1. The encryption key has changed
2. The file was not properly encrypted
3. The file is corrupted</pre>';
                }
            } else {
                $decryptedContent = $encryptedContent;
                echo '<h3 class="warning">File is not encrypted (.enc extension missing)</h3>';
            }
            
            if ($decryptedContent) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_buffer($finfo, $decryptedContent);
                finfo_close($finfo);
                
                echo '<h3>File Analysis:</h3>';
                echo '<pre>';
                echo 'Detected MIME type: ' . $mimeType . "\n";
                echo 'Content size: ' . strlen($decryptedContent) . ' bytes';
                echo '</pre>';
                
                if (strpos($mimeType, 'image/') === 0) {
                    echo '<h3>Image Preview:</h3>';
                    $dataUri = 'data:' . $mimeType . ';base64,' . base64_encode($decryptedContent);
                    echo '<img src="' . $dataUri . '" alt="Preview">';
                    
                    echo '<h3>Alternative Access Methods:</h3>';
                    echo '<p>';
                    echo '<a href="download-attachment-simple.php?report_id=' . urlencode($reportId) . '&attachment_id=' . $attachmentId . '" target="_blank">View with Simple Handler</a> | ';
                    echo '<a href="download-attachment-simple.php?report_id=' . urlencode($reportId) . '&attachment_id=' . $attachmentId . '&download=1">Force Download</a>';
                    echo '</p>';
                }
            }
            ?>
        <?php else: ?>
            <h3 class="error">âœ— File Not Found!</h3>
            <pre>
The file could not be found in any of the expected locations.
This might mean:
1. The file was deleted from the server
2. The file path in the database is incorrect
3. The uploads directory has been moved
            </pre>
            
            <h3>Checking uploads directory:</h3>
            <?php
            $uploadsDir = $baseDir . '/whistleblowing/uploads/';
            if (is_dir($uploadsDir)) {
                echo '<pre>Uploads directory exists: ' . $uploadsDir . '</pre>';
                echo '<pre>Files in uploads directory:</pre>';
                echo '<pre>';
                $files = scandir($uploadsDir);
                foreach ($files as $file) {
                    if ($file != '.' && $file != '..') {
                        echo '  - ' . $file . ' (' . filesize($uploadsDir . $file) . ' bytes)' . "\n";
                    }
                }
                echo '</pre>';
            } else {
                echo '<pre class="error">Uploads directory does not exist: ' . $uploadsDir . '</pre>';
            }
            ?>
        <?php endif; ?>
        
        <hr>
        <p><a href="whistleblowing-details.php?id=<?php echo htmlspecialchars($reportId); ?>">â† Back to Report</a></p>
    </body>
    </html>
    <?php
    exit();
}

// Normal viewing mode (non-debug)
if (!$fullPath) {
    http_response_code(404);
    die('File not found');
}

$encryptedContent = file_get_contents($fullPath);
$decryptedContent = $encryption->decrypt($encryptedContent);

// If decryption fails, try reading as unencrypted
if ($decryptedContent === false || $decryptedContent === null) {
    $decryptedContent = $encryptedContent;
}

// Detect content type
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_buffer($finfo, $decryptedContent);
finfo_close($finfo);

// Output the file
header('Content-Type: ' . $mimeType);
header('Content-Length: ' . strlen($decryptedContent));
header('Content-Disposition: inline; filename="' . $fileName . '"');

echo $decryptedContent;
exit();