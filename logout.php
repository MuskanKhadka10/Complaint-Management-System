<?php
// logout.php

require_once 'config/database.php';
require_once 'classes/Auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Store the user role before logout
$was_admin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === UserRole::ADMIN;

$auth->logout();

// Redirect to appropriate login page
if ($was_admin) {
    header("Location: index.php");
} else {
    header("Location: index.php");
}
exit();
?>