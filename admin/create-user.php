<?php
// admin/create-user.php - Fixed version with working search and password toggle

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/User.php';
require_once '../classes/EmployeeDatabase.php';
require_once '../classes/Employee.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$user = new User($db);

// Check if user is admin
$auth->requireAdmin();

// Connect to employee database
$emp_database = new EmployeeDatabase();
$emp_db = $emp_database->getConnection();
$employee = new Employee($emp_db, $db);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $employee_id = trim($_POST['employee_id'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($employee_id) || empty($password)) {
        $error = 'Employee ID and password are required.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        // Fetch employee data from employee database
        $employee_data = $employee->getByEmployeeId($employee_id);
        
        if (!$employee_data) {
            $error = 'Employee not found in the employee database.';
        } elseif ($employee_data['employment_status'] !== 'Active') {
            $error = 'Cannot create account for inactive employees.';
        } elseif ($user->employeeIdExists($employee_id)) {
            $error = 'This employee already has a CMS account.';
        } else {
            // Extract full name
            $full_name = '';
            if (isset($employee_data['full_name']) && !empty($employee_data['full_name'])) {
                $full_name = $employee_data['full_name'];
            } elseif (isset($employee_data['first_name']) && isset($employee_data['last_name'])) {
                $full_name = $employee_data['first_name'] . ' ' . $employee_data['last_name'];
            }
            
            $data = [
                'name' => $full_name,
                'email' => $employee_data['email'],
                'password' => $password,
                'department' => $employee_data['department'],
                'phone' => $employee_data['phone'],
                'employee_id' => $employee_data['employee_id']
            ];
            
            if ($user->create($data)) {
                $success = 'User account created successfully!';
                // Clear form
                $_POST = [];
            } else {
                $error = 'Error creating user account. Please try again.';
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
    <title>Create User - Admin CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
    <!-- Add Font Awesome for eye icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Create New User</h1>
                <a href="users.php" class="btn btn-secondary">← Back to Users</a>
            </div>
            
            <div class="content-card">
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <strong>✓</strong> <?php echo $success; ?>
                        <div style="margin-top: 0.5rem;">
                            <a href="users.php" class="btn btn-sm btn-primary">View All Users</a>
                            <a href="create-user.php" class="btn btn-sm btn-secondary">Create Another User</a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <strong>✗</strong> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="user-form">
                    <div class="employee-lookup-section">
                        <h3>Step 1: Find Employee</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="employee_search">Search Employee *</label>
                                <div class="search-container">
                                    <input type="text" 
                                           id="employee_search" 
                                           class="form-control" 
                                           placeholder="Type employee name or ID"
                                           autocomplete="off">
                                    <div id="search-suggestions" class="search-suggestions"></div>
                                    <div id="search-status" class="search-status"></div>
                                </div>
                                <input type="hidden" 
                                       id="employee_id" 
                                       name="employee_id" 
                                       value="<?php echo htmlspecialchars($_POST['employee_id'] ?? ''); ?>">
                                <small class="form-hint">Start typing to search by name or employee ID</small>
                            </div>
                        </div>
                    </div>
                    
                    <div id="employee-info" style="display: none;">
                        <div class="employee-details-card">
                            <h4>Employee Information</h4>
                            <div class="employee-details">
                                <div class="detail-item">
                                    <span class="label">Name:</span>
                                    <span id="emp-name" class="value"></span>
                                </div>
                                <div class="detail-item">
                                    <span class="label">Employee ID:</span>
                                    <span id="emp-id" class="value"></span>
                                </div>
                                <div class="detail-item">
                                    <span class="label">Email:</span>
                                    <span id="emp-email" class="value"></span>
                                </div>
                                <div class="detail-item">
                                    <span class="label">Department:</span>
                                    <span id="emp-department" class="value"></span>
                                </div>
                                <div class="detail-item">
                                    <span class="label">Phone:</span>
                                    <span id="emp-phone" class="value"></span>
                                </div>
                                <div class="detail-item">
                                    <span class="label">Status:</span>
                                    <span id="emp-status" class="value"></span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="password-section">
                            <h3>Step 2: Set Password</h3>
                            <div class="form-group">
                                <label class="form-label" for="password">Password *</label>
                                <div class="password-input-container">
                                    <input type="password" 
                                           id="password" 
                                           name="password" 
                                           class="form-control password-field" 
                                           placeholder="Minimum 6 characters"
                                           minlength="6"
                                           required
                                           disabled>
                                    <button type="button" 
                                            class="password-toggle" 
                                            id="password-toggle"
                                            title="Show/Hide Password"
                                            disabled>
                                        <i class="fas fa-eye" id="toggle-icon"></i>
                                    </button>
                                </div>
                                <div class="password-strength" id="password-strength"></div>
                                <small class="form-hint">The employee will receive this password via email</small>
                                
                                <!-- Optional: Add password suggestions -->
                                <div class="password-suggestions" id="password-suggestions">
                                    <small>Password must:</small>
                                    <ul>
                                        <li id="length-check"><i class="fas fa-times"></i> Be at least 6 characters long</li>
                                        <li id="uppercase-check"><i class="fas fa-info-circle"></i> Include uppercase letter (recommended)</li>
                                        <li id="number-check"><i class="fas fa-info-circle"></i> Include a number (recommended)</li>
                                        <li id="special-check"><i class="fas fa-info-circle"></i> Include special character (recommended)</li>
                                    </ul>
                                </div>
                            </div>
                            
                            <!-- Optional: Generate Password Button -->
                            <div class="form-group">
                                <button type="button" 
                                        class="btn btn-sm btn-outline-secondary" 
                                        id="generate-password"
                                        disabled>
                                    <i class="fas fa-key"></i> Generate Strong Password
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary" id="create-btn" disabled>
                            <i class="fas fa-user-plus"></i> Create User Account
                        </button>
                        <button type="reset" class="btn btn-secondary" onclick="resetForm()">
                            <i class="fas fa-redo"></i> Reset Form
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="info-card">
                <h3><i class="fas fa-info-circle"></i> Important Notes:</h3>
                <ul>
                    <li>Only employees registered in the employee database can have CMS accounts</li>
                    <li>Each employee can have only one CMS account</li>
                    <li>The account will use the employee's official email from the employee database</li>
                    <li>Only active employees can have accounts created</li>
                    <li>New users will have standard user privileges by default</li>
                </ul>
            </div>
        </main>
    </div>
    
    <style>
        .user-form {
            max-width: 800px;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border: 1px solid;
        }
        
        .alert-success {
            background-color: #d1fae5;
            color: #065f46;
            border-color: #a7f3d0;
        }
        
        .alert-danger {
            background-color: #fee2e2;
            color: #991b1b;
            border-color: #fecaca;
        }
        
        .alert strong {
            font-weight: 600;
            margin-right: 0.5rem;
        }
        
        .employee-lookup-section {
            background-color: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        
        .employee-lookup-section h3 {
            margin-bottom: 1rem;
            color: var(--admin-primary);
        }
        
        .search-container {
            position: relative;
        }
        
        .search-suggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            max-height: 300px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
            margin-top: 0.25rem;
        }
        
        .search-suggestions.active {
            display: block;
        }
        
        .search-status {
            position: absolute;
            top: 50%;
            right: 10px;
            transform: translateY(-50%);
            font-size: 0.875rem;
            color: #6b7280;
        }
        
        .suggestion-item {
            padding: 0.75rem 1rem;
            cursor: pointer;
            transition: background-color 0.2s;
            border-bottom: 1px solid #f3f4f6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .suggestion-item:last-child {
            border-bottom: none;
        }
        
        .suggestion-item:hover {
            background-color: #f0f9ff;
        }
        
        .suggestion-item.has-account {
            opacity: 0.6;
            background-color: #f9fafb;
        }
        
        .suggestion-item.has-account:hover {
            background-color: #f9fafb;
        }
        
        .suggestion-item .employee-info {
            flex: 1;
        }
        
        .suggestion-item .employee-name {
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.25rem;
        }
        
        .suggestion-item .employee-details {
            font-size: 0.875rem;
            color: #6b7280;
        }
        
        .suggestion-item .account-status {
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .suggestion-item .account-exists {
            background-color: #fee2e2;
            color: #991b1b;
        }
        
        .no-results {
            padding: 1rem;
            text-align: center;
            color: #6b7280;
        }
        
        .employee-details-card {
            background-color: #e8f4fd;
            border: 1px solid #bee5eb;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        
        .employee-details-card h4 {
            margin-bottom: 1rem;
            color: #0369a1;
        }
        
        .employee-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        
        .detail-item {
            display: flex;
            gap: 0.5rem;
        }
        
        .detail-item .label {
            font-weight: 600;
            color: #6b7280;
            min-width: 100px;
        }
        
        .detail-item .value {
            color: #1f2937;
        }
        
        .password-section {
            background-color: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        
        .password-section h3 {
            margin-bottom: 1rem;
            color: var(--admin-primary);
        }
        
        /* Password input with toggle button */
        .password-input-container {
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .password-field {
            padding-right: 50px !important;
        }
        
        .password-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #6b7280;
            cursor: pointer;
            padding: 0.5rem;
            font-size: 1.1rem;
            transition: color 0.3s ease;
            z-index: 2;
        }
        
        .password-toggle:hover:not(:disabled) {
            color: #374151;
        }
        
        .password-toggle:disabled {
            cursor: not-allowed;
            opacity: 0.5;
        }
        
        .password-toggle:focus {
            outline: 2px solid #3b82f6;
            outline-offset: 2px;
            border-radius: 4px;
        }
        
        /* Password strength indicator */
        .password-strength {
            margin-top: 0.5rem;
            height: 4px;
            border-radius: 2px;
            transition: all 0.3s ease;
            display: none;
        }
        
        .password-strength.weak {
            background: linear-gradient(to right, #ef4444 0%, #ef4444 33%, #e5e7eb 33%);
            display: block;
        }
        
        .password-strength.medium {
            background: linear-gradient(to right, #f59e0b 0%, #f59e0b 66%, #e5e7eb 66%);
            display: block;
        }
        
        .password-strength.strong {
            background: #10b981;
            display: block;
        }
        
        /* Password suggestions */
        .password-suggestions {
            margin-top: 1rem;
            padding: 0.75rem;
            background-color: #f9fafb;
            border-radius: 6px;
            font-size: 0.875rem;
            display: none;
        }
        
        .password-suggestions.active {
            display: block;
        }
        
        .password-suggestions ul {
            list-style: none;
            padding: 0;
            margin: 0.5rem 0 0 0;
        }
        
        .password-suggestions li {
            padding: 0.25rem 0;
            color: #6b7280;
        }
        
        .password-suggestions li i {
            width: 20px;
            text-align: center;
            margin-right: 0.5rem;
        }
        
        .password-suggestions li i.fa-check {
            color: #10b981;
        }
        
        .password-suggestions li i.fa-times {
            color: #ef4444;
        }
        
        .password-suggestions li i.fa-info-circle {
            color: #6b7280;
        }
        
        .btn-outline-secondary {
            background: white;
            border: 1px solid #d1d5db;
            color: #4b5563;
        }
        
        .btn-outline-secondary:hover:not(:disabled) {
            background: #f3f4f6;
            border-color: #9ca3af;
        }
        
        .btn-outline-secondary:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .form-hint {
            display: block;
            margin-top: 0.25rem;
            color: #6b7280;
            font-size: 0.875rem;
        }
        
        .form-actions {
            margin-top: 2rem;
            display: flex;
            gap: 1rem;
        }
        
        .info-card {
            background-color: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 1.5rem;
            margin-top: 2rem;
        }
        
        .info-card h3 {
            color: #0369a1;
            margin-bottom: 1rem;
        }
        
        .info-card ul {
            list-style: none;
            padding-left: 0;
        }
        
        .info-card li {
            padding-left: 1.5rem;
            position: relative;
            margin-bottom: 0.5rem;
            color: #0c4a6e;
        }
        
        .info-card li:before {
            content: "✓";
            position: absolute;
            left: 0;
            color: #0ea5e9;
            font-weight: bold;
        }
        
        @media (max-width: 768px) {
            .employee-details {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .form-actions .btn {
                width: 100%;
            }
        }
    </style>
    
    <script>
        let searchTimeout;
        let selectedEmployee = null;
        
        const searchInput = document.getElementById('employee_search');
        const suggestionsContainer = document.getElementById('search-suggestions');
        const searchStatus = document.getElementById('search-status');
        const employeeIdInput = document.getElementById('employee_id');
        const employeeInfoSection = document.getElementById('employee-info');
        const passwordInput = document.getElementById('password');
        const createBtn = document.getElementById('create-btn');
        const passwordToggleBtn = document.getElementById('password-toggle');
        const toggleIcon = document.getElementById('toggle-icon');
        const generateBtn = document.getElementById('generate-password');
        const passwordStrength = document.getElementById('password-strength');
        const passwordSuggestions = document.getElementById('password-suggestions');
        
        // Password toggle functionality
        passwordToggleBtn.addEventListener('click', function() {
            const type = passwordInput.type === 'password' ? 'text' : 'password';
            passwordInput.type = type;
            
            // Change the icon
            if (type === 'text') {
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
                this.title = 'Hide Password';
            } else {
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
                this.title = 'Show Password';
            }
            
            // Keep focus on password field
            passwordInput.focus();
        });
        
        // Password strength checker
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            const lengthCheck = document.getElementById('length-check');
            const uppercaseCheck = document.getElementById('uppercase-check');
            const numberCheck = document.getElementById('number-check');
            const specialCheck = document.getElementById('special-check');
            
            if (password.length === 0) {
                passwordStrength.style.display = 'none';
                passwordSuggestions.classList.remove('active');
                return;
            }
            
            passwordSuggestions.classList.add('active');
            
            let strength = 0;
            
            // Check length
            if (password.length >= 6) {
                strength++;
                lengthCheck.innerHTML = '<i class="fas fa-check"></i> Be at least 6 characters long';
                lengthCheck.style.color = '#10b981';
            } else {
                lengthCheck.innerHTML = '<i class="fas fa-times"></i> Be at least 6 characters long';
                lengthCheck.style.color = '#ef4444';
            }
            
            // Check for uppercase
            if (/[A-Z]/.test(password)) {
                strength++;
                uppercaseCheck.innerHTML = '<i class="fas fa-check"></i> Include uppercase letter (recommended)';
                uppercaseCheck.style.color = '#10b981';
            } else {
                uppercaseCheck.innerHTML = '<i class="fas fa-info-circle"></i> Include uppercase letter (recommended)';
                uppercaseCheck.style.color = '#6b7280';
            }
            
            // Check for numbers
            if (/[0-9]/.test(password)) {
                strength++;
                numberCheck.innerHTML = '<i class="fas fa-check"></i> Include a number (recommended)';
                numberCheck.style.color = '#10b981';
            } else {
                numberCheck.innerHTML = '<i class="fas fa-info-circle"></i> Include a number (recommended)';
                numberCheck.style.color = '#6b7280';
            }
            
            // Check for special characters
            if (/[!@#$%^&*(),.?":{}|<>]/.test(password)) {
                strength++;
                specialCheck.innerHTML = '<i class="fas fa-check"></i> Include special character (recommended)';
                specialCheck.style.color = '#10b981';
            } else {
                specialCheck.innerHTML = '<i class="fas fa-info-circle"></i> Include special character (recommended)';
                specialCheck.style.color = '#6b7280';
            }
            
            // Update strength indicator
            if (strength <= 1) {
                passwordStrength.className = 'password-strength weak';
            } else if (strength <= 2) {
                passwordStrength.className = 'password-strength medium';
            } else {
                passwordStrength.className = 'password-strength strong';
            }
        });
        
        // Generate random password
        generateBtn.addEventListener('click', function() {
            const length = 12;
            const charset = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()";
            let password = "";
            
            // Ensure at least one of each type
            password += "ABCDEFGHIJKLMNOPQRSTUVWXYZ"[Math.floor(Math.random() * 26)];
            password += "abcdefghijklmnopqrstuvwxyz"[Math.floor(Math.random() * 26)];
            password += "0123456789"[Math.floor(Math.random() * 10)];
            password += "!@#$%^&*()"[Math.floor(Math.random() * 10)];
            
            // Fill the rest randomly
            for (let i = 4; i < length; i++) {
                password += charset[Math.floor(Math.random() * charset.length)];
            }
            
            // Shuffle the password
            password = password.split('').sort(() => Math.random() - 0.5).join('');
            
            passwordInput.value = password;
            passwordInput.type = 'text'; // Show the generated password
            toggleIcon.classList.remove('fa-eye');
            toggleIcon.classList.add('fa-eye-slash');
            passwordToggleBtn.title = 'Hide Password';
            
            // Trigger the strength checker
            passwordInput.dispatchEvent(new Event('input'));
            
            // Copy to clipboard notification
            navigator.clipboard.writeText(password).then(() => {
                const originalText = this.innerHTML;
                this.innerHTML = '<i class="fas fa-check"></i> Copied to Clipboard!';
                this.style.backgroundColor = '#d1fae5';
                this.style.borderColor = '#10b981';
                this.style.color = '#065f46';
                
                setTimeout(() => {
                    this.innerHTML = originalText;
                    this.style.backgroundColor = '';
                    this.style.borderColor = '';
                    this.style.color = '';
                }, 2000);
            });
        });
        
        // Search employees as user types
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const searchTerm = this.value.trim();
            
            // Clear if empty
            if (searchTerm.length < 1) {
                suggestionsContainer.classList.remove('active');
                suggestionsContainer.innerHTML = '';
                searchStatus.textContent = '';
                return;
            }
            
            // Show loading
            searchStatus.textContent = 'Searching...';
            
            searchTimeout = setTimeout(() => {
                searchEmployees(searchTerm);
            }, 300);
        });
        
        // Also trigger on focus if there's text
        searchInput.addEventListener('focus', function() {
            const searchTerm = this.value.trim();
            if (searchTerm.length >= 1 && !selectedEmployee) {
                searchEmployees(searchTerm);
            }
        });
        
        // Hide suggestions when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.search-container')) {
                suggestionsContainer.classList.remove('active');
            }
        });
        
        function searchEmployees(term) {
            console.log('Searching for:', term);
            
            // Fixed URL - using the correct file name
            fetch(`ajax/search-employee.php?term=${encodeURIComponent(term)}`)
                .then(response => {
                    console.log('Response status:', response.status);
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.text(); // First get as text to debug
                })
                .then(text => {
                    console.log('Raw response:', text);
                    try {
                        const data = JSON.parse(text);
                        console.log('Parsed data:', data);
                        searchStatus.textContent = '';
                        displaySuggestions(data);
                    } catch (e) {
                        console.error('JSON parse error:', e);
                        searchStatus.textContent = 'Error parsing response';
                        suggestionsContainer.innerHTML = '<div class="no-results">Error loading results</div>';
                        suggestionsContainer.classList.add('active');
                    }
                })
                .catch(error => {
                    console.error('Search error:', error);
                    searchStatus.textContent = 'Error searching';
                    suggestionsContainer.innerHTML = '<div class="no-results">Error searching employees. Please check console.</div>';
                    suggestionsContainer.classList.add('active');
                });
        }
        
        function displaySuggestions(employees) {
            suggestionsContainer.innerHTML = '';
            
            if (!employees || employees.length === 0) {
                suggestionsContainer.innerHTML = '<div class="no-results">No employees found</div>';
                suggestionsContainer.classList.add('active');
                return;
            }
            
            employees.forEach(emp => {
                const div = document.createElement('div');
                div.className = `suggestion-item ${emp.has_account ? 'has-account' : ''}`;
                
                // Highlight matching text - handle undefined values
                const searchTerm = searchInput.value.toLowerCase();
                let displayName = emp.full_name || `${emp.first_name || ''} ${emp.last_name || ''}`.trim();
                let displayId = emp.employee_id || '';
                
                // Simple highlighting (case-insensitive)
                if (displayName && displayName.toLowerCase().includes(searchTerm)) {
                    const regex = new RegExp(`(${searchTerm})`, 'gi');
                    displayName = displayName.replace(regex, '<strong>$1</strong>');
                }
                if (displayId && displayId.toLowerCase().includes(searchTerm)) {
                    const regex = new RegExp(`(${searchTerm})`, 'gi');
                    displayId = displayId.replace(regex, '<strong>$1</strong>');
                }
                
                div.innerHTML = `
                    <div class="employee-info">
                        <div class="employee-name">${displayName}</div>
                        <div class="employee-details">
                            ${displayId} • ${emp.department || 'N/A'}
                        </div>
                    </div>
                    ${emp.has_account ? '<span class="account-status account-exists">Has Account</span>' : ''}
                `;
                
                if (!emp.has_account) {
                    div.addEventListener('click', () => selectEmployee(emp));
                    div.style.cursor = 'pointer';
                } else {
                    div.style.cursor = 'not-allowed';
                    div.title = 'This employee already has a CMS account';
                }
                
                suggestionsContainer.appendChild(div);
            });
            
            suggestionsContainer.classList.add('active');
        }
        
        function selectEmployee(employee) {
            selectedEmployee = employee;
            const fullName = employee.full_name || `${employee.first_name || ''} ${employee.last_name || ''}`.trim();
            searchInput.value = `${fullName} (${employee.employee_id})`;
            employeeIdInput.value = employee.employee_id;
            suggestionsContainer.classList.remove('active');
            searchStatus.textContent = '✓ Selected';
            searchStatus.style.color = '#10b981';
            
            // Display the employee information
            document.getElementById('emp-name').textContent = fullName;
            document.getElementById('emp-id').textContent = employee.employee_id;
            document.getElementById('emp-email').textContent = employee.email || 'Not provided';
            document.getElementById('emp-department').textContent = employee.department || 'Not provided';
            document.getElementById('emp-phone').textContent = employee.phone || 'Not provided';
            document.getElementById('emp-status').textContent = employee.employment_status || 'Active';
            
            employeeInfoSection.style.display = 'block';
            passwordInput.disabled = false;
            passwordToggleBtn.disabled = false;
            generateBtn.disabled = false;
            createBtn.disabled = false;
            passwordInput.focus();
        }
        
        function resetForm() {
            searchInput.value = '';
            searchStatus.textContent = '';
            searchStatus.style.color = '';
            employeeInfoSection.style.display = 'none';
            passwordInput.disabled = true;
            passwordToggleBtn.disabled = true;
            generateBtn.disabled = true;
            createBtn.disabled = true;
            selectedEmployee = null;
            employeeIdInput.value = '';
            suggestionsContainer.classList.remove('active');
            suggestionsContainer.innerHTML = '';
            passwordInput.value = '';
            passwordInput.type = 'password';
            toggleIcon.classList.remove('fa-eye-slash');
            toggleIcon.classList.add('fa-eye');
            passwordToggleBtn.title = 'Show Password';
            passwordStrength.style.display = 'none';
            passwordSuggestions.classList.remove('active');
        }
        
        // Form validation before submit
        document.querySelector('.user-form').addEventListener('submit', function(e) {
            if (!selectedEmployee || !employeeIdInput.value) {
                e.preventDefault();
                alert('Please select an employee first');
                return false;
            }
            
            const password = passwordInput.value;
            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long');
                return false;
            }
        });
        
        // Prevent form submission on Enter in search field
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
            }
        });
        
        // Keyboard shortcut for password toggle (Alt + P)
        document.addEventListener('keydown', function(e) {
            if (e.altKey && e.key === 'p' && !passwordToggleBtn.disabled) {
                e.preventDefault();
                passwordToggleBtn.click();
            }
        });
    </script>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>