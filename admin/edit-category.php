<?php
// admin/edit-category.php

require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/Category.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$category = new Category($db);

// Check if user is admin
$auth->requireAdmin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $category_id = $_POST['category_id'] ?? 0;
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $priority = $_POST['priority'] ?? 'medium';
    
    if ($category_id && !empty($name)) {
        if ($category->update($category_id, $name, $description, $priority)) {
            header('Location: categories.php?success=updated');
        } else {
            header('Location: categories.php?error=update_failed');
        }
    } else {
        header('Location: categories.php?error=invalid_data');
    }
} else {
    header('Location: categories.php');
}
exit();
?>