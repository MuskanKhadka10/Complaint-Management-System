<?php
// user/change-password.php

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/User.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$user = new User($db);

// Check if user is logged in
$auth->requireLogin();

$success = '';
$error = '';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'All fields are required.';
    } elseif (strlen($new_password) < 6) {
        $error = 'New password must be at least 6 characters long.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New passwords do not match.';
    } elseif ($current_password === $new_password) {
        $error = 'New password must be different from current password.';
    } else {
        // Verify current password using User class method
        if (!$user->verifyPassword($_SESSION['user_id'], $current_password)) {
            $error = 'Current password is incorrect.';
        } else {
            // Update password using User class method
            if ($user->updatePassword($_SESSION['user_id'], $new_password)) {
                $success = 'Password changed successfully! You can now use your new password to login.';
            } else {
                $error = 'Error updating password. Please try again.';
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
    <title>Change Password - CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/user-style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="password-wrapper">
                <div class="password-container">
                    <!-- Header -->
                    <div class="password-header">
                        <div class="header-icon">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </div>
                        <h1>Change Password</h1>
                        <p>Ensure your account is using a long, random password to stay secure.</p>
                    </div>

                    <?php if ($success): ?>
                        <div class="alert-box success">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                <polyline points="22 4 12 14.01 9 11.01"></polyline>
                            </svg>
                            <span><?php echo $success; ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert-box error">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="8" x2="12" y2="12"></line>
                                <line x1="12" y1="16" x2="12.01" y2="16"></line>
                            </svg>
                            <span><?php echo $error; ?></span>
                        </div>
                    <?php endif; ?>

                    <!-- Password Form -->
                    <form method="POST" action="" class="password-form">
                        <div class="form-field">
                            <label for="current_password">Current Password</label>
                            <div class="input-wrapper">
                                <input type="password" 
                                       id="current_password" 
                                       name="current_password" 
                                       required
                                       autocomplete="current-password">
                                <button type="button" class="toggle-password" onclick="togglePassword('current_password')">
                                    <svg class="eye-open" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                    <svg class="eye-closed" style="display: none;" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                        <line x1="1" y1="1" x2="23" y2="23"></line>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        
                        <div class="form-field">
                            <label for="new_password">New Password</label>
                            <div class="input-wrapper">
                                <input type="password" 
                                       id="new_password" 
                                       name="new_password" 
                                       required
                                       autocomplete="new-password">
                                <button type="button" class="toggle-password" onclick="togglePassword('new_password')">
                                    <svg class="eye-open" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                    <svg class="eye-closed" style="display: none;" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                        <line x1="1" y1="1" x2="23" y2="23"></line>
                                    </svg>
                                </button>
                            </div>
                            <div class="password-strength">
                                <div class="strength-meter">
                                    <div class="strength-meter-fill" id="strengthMeter"></div>
                                </div>
                                <span class="strength-text" id="strengthText">Enter a password</span>
                            </div>
                        </div>
                        
                        <div class="form-field">
                            <label for="confirm_password">Confirm New Password</label>
                            <div class="input-wrapper">
                                <input type="password" 
                                       id="confirm_password" 
                                       name="confirm_password" 
                                       required
                                       autocomplete="new-password">
                                <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">
                                    <svg class="eye-open" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                    <svg class="eye-closed" style="display: none;" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                        <line x1="1" y1="1" x2="23" y2="23"></line>
                                    </svg>
                                </button>
                            </div>
                            <div class="match-indicator" id="matchIndicator"></div>
                        </div>

                        <!-- Password Requirements -->
                        <div class="requirements-card">
                            <h3>Password Requirements</h3>
                            <div class="requirement-list">
                                <div class="requirement" id="req-length">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                    <span>At least 6 characters</span>
                                </div>
                                <div class="requirement" id="req-letter">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                    <span>Contains letters</span>
                                </div>
                                <div class="requirement" id="req-number">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                    <span>Contains numbers (recommended)</span>
                                </div>
                                <div class="requirement" id="req-different">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                    <span>Different from current password</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn-submit">Change Password</button>
                            <a href="profile.php" class="btn-cancel">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    
    <style>
        * {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        .main-content {
            background: #f5f7fa;
            min-height: calc(100vh - 70px);
        }

        .password-wrapper {
            max-width: 600px;
            margin: 0 auto;
            padding: 2rem;
        }

        .password-container {
            background: white;
            border-radius: 16px;
            padding: 2.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        /* Header */
        .password-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .header-icon {
            display: inline-flex;
            padding: 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 16px;
            margin-bottom: 1.5rem;
            color: white;
        }

        .password-header h1 {
            margin: 0 0 0.5rem 0;
            font-size: 1.875rem;
            font-weight: 700;
            color: #111827;
        }

        .password-header p {
            margin: 0;
            color: #6b7280;
            font-size: 0.95rem;
        }

        /* Alert Boxes */
        .alert-box {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
        }

        .alert-box.success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .alert-box.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        /* Form Styles */
        .password-form {
            margin-top: 2rem;
        }

        .form-field {
            margin-bottom: 1.5rem;
        }

        .form-field label {
            display: block;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
            font-weight: 500;
            color: #374151;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper input {
            width: 100%;
            padding: 0.75rem 3rem 0.75rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 0.95rem;
            transition: all 0.2s;
            background: white;
        }

        .input-wrapper input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .toggle-password {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #9ca3af;
            cursor: pointer;
            padding: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.2s;
        }

        .toggle-password:hover {
            color: #6b7280;
        }

        /* Password Strength */
        .password-strength {
            margin-top: 0.5rem;
        }

        .strength-meter {
            height: 4px;
            background: #e5e7eb;
            border-radius: 2px;
            overflow: hidden;
            margin-bottom: 0.5rem;
        }

        .strength-meter-fill {
            height: 100%;
            width: 0%;
            border-radius: 2px;
            transition: all 0.3s;
        }

        .strength-text {
            font-size: 0.75rem;
            color: #9ca3af;
        }

        /* Match Indicator */
        .match-indicator {
            margin-top: 0.5rem;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .match-indicator.match {
            color: #10b981;
        }

        .match-indicator.no-match {
            color: #ef4444;
        }

        /* Requirements Card */
        .requirements-card {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1.25rem;
            margin-bottom: 2rem;
        }

        .requirements-card h3 {
            margin: 0 0 1rem 0;
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
        }

        .requirement-list {
            display: grid;
            gap: 0.75rem;
        }

        .requirement {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.813rem;
            color: #9ca3af;
        }

        .requirement svg {
            color: #d1d5db;
            flex-shrink: 0;
        }

        .requirement.met {
            color: #065f46;
        }

        .requirement.met svg {
            color: #10b981;
        }

        /* Form Actions */
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn-submit, .btn-cancel {
            flex: 1;
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            font-weight: 500;
            font-size: 0.95rem;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            text-align: center;
            text-decoration: none;
        }

        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-submit:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .btn-cancel {
            background: white;
            color: #6b7280;
            border: 2px solid #e5e7eb;
        }

        .btn-cancel:hover {
            background: #f9fafb;
            border-color: #d1d5db;
        }

        /* Responsive */
        @media (max-width: 640px) {
            .password-wrapper {
                padding: 1rem;
            }

            .password-container {
                padding: 1.5rem;
            }

            .password-header h1 {
                font-size: 1.5rem;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn-submit, .btn-cancel {
                width: 100%;
            }
        }
    </style>
    
    <script>
        function togglePassword(fieldId) {
            const input = document.getElementById(fieldId);
            const button = input.nextElementSibling;
            const eyeOpen = button.querySelector('.eye-open');
            const eyeClosed = button.querySelector('.eye-closed');
            
            if (input.type === 'password') {
                input.type = 'text';
                eyeOpen.style.display = 'none';
                eyeClosed.style.display = 'block';
            } else {
                input.type = 'password';
                eyeOpen.style.display = 'block';
                eyeClosed.style.display = 'none';
            }
        }

        // Password strength checker
        const newPasswordInput = document.getElementById('new_password');
        const currentPasswordInput = document.getElementById('current_password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const strengthMeter = document.getElementById('strengthMeter');
        const strengthText = document.getElementById('strengthText');
        const matchIndicator = document.getElementById('matchIndicator');

        // Requirements
        const reqLength = document.getElementById('req-length');
        const reqLetter = document.getElementById('req-letter');
        const reqNumber = document.getElementById('req-number');
        const reqDifferent = document.getElementById('req-different');

        newPasswordInput.addEventListener('input', checkPasswordStrength);
        currentPasswordInput.addEventListener('input', checkDifferent);
        confirmPasswordInput.addEventListener('input', checkPasswordMatch);

        function checkPasswordStrength() {
            const password = newPasswordInput.value;
            let strength = 0;
            let strengthLabel = 'Enter a password';
            let strengthColor = '#e5e7eb';

            // Check length
            if (password.length >= 6) {
                strength += 25;
                reqLength.classList.add('met');
            } else {
                reqLength.classList.remove('met');
            }

            // Check for letters
            if (/[a-zA-Z]/.test(password)) {
                strength += 25;
                reqLetter.classList.add('met');
            } else {
                reqLetter.classList.remove('met');
            }

            // Check for numbers
            if (/[0-9]/.test(password)) {
                strength += 25;
                reqNumber.classList.add('met');
            } else {
                reqNumber.classList.remove('met');
            }

            // Check for special characters
            if (/[^a-zA-Z0-9]/.test(password)) {
                strength += 25;
            }

            // Set strength label and color
            if (password.length === 0) {
                strengthLabel = 'Enter a password';
                strengthColor = '#e5e7eb';
            } else if (strength <= 25) {
                strengthLabel = 'Weak password';
                strengthColor = '#ef4444';
            } else if (strength <= 50) {
                strengthLabel = 'Fair password';
                strengthColor = '#f59e0b';
            } else if (strength <= 75) {
                strengthLabel = 'Good password';
                strengthColor = '#10b981';
            } else {
                strengthLabel = 'Strong password';
                strengthColor = '#10b981';
            }

            strengthMeter.style.width = strength + '%';
            strengthMeter.style.background = strengthColor;
            strengthText.textContent = strengthLabel;
            strengthText.style.color = strengthColor === '#e5e7eb' ? '#9ca3af' : strengthColor;

            checkDifferent();
            checkPasswordMatch();
        }

        function checkDifferent() {
            const current = currentPasswordInput.value;
            const newPass = newPasswordInput.value;

            if (newPass.length > 0 && current.length > 0 && current !== newPass) {
                reqDifferent.classList.add('met');
            } else {
                reqDifferent.classList.remove('met');
            }
        }

        function checkPasswordMatch() {
            const newPass = newPasswordInput.value;
            const confirmPass = confirmPasswordInput.value;

            if (confirmPass.length === 0) {
                matchIndicator.textContent = '';
                matchIndicator.className = 'match-indicator';
            } else if (newPass === confirmPass) {
                matchIndicator.textContent = '✓ Passwords match';
                matchIndicator.className = 'match-indicator match';
            } else {
                matchIndicator.textContent = '✗ Passwords do not match';
                matchIndicator.className = 'match-indicator no-match';
            }
        }
    </script>
</body>
</html>