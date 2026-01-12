<?php
session_start();
require 'db_config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect standard data
    $unit_no = $_POST['unit_no'];
    $type = $_POST['type'];
    $date = $_POST['scheduled_date'];
    $notes = $_POST['notes'];
    $status = $_POST['status'] ?? 'Pending';

    // Collect the new technical data (PMS)
    // Using ?? null ensures that if the field is empty, it saves as NULL in the database
    $km_hr = !empty($_POST['km_hr_reading']) ? $_POST['km_hr_reading'] : null;
    $next_due = !empty($_POST['next_due_km_hr']) ? $_POST['next_due_km_hr'] : null;
    $cost = !empty($_POST['cost']) ? $_POST['cost'] : null;
    $mechanic = !empty($_POST['mechanic']) ? $_POST['mechanic'] : null;

    try {
        // Updated SQL to include all 9 columns
        $sql = "INSERT INTO maintenance_schedule 
                (unit_no, maintenance_type, scheduled_date, notes, status, km_hr_reading, next_due_km_hr, cost, mechanic) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $unit_no, 
            $type, 
            $date, 
            $notes, 
            $status, 
            $km_hr, 
            $next_due, 
            $cost, 
            $mechanic
        ]);
        
        $_SESSION['status_message'] = "Maintenance successfully scheduled with technical logs!";
        $_SESSION['status_type'] = "success";
    } catch (PDOException $e) {
        $_SESSION['status_message'] = "Database Error: " . $e->getMessage();
        $_SESSION['status_type'] = "error";
    }
    
    header('Location: maintenance.php');
    exit;
}