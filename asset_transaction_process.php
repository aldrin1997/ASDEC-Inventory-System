<?php
session_start();
header('Content-Type: application/json');

// Include your database configuration
require 'db_config.php'; 

$response = ['success' => false, 'message' => ''];
$current_user_id = $_SESSION['user_id'] ?? 0;

// 1. Authentication and Basic Validation
if ($current_user_id === 0) {
    $response['message'] = "Authentication failed. Please log in.";
    echo json_encode($response);
    exit;
}

$required_fields = ['asset_id', 'transaction_type', 'quantity', 'destination_unit'];
foreach ($required_fields as $field) {
    if (!isset($_POST[$field]) || trim($_POST[$field]) === '') {
        $response['message'] = "Error: Required field '{$field}' is missing.";
        echo json_encode($response);
        exit;
    }
}

// Sanitize and extract input data
$asset_id = (int)$_POST['asset_id'];
$type = trim($_POST['transaction_type']);
$quantity = (int)$_POST['quantity'];
$destination_unit = trim($_POST['destination_unit']);
$reference_doc = trim($_POST['reference_doc'] ?? '');
$notes = trim($_POST['notes'] ?? '');

if ($asset_id <= 0 || ($type !== 'IN' && $type !== 'OUT') || $quantity <= 0) {
    $response['message'] = "Invalid input data provided.";
    echo json_encode($response);
    exit;
}

try {
    if (!isset($pdo)) {
        throw new Exception("Database connection object (\$pdo) not found.");
    }
    
    // Start a transaction to ensure both stock update and log insert succeed
    $pdo->beginTransaction();

    // 2. Fetch Current Stock and Lock Row (SELECT FOR UPDATE)
    $stmt = $pdo->prepare("SELECT current_stock, site_location FROM ASSETS WHERE id = ? FOR UPDATE");
    $stmt->execute([$asset_id]);
    $asset = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$asset) {
        $pdo->rollBack();
        $response['message'] = "Asset not found.";
        echo json_encode($response);
        exit;
    }

    $current_stock_before = $asset['current_stock'];
    $new_stock = $current_stock_before;
    $current_location = $asset['site_location'];

    // 3. Calculate New Stock and Validate
    if ($type === 'OUT') {
        if ($quantity > $current_stock_before) {
            $pdo->rollBack();
            $response['message'] = "Check OUT failed: Cannot deploy {$quantity} units. Only {$current_stock_before} available.";
            echo json_encode($response);
            exit;
        }
        $new_stock = $current_stock_before - $quantity;
        // When checking OUT, the site_location of the asset is updated to the deployment location
        $new_location = $destination_unit; 
        $transaction_message = "deployed to " . $destination_unit;
        
    } elseif ($type === 'IN') {
        $new_stock = $current_stock_before + $quantity;
        // When checking IN, the location is updated to the return location (e.g., Warehouse/Depot)
        $new_location = $destination_unit; 
        $transaction_message = "returned to " . $destination_unit;
    }

    // 4. Update the ASSETS table
    $updateStmt = $pdo->prepare("UPDATE ASSETS SET current_stock = ?, site_location = ?, updated_at = NOW() WHERE id = ?");
    $updateResult = $updateStmt->execute([$new_stock, $new_location, $asset_id]);
    
    if (!$updateResult) {
        throw new Exception("Failed to update asset stock and location.");
    }

    // 5. Insert record into ASSET_TRANSACTIONS table
    $insertStmt = $pdo->prepare("INSERT INTO ASSET_TRANSACTIONS (
        asset_id, user_id, transaction_type, quantity, current_stock_before, 
        current_stock_after, destination_unit, reference_doc, notes, transaction_date
    ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW()
    )");
    
    $insertResult = $insertStmt->execute([
        $asset_id, $current_user_id, $type, $quantity, $current_stock_before, 
        $new_stock, $destination_unit, $reference_doc, $notes
    ]);

    if (!$insertResult) {
        throw new Exception("Failed to insert transaction log.");
    }

    // 6. Commit the transaction if both operations succeeded
    $pdo->commit();
    $response['success'] = true;
    $response['message'] = "Asset {$asset_id} successfully {$transaction_message}. Stock is now: {$new_stock}.";

} catch (PDOException $e) {
    // If an error occurred, roll back the changes
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Asset Transaction Database Error: " . $e->getMessage());
    $response['message'] = "Database Error: " . $e->getMessage();

} catch (Exception $e) {
    // Catch general errors
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Asset Transaction System Error: " . $e->getMessage());
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>