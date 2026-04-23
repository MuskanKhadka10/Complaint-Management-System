<?php
// admin/categories.php - Updated without priority field

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/Category.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$category = new Category($db);

// Check if user is admin
$auth->requireAdmin();

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $name = trim($_POST['name'] ?? '');
                $description = trim($_POST['description'] ?? '');
                
                // Validation
                if (empty($name)) {
                    $error = 'Category name is required.';
                } elseif (strlen($name) < 3) {
                    $error = 'Category name must be at least 3 characters long.';
                } elseif (strlen($name) > 50) {
                    $error = 'Category name must not exceed 50 characters.';
                } elseif (is_numeric($name)) {
                    $error = 'Category name cannot be only numbers.';
                } elseif (!preg_match('/^[a-zA-Z][a-zA-Z\s\-&]+$/', $name)) {
                    $error = 'Category name must start with a letter and contain only letters, spaces, hyphens, and ampersands.';
                } elseif (preg_match('/^\s+$/', $name)) {
                    $error = 'Category name cannot be only spaces.';
                } elseif (preg_match('/\d/', $name)) {
                    $error = 'Category name cannot contain numbers.';
                } else {
                    // Check if category name already exists
                    $check_query = "SELECT id FROM categories WHERE LOWER(name) = LOWER(:name)";
                    $check_stmt = $db->prepare($check_query);
                    $check_stmt->bindParam(':name', $name);
                    $check_stmt->execute();
                    
                    if ($check_stmt->rowCount() > 0) {
                        $error = 'A category with this name already exists.';
                    } else {
                        // Clean the name (capitalize first letter of each word)
                        $name = ucwords(strtolower($name));
                        
                        // Create category without priority (will be determined by sentiment analysis)
                        if ($category->create($name, $description)) {
                            $success = 'Category "' . $name . '" created successfully!';
                            // Clear the form
                            $_POST = [];
                        } else {
                            $error = 'Error creating category.';
                        }
                    }
                }
                break;
                
            case 'toggle_status':
                $category->toggleStatus($_POST['category_id']);
                header('Location: categories.php');
                exit();
                break;
                
            case 'delete':
                if ($category->delete($_POST['category_id'])) {
                    header('Location: categories.php?success=deleted');
                    exit();
                } else {
                    $error = 'Cannot delete category. It may have complaints associated with it.';
                }
                break;
        }
    }
}

// Get success message from URL
if (isset($_GET['success']) && $_GET['success'] == 'deleted') {
    $success = 'Category deleted successfully!';
}

