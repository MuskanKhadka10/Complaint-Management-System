<?php
// index.php - Updated with Whistleblowing anonymous access

// Initialize rule engine on application start
require_once 'init/initialize-rule-engine.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is already logged in and redirect accordingly
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    if (isset($_SESSION['user_role'])) {
        if ($_SESSION['user_role'] === 'admin') {
            header("Location: admin/dashboard.php");
            exit();
        } else if ($_SESSION['user_role'] === 'subadmin') {
            header("Location: subadmin/dashboard.php");
            exit();
        } else if ($_SESSION['user_role'] === 'user') {
            header("Location: user/dashboard.php");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complaint Management System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .container {
            text-align: center;
            background: white;
            padding: 3rem;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            max-width: 900px;
            width: 90%;
        }
        
        .logo {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        h1 {
            color: #333;
            margin-bottom: 0.5rem;
            font-size: 2.5rem;
        }
        
        .subtitle {
            color: #666;
            margin-bottom: 3rem;
            font-size: 1.1rem;
        }
        
        .login-options {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .login-card {
            background: #f8f9fa;
            padding: 2rem;
            border-radius: 15px;
            transition: all 0.3s ease;
            text-decoration: none;
            color: #333;
            border: 2px solid transparent;
        }
        
        .login-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        .login-card.admin:hover {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            border-color: #1e3c72;
        }
        
        .login-card.subadmin:hover {
            background: linear-gradient(135deg, #00b4db 0%, #0083b0 100%);
            color: white;
            border-color: #0083b0;
        }
        
        .login-card.user:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-color: #667eea;
        }
        
        .card-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .card-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .card-description {
            font-size: 0.95rem;
            opacity: 0.8;
        }
        
        /* Whistleblowing Section - Compact but Impactful */
        .whistleblowing-section {
            margin-top: 2.5rem;
            padding-top: 2rem;
            border-top: 1px solid #e5e7eb;
        }
        
        .wb-card {
            background: linear-gradient(135deg, #991b1b 0%, #7f1d1d 100%);
            color: white;
            padding: 1.25rem 2rem;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.3s ease;
            text-decoration: none;
            box-shadow: 0 4px 15px rgba(153, 27, 27, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        .wb-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            transform: translateX(-100%);
            transition: transform 0.5s ease;
        }
        
        .wb-card:hover::before {
            transform: translateX(100%);
        }
        
        .wb-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(153, 27, 27, 0.4);
        }
        
        .wb-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .wb-icon {
            width: 50px;
            height: 50px;
            background: rgba(255,255,255,0.15);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
        }
        
        .wb-text {
            text-align: left;
        }
        
        .wb-title {
            font-size: 1.15rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            margin-bottom: 0.15rem;
        }
        
        .wb-subtitle {
            font-size: 0.85rem;
            opacity: 0.9;
        }
        
        .wb-badges {
            display: flex;
            gap: 0.5rem;
            flex-shrink: 0;
        }
        
        .wb-badge {
            background: rgba(255,255,255,0.2);
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.25rem;
            backdrop-filter: blur(10px);
        }
        
        .wb-arrow {
            font-size: 1.25rem;
            opacity: 0.8;
            transition: transform 0.3s ease;
        }
        
        .wb-card:hover .wb-arrow {
            transform: translateX(5px);
        }
        
        @media (max-width: 768px) {
            .login-options {
                grid-template-columns: 1fr;
            }
            
            h1 {
                font-size: 2rem;
            }
            
            .wb-card {
                flex-direction: column;
                gap: 1rem;
                padding: 1.5rem;
            }
            
            .wb-left {
                flex-direction: column;
                text-align: center;
            }
            
            .wb-text {
                text-align: center;
            }
            
            .wb-badges {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .wb-arrow {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo"></div>
        <h1>Complaint Management System</h1>
        <p class="subtitle">Select your login type to continue</p>
        
        <div class="login-options">
            <a href="admin-login.php" class="login-card admin">
                <div class="card-icon">👨‍💼</div>
                <div class="card-title">Admin Login</div>
                <div class="card-description">For system administrators and managers</div>
            </a>
            
            <a href="subadmin-login.php" class="login-card subadmin">
                <div class="card-icon">👥</div>
                <div class="card-title">Sub-Admin Login</div>
                <div class="card-description">For department heads and supervisors</div>
            </a>
            
            <a href="user-login.php" class="login-card user">
                <div class="card-icon">👤</div>
                <div class="card-title">User Login</div>
                <div class="card-description">For employees to submit and track complaints</div>
            </a>
        </div>
        
        <!-- Whistleblowing Section - Compact & Important -->
        <div class="whistleblowing-section">
            <a href="whistleblowing/index.php" class="wb-card">
                <div class="wb-left">
                    <div class="wb-icon">🔒</div>
                    <div class="wb-text">
                        <div class="wb-title">ANONYMOUS WHISTLEBLOWING PORTAL</div>
                        <div class="wb-subtitle">Report concerns safely • No login required • Protected identity</div>
                    </div>
                </div>
                <div class="wb-badges">
                    <div class="wb-badge"> Encrypted</div>
                    <div class="wb-badge"> Anonymous</div>
                    <div class="wb-arrow">→</div>
                </div>
            </a>
        </div>
    </div>
</body>
</html>