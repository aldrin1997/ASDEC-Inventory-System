<?php
session_start();
require 'db_config.php';

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        // 1. Setup Upload Folders
        $upload_dir = "uploads/equipment_repairs/";
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        // Helper function for multiple files
        function processUploads($file_post, $dir) {
            $paths = [];
            if (!empty($file_post['name'][0])) {
                foreach ($file_post['name'] as $key => $name) {
                    $ext = pathinfo($name, PATHINFO_EXTENSION);
                    $new_name = uniqid('ERR_') . "_" . $key . "." . $ext;
                    $target = $dir . $new_name;
                    if (move_uploaded_file($file_post['tmp_name'][$key], $target)) {
                        $paths[] = $target;
                    }
                }
            }
            return json_encode($paths);
        }

        $unit_images = processUploads($_FILES['unit_images'], $upload_dir);
        $damage_images = processUploads($_FILES['damage_images'], $upload_dir);

        // 2. Insert Main Request
        // Ensure 'asset_type' exists in your table to distinguish from Vehicles
$sql = "INSERT INTO repair_requests (
    series_no, 
    vehicle_id, 
    user_id, 
    date_needed, 
    subject, 
    odometer, 
    asset_type,  -- This is the column we just added
    unit_images, 
    damage_images, 
    status, 
    date_request
) VALUES (?, ?, ?, ?, ?, ?, 'Equipment', ?, ?, 'Pending', NOW())";

$stmt = $pdo->prepare($sql);
// Use null-coalescing operators to prevent "Undefined array key" warnings
$stmt->execute([
    $_POST['series_no'] ?? null,
    $_POST['equipment_id'] ?? null,
    $_SESSION['user_id'],
    $_POST['date_needed'] ?? null,
    $_POST['subject'] ?? 'Equipment Repair',
    $_POST['km_hr_reading'] ?? 0, 
    $unit_images,
    $damage_images
]);

        $request_id = $pdo->lastInsertId();

        // 3. Insert Parts/Items Loop
        if (isset($_POST['item'])) {
            $item_sql = "INSERT INTO repair_items (request_id, qty, item, reason) VALUES (?, ?, ?, ?)";
            $item_stmt = $pdo->prepare($item_sql);
            foreach ($_POST['item'] as $index => $item_name) {
                if (!empty($item_name)) {
                    $item_stmt->execute([
                        $request_id,
                        $_POST['qty'][$index],
                        $item_name,
                        $_POST['reason'][$index]
                    ]);
                }
            }
        }

        $pdo->commit();
        // Redirect with success message
        header("Location: repair_requests.php?msg=success");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "Submission Error: " . $e->getMessage();
    }
}