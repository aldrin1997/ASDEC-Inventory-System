<?php
session_start();
// 🛑 FIX: Use centralized database configuration 🛑
// This file MUST initialize the $pdo connection object.
require 'db_config.php'; 

// --- Redirection for ALREADY LOGGED-IN users ---
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['user_role'] ?? 'user';
    if ($role === 'Admin') { 
        // ➡️ CHANGE THIS LINE
        header('Location: admin_dashboard.php'); // Admin to admin_dashboard.php
    } else {
        header('Location: user_dashboard.php'); 
    }
    exit;
}

$message = ''; // Variable to hold login messages

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $message = '<div class="alert alert-danger">Please enter both username and password.</div>';
    } else {
        if (!isset($pdo) || !$pdo instanceof PDO) {
            error_log("Login process failed: \$pdo object not initialized.");
            $message = '<div class="alert alert-danger">A system configuration error occurred. Please try again later.</div>';
        } else {
            try {
                // Fetch user data including the user_role
                // NOTE: Using 'password_hash' as the column name for the stored password
                $stmt = $pdo->prepare('SELECT id, username, password_hash, user_role FROM users WHERE username = ?');
                $stmt->execute([$username]);
                $user = $stmt->fetch();

                // Check if user exists and verify password
                if ($user && password_verify($password, $user['password_hash'])) {
                    // Success: Set session variables
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['user_role'] = $user['user_role']; 
                    
                    // --- SUCCESSFUL LOGIN REDIRECTION ---
                    if ($user['user_role'] === 'Admin') { 
                        header('Location: index.php'); // Admin goes to the main index
                    } else {
                        header('Location: user_dashboard.php'); // Standard user goes to user dashboard
                    }
                    exit;
                } else {
                    // Failure: Generic error message for security
                    $message = '<div class="alert alert-danger">Invalid username or password.</div>';
                }

            } catch (\PDOException $e) {
                error_log("Login PDO Error: " . $e->getMessage());
                $message = '<div class="alert alert-danger">A system error occurred during login. Please try again later.</div>';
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
    <title>Login - Inventory System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        /* Define Custom Color Variables (Deep Teal Motif) */
        :root {
            --primary-color: #0B666A; /* Deep Teal/Corporate */
            --bg-color: #F0F8FF; /* Light Blue-ish White */
        }
        
        body {
            background-color: var(--bg-color);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-card {
            max-width: 400px;
            width: 90%;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            background-color: white;
        }

        .logo-container {
            text-align: center;
            margin-bottom: 25px;
        }

        .logo-image {
            max-width: 180px;
            height: auto;
        }

        .text-primary-color { color: var(--primary-color) !important; }

        .btn-success {
            background-color: var(--primary-color) !important;
            border-color: var(--primary-color) !important;
            font-weight: 600;
        }
        .btn-success:hover {
            background-color: #074749 !important; 
            border-color: #074749 !important;
        }
    </style>
</head>
<body class="bg-light">

<div class="login-card">
    <div class="logo-container">
        <img src="image/LOGO.png" alt="Company Logo" class="logo-image">
    </div>

    <h4 class="text-center text-primary-color mb-4 fw-bold">System Login</h4>
    
    <?php echo $message; ?>

    <form action="login.php" method="POST">
        <div class="mb-3">
            <label for="username" class="form-label"><i class="fas fa-user me-1"></i> Username</label>
            <input type="text" class="form-control form-control-lg" id="username" name="username" required autocomplete="username">
        </div>
        <div class="mb-4">
            <label for="password" class="form-label"><i class="fas fa-lock me-1"></i> Password</label>
            <input type="password" class="form-control form-control-lg" id="password" name="password" required autocomplete="current-password">
        </div>
        
        <div class="d-grid">
            <button type="submit" class="btn btn-success btn-lg">
                <i class="fas fa-sign-in-alt me-2"></i> Login
            </button>
        </div>
        
        <p class="text-center mt-3 small text-muted">
            <a href="create_user.php" class="text-decoration-none text-secondary">Register New User</a>
        </p>
    </form>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>