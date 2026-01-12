<?php
// Start output buffering immediately to catch stray output
ob_start();
session_start();

// --- Configuration and Setup ---
require 'db_config.php'; // Ensure this path is correct

// Define the directory for image uploads
$upload_dir = "uploads/vehicle_images/"; 

// Ensure the necessary directory exists and is writable
if (!is_dir($upload_dir)) {
    // Attempt to create the directory
    if (!@mkdir($upload_dir, 0777, true)) {
        // Log error if directory creation fails
        error_log("Failed to create vehicle image upload directory: {$upload_dir}");
    }
}


/**
 * Sets the session status variables and redirects to the main vehicle page.
 * This function enforces the Post-Redirect-Get (PRG) pattern for user feedback.
 * @param string $message The message content to display.
 * @param string $type The type of message ('success', 'error', 'info').
 */
function set_and_redirect($message, $type = 'info') {
    // Clean the buffer to remove any stray HTML/PHP output
    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    
    $_SESSION['status_message'] = $message;
    $_SESSION['status_type'] = $type;
    header('Location: vehicle.php');
    exit;
}


// --- Pre-check and Security ---
if (!isset($_SESSION['user_id'])) {
    set_and_redirect("Authentication required. Please log in.", 'error');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['action'])) {
    set_and_redirect("Invalid request method or missing action.", 'error');
}


// --- Variables and File Upload Handler ---
$action = $_POST['action'];
$image_path = null;
$new_file_uploaded = false;

// Universal Image Upload Logic
if (isset($_FILES['unit_image']) && $_FILES['unit_image']['error'] == UPLOAD_ERR_OK) {
    $file_tmp = $_FILES['unit_image']['tmp_name'];
    $file_ext = strtolower(pathinfo($_FILES['unit_image']['name'], PATHINFO_EXTENSION));
    $file_name = uniqid('vimg_') . '.' . $file_ext;
    $destination = $upload_dir . $file_name;

    if (move_uploaded_file($file_tmp, $destination)) {
        $image_path = $file_name;
        $new_file_uploaded = true;
    } else {
        error_log("Failed to move uploaded file for vehicle action: {$action}");
    }
}


