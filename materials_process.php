<?php
session_start();
require 'db_config.php'; 

// Set header for JSON response
header('Content-Type: application/json');

// --- CRITICAL CHECK: Database Connection ---
if (!isset($pdo) || !($pdo instanceof PDO)) {
    echo json_encode(['success' => false, 'message' => 'System Error: Database connection object ($pdo) not available.']);
    exit;
}
// --- END CRITICAL CHECK ---

// Check for necessary session data
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in.']);
    exit;
}

$current_user_id = $_SESSION['user_id'];
$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// Check if form data was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    echo json_encode($response);
    exit;
}

try {
    // Sanitize and validate common fields
    $action = $_POST['action'] ?? '';
    $item_code = trim($_POST['item_code'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    // --- Material Fields ---
    $material_type = trim($_POST['material_type'] ?? 'GENERAL');
    $min_stock_level = (float)($_POST['min_stock_level'] ?? 5); 
    $part_number = trim($_POST['part_number'] ?? ''); 
    $brand = trim($_POST['brand'] ?? ''); 
    // -----------------------
    
    $unit_of_measure = trim($_POST['unit_of_measure'] ?? 'PC');
    $current_stock = (float)($_POST['current_stock'] ?? 0); 
    $site_location = trim($_POST['site_location'] ?? 'Materials Yard');
    
    // Kept this variable just in case, but REMOVED from SQL queries below:
    $material_scope = trim($_POST['material_scope'] ?? 'GENERAL'); 
    
    $remarks = trim($_POST['remarks'] ?? '');

    if (empty($item_code) || empty($description)) {
        throw new Exception("Item Code and Description are required.");
    }

    if ($action === 'add') {
        // --- ADD NEW MATERIAL ---
        
        // **UPDATED SQL**: Removed 'material_scope' from column list
        $sql = "INSERT INTO materials (
                    item_code, description, material_type, unit_of_measure, 
                    current_stock, min_stock_level, part_number, brand, site_location, remarks
                ) 
                VALUES (
                    :item_code, :description, :material_type, :unit_of_measure, 
                    :current_stock, :min_stock_level, :part_number, :brand, :site_location, :remarks
                )";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'item_code' => $item_code,
            // 'material_scope' => $material_scope, // <-- REMOVED
            'description' => $description,
            'material_type' => $material_type,
            'unit_of_measure' => $unit_of_measure,
            'current_stock' => $current_stock,
            'min_stock_level' => $min_stock_level,
            'part_number' => $part_number,
            'brand' => $brand,
            'site_location' => $site_location,
            'remarks' => $remarks
        ]);
        
        $new_material_id = $pdo->lastInsertId();

        // Log Initial Stock Transaction (Administrative action logged to unified 'transactions' table)
        if ($current_stock > 0) {
            $sql_log = "INSERT INTO transactions (item_type, item_id, user_id, transaction_type, quantity, location_from, location_to, notes)
                        VALUES ('MATERIAL', :item_id, :user_id, 'INITIAL_STOCK', :quantity, 'N/A', :location_to, :notes)";
            $stmt_log = $pdo->prepare($sql_log);
            $stmt_log->execute([
                'item_id' => $new_material_id,
                'user_id' => $current_user_id,
                'quantity' => $current_stock,
                'location_to' => $site_location,
                'notes' => "Initial Stock upon registration: " . $remarks
            ]);
        }
        
        $response = ['success' => true, 'message' => 'New material added successfully!'];

    } elseif ($action === 'edit') {
        // --- EDIT EXISTING MATERIAL ---
        
        $material_id = (int)($_POST['id'] ?? 0);
        if ($material_id <= 0) {
             throw new Exception("Invalid material ID for edit operation.");
        }

        // 1. Fetch old data for logging comparison (especially stock)
        $sql_old = "SELECT current_stock FROM materials WHERE id = ?";
        $stmt_old = $pdo->prepare($sql_old);
        $stmt_old->execute([$material_id]);
        $old_data = $stmt_old->fetch(PDO::FETCH_ASSOC);
        $old_stock = $old_data['current_stock'] ?? 0.0;
        
        // 2. Update the materials record
        // **UPDATED SQL**: Removed 'material_scope' from field list
        $sql = "UPDATE materials SET 
                item_code = :item_code, 
                description = :description, 
                material_type = :material_type, 
                unit_of_measure = :unit_of_measure, 
                current_stock = :current_stock, 
                min_stock_level = :min_stock_level, 
                part_number = :part_number, 
                brand = :brand, 
                site_location = :site_location, 
                remarks = :remarks
                WHERE id = :id";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'item_code' => $item_code,
            // 'material_scope' => $material_scope, // <-- REMOVED
            'description' => $description,
            'material_type' => $material_type,
            'unit_of_measure' => $unit_of_measure,
            'current_stock' => $current_stock,
            'min_stock_level' => $min_stock_level,
            'part_number' => $part_number,
            'brand' => $brand,
            'site_location' => $site_location,
            'remarks' => $remarks,
            'id' => $material_id
        ]);
        
        // 3. Log stock adjustment if stock was manually changed via edit form
        if (abs($current_stock - $old_stock) > 0.001) {
            $change = $current_stock - $old_stock;
            $log_type = ($change > 0) ? 'ADJUSTMENT_IN' : 'ADJUSTMENT_OUT';
            $log_quantity = abs($change);

            $sql_log = "INSERT INTO transactions (item_type, item_id, user_id, transaction_type, quantity, location_from, location_to, notes)
                        VALUES ('MATERIAL', :item_id, :user_id, :type, :quantity, :location_from, :location_to, :notes)";
            $stmt_log = $pdo->prepare($sql_log);
            $stmt_log->execute([
                'item_id' => $material_id,
                'user_id' => $current_user_id,
                'type' => $log_type,
                'quantity' => $log_quantity,
                'location_from' => $site_location, 
                'location_to' => $site_location, 
                'notes' => "Stock manually adjusted via Edit form. Old Stock: $old_stock, New Stock: $current_stock. " . $remarks
            ]);
        }

        $response = ['success' => true, 'message' => 'Material details updated successfully!'];

    } else {
        throw new Exception("Invalid action specified.");
    }

} catch (PDOException $e) {
    // Log the full database error
    error_log("Material Process DB Error: " . $e->getMessage());
    
    // Return a user-friendly error with the database message
    $response['message'] = "Database Error: Failed to process material. Check item code uniqueness or required fields. Details: " . $e->getMessage();
    
} catch (Exception $e) {
    // Log general PHP errors
    $response['message'] = "Application Error: " . $e->getMessage();
}

// Send the JSON response back to the JavaScript
echo json_encode($response);
exit;
?>