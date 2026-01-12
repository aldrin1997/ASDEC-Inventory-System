<?php
session_start();
require 'db_config.php'; // Ensure this path is correct

if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['action'])) {
    header('Location: vehicle.php');
    exit;
}

$action = $_POST['action'];
$vehicle_id = filter_input(INPUT_POST, 'vehicle_id', FILTER_VALIDATE_INT);

if (!$vehicle_id) {
    $_SESSION['status_message'] = "Error: Invalid Vehicle ID provided for document processing.";
    header('Location: vehicle.php');
    exit;
}

if ($action === 'add_document') {
    $doc_type = trim($_POST['doc_type'] ?? '');
    $document_title = trim($_POST['document_title'] ?? '');
    $issue_date = trim($_POST['issue_date'] ?? null);
    $expiry_date = trim($_POST['expiry_date'] ?? null);

    $upload_dir = 'uploads/vehicle_docs/';
    $file_path = null;

    // 1. Handle File Upload
    if (isset($_FILES['doc_file']) && $_FILES['doc_file']['error'] === UPLOAD_ERR_OK) {
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_name = uniqid('doc_', true) . '.' . pathinfo($_FILES['doc_file']['name'], PATHINFO_EXTENSION);
        $destination = $upload_dir . $file_name;

        if (move_uploaded_file($_FILES['doc_file']['tmp_name'], $destination)) {
            $file_path = $destination;
        } else {
            $_SESSION['status_message'] = "Error: Failed to move uploaded file.";
            header('Location: vehicle.php');
            exit;
        }
    } else {
        $_SESSION['status_message'] = "Error: Document file is required.";
        header('Location: vehicle.php');
        exit;
    }

    // 2. Insert into Database
    try {
        $sql = 'INSERT INTO VEHICLE_DOCUMENTS (vehicle_id, doc_type, document_title, issue_date, expiry_date, file_path) 
                VALUES (?, ?, ?, ?, ?, ?)';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $vehicle_id, 
            $doc_type, 
            $document_title ?: null, 
            $issue_date ?: null, 
            $expiry_date ?: null, 
            $file_path
        ]);

        $_SESSION['status_message'] = "Success: New document uploaded successfully for Vehicle ID: " . $vehicle_id;
    } catch (PDOException $e) {
        // Log the error and delete the uploaded file if the DB insert fails
        if ($file_path && file_exists($file_path)) {
            unlink($file_path);
        }
        $_SESSION['status_message'] = "Database Error: Failed to add document. " . $e->getMessage();
    }
}

// Redirect back to the vehicle page to show the status message
header('Location: vehicle.php');
exit;
?>