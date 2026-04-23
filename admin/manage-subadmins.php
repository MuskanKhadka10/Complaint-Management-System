<?php
// admin/manage-subadmins.php
// Fixed version with proper deletion handling for foreign key constraints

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

// Handle actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'toggle_status':
                if ($user->toggleStatus($_POST['user_id'])) {
                    $success_message = 'Sub-admin status updated successfully.';
                } else {
                    $error_message = 'Failed to update sub-admin status.';
                }
                break;
            case 'delete':
                $user_id = $_POST['user_id'];
                
                try {
                    // Start transaction
                    $db->beginTransaction();
                    
                    // Step 1: Check if sub-admin has any UNRESOLVED or IN-PROGRESS complaints
                    $check_unresolved = "SELECT COUNT(*) as unresolved_count 
                                       FROM complaints 
                                       WHERE assigned_to = :user_id 
                                       AND status != 'resolved'";
                    $check_stmt = $db->prepare($check_unresolved);
                    $check_stmt->bindParam(':user_id', $user_id);
                    $check_stmt->execute();
                    $unresolved_count = $check_stmt->fetch(PDO::FETCH_ASSOC)['unresolved_count'];
                    
                    // If there are unresolved complaints, don't allow deletion
                    if ($unresolved_count > 0) {
                        $db->rollBack();
                        $error_message = "Cannot delete sub-admin. There are $unresolved_count unresolved or in-progress complaints assigned to them. All complaints must be resolved first.";
                        break;
                    }
                    
                    // Step 2: Check total assigned complaints (including resolved)
                    $check_all = "SELECT COUNT(*) as total_count FROM complaints WHERE assigned_to = :user_id";
                    $check_all_stmt = $db->prepare($check_all);
                    $check_all_stmt->bindParam(':user_id', $user_id);
                    $check_all_stmt->execute();
                    $total_count = $check_all_stmt->fetch(PDO::FETCH_ASSOC)['total_count'];
                    
                    // Step 3: Handle foreign key constraints in complaint_forwards table
                    // We need to set the foreign key references to NULL to avoid constraint violations
                    $update_forwards_to = "UPDATE complaint_forwards SET forwarded_to = NULL WHERE forwarded_to = :user_id";
                    $update_stmt_to = $db->prepare($update_forwards_to);
                    $update_stmt_to->bindParam(':user_id', $user_id);
                    $update_stmt_to->execute();
                    
                    $update_forwards_from = "UPDATE complaint_forwards SET forwarded_from = NULL WHERE forwarded_from = :user_id";
                    $update_stmt_from = $db->prepare($update_forwards_from);
                    $update_stmt_from->bindParam(':user_id', $user_id);
                    $update_stmt_from->execute();
                    
                    // Step 4: Keep the assigned_to value in complaints table for historical purposes
                    // but we need to handle any other foreign key constraints
                    // Since we want to preserve history, we'll keep assigned_to as is
                    
                    // Step 5: Delete the user account
                    $delete_query = "DELETE FROM users WHERE id = :user_id AND role = 'subadmin'";
                    $delete_stmt = $db->prepare($delete_query);
                    $delete_stmt->bindParam(':user_id', $user_id);
                    
                    if ($delete_stmt->execute()) {
                        $db->commit();
                        $success_message = 'Sub-admin deleted successfully. ' . 
                                         ($total_count > 0 ? "Historical data for $total_count resolved complaints has been preserved." : '');
                    } else {
                        $db->rollBack();
                        $error_message = 'Failed to delete sub-admin.';
                    }
                } catch (PDOException $e) {
                    $db->rollBack();
                    // Log the actual error for debugging
                    error_log("Sub-admin deletion error: " . $e->getMessage());
                    
                    // Check if it's a foreign key constraint error
                    if (strpos($e->getMessage(), 'foreign key constraint') !== false) {
                        $error_message = 'Cannot delete sub-admin due to database constraints. The sub-admin has related records that must be handled first.';
                    } else {
                        $error_message = 'Database error: ' . $e->getMessage();
                    }
                } catch (Exception $e) {
                    $db->rollBack();
                    $error_message = 'An error occurred while deleting the sub-admin: ' . $e->getMessage();
                }
                break;
        }
    }
    
    // Handle search
    if (isset($_POST['search_action'])) {
        $search_term = trim($_POST['search_term'] ?? '');
    }
}

