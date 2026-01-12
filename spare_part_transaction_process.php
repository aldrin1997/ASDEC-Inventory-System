<?php
// CRITICAL: Start Output Buffering immediately to prevent JSON parsing errors
ob_start();

session_start();
// TEMPORARY FIX: Hide warnings that interfere with JSON output
error_reporting(E_ERROR | E_PARSE); 
header('Content-Type: application/json');

require 'db_config.php'; 

$response = ['success' => false, 'message' => ''];
$current_user_id = $_SESSION['user_id'] ?? 0;

if ($current_user_id === 0) {
    $response['message'] = "Authentication failed. Please log in.";
    echo json_encode($response);
    ob_end_flush();
    exit;
}

$parts_table = 'spare_parts'; // Table name confirmed from user input

// --- 1. Explicit Validation of Required Fields (FIX for "Invalid input data provided") ---
$required_fields = ['material_id', 'transaction_type', 'quantity', 'destination_unit'];
foreach ($required_fields as $field) {
    // Check if the field is missing or an empty string after trimming
    if (!isset($_POST[$field]) || trim($_POST[$field]) === '') {
        $response['message'] = "Error: Required field '{$field}' is missing or empty. Please fill in all fields.";
        echo json_encode($response);
        ob_end_flush();
        exit;
    }
}

// Sanitize and extract input data
$material_id = (int)$_POST['material_id'];
$type = trim($_POST['transaction_type']);
$quantity = (int)$_POST['quantity']; 
$destination_unit = trim($_POST['destination_unit']);
$reference_doc = trim($_POST['reference_doc'] ?? '');
$notes = trim($_POST['notes'] ?? '');

// --- 2. Final Logic Validation ---
if ($material_id <= 0 || ($type !== 'IN' && $type !== 'OUT') || $quantity <= 0) {
    $response['message'] = "Transaction Error: ID, Type, or Quantity value is invalid.";
    echo json_encode($response);
    ob_end_flush();
    exit;
}

try {
    if (!isset($pdo)) {
        throw new Exception("Database connection object (\$pdo) not found.");
    }
    
    $pdo->beginTransaction();

    // 3. Fetch Current Stock and Lock Row (SELECT FOR UPDATE)
    $stmt = $pdo->prepare("SELECT current_stock, site_location FROM {$parts_table} WHERE id = ? FOR UPDATE");
    $stmt->execute([$material_id]);
    $material = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$material) {
        $pdo->rollBack();
        $response['message'] = "Spare Part not found.";
        echo json_encode($response);
        ob_end_flush();
        exit;
    }

    $current_stock_before = (int)$material['current_stock'];
    $new_stock = $current_stock_before;

    // 4. Calculate New Stock and Validate
    if ($type === 'OUT') {
        if ($quantity > $current_stock_before) {
            $pdo->rollBack();
            $response['message'] = "Stock OUT failed: Cannot issue {$quantity} units. Only {$current_stock_before} available.";
            echo json_encode($response);
            ob_end_flush();
            exit;
        }
        $new_stock = $current_stock_before - $quantity;
        $transaction_message = "issued to " . $destination_unit;
        
    } elseif ($type === 'IN') {
        $new_stock = $current_stock_before + $quantity;
        $transaction_message = "received in " . $destination_unit;
    }

    // 5. Update the spare_parts table (requires 'updated_at' column)
    $updateStmt = $pdo->prepare("UPDATE {$parts_table} SET current_stock = ?, site_location = ?, updated_at = NOW() WHERE id = ?");
    $updateResult = $updateStmt->execute([$new_stock, $destination_unit, $material_id]); 
    
    if (!$updateResult) {
        throw new Exception("Failed to update spare part stock and location.");
    }

    // 6. Insert record into SPARE_PART_TRANSACTIONS table
    $insertStmt = $pdo->prepare("INSERT INTO SPARE_PART_TRANSACTIONS (
        material_id, user_id, transaction_type, quantity, current_stock_before, 
        current_stock_after, destination_unit, reference_doc, notes, transaction_date
    ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW()
    )");
    
    $insertResult = $insertStmt->execute([
        $material_id, $current_user_id, $type, $quantity, $current_stock_before, 
        $new_stock, $destination_unit, $reference_doc, $notes
    ]);

    if (!$insertResult) {
        throw new Exception("Failed to insert transaction log.");
    }

    // 7. Commit
    $pdo->commit();
    $response['success'] = true;
    $response['message'] = "Spare Part successfully {$transaction_message}. Stock is now: {$new_stock}.";

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $response['message'] = "Database Transaction Failed: " . $e->getMessage();
    error_log("Spare Part Transaction DB Error: " . $e->getMessage()); 

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $response['message'] = "System Error: " . $e->getMessage();
    error_log("Spare Part Transaction System Error: " . $e->getMessage());
}

// Clear the buffer of any accidental HTML output before sending final JSON
ob_clean(); 
echo json_encode($response);
// CRITICAL: Send the JSON output now
ob_end_flush();
?>