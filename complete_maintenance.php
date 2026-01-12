<?php
session_start();
require 'db_config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['task_id'])) {
    try {
        $stmt = $pdo->prepare("UPDATE maintenance_schedule 
                               SET status = 'Completed', 
                                   completed_date = ?, 
                                   mechanic = ?, 
                                   notes = ?, 
                                   cost = ?, 
                                   km_hr_reading = ? 
                               WHERE id = ?");
        
        $stmt->execute([
            $_POST['completed_date'],
            $_POST['mechanic'],
            $_POST['notes'],
            $_POST['cost'],
            $_POST['km_hr_reading'],
            $_POST['task_id']
        ]);

        header("Location: maintenance.php?status=success");
        exit;
    } catch (PDOException $e) {
        die("Database Error: " . $e->getMessage());
    }
}