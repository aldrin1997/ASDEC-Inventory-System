<?php
session_start();
// IMPORTANT: Ensure db_config.php correctly initializes the $pdo object
require 'db_config.php'; 

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_pms_log') {
    
    // 1. Gather and Sanitize Input
    $unit_reference_id = filter_var($_POST['unit_reference_id'] ?? null, FILTER_VALIDATE_INT);
    $unit_type = trim($_POST['unit_type'] ?? 'Equipment'); 
    
    // Date/Time
    $log_date = trim($_POST['log_date'] ?? null); 
    
    // Readings & Cost
    $current_km_hr = filter_var($_POST['current_km_hr'] ?? null, FILTER_VALIDATE_FLOAT);
    $pms_cost = filter_var($_POST['pms_cost'] ?? null, FILTER_VALIDATE_FLOAT);
    
    // Details
    $pms_details = trim($_POST['pms_details'] ?? null);
    $mechanic_name = trim($_POST['mechanic_name'] ?? null);
    $notes = trim($_POST['notes'] ?? null);
    
    // NEW: Next Scheduled Reading
    $next_pms_km_hr = filter_var($_POST['next_pms_km_hr'] ?? null, FILTER_VALIDATE_FLOAT); 

    // Determine the redirect location
    $redirect_file = ($unit_type === 'Vehicle') ? 'vehicle.php' : 'equipment.php';

    // 2. Basic Validation
    if (!$unit_reference_id || empty($log_date) || empty($pms_details)) {
        $_SESSION['status_message'] = '<div class="alert alert-danger">Error: Missing required fields (Unit ID, Date, or Details).</div>';
        header("Location: $redirect_file");
        exit;
    }

    // 3. Prepare and Execute SQL
    try {
        if (!isset($pdo)) {
            throw new Exception("Database connection object (\$pdo) was not initialized.");
        }

        // 🚀 COMPLETE SQL QUERY: Ensure all 9 columns are listed.
        $sql = "INSERT INTO pms_logs (
            unit_reference_id, 
            unit_type, 
            logged_at, 
            current_km_hr, 
            pms_cost, 
            pms_details, 
            mechanic_name, 
            notes,
            next_pms_schedule_km_hr  
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"; // Total of 9 placeholders
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $unit_reference_id, 
            $unit_type, 
            $log_date, 
            $current_km_hr, 
            $pms_cost, 
            $pms_details, 
            $mechanic_name, 
            $notes,
            $next_pms_km_hr // Binds the new numeric schedule reading
        ]);

        $_SESSION['status_message'] = '<div class="alert alert-success">PMS Log successfully added!</div>';
        
    } catch (Exception $e) {
        // Use htmlspecialchars to safely display the error message
        $_SESSION['status_message'] = '<div class="alert alert-danger">Database Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }

    // 4. Redirect back
    header("Location: $redirect_file");
    exit;

} else {
    // If accessed directly or with wrong method
    header('Location: index.php');
    exit;
}
?>