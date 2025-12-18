<?php
// config.php - Database Configuration
session_start();

define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_inventory');

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    die("Database connection error: " . $e->getMessage());
}

// Helper Functions
function checkLogin() {
    if (!isset($_SESSION['iduser'])) {
        header("Location: login.php");
        exit();
    }
}

function clean($data) {
    global $conn;
    return $conn->real_escape_string(trim($data));
}

function redirect($url, $message = '', $type = 'success') {
    if ($message) {
        $_SESSION['message'] = $message;
        $_SESSION['msg_type'] = $type;
    }
    header("Location: $url");
    exit();
}
?>