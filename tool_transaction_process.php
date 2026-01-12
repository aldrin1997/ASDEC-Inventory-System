<?php
session_start();
header('Content-Type: application/json');

// Function to send a JSON response and exit
function sendJsonResponse($success, $message, $data = []) {
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
    exit;
}

// --- 1. Database Connection Check ---
try {
    require 'db_config.php'; 
    if (!isset($pdo) || $pdo === null) {
        sendJsonResponse(false, 'Database Setup Error: $pdo object not created. Check your db_config.php file.');
    }
} catch (Throwable $e) {
    sendJsonResponse(false, 'Fatal Error: Could not include db_config.php. Check the file path and permissions.');
}

// --- 2. Authentication Check ---
if (!isset($_SESSION['user_id'])) {
    sendJsonResponse(false, 'Authentication required. Please log in.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(false, 'Invalid request method.');
}

// --- 3. Data Sanitization and Retrieval ---
$tool_id = (int)($_POST['tool_id'] ?? 0);
$user_id = (int)($_POST['user_id'] ?? $_SESSION['user_id']);
$transaction_type = trim($_POST['transaction_type'] ?? ''); // Should be 'IN' or 'OUT'
$quantity = (int)($_POST['quantity'] ?? 0);
$destination_unit = trim($_POST['destination_unit'] ?? '');
$reference_doc = trim($_POST['reference_doc'] ?? null);
$notes = trim($_POST['notes'] ?? null);

// --- 4. Basic Validation ---
if ($tool_id === 0 || $quantity <= 0 || empty($transaction_type) || empty($destination_unit)) {
    sendJsonResponse(false, 'Missing required transaction details (Tool ID, Quantity, Type, or Location).');
}

// Ensure transaction type is valid
if (!in_array($transaction_type, ['IN', 'OUT'])) {
    sendJsonResponse(false, 'Invalid transaction type specified.');
}

// Start Transaction to ensure both inventory update and record insertion are atomic
$pdo->beginTransaction();

try {
    // --- 5. Fetch Current Tool Status ---
    $sql_fetch = "SELECT current_stock, unit_of_measure, item_code FROM TOOLS WHERE id = ?";
    $stmt_fetch = $pdo->prepare($sql_fetch);
    $stmt_fetch->execute([$tool_id]);
    $tool = $stmt_fetch->fetch(PDO::FETCH_ASSOC);

    if (!$tool) {
        $pdo->rollBack();
        sendJsonResponse(false, "Tool ID $tool_id not found.");
    }

    $current_stock = (int)$tool['current_stock'];
    $item_code = $tool['item_code'];

    // --- 6. Calculate New Stock and Validate ---
    $new_stock = $current_stock;
    $log_type = ''; // Text for the log/user message

    if ($transaction_type === 'OUT') {
        if ($quantity > $current_stock) {
            $pdo->rollBack();
            sendJsonResponse(false, "Cannot check out $quantity. Only $current_stock {$tool['unit_of_measure']} available.");
        }
        $new_stock = $current_stock - $quantity;
        $log_type = 'Check OUT';
    } elseif ($transaction_type === 'IN') {
        $new_stock = $current_stock + $quantity;
        $log_type = 'Check IN';
    }

    // --- 7. Update Inventory (TOOLS table) ---
    $sql_update = "UPDATE TOOLS SET current_stock = ? WHERE id = ?";
    $stmt_update = $pdo->prepare($sql_update);
    $stmt_update->execute([$new_stock, $tool_id]);

    // --- 8. Record Transaction (TOOL_TRANSACTIONS table) ---
    $sql_insert_log = "INSERT INTO TOOL_TRANSACTIONS (
        tool_id, user_id, transaction_type, quantity, 
        current_stock_before, current_stock_after, 
        destination_unit, reference_doc, notes
    ) VALUES (
        ?, ?, ?, ?, 
        ?, ?, 
        ?, ?, ?
    )";

    $stmt_insert_log = $pdo->prepare($sql_insert_log);
    $stmt_insert_log->execute([
        $tool_id, $user_id, $transaction_type, $quantity,
        $current_stock, $new_stock,
        $destination_unit, $reference_doc, $notes
    ]);

    // Commit both operations if no errors occurred
    $pdo->commit();

    // --- 9. Success Message ---
    $message = "$log_type of **$quantity {$tool['unit_of_measure']}** of tool **$item_code** successfully recorded. New stock: $new_stock.";
    sendJsonResponse(true, $message);

} catch (PDOException $e) {
    // Rollback changes on error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Tool Transaction PDO Error: " . $e->getMessage());
    // Provide a detailed error message for debugging
    sendJsonResponse(false, 'Transaction Failed (DB Error): ' . $e->getMessage());
} catch (Throwable $e) {
    // Catch other unexpected errors
    error_log("Tool Transaction General Error: " . $e->getMessage());
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    sendJsonResponse(false, 'Transaction Failed (System Error): ' . $e->getMessage());
}

?>