// Get sub-admins based on search with assigned complaint counts
try {
    $base_query = "SELECT u.id, u.name, u.email, u.department, u.phone, u.employee_id, u.role, 
                  u.is_active, u.created_at, u.last_login,
                  COUNT(c.id) as assigned_complaints,
                  SUM(CASE WHEN c.status = 'resolved' THEN 1 ELSE 0 END) as resolved_complaints,
                  SUM(CASE WHEN c.status != 'resolved' THEN 1 ELSE 0 END) as unresolved_complaints
                  FROM users u
                  LEFT JOIN complaints c ON u.id = c.assigned_to
                  WHERE u.role = 'subadmin'";
    
    if (!empty($search_term)) {
        $base_query .= " AND (u.name LIKE ? 
                       OR u.email LIKE ? 
                       OR u.department LIKE ? 
                       OR u.employee_id LIKE ?)";
    }
    
    $base_query .= " GROUP BY u.id
                    ORDER BY u.created_at DESC";
    
    $stmt = $db->prepare($base_query);
    
    if (!empty($search_term)) {
        $search_pattern = '%' . $search_term . '%';
        $stmt->execute([
            $search_pattern,
            $search_pattern,
            $search_pattern,
            $search_pattern
        ]);
    } else {
        $stmt->execute();
    }
    
    $subadmins = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Search error: Please try again.";
    $subadmins = [];
} catch (Exception $e) {
    $error_message = "An error occurred. Please try again.";
    $subadmins = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Sub-Admins - Admin CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Manage Sub-Admins</h1>
                <a href="create-subadmin.php" class="btn btn-primary">
                    <span>+</span> Create New Sub-Admin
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
                           placeholder="Search by name, email, department, or ID..." 
                           value="<?php echo htmlspecialchars($search_term); ?>"
                           class="form-control search-input">
                    <button type="submit" class="btn btn-primary">Search</button>
                    <?php if (!empty($search_term)): ?>
                        <a href="manage-subadmins.php" class="btn btn-secondary">Clear</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <!-- Sub-Admins Table -->
            <div class="content-card">
                <div class="card-header">
                    <h2>
                        Sub-Admin Accounts (<?php echo count($subadmins); ?>)
                        <?php if (!empty($search_term)): ?>
                            - Search results for "<?php echo htmlspecialchars($search_term); ?>"
                        <?php endif; ?>
                    </h2>
                </div>
                
                <?php if (empty($subadmins)): ?>
                    <p class="no-data">
                        <?php if (!empty($search_term)): ?>
                            No sub-admins found matching "<?php echo htmlspecialchars($search_term); ?>"
                        <?php else: ?>
                            No sub-admins found.
                        <?php endif; ?>
                    </p>
                <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th class="text-center">Sub-Admin ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th class="text-center">Department</th>
                                    <th class="text-center">Assigned</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Last Login</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($subadmins as $subadmin): ?>
                                    <tr>
                                        <td class="text-center"><?php echo htmlspecialchars($subadmin['employee_id'] ?? ''); ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($subadmin['name'] ?? ''); ?></strong>
                                        </td>
                                        <td><?php echo htmlspecialchars($subadmin['email'] ?? ''); ?></td>
                                        <td class="text-center"><?php echo htmlspecialchars($subadmin['department'] ?? ''); ?></td>
                                        <td class="text-center">
                                            <?php if ($subadmin['assigned_complaints'] > 0): ?>
                                                <div style="display: flex; flex-direction: column; gap: 0.2rem; align-items: center;">
                                                    <span class="badge badge-info"><?php echo $subadmin['assigned_complaints']; ?> total</span>
                                                    <?php if ($subadmin['unresolved_complaints'] > 0): ?>
                                                        <span class="badge badge-warning" style="font-size: 0.65rem;">
                                                            <?php echo $subadmin['unresolved_complaints']; ?> pending
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge badge-success" style="font-size: 0.65rem;">
                                                            All resolved
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="badge badge-light">None</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($subadmin['is_active']): ?>
                                                <span class="status-badge status-active">Active</span>
                                            <?php else: ?>
                                                <span class="status-badge status-inactive">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php 
                                            if (!empty($subadmin['last_login'])) {
                                                echo date('M d, Y', strtotime($subadmin['last_login']));
                                            } else {
                                                echo 'Never';
                                            }
                                            ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="action-buttons">
                                                <button onclick="toggleStatus(<?php echo $subadmin['id']; ?>)" 
                                                        class="btn-action btn-warning" 
                                                        title="<?php echo $subadmin['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                                    <?php echo $subadmin['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                </button>
                                                <?php if ($subadmin['unresolved_complaints'] > 0): ?>
                                                    <button class="btn-action btn-danger" 
                                                            disabled
                                                            style="opacity: 0.5; cursor: not-allowed;"
                                                            title="Cannot delete: <?php echo $subadmin['unresolved_complaints']; ?> unresolved complaint(s)">
                                                        Delete
                                                    </button>
                                                <?php else: ?>
                                                    <button onclick="deleteSubAdmin(<?php echo $subadmin['id']; ?>, '<?php echo htmlspecialchars(addslashes($subadmin['name'] ?? '')); ?>', <?php echo $subadmin['assigned_complaints']; ?>, <?php echo $subadmin['resolved_complaints']; ?>)" 
                                                            class="btn-action btn-danger" 
                                                            title="Delete">
                                                        Delete
                                                    </button>
                                                <?php endif; ?>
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
        /* Page specific styles only */
        .search-form {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        
        .search-input {
            flex: 1;
            max-width: 500px;
            padding: 0.75rem;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 1rem;
        }
        
        .text-center {
            text-align: center !important;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.3rem;
            justify-content: center;
        }
        
        .btn-action {
            padding: 0.3rem 0.5rem;
            font-size: 0.75rem;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            color: white;
            transition: all 0.3s ease;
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
        
        .status-active {
            background-color: #d1fae5;
            color: #065f46;
            padding: 0.2rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            display: inline-block;
        }
        
        .status-inactive {
            background-color: #fee2e2;
            color: #991b1b;
            padding: 0.2rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            display: inline-block;
        }
        
        .badge {
            padding: 0.2rem 0.5rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .badge-info {
            background-color: #dbeafe;
            color: #1e40af;
        }
        
        .badge-warning {
            background-color: #fef3c7;
            color: #92400e;
        }
        
        .badge-success {
            background-color: #d1fae5;
            color: #065f46;
        }
        
        .badge-light {
            background-color: #f3f4f6;
            color: #6b7280;
        }
        
        .no-data {
            text-align: center;
            padding: 3rem;
            color: #6b7280;
            font-size: 1.1rem;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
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
        
        @media (max-width: 768px) {
            .search-form {
                flex-direction: column;
            }
            
            .search-input {
                max-width: 100%;
                width: 100%;
            }
            
            .table-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .data-table {
                min-width: 900px;
            }
            
            .action-buttons {
                flex-direction: column;
                gap: 0.2rem;
            }
            
            .btn-action {
                width: 100%;
            }
        }
    </style>
    
    <script>
        function toggleStatus(userId) {
            if (confirm('Are you sure you want to change the status of this sub-admin?')) {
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
        
        function deleteSubAdmin(userId, userName, assignedCount, resolvedCount) {
            let confirmMessage = 'Are you sure you want to delete the sub-admin "' + userName + '"?';
            
            if (assignedCount > 0) {
                if (resolvedCount === assignedCount) {
                    confirmMessage += '\n\nThis sub-admin has ' + resolvedCount + ' resolved complaint(s). ';
                    confirmMessage += 'The complaint history will be preserved for admin records.';
                } else {
                    // This shouldn't happen as button should be disabled
                    alert('Cannot delete sub-admin with unresolved complaints.');
                    return;
                }
            }
            
            confirmMessage += '\n\nThis action cannot be undone.';
            
            if (confirm(confirmMessage)) {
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