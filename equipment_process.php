<?php
session_start();
// Start output buffering to prevent unwanted output from breaking the header redirect
ob_start();

require 'db_config.php'; 

// Function to set session message, type, and redirect to equipment.php
function redirect_with_message($success, $message) {
    $_SESSION['status_message'] = $message;
    // Set an explicit status type for the Bootstrap styling in equipment.php
    $_SESSION['status_type'] = $success ? 'success' : 'error'; 
    
    // Clean the output buffer before echoing the JSON
    ob_end_clean(); // Clean any output
    header('Location: equipment.php');
    exit;
}

/**
 * Logs a change into the EQUIPMENT_HISTORY table using the user's specific table structure.
 * This is primarily for Location/Status tracking.
 */
function log_equipment_change($pdo, $equipment_id, $new_location, $new_status, $notes) {
    $user_id = $_SESSION['user_id'] ?? null;
    
    $sql = "INSERT INTO equipment_history 
            (equipment_id, new_location, new_status, user_id, notes) 
            VALUES (?, ?, ?, ?, ?)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $equipment_id,
        $new_location,
        $new_status, // Note: This will be null if not tracked/passed
        $user_id,
        $notes
    ]);
}


// Security Check
if (!isset($_SESSION['user_id'])) {
    redirect_with_message(false, "Authentication failed. Please log in.");
}

$action = $_POST['action'] ?? '';
$upload_dir = 'uploads/equipment_images/';

// --- File Upload Handler (Unchanged) ---
$image_path = null;
$new_file_uploaded = false;

if (isset($_FILES['unit_image']) && $_FILES['unit_image']['error'] == UPLOAD_ERR_OK) {
    $file_tmp = $_FILES['unit_image']['tmp_name'];
    $file_name = uniqid('img_') . '_' . basename($_FILES['unit_image']['name']);
    $destination = $upload_dir . $file_name;

    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    if (move_uploaded_file($file_tmp, $destination)) {
        $image_path = $file_name;
        $new_file_uploaded = true;
    } else {
        redirect_with_message(false, "File upload failed. Check folder permissions.");
    }
}
// --- End File Upload Handler ---


// --- Data Validation and Sanitization (Unchanged) ---
$unit_no = trim($_POST['unit_no'] ?? '');
$item_type = trim($_POST['item_type'] ?? '');
$site_location = trim($_POST['site_location'] ?? '');
$date_purchase = trim($_POST['date_purchase'] ?? null);

if (empty($unit_no) || empty($item_type) || empty($site_location)) {
    redirect_with_message(false, "Unit No., Item Type, and Site Location are required fields.");
}


