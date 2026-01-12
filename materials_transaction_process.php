<?php
session_start();
header('Content-Type: application/json');

// Assumes db_config.php contains the PDO connection $pdo
require 'db_config.php';

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_id'])) {
        $response['message'] = "User is not logged in.";
        echo json_encode($response);
        exit;
    }

    // Sanitize and validate inputs
    $material_id = filter_input(INPUT_POST, 'material_id', FILTER_VALIDATE_INT);
    $transaction_type = filter_input(INPUT_POST, 'transaction_type', FILTER_SANITIZE_STRING);
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_FLOAT);
    $reference_doc = filter_input(INPUT_POST, 'reference_doc', FILTER_SANITIZE_STRING);
    $destination_unit = filter_input(INPUT_POST, 'destination_unit', FILTER_SANITIZE_STRING);
    $notes = filter_input(INPUT_POST, 'notes', FILTER_SANITIZE_STRING);
    $user_id = $_SESSION['user_id'];

    if (!$material_id || !$quantity || $quantity <= 0 || !in_array($transaction_type, ['IN', 'OUT'])) {
        $response['message'] = "Invalid input data. Check material ID, quantity, and transaction type.";
        echo json_encode($response);
        exit;
    }
    
    // Begin Transaction to ensure stock update and history save are successful together
    $pdo->beginTransaction();

    try {
        // 1. Fetch current stock (and lock the row for safety)
        $stmt = $pdo->prepare("SELECT current_stock FROM materials WHERE id = ? FOR UPDATE"); 
        $stmt->execute([$material_id]);
        $material = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$material) {
            throw new Exception("Material not found.");
        }

        $current_stock = (float)$material['current_stock'];
        $new_stock = $current_stock;

        // 2. Calculate new stock
        if ($transaction_type === 'IN') {
            $new_stock = $current_stock + $quantity;
        } elseif ($transaction_type === 'OUT') {
            if ($current_stock < $quantity) {
                throw new Exception("Stock OUT failed: Insufficient stock. Available: " . number_format($current_stock, 3));
            }
            $new_stock = $current_stock - $quantity;
        }

        // 3. Update material stock in the MATERIALS table
        $update_stmt = $pdo->prepare("UPDATE materials SET current_stock = ? WHERE id = ?");
        $update_stmt->execute([$new_stock, $material_id]);

        // 4. Record the transaction in the material_transactions history table
        // We use CURDATE() for transaction_date and rely on the DB default for created_at
        $history_stmt = $pdo->prepare("
            INSERT INTO material_transactions 
            (material_id, transaction_date, transaction_type, quantity, user_id, reference_doc, destination_unit, notes) 
            VALUES (?, CURDATE(), ?, ?, ?, ?, ?, ?)
        ");
        
        $history_stmt->execute([
            $material_id, 
            $transaction_type, 
            $quantity, 
            $user_id, 
            $reference_doc, 
            $destination_unit, 
            $notes
        ]);
        
        // Commit the transaction (both updates succeeded)
        $pdo->commit();
        
        $response['success'] = true;
        $response['message'] = "Stock {$transaction_type} of **" . number_format($quantity, 3) . " units** processed successfully. New stock: **" . number_format($new_stock, 3) . "**";

    } catch (Exception $e) {
        $pdo->rollBack();
        $response['message'] = "Transaction Error: " . $e->getMessage();
        error_log("Transaction Error: " . $e->getMessage());
    }
} else {
    $response['message'] = "Invalid request method.";
}

echo json_encode($response);
?>