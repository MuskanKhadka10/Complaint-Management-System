<?php
// admin/users.php
// Optimized version - All buttons fit without horizontal scroll

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/User.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$user = new User($db);

// Check if user is admin
$auth->requireAdmin();

$success_message = '';
$error_message = '';
$search_term = '';

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'toggle_status':
                if ($user->toggleStatus($_POST['user_id'])) {
                    $success_message = 'User status updated successfully.';
                } else {
                    $error_message = 'Failed to update user status.';
                }
                break;
            case 'delete':
                if ($user->delete($_POST['user_id'])) {
                    $success_message = 'User deleted successfully.';
                } else {
                    $error_message = 'Failed to delete user.';
                }
                break;
        }
    }
    
    // Handle search
    if (isset($_POST['search_action'])) {
        $search_term = trim($_POST['search_term'] ?? '');
    }
}

// Get users based on search
try {
    if (!empty($search_term)) {
        // Use positional placeholders (?) instead of named parameters
        $query = "SELECT id, name, email, department, phone, employee_id, is_active, created_at, last_login 
                  FROM users 
                  WHERE role = 'user' 
                  AND (name LIKE ? 
                       OR email LIKE ? 
                       OR department LIKE ? 
                       OR employee_id LIKE ?)
                  ORDER BY created_at DESC";
        
        $stmt = $db->prepare($query);
        $search_pattern = '%' . $search_term . '%';
        
        // Execute with array of values for each placeholder
        $stmt->execute([
            $search_pattern,
            $search_pattern,
            $search_pattern,
            $search_pattern
        ]);
        
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Get all users
        $users = $user->getAllUsers();
    }
} catch (PDOException $e) {
    $error_message = "Search error: Please try again.";
    $users = $user->getAllUsers(); // Fallback to showing all users
} catch (Exception $e) {
    $error_message = "An error occurred. Please try again.";
    $users = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Manage Users</h1>
                <a href="create-user.php" class="btn btn-primary">
                    <span>+</span> Create New User
                </a>
            </div>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            
            <!-- Search Bar -->
            <div class="content-card">
                <form method="POST" action="" class="search-form">
                    <input type="hidden" name="search_action" value="1">
                    <input type="text" 
                           name="search_term" 
                           placeholder="Search by name, email, department, or employee ID..." 
                           value="<?php echo htmlspecialchars($search_term); ?>"
                           class="form-control search-input">
                    <button type="submit" class="btn btn-primary">Search</button>
                    <?php if (!empty($search_term)): ?>
                        <a href="users.php" class="btn btn-secondary">Clear</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <!-- Users Table -->
            <div class="content-card">
                <div class="card-header">
                    <h2>
                        User Accounts (<?php echo count($users); ?>)
                        <?php if (!empty($search_term)): ?>
                            - Search results for "<?php echo htmlspecialchars($search_term); ?>"
                        <?php endif; ?>
                    </h2>
                </div>
                
                <?php if (empty($users)): ?>
                    <p class="no-data">
                        <?php if (!empty($search_term)): ?>
                            No users found matching "<?php echo htmlspecialchars($search_term); ?>"
                        <?php else: ?>
                            No users found.
                        <?php endif; ?>
                    </p>
                <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th class="col-emp-id">Employee ID</th>
                                    <th class="col-name">Name</th>
                                    <th class="col-email">Email</th>
                                    <th class="col-dept">Department</th>
                                    <th class="col-status">Status</th>
                                    <th class="col-login">Last Login</th>
                                    <th class="col-actions">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $usr): ?>
                                    <tr>
                                        <td class="text-center"><?php echo htmlspecialchars($usr['employee_id'] ?? ''); ?></td>
                                        <td class="text-center">
                                            <strong><?php echo htmlspecialchars($usr['name'] ?? ''); ?></strong>
                                        </td>
                                        <td class="email-cell text-center" title="<?php echo htmlspecialchars($usr['email'] ?? ''); ?>">
                                            <?php echo htmlspecialchars($usr['email'] ?? ''); ?>
                                        </td>
                                        <td class="text-center"><?php echo htmlspecialchars($usr['department'] ?? ''); ?></td>
                                        <td class="text-center">
                                            <?php if ($usr['is_active']): ?>
                                                <span class="status-badge status-active">Active</span>
                                            <?php else: ?>
                                                <span class="status-badge status-inactive">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="date-cell text-center">
                                            <?php 
                                            if (!empty($usr['last_login'])) {
                                                echo date('M d, Y', strtotime($usr['last_login']));
                                            } else {
                                                echo 'Never';
                                            }
                                            ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="action-buttons-compact">
                                                <a href="edit-user.php?id=<?php echo $usr['id']; ?>" 
                                                   class="btn-compact btn-edit" 
                                                   title="Edit">
                                                    Edit
                                                </a>
                                                <button onclick="toggleStatus(<?php echo $usr['id']; ?>)" 
                                                        class="btn-compact btn-warning" 
                                                        title="<?php echo $usr['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                                    <?php echo $usr['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                </button>
                                                <button onclick="deleteUser(<?php echo $usr['id']; ?>, '<?php echo htmlspecialchars(addslashes($usr['name'] ?? '')); ?>')" 
                                                        class="btn-compact btn-danger" 
                                                        title="Delete">
                                                    Delete
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <style>
        /* OPTIMIZED LAYOUT - NO HORIZONTAL SCROLL */
        
        /* Main content area */
        .main-content {
            padding: 1.5rem;
            overflow-x: hidden;
        }
        
        /* Search form */
        .search-form {
            display: flex;
            gap: 0.75rem;
            align-items: center;
        }
        
        .search-input {
            flex: 1;
            max-width: 400px;
            padding: 0.6rem;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            font-size: 0.9rem;
        }
        
        /* Table Container - Prevent horizontal scroll */
        .table-container {
            width: 100%;
            overflow: visible; /* Changed from auto to visible */
        }
        
        /* Optimized Table Layout */
        .data-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }
        
        .data-table th,
        .data-table td {
            text-align: center;
            vertical-align: middle;
            padding: 0.6rem 0.3rem;
            border-bottom: 1px solid #e5e7eb;
            font-size: 0.85rem;
        }
        
        .data-table th {
            background-color: #f9fafb;
            font-weight: 600;
            color: #374151;
            font-size: 0.8rem;
        }
        
        /* OPTIMIZED Column Widths */
        .col-emp-id { width: 10%; }
        .col-name { width: 15%; }
        .col-email { width: 20%; }
        .col-dept { width: 15%; }
        .col-status { width: 8%; }
        .col-login { width: 10%; }
        .col-actions { width: 22%; }
        
        /* Email cell - truncate if too long */
        .email-cell {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 0;
        }
        
        /* Date cell */
        .date-cell {
            font-size: 0.8rem;
        }
        
        /* Text alignment */
        .text-center {
            text-align: center !important;
        }
        
        /* COMPACT ACTION BUTTONS */
        .action-buttons-compact {
            display: inline-flex;
            gap: 0.2rem;
            justify-content: center;
            align-items: center;
            flex-wrap: nowrap;
        }
        
        .btn-compact {
            padding: 0.25rem 0.4rem;
            font-size: 0.7rem;
            border-radius: 3px;
            border: none;
            cursor: pointer;
            color: white;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-block;
            white-space: nowrap;
            font-weight: 500;
        }
        
        .btn-compact:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.15);
        }
        
        .btn-edit {
            background-color: #3b82f6;
        }
        
        .btn-edit:hover {
            background-color: #2563eb;
        }
        
        .btn-warning {
            background-color: #f59e0b;
        }
        
        .btn-warning:hover {
            background-color: #d97706;
        }
        
        .btn-danger {
            background-color: #ef4444;
        }
        
        .btn-danger:hover {
            background-color: #dc2626;
        }
        
        /* Status Badges - Smaller */
        .status-badge {
            padding: 0.15rem 0.4rem;
            border-radius: 10px;
            font-size: 0.7rem;
            display: inline-block;
            font-weight: 500;
        }
        
        .status-active {
            background-color: #d1fae5;
            color: #065f46;
        }
        
        .status-inactive {
            background-color: #fee2e2;
            color: #991b1b;
        }
        
        /* No data message */
        .no-data {
            text-align: center;
            padding: 3rem;
            color: #6b7280;
            font-size: 1rem;
        }
        
        /* Alert messages */
        .alert {
            padding: 0.75rem;
            border-radius: 6px;
            margin-bottom: 1rem;
            border: 1px solid;
            font-size: 0.9rem;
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
        
        /* Page header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .page-title {
            font-size: 1.5rem;
            color: #1e3c72;
            margin: 0;
        }
        
        /* Content card */
        .content-card {
            background: white;
            border-radius: 8px;
            padding: 1.25rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .card-header {
            margin-bottom: 1rem;
        }
        
        .card-header h2 {
            font-size: 1.1rem;
            color: #374151;
            margin: 0;
        }
        
        /* Responsive for smaller screens */
        @media (max-width: 1200px) {
            /* Make Deactivate/Activate button shorter */
            .btn-warning {
                font-size: 0.65rem;
            }
            
            .col-email { width: 18%; }
            .col-actions { width: 24%; }
        }
        
        @media (max-width: 992px) {
            .data-table th,
            .data-table td {
                padding: 0.5rem 0.2rem;
                font-size: 0.8rem;
            }
            
            .btn-compact {
                padding: 0.2rem 0.3rem;
                font-size: 0.65rem;
            }
        }
        
        @media (max-width: 768px) {
            .search-form {
                flex-direction: column;
            }
            
            .search-input {
                max-width: 100%;
                width: 100%;
            }
            
            /* Allow horizontal scroll on mobile only */
            .table-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .data-table {
                min-width: 700px;
            }
        }
    </style>
    
    <script>
        function toggleStatus(userId) {
            if (confirm('Are you sure you want to change the status of this user?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'toggle_status';
                
                const userInput = document.createElement('input');
                userInput.type = 'hidden';
                userInput.name = 'user_id';
                userInput.value = userId;
                
                form.appendChild(actionInput);
                form.appendChild(userInput);
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function deleteUser(userId, userName) {
            if (confirm('Are you sure you want to delete the user "' + userName + '"? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'delete';
                
                const userInput = document.createElement('input');
                userInput.type = 'hidden';
                userInput.name = 'user_id';
                userInput.value = userId;
                
                form.appendChild(actionInput);
                form.appendChild(userInput);
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>