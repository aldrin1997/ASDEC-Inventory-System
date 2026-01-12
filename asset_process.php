<?php
session_start();
header('Content-Type: application/json');

// Use the relative path to your config file
require 'db_config.php'; 

$response = ['success' => false, 'message' => ''];

// 1. Authentication Check
if (!isset($_SESSION['user_id'])) {
    $response['message'] = "Authentication failed. Please log in.";
    echo json_encode($response);
    exit;
}

// 2. Input Validation (Ensure required fields are present)
$required_fields = ['asset_code', 'description', 'asset_type', 'unit_of_measure', 'current_stock', 'condition', 'site_location', 'action'];
foreach ($required_fields as $field) {
    if (!isset($_POST[$field]) || trim($_POST[$field]) === '') {
        $response['message'] = "Error: Required field '{$field}' is missing or empty.";
        echo json_encode($response);
        exit;
    }
}

// Extract and sanitize input data
$action = trim($_POST['action']);
$asset_code = trim($_POST['asset_code']);
$description = trim($_POST['description']);
$asset_type = trim($_POST['asset_type']);
$unit_of_measure = trim($_POST['unit_of_measure']);
$brand = trim($_POST['brand'] ?? '');
$model = trim($_POST['model'] ?? '');
$serial_number = trim($_POST['serial_number'] ?? '');
$current_stock = (int)$_POST['current_stock'];
$condition = trim($_POST['condition']);
$site_location = trim($_POST['site_location']);
$remarks = trim($_POST['remarks'] ?? '');
$asset_id = (int)($_POST['id'] ?? 0); // Only relevant for 'edit'

try {
    if (!isset($pdo)) {
        throw new Exception("Database connection object (\$pdo) not found.");
    }

    if ($action === 'add') {
        // --- ADD NEW ASSET LOGIC ---
        
        // Check for duplicate asset code before inserting
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM ASSETS WHERE asset_code = ?");
        $checkStmt->execute([$asset_code]);
        if ($checkStmt->fetchColumn() > 0) {
            $response['message'] = "Error: Asset Code '{$asset_code}' already exists.";
            echo json_encode($response);
            exit;
        }

        $sql = "INSERT INTO ASSETS (
            asset_code, description, asset_type, unit_of_measure, brand, model, 
            serial_number, current_stock, `condition`, site_location, remarks, created_at, updated_at
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW()
        )";

        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            $asset_code, $description, $asset_type, $unit_of_measure, $brand, $model, 
            $serial_number, $current_stock, $condition, $site_location, $remarks
        ]);

        if ($result) {
            $response['success'] = true;
            $response['message'] = "Asset '{$asset_code}' added successfully!";
        } else {
            $response['message'] = "Failed to add the asset to the database.";
        }

    } elseif ($action === 'edit') {
        // --- EDIT ASSET LOGIC ---
        
        if ($asset_id <= 0) {
            $response['message'] = "Error: Invalid asset ID for editing.";
            echo json_encode($response);
            exit;
        }

        // Check for duplicate asset code, excluding the current asset being edited
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM ASSETS WHERE asset_code = ? AND id != ?");
        $checkStmt->execute([$asset_code, $asset_id]);
        if ($checkStmt->fetchColumn() > 0) {
            $response['message'] = "Error: Asset Code '{$asset_code}' is already assigned to another asset.";
            echo json_encode($response);
            exit;
        }

        $sql = "UPDATE ASSETS SET
            asset_code = ?, description = ?, asset_type = ?, unit_of_measure = ?, 
            brand = ?, model = ?, serial_number = ?, current_stock = ?, 
            `condition` = ?, site_location = ?, remarks = ?, updated_at = NOW()
            WHERE id = ?
        ";

        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            $asset_code, $description, $asset_type, $unit_of_measure, $brand, $model, 
            $serial_number, $current_stock, $condition, $site_location, $remarks, $asset_id
        ]);

        if ($result) {
            $response['success'] = true;
            $response['message'] = "Asset '{$asset_code}' updated successfully!";
        } else {
            $response['message'] = "Failed to update the asset in the database.";
        }

    } else {
        $response['message'] = "Invalid action specified: {$action}";
    }

} catch (PDOException $e) {
    // Catch database-specific errors
    error_log("Asset Process Database Error: " . $e->getMessage());
    $response['message'] = "A database error occurred. Please check the server logs.";
} catch (Exception $e) {
    // Catch general errors (like missing $pdo)
    error_log("Asset Process Error: " . $e->getMessage());
    $response['message'] = "A system error occurred: " . $e->getMessage();
}

echo json_encode($response);
?>