// Get all categories with stats (without priority)
$categories = $category->getCategoryStats();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories Management - Admin CMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="layout">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Categories Management</h1>
                <div class="info-badge">
                    
                </div>
            </div>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Add New Category Form -->
            <div class="content-card">
                <h2>Add New Category</h2>
                <form method="POST" action="" class="category-form" id="categoryForm">
                    <input type="hidden" name="action" value="create">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="name">Category Name *</label>
                            <input type="text" 
                                   id="name" 
                                   name="name" 
                                   class="form-control" 
                                   placeholder="Enter category name"
                                   value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                                   pattern="^[a-zA-Z][a-zA-Z\s\-&]+$"
                                   title="Category name must start with a letter and contain only letters, spaces, hyphens, and ampersands"
                                   minlength="3"
                                   maxlength="50"
                                   required>
                        </div>
                        <div class="form-group" style="flex: 2;">
                            <label class="form-label" for="description">Description</label>
                            <input type="text" 
                                   id="description" 
                                   name="description" 
                                   class="form-control" 
                                   placeholder="Brief description of the category"
                                   value="<?php echo htmlspecialchars($_POST['description'] ?? ''); ?>"
                                   maxlength="255">
                        </div>
                        <div class="form-group">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-primary">Add Category</button>
                        </div>
                    </div>
                </form>
                
              
            
            <!-- Categories List -->
            <div class="content-card">
                <h2>Existing Categories</h2>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th class="col-num">#</th>
                                <th class="col-name">Category Name</th>
                                <th class="col-desc">Description</th>
                                <th class="col-count">Complaints</th>
                                <th class="col-status">Status</th>
                                <th class="col-actions">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($categories)): ?>
                                <tr>
                                    <td colspan="6" class="text-center">No categories found.</td>
                                </tr>
                            <?php else: ?>
                                <?php $counter = 1; ?>
                                <?php foreach ($categories as $cat): ?>
                                    <tr>
                                        <td class="text-center"><?php echo $counter++; ?></td>
                                        <td class="name-cell text-center"><?php echo htmlspecialchars($cat['name']); ?></td>
                                        <td class="desc-cell text-center">
                                            <div class="desc-content" title="<?php echo htmlspecialchars($cat['description'] ?? ''); ?>">
                                                <?php echo htmlspecialchars($cat['description'] ?? 'N/A'); ?>
                                            </div>
                                        </td>
                                        <td class="text-center"><?php echo $cat['complaint_count']; ?></td>
                                        <td class="text-center">
                                            <?php if ($cat['is_active']): ?>
                                                <span class="status-badge status-active">Active</span>
                                            <?php else: ?>
                                                <span class="status-badge status-inactive">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="action-buttons">
                                                <button type="button" 
                                                        class="btn-action btn-sm" 
                                                        onclick="editCategory(<?php echo $cat['id']; ?>, '<?php echo htmlspecialchars($cat['name']); ?>', '<?php echo htmlspecialchars($cat['description'] ?? ''); ?>')">
                                                    Edit
                                                </button>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="action" value="toggle_status">
                                                    <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                                                    <button type="submit" 
                                                            class="btn-action btn-warning btn-sm">
                                                        <?php echo $cat['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                    </button>
                                                </form>
                                                <?php if ($cat['complaint_count'] == 0): ?>
                                                    <form method="POST" 
                                                          style="display: inline;" 
                                                          onsubmit="return confirm('Are you sure you want to delete this category?');">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                                                        <button type="submit" 
                                                                class="btn-action btn-danger btn-sm">
                                                            Delete
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <button type="button" 
                                                            class="btn-action btn-danger btn-sm" 
                                                            disabled
                                                            title="Cannot delete category with complaints">
                                                        Delete
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Edit Category Modal -->
    <div id="editModal" class="modal" style="display: none;">
        <div class="modal-content">
            <h3>Edit Category</h3>
            <form method="POST" action="edit-category.php" id="editCategoryForm">
                <input type="hidden" name="category_id" id="edit_category_id">
                <div class="form-group">
                    <label class="form-label" for="edit_name">Category Name *</label>
                    <input type="text" 
                           id="edit_name" 
                           name="name" 
                           class="form-control" 
                           pattern="^[a-zA-Z][a-zA-Z\s\-&]+$"
                           title="Category name must start with a letter and contain only letters, spaces, hyphens, and ampersands"
                           minlength="3"
                           maxlength="50"
                           required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="edit_description">Description</label>
                    <input type="text" 
                           id="edit_description" 
                           name="description" 
                           class="form-control"
                           maxlength="255">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Update Category</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <style>
        .category-form .form-row {
            display: grid;
            grid-template-columns: 1fr 2fr auto;
            gap: 1rem;
            align-items: end;
        }
        
        /* Sentiment Info Box */
        .sentiment-info-box {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border: 2px solid #0ea5e9;
            border-radius: 10px;
            padding: 1.5rem;
            margin-top: 2rem;
        }
        
        .sentiment-info-box h4 {
            color: #0369a1;
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }
        
        .sentiment-info-box p {
            color: #334155;
            margin-bottom: 0.75rem;
        }
        
        .sentiment-info-box ul {
            margin: 0;
            padding-left: 1.5rem;
        }
        
        .sentiment-info-box li {
            color: #475569;
            margin-bottom: 0.5rem;
        }
        
        .sentiment-info-box strong {
            color: #0c4a6e;
        }
        
        /* Table Layout */
        .table-container {
            width: 100%;
            overflow: hidden;
        }
        
        .data-table {
            width: 100%;
            table-layout: fixed;
        }
        
        /* Column widths adjusted without priority column */
        .col-num { width: 8%; }
        .col-name { width: 22%; }
        .col-desc { width: 35%; }
        .col-count { width: 12%; }
        .col-status { width: 10%; }
        .col-actions { width: 13%; }
        
        /* Center align all table cells */
        .data-table th,
        .data-table td {
            text-align: center;
            vertical-align: middle;
        }
        
        /* Cell Content Handling */
        .name-cell {
            font-weight: 500;
            word-wrap: break-word;
        }
        
        .desc-cell {
            padding: 0.5rem !important;
        }
        
        .desc-content {
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 0.9rem;
        }
        
        /* Status badges */
        .status-active {
            background-color: #d1fae5;
            color: #065f46;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-inactive {
            background-color: #fee2e2;
            color: #991b1b;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        /* Smaller Action Buttons */
        .btn-sm {
            padding: 0.25rem 0.5rem !important;
            font-size: 0.75rem !important;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.25rem;
            flex-wrap: nowrap;
            justify-content: center;
        }
        
        button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        /* Modal styles */
        .modal {
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background-color: white;
            padding: 2rem;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .category-form .form-row {
                grid-template-columns: 1fr;
            }
            
            .table-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .data-table {
                min-width: 600px;
            }
        }
    </style>
    
    <script>
        // Client-side validation
        document.getElementById('categoryForm').addEventListener('submit', function(e) {
            const nameInput = document.getElementById('name');
            const name = nameInput.value.trim();
            
            // Validation checks
            if (!name) {
                e.preventDefault();
                alert('Category name is required.');
                nameInput.focus();
                return false;
            }
            
            if (name.length < 3) {
                e.preventDefault();
                alert('Category name must be at least 3 characters long.');
                nameInput.focus();
                return false;
            }
            
            if (name.length > 50) {
                e.preventDefault();
                alert('Category name must not exceed 50 characters.');
                nameInput.focus();
                return false;
            }
            
            if (/^\d+$/.test(name)) {
                e.preventDefault();
                alert('Category name cannot be only numbers.');
                nameInput.focus();
                return false;
            }
            
            if (/\d/.test(name)) {
                e.preventDefault();
                alert('Category name cannot contain numbers.');
                nameInput.focus();
                return false;
            }
            
            if (!/^[a-zA-Z][a-zA-Z\s\-&]*$/.test(name)) {
                e.preventDefault();
                alert('Category name must start with a letter and contain only letters, spaces, hyphens, and ampersands.');
                nameInput.focus();
                return false;
            }
            
            if (/^\s+$/.test(name)) {
                e.preventDefault();
                alert('Category name cannot be only spaces.');
                nameInput.focus();
                return false;
            }
            
            return true;
        });
        
        function editCategory(id, name, description) {
            document.getElementById('edit_category_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_description').value = description;
            document.getElementById('editModal').style.display = 'flex';
        }
        
        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>