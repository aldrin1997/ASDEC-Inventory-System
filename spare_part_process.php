<?php
session_start();
header('Content-Type: application/json');

require 'db_config.php'; 

$response = ['success' => false, 'message' => ''];

if (!isset($_SESSION['user_id'])) {
    $response['message'] = "Authentication failed. Please log in.";
    echo json_encode($response);
    exit;
}

$required_fields = ['item_code', 'description', 'unit_of_measure', 'current_stock', 'action'];
foreach ($required_fields as $field) {
    if (!isset($_POST[$field]) || trim($_POST[$field]) === '') {
        $response['message'] = "Error: Required field '{$field}' is missing or empty.";
        echo json_encode($response);
        exit;
    }
}

// Extract and sanitize input data
$action = trim($_POST['action']);
$item_code = trim($_POST['item_code']); // Matches user's table
$description = trim($_POST['description']);
$part_number = trim($_POST['part_number'] ?? ''); // Matches user's table
$brand = trim($_POST['brand'] ?? '');
$unit_of_measure = trim($_POST['unit_of_measure']);
$current_stock = (int)$_POST['current_stock']; // CRITICAL: Now an integer
$site_location = trim($_POST['site_location'] ?? '');
$remarks = trim($_POST['remarks'] ?? '');
$material_id = (int)($_POST['id'] ?? 0); 

try {
    if (!isset($pdo)) {
        throw new Exception("Database connection object (\$pdo) not found.");
    }

    $table_name = 'spare_parts'; // ASSUMED table name

    if ($action === 'add') {
        // Check for duplicate item code
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM {$table_name} WHERE item_code = ?");
        $checkStmt->execute([$item_code]);
        if ($checkStmt->fetchColumn() > 0) {
            $response['message'] = "Error: Item Code '{$item_code}' already exists.";
            echo json_encode($response);
            exit;
        }

        $sql = "INSERT INTO {$table_name} (
            item_code, description, part_number, brand, unit_of_measure, 
            current_stock, site_location, remarks
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?
        )";

        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            $item_code, $description, $part_number, $brand, $unit_of_measure, 
            $current_stock, $site_location, $remarks
        ]);

        if ($result) {
            $response['success'] = true;
            $response['message'] = "Spare Part '{$item_code}' added successfully!";
        } else {
            $response['message'] = "Failed to add the spare part to the database.";
        }

    } elseif ($action === 'edit') {
        // Edit logic remains similar
        if ($material_id <= 0) {
            $response['message'] = "Error: Invalid spare part ID for editing.";
            echo json_encode($response);
            exit;
        }

        $sql = "UPDATE {$table_name} SET
            item_code = ?, description = ?, part_number = ?, brand = ?, unit_of_measure = ?, 
            current_stock = ?, site_location = ?, remarks = ?, updated_at = NOW()
            WHERE id = ?
        ";

        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            $item_code, $description, $part_number, $brand, $unit_of_measure, 
            $current_stock, $site_location, $remarks, $material_id
        ]);

        if ($result) {
            $response['success'] = true;
            $response['message'] = "Spare Part '{$item_code}' updated successfully!";
        } else {
            $response['message'] = "Failed to update the spare part in the database.";
        }
    } else {
        $response['message'] = "Invalid action specified: {$action}";
    }

} catch (PDOException $e) {
    error_log("Spare Part Process DB Error: " . $e->getMessage());
    $response['message'] = "A database error occurred. Please check the server logs.";
} catch (Exception $e) {
    error_log("Spare Part Process System Error: " . $e->getMessage());
    $response['message'] = "A system error occurred: " . $e->getMessage();
}

echo json_encode($response);
?>