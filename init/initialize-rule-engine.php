<?php
// init/initialize-rule-engine.php
// FIXED VERSION - This should be called once when the application starts

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Use absolute path to avoid path issues
$root_path = dirname(__DIR__); // Goes up one level from init folder

require_once $root_path . '/config/database.php';
require_once $root_path . '/classes/PureRuleEngine.php';

/**
 * Initialize the Pure Rule Engine at application startup
 * This is the ONLY time we query the database
 */
function initializeRuleEngine() {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Get singleton instance
        $ruleEngine = PureRuleEngine::getInstance();
        
        // Initialize with database data (one-time load)
        $ruleEngine->initialize($db);
        
        // Store in application cache/session for global access
        $_SESSION['rule_engine_initialized'] = true;
        
        return $ruleEngine;
    } catch (Exception $e) {
        error_log("Rule Engine Initialization Error: " . $e->getMessage());
        return null;
    }
}

// Initialize on first load
if (!isset($_SESSION['rule_engine_initialized']) || !$_SESSION['rule_engine_initialized']) {
    initializeRuleEngine();
}