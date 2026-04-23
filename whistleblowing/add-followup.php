<?php
// whistleblowing/add-followup.php
// Handle follow-up message from whistleblower

require_once 'classes/Whistleblowing.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: check-status.php');
    exit();
}

$reportId = $_POST['report_id'] ?? '';
$accessCode = $_POST['access_code'] ?? '';
$message = trim($_POST['message'] ?? '');

if (empty($reportId) || empty($accessCode) || empty($message)) {
    die('Missing required information');
}

$whistleblowing = new Whistleblowing();

// Verify access
$report = $whistleblowing->getReportByAccessCode($reportId, $accessCode);

if (!$report) {
    die('Invalid report ID or access code');
}

// Add follow-up
$success = $whistleblowing->addFollowup($reportId, $message, 'whistleblower');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Follow-up Submitted</title>
    <link rel="stylesheet" href="assets/css/whistleblowing.css">
</head>
<body>
    <div style="max-width: 600px; margin: 50px auto; padding: 2rem; background: white; border-radius: 10px;">
        <?php if ($success): ?>
            <h2 style="color: #10b981;">✅ Message Sent Successfully</h2>
            <p>Your follow-up message has been added to the report.</p>
        <?php else: ?>
            <h2 style="color: #ef4444;">❌ Failed to Send Message</h2>
            <p>There was an error sending your message. Please try again.</p>
        <?php endif; ?>
        
        <form method="POST" action="check-status.php" style="margin-top: 2rem;">
            <input type="hidden" name="report_id" value="<?php echo htmlspecialchars($reportId); ?>">
            <input type="hidden" name="access_code" value="<?php echo htmlspecialchars($accessCode); ?>">
            <button type="submit" class="btn btn-primary">Back to Report</button>
        </form>
    </div>
</body>
</html>