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
    // Use the relative path to your config file
    require 'db_config.php'; 
    if (!isset($pdo) || $pdo === null) {
        sendJsonResponse(false, 'Database Setup Error: $pdo object not created. Check your db_config.php file contents.');
    }
} catch (Throwable $e) {
    sendJsonResponse(false, 'Fatal Error: Could not include db_config.php. Check the file path and permissions.');
}


// --- 2. Authentication Check ---
if (!isset($_SESSION['user_id'])) {
    sendJsonResponse(false, 'Authentication required. Please log in.', ['redirect' => 'login.php']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(false, 'Invalid request method.');
}

// --- 3. Data Sanitization and Retrieval ---
$action = $_POST['action'] ?? '';
$tool_id = (int)($_POST['id'] ?? 0);

$item_code = trim($_POST['item_code'] ?? '');
$tool_scope = trim($_POST['tool_type'] ?? ''); 
$description = trim($_POST['description'] ?? '');
$brand = trim($_POST['brand'] ?? null);
$unit_of_measure = trim($_POST['unit_of_measure'] ?? 'UNIT');
$condition_val = trim($_POST['condition'] ?? 'OPERATIONAL'); // Renamed PHP variable
$current_stock = (int)($_POST['current_stock'] ?? 0);
$site_location = trim($_POST['site_location'] ?? 'Tool Room'); 
$remarks = trim($_POST['remarks'] ?? null);


// Validate required fields
if (empty($item_code) || empty($description) || empty($tool_scope) || $current_stock < 0) {
    sendJsonResponse(false, 'Missing required fields (Tool Code, Description, Tool Scope/Type, or Stock).');
}

// --- 4. Main Transaction Logic ---
try {
    if ($action === 'add') {
        // --- ADD NEW TOOL LOGIC ---
        
        // Check for item_code uniqueness to avoid database errors
        $check_sql = "SELECT id FROM TOOLS WHERE item_code = ?";
        $check_stmt = $pdo->prepare($check_sql);
        $check_stmt->execute([$item_code]);
        if ($check_stmt->fetch()) {
            sendJsonResponse(false, "Error: The Tool/Item Code **$item_code** already exists in the inventory. Please use a unique code.");
        }
        
        // **FIXED SQL: 'condition' is now enclosed in backticks (`condition`)**
        $sql = "INSERT INTO TOOLS (
            item_code, tool_scope, description, brand, 
            unit_of_measure, `condition`, current_stock, 
            site_location, remarks
        ) VALUES (
            ?, ?, ?, ?, 
            ?, ?, ?, 
            ?, ?
        )";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            $item_code, $tool_scope, $description, $brand, 
            $unit_of_measure, $condition_val, $current_stock, // Used the new variable here
            $site_location, $remarks
        ]);

        if ($result) {
            sendJsonResponse(true, "Tool **$item_code** added successfully to inventory.");
        } else {
            sendJsonResponse(false, "Failed to add tool. Database error occurred after execution.");
        }

    } elseif ($action === 'edit') {
        // --- EDIT EXISTING TOOL LOGIC ---
        if ($tool_id === 0) {
            sendJsonResponse(false, 'Tool ID is required for editing.');
        }

        // **FIXED SQL: 'condition' is now enclosed in backticks (`condition`)**
        $sql = "UPDATE TOOLS SET 
            item_code = ?, tool_scope = ?, description = ?, 
            brand = ?, unit_of_measure = ?, `condition` = ?, 
            current_stock = ?, site_location = ?, remarks = ?
            WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            $item_code, $tool_scope, $description, 
            $brand, $unit_of_measure, $condition_val, // Used the new variable here
            $current_stock, $site_location, $remarks, $tool_id
        ]);

        if ($result !== false) {
            sendJsonResponse(true, "Tool **$item_code** details updated successfully.");
        } else {
            sendJsonResponse(false, "Failed to update tool details. Database error occurred.");
        }

    } else {
        sendJsonResponse(false, 'Invalid action specified: ' . htmlspecialchars($action));
    }

} catch (PDOException $e) {
    // Log the detailed error (for server admin)
    error_log("Tool Process PDO Error: " . $e->getMessage());
    // Keep the specific error message for debugging purposes
    sendJsonResponse(false, 'CRITICAL DATABASE ERROR: ' . $e->getMessage());
}

?>