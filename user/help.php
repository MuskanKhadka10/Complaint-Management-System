<?php
// user/help.php

require_once '../config/database.php';
require_once '../classes/Auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Check if user is logged in
$auth->requireLogin();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Help & Support - CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/user-style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <h1 class="page-title">Help & Support</h1>
            
            <!-- FAQ Section -->
            <div class="content-card">
                <h2>Frequently Asked Questions</h2>
                
                <div class="faq-item">
                    <h3 class="faq-question">How do I submit a complaint?</h3>
                    <div class="faq-answer">
                        <p>To submit a complaint:</p>
                        <ol>
                            <li>Click on "New Complaint" in the navigation menu</li>
                            <li>Fill in the complaint title and select a category</li>
                            <li>Provide detailed description of your issue</li>
                            <li>Attach any supporting documents (optional)</li>
                            <li>Click "Submit Complaint"</li>
                        </ol>
                    </div>
                </div>
                
                <div class="faq-item">
                    <h3 class="faq-question">What are the complaint statuses?</h3>
                    <div class="faq-answer">
                        <p>Complaints can have three statuses:</p>
                        <ul>
                            <li><strong>Unresolved:</strong> Your complaint has been submitted and is waiting for review</li>
                            <li><strong>Work in Progress:</strong> An administrator is actively working on your complaint</li>
                            <li><strong>Resolved:</strong> Your complaint has been addressed and closed</li>
                        </ul>
                    </div>
                </div>
                
                <div class="faq-item">
                    <h3 class="faq-question">How can I provide feedback?</h3>
                    <div class="faq-answer">
                        <p>Once your complaint is resolved, you can provide feedback:</p>
                        <ol>
                            <li>Go to your Dashboard</li>
                            <li>Find the resolved complaint</li>
                            <li>Click the "Feedback" button</li>
                            <li>Rate your experience and provide comments</li>
                        </ol>
                    </div>
                </div>
                
                <div class="faq-item">
                    <h3 class="faq-question">Can I edit or delete my complaint?</h3>
                    <div class="faq-answer">
                        <p>Once submitted, complaints cannot be edited or deleted to maintain system integrity. If you need to provide additional information, please contact the administrator handling your case.</p>
                    </div>
                </div>
            </div>
            
            <!-- Contact Support -->
            <div class="content-card">
                <h2>Contact Support</h2>
                <div class="support-options">
                    <div class="support-item">
                        <span class="support-icon">📧</span>
                        <h3>Email Support</h3>
                        <p>Send us an email at</p>
                        <a href="mailto:support@cms.com">support@cms.com</a>
                    </div>
                    
                    <div class="support-item">
                        <span class="support-icon">📞</span>
                        <h3>Phone Support</h3>
                        <p>Call us during business hours</p>
                        <a href="tel:+1234567890">+1 (234) 567-890</a>
                    </div>
                    
                    <div class="support-item">
                        <span class="support-icon">💬</span>
                        <h3>Live Chat</h3>
                        <p>Available Mon-Fri, 9 AM - 5 PM</p>
                        <button class="btn btn-primary" onclick="alert('Live chat feature coming soon!')">Start Chat</button>
                    </div>
                </div>
            </div>
            
            <!-- Quick Links -->
            <div class="content-card">
                <h2>Quick Links</h2>
                <div class="quick-links">
                    <a href="new-complaint.php" class="quick-link">
                        <span class="link-icon">➕</span>
                        <span>Submit New Complaint</span>
                    </a>
                    <a href="dashboard.php" class="quick-link">
                        <span class="link-icon">📊</span>
                        <span>View My Complaints</span>
                    </a>
                    <a href="profile.php" class="quick-link">
                        <span class="link-icon">👤</span>
                        <span>Update Profile</span>
                    </a>
                    <a href="notifications.php" class="quick-link">
                        <span class="link-icon">🔔</span>
                        <span>Check Notifications</span>
                    </a>
                </div>
            </div>
        </main>
    </div>
    
    <style>
        .faq-item {
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .faq-item:last-child {
            border-bottom: none;
        }
        
        .faq-question {
            color: var(--primary-color);
            margin-bottom: 0.75rem;
            cursor: pointer;
        }
        
        .faq-answer {
            color: var(--text-secondary);
            line-height: 1.6;
        }
        
        .faq-answer ol,
        .faq-answer ul {
            margin-left: 1.5rem;
            margin-top: 0.5rem;
        }
        
        .support-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: 1.5rem;
        }
        
        .support-item {
            text-align: center;
            padding: 2rem;
            background: var(--bg-primary);
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        
        .support-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .support-icon {
            font-size: 3rem;
            display: block;
            margin-bottom: 1rem;
        }
        
        .support-item h3 {
            margin-bottom: 0.5rem;
            color: var(--text-primary);
        }
        
        .support-item p {
            color: var(--text-secondary);
            margin-bottom: 0.5rem;
        }
        
        .support-item a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }
        
        .support-item a:hover {
            text-decoration: underline;
        }
        
        .quick-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .quick-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem;
            background: var(--bg-primary);
            border-radius: 8px;
            text-decoration: none;
            color: var(--text-primary);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .quick-link:hover {
            background: white;
            border-color: var(--primary-color);
            color: var(--primary-color);
        }
        
        .link-icon {
            font-size: 1.25rem;
        }
        
        @media (max-width: 768px) {
            .support-options {
                grid-template-columns: 1fr;
            }
            
            .quick-links {
                grid-template-columns: 1fr;
            }
        }
    </style>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>