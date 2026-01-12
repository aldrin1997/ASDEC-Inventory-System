<?php
session_start();
require 'db_config.php'; 

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $_POST['action'] !== 'add_document') {
    $_SESSION['status_message'] = "<div class='alert alert-danger'>Invalid request method or action.</div>";
    header('Location: equipment.php');
    exit;
}

$equipment_id = $_POST['equipment_id'] ?? null;
$doc_type = trim($_POST['doc_type'] ?? '');
$document_title = trim($_POST['document_title'] ?? '');
$issue_date = trim($_POST['issue_date'] ?? null);
$expiry_date = trim($_POST['expiry_date'] ?? null);

if (empty($equipment_id) || empty($doc_type)) {
    $_SESSION['status_message'] = "<div class='alert alert-danger'>Required fields (Equipment ID and Document Type) are missing.</div>";
    header('Location: equipment.php');
    exit;
}

$upload_dir = 'uploads/equipment_documents/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// File Upload Logic
$file_path = null;
if (isset($_FILES['doc_file']) && $_FILES['doc_file']['error'] == UPLOAD_ERR_OK) {
    $file_name = uniqid('doc_') . '_' . basename($_FILES['doc_file']['name']);
    $target_file = $upload_dir . $file_name;
    
    // Move the uploaded file
    if (move_uploaded_file($_FILES['doc_file']['tmp_name'], $target_file)) {
        $file_path = $file_name; // Store just the file name in the DB
    } else {
        $_SESSION['status_message'] = "<div class='alert alert-danger'>Error uploading file.</div>";
        header('Location: equipment.php');
        exit;
    }
}

// Database Insert Logic
try {
    if (isset($pdo)) {
        // NOTE: This assumes you have a table named 'EQUIPMENT_DOCUMENTS'
        $sql = "INSERT INTO EQUIPMENT_DOCUMENTS (equipment_id, doc_type, title, file_path, issue_date, expiry_date, uploaded_by, upload_date) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $equipment_id,
            $doc_type,
            $document_title,
            $file_path,
            $issue_date ?: null, // Use null for empty dates
            $expiry_date ?: null,
            $_SESSION['user_id'] // Assuming user_id is the user who uploaded the doc
        ]);

        $_SESSION['status_message'] = "<div class='alert alert-success'>Document uploaded successfully!</div>";
    } else {
        $_SESSION['status_message'] = "<div class='alert alert-danger'>Database connection error.</div>";
    }
} catch (PDOException $e) {
    $_SESSION['status_message'] = "<div class='alert alert-danger'>Database Error: Could not save document record. " . $e->getMessage() . "</div>";
}

header('Location: equipment.php');
exit;
?>