try {
    if (!isset($pdo)) {
        throw new Exception("Database connection is unavailable.");
    }
    
    $data_fields = [
        'unit_no' => $unit_no,
        'item_type' => $item_type,
        'item_no' => $_POST['item_no'] ?? null,
        'brand' => $_POST['brand'] ?? null,
        'model' => $_POST['model'] ?? null,
        'serial' => $_POST['serial'] ?? null,
        'size' => $_POST['size'] ?? null,
        'date_purchase' => $date_purchase,
        'amount' => $_POST['amount'] ?? 0.00,
        'supplier' => $_POST['supplier'] ?? null,
        'site_location' => $site_location,
        'length_of_service' => $_POST['length_of_service'] ?? null, 
        // Note: Assuming the EQUIPMENT table does not track 'status' explicitly, 
        // status tracking via edit is disabled.
        'status' => 'WORKING' // Default or retrieved status
    ];

    if ($action === 'add_equipment') {
        
        // Check for existing Unit No.
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM EQUIPMENT WHERE unit_no = ?");
        $stmt->execute([$unit_no]);
        if ($stmt->fetchColumn() > 0) {
            redirect_with_message(false, "Error: Unit No. '{$unit_no}' already exists. Please choose a unique number.");
        }
        
        // Prepare INSERT statement
        $cols = array_keys($data_fields);
        // Exclude 'status' from the INSERT if it's not a real column
        if (!array_key_exists('status', $data_fields) || $data_fields['status'] === 'WORKING') {
            unset($data_fields['status']);
        }

        if ($image_path !== null) {
            $cols[] = 'image_path';
            $data_fields['image_path'] = $image_path;
        }
        $cols = array_keys($data_fields); // Re-index keys after unsetting 'status'

        $placeholders = implode(', ', array_fill(0, count($cols), '?'));
        $sql = "INSERT INTO EQUIPMENT (" . implode(', ', $cols) . ") VALUES ({$placeholders})";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute(array_values($data_fields));

        if ($result) {
            // Log the creation and initial location
            log_equipment_change(
                $pdo, 
                $unit_no, 
                $site_location, 
                'WORKING', // Log initial status if known
                "New equipment unit added."
            );
            redirect_with_message(true, "Equipment unit '{$unit_no}' successfully added.");
        } else {
            redirect_with_message(false, "Failed to add equipment. Database error.");
        }

    } elseif ($action === 'edit_equipment') {
        
        $original_unit_no = trim($_POST['original_unit_no'] ?? '');
        if (empty($original_unit_no)) {
             redirect_with_message(false, "Error: Original Unit ID is missing for the edit operation.");
        }

        // --- 1. Fetch Current Data for Comparison ---
        $stmt_old = $pdo->prepare("SELECT * FROM EQUIPMENT WHERE unit_no = ?");
        $stmt_old->execute([$original_unit_no]);
        $old_data = $stmt_old->fetch(PDO::FETCH_ASSOC);

        if (!$old_data) {
             redirect_with_message(false, "Error: Equipment unit '{$original_unit_no}' not found.");
        }
        
        // --- 2. Prepare UPDATE statement and parameter list ---
        $set_clauses = [];
        $params = [];
        $is_updated = false;
        
        $old_site_location = trim($old_data['site_location'] ?? '');
        $new_site_location = $data_fields['site_location'];
        
        $location_changed = ($old_site_location !== $new_site_location);
        
        // Compare and build update query (Logs ALL field changes to update the EQUIPMENT table)
        foreach ($data_fields as $col => $new_value) {
            // Skip 'status' if it's not a real column
            if ($col === 'status') continue; 
            
            // Normalize values for comparison: trim, handle nulls/empty strings
            $old_value = trim($old_data[$col] ?? '');
            $new_value_norm = trim($new_value ?? '');
            
            if ($old_value !== $new_value_norm) {
                $set_clauses[] = "{$col} = ?";
                $params[] = $new_value; 
                $is_updated = true;
            }
        }

        // Handle image update comparison separately
        if ($new_file_uploaded) {
            if ($image_path !== $old_data['image_path']) {
                $set_clauses[] = "image_path = ?";
                $params[] = $image_path;
                $is_updated = true;
            }
        }
        
        if (!$is_updated) {
            redirect_with_message(true, "No changes detected for Equipment unit '{$unit_no}'.");
        }

        // --- 3. Execute UPDATE ---
        // Add WHERE clause parameters (original_unit_no is the identifier for the row)
        $params[] = $original_unit_no;
        
        $sql = "UPDATE EQUIPMENT SET " . implode(', ', $set_clauses) . " WHERE unit_no = ?";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute($params);

        if ($result) {
             // If unit_no itself was changed, we need to update the history equipment_id references
            if ($original_unit_no !== $unit_no) {
                $stmt_hist = $pdo->prepare("UPDATE equipment_history SET equipment_id = ? WHERE equipment_id = ?");
                $stmt_hist->execute([$unit_no, $original_unit_no]);
            }
            
            // --- 4. Log Location Change (Only if the location field was actually updated) ---
            if ($location_changed) {
                $log_notes = "Location updated during detail edit. Previous location: {$old_site_location}.";
                log_equipment_change(
                    $pdo, 
                    $unit_no, 
                    $new_site_location, 
                    $old_data['status'] ?? null, // Status is null unless explicitly passed
                    $log_notes
                );
            }
            // ⚠️ WARNING: Your history table structure does not allow logging general detail changes (like Brand/Model).
            // Only location changes are logged as a new entry.
            redirect_with_message(true, "Equipment unit '{$unit_no}' details successfully updated. Location change was logged.");
        } else {
            redirect_with_message(false, "Failed to update equipment. Database error.");
        }

    } else {
        redirect_with_message(false, "Invalid action specified.");
    }

} catch (PDOException $e) {
    error_log("PDO Error in equipment_process.php: " . $e->getMessage());
    redirect_with_message(false, "A critical database error occurred: " . $e->getMessage());
} catch (Exception $e) {
    redirect_with_message(false, "System Error: " . $e->getMessage());
}
?>