<?php
session_start();
// Assumes db_config.php contains the PDO connection $pdo
require 'db_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($username) || empty($password)) {
    $_SESSION['login_error'] = 'Please enter both username and password.';
    header('Location: login.php');
    exit;
}

try {
    // Note: Assuming your 'users' table has columns: id, username, password (hashed), user_role
    $stmt = $pdo->prepare("SELECT id, username, password, user_role FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        // --- Authentication Successful ---
        
        // 1. Regenerate session ID to prevent session fixation attacks
        session_regenerate_id(true);

        // 2. Set necessary session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_role'] = $user['user_role'];
        
        // 3. Role-based Redirection
        if ($user['user_role'] === 'admin') {
            // Admin user (full access/main dashboard)
            header('Location: index.php');
        } else {
            // Standard user (limited access/user dashboard)
            header('Location: user_dashboard.php');
        }
        exit;
        
    } else {
        // --- Authentication Failed ---
        $_SESSION['login_error'] = 'Invalid username or password.';
        header('Location: login.php');
        exit;
    }

} catch (PDOException $e) {
    // Database error handling
    error_log("Login PDO Error: " . $e->getMessage());
    $_SESSION['login_error'] = 'A system error occurred. Please try again later.';
    header('Location: login.php');
    exit;
}
?>