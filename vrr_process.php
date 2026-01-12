<?php
session_start();
require 'db_config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Capture Main Form Data
    $vehicle_id     = $_POST['vehicle_id'];
    $series_no      = $_POST['series_no'];
    $subject        = $_POST['subject'];
    $date_needed    = $_POST['date_needed'];
    $km_hr_reading  = $_POST['km_hr_reading'] ?? ''; // Matches the updated form
    $user_id        = $_SESSION['user_id'];

    // --- Image Upload Handling Function ---
    function handleUploads($fileArray) {
        $paths = [];
        if (!empty($fileArray['name'][0])) {
            foreach ($fileArray['tmp_name'] as $key => $tmpName) {
                if ($fileArray['error'][$key] === 0) {
                    $ext = pathinfo($fileArray['name'][$key], PATHINFO_EXTENSION);
                    $newName = "IMG_" . uniqid() . "." . $ext;
                    $dest = "uploads/" . $newName;
                    if (!is_dir('uploads')) mkdir('uploads', 0777, true);
                    if (move_uploaded_file($tmpName, $dest)) {
                        $paths[] = $dest;
                    }
                }
            }
        }
        return json_encode($paths);
    }

    // Capture the JSON strings correctly
    $unit_images   = handleUploads($_FILES['unit_images']);
    $damage_images = handleUploads($_FILES['damage_images']);

    try {
        $pdo->beginTransaction();

        // 2. Insert into repair_requests table 
        $sql = "INSERT INTO repair_requests (
            series_no, vehicle_id, user_id, date_needed, subject, 
            odometer, asset_type, unit_images, damage_images, status, date_request
        ) VALUES (?, ?, ?, ?, ?, ?, 'Vehicle', ?, ?, 'Pending', NOW())";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $series_no,
            $vehicle_id,
            $user_id,
            $date_needed,
            $subject,
            $km_hr_reading,
            $unit_images,
            $damage_images
        ]);

        $request_id = $pdo->lastInsertId();

        // 3. Insert individual parts/items
        if (isset($_POST['item'])) {
            $items   = $_POST['item'];
            $qtys    = $_POST['qty'];
            $reasons = $_POST['reason'];

            // Defined $item_sql properly to fix Fatal Error
            $item_sql = "INSERT INTO repair_items (request_id, qty, item, reason) VALUES (?, ?, ?, ?)";
            $item_stmt = $pdo->prepare($item_sql);

            for ($i = 0; $i < count($items); $i++) {
                if (!empty($items[$i])) {
                    $item_stmt->execute([$request_id, $qtys[$i], $items[$i], $reasons[$i]]);
                }
            }
        }

        $pdo->commit();
        $_SESSION['msg'] = "Repair request $series_no submitted successfully!";
        header("Location: repair_requests.php");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error saving request: " . $e->getMessage());
    }
}