try {
    if (!isset($pdo)) {
        throw new Exception("Database connection is unavailable.");
    }

    // =========================================================================
    // 1. ADD VEHICLE LOGIC (CORRECTED COLUMNS)
    // =========================================================================
    if ($action === 'add_vehicle') {
        $unit_no = trim($_POST['unit_no'] ?? '');
        $plate_no = trim($_POST['plate_no'] ?? '');
        $unit_type = trim($_POST['unit_type'] ?? '');
        
        if (empty($unit_no) || empty($plate_no) || empty($unit_type)) {
            set_and_redirect("Unit No., Plate No., and Vehicle Type are mandatory fields.", 'error');
        }

        // Use uploaded path or default image path (assuming a 'default_vehicle.png' exists)
        $image_path_in_db = $image_path ?? 'default_vehicle.png';
        
        // **COLUMN CORRECTION:** Removed 'site_location' and 'engine_no'. 
        // Using 'chassis_no' as field 8 (mapped from form's 'serial_no' input)
        $sql = "INSERT INTO VEHICLES (unit_no, plate_no, unit_type, brand, model, serial_no, chassis_no, date_purchase, amount, supplier, current_odometer, image_path) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            $unit_no, 
            $plate_no, 
            $unit_type, 
            $_POST['brand'] ?? null, 
            $_POST['model'] ?? null, 
            $_POST['serial_no'] ?? null, // Form Field 7 mapped to DB 'serial_no'
            $_POST['serial_no'] ?? null, // Form Field 7 mapped to DB 'chassis_no' (Assuming the user enters the chassis/serial in one box)
            $_POST['date_purchase'] ?? null, 
            $_POST['amount'] ?? 0.00, 
            $_POST['supplier'] ?? null,
            $_POST['current_odometer'] ?? 0.00,
            $image_path_in_db
        ]);

        if ($result) {
            set_and_redirect("Vehicle '{$unit_no}' successfully added to inventory.", 'success');
        } else {
            set_and_redirect("Failed to add vehicle. A database error occurred.", 'error');
        }

    } 
    // =========================================================================
    // 2. EDIT VEHICLE LOGIC (CORRECTED COLUMNS)
    // =========================================================================
    elseif ($action === 'edit_vehicle') {
        
        $vehicle_id = trim($_POST['vehicle_id'] ?? ''); 
        $unit_no = trim($_POST['unit_no'] ?? '');
        $plate_no = trim($_POST['plate_no'] ?? '');
        $unit_type = trim($_POST['unit_type'] ?? '');
        
        if (empty($vehicle_id) || empty($unit_no) || empty($plate_no) || empty($unit_type)) {
            set_and_redirect("Required fields are missing for update.", 'error');
        }
        
        // Fetch current data for comparison
        $stmt_old = $pdo->prepare("SELECT * FROM VEHICLES WHERE id = ?");
        $stmt_old->execute([$vehicle_id]);
        $old_data = $stmt_old->fetch(PDO::FETCH_ASSOC);

        if (!$old_data) {
             set_and_redirect("Error: Vehicle ID '{$vehicle_id}' not found.", 'error');
        }
        
        // Define all fields that are in the form AND your database table
        $data_fields = [
            'unit_no' => $unit_no,
            'plate_no' => $plate_no,
            'unit_type' => $unit_type,
            'brand' => $_POST['brand'] ?? null,
            'model' => $_POST['model'] ?? null,
            'serial_no' => $_POST['serial_no'] ?? null, 
            'chassis_no' => $_POST['serial_no'] ?? null, // Mapping form's 'serial_no' input to your 'chassis_no' DB column
            'current_odometer' => $_POST['current_odometer'] ?? 0.00, 
            'date_purchase' => $_POST['date_purchase'] ?? null,
            'amount' => $_POST['amount'] ?? 0.00,
            'supplier' => $_POST['supplier'] ?? null,
        ];
        
        // Determine final image path: New upload > Existing path
        $final_image_path = $image_path;
        if (!$new_file_uploaded) {
            $final_image_path = $old_data['image_path'] ?? null; 
        }
        $data_fields['image_path'] = $final_image_path;

        
        // Build UPDATE statement 
        $set_clauses = [];
        $params = [];
        $is_updated = false;

        // Iterate through all fields from the form/logic
        foreach ($data_fields as $col => $new_value) {
            // ONLY include columns that exist in the fetched database data ($old_data)
            if (array_key_exists($col, $old_data)) {
                $old_value_norm = trim((string)($old_data[$col] ?? ''));
                $new_value_norm = trim((string)($new_value ?? ''));
                
                // Compare values
                if ($old_value_norm !== $new_value_norm) {
                    $set_clauses[] = "{$col} = ?";
                    $params[] = $new_value; 
                    $is_updated = true;
                }
            }
        }
        
        if (!$is_updated) {
            set_and_redirect("No changes detected for Vehicle '{$unit_no}'.", 'info');
        }

        // Execute UPDATE
        $params[] = $vehicle_id; // The WHERE condition parameter
        $sql = "UPDATE VEHICLES SET " . implode(', ', $set_clauses) . " WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute($params);

        if ($result) {
            // Delete old image file only if a new one was uploaded AND the old one was not the default
            if ($new_file_uploaded && $old_data['image_path'] && $old_data['image_path'] !== 'default_vehicle.png') {
                 @unlink($upload_dir . $old_data['image_path']);
            }
            set_and_redirect("Vehicle '{$unit_no}' successfully updated.", 'success');
        } else {
            set_and_redirect("Failed to update vehicle. Database query failed or no changes saved.", 'error');
        }
    } 
    // =========================================================================
    // 3. DELETE VEHICLE LOGIC
    // =========================================================================
    elseif ($action === 'delete_vehicle') {
        $vehicle_id = trim($_POST['vehicle_id'] ?? '');

        if (empty($vehicle_id)) {
            set_and_redirect("Vehicle ID is required for deletion.", 'error');
        }
        
        // Get unit info before deletion
        $stmt_info = $pdo->prepare("SELECT unit_no, image_path FROM VEHICLES WHERE id = ?");
        $stmt_info->execute([$vehicle_id]);
        $vehicle_info = $stmt_info->fetch(PDO::FETCH_ASSOC);

        if (!$vehicle_info) {
             set_and_redirect("Vehicle ID '{$vehicle_id}' not found.", 'error');
        }

        $unit_no = $vehicle_info['unit_no'];
        $image_to_delete = $vehicle_info['image_path'];
        
        // Delete the record
        $stmt_del = $pdo->prepare("DELETE FROM VEHICLES WHERE id = ?");
        $result = $stmt_del->execute([$vehicle_id]);
        
        if ($result) {
            // Delete the associated image file
            if ($image_to_delete && $image_to_delete !== 'default_vehicle.png') {
                @unlink($upload_dir . $image_to_delete);
            }
            set_and_redirect("Vehicle '{$unit_no}' successfully deleted.", 'success');
        } else {
            set_and_redirect("Failed to delete vehicle '{$unit_no}'. Database error.", 'error');
        }

    }
    
    // =========================================================================
    // 4. FALLBACK
    // =========================================================================
    else {
        set_and_redirect("Invalid action specified: " . $action, 'error');
    }

} catch (PDOException $e) {
    // Catch database errors
    error_log("PDO Error in vehicle_process.php: " . $e->getMessage());
    $error_message = "A critical database error occurred. Please check server logs for details.";
    // Handle unique constraint violation (e.g., duplicate unit_no or plate_no during edit/add)
    if ($e->errorInfo[1] == 1062) {
         $error_message = "Error: Unit No. or Plate No. already exists. Please choose a unique identifier.";
    }
    set_and_redirect($error_message, 'error');
} catch (Exception $e) {
    // Catch general PHP errors
    error_log("System Error in vehicle_process.php: " . $e->getMessage());
    set_and_redirect("System Error: An unexpected error occurred.", 'error');
}

// Final check to flush any remaining buffer
ob_end_flush();

?>