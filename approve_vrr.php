<?php
session_start();
require 'db_config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'])) {
    $request_id = $_POST['request_id'];

    try {
        $pdo->beginTransaction();

        // 1. Fetch details from the request and join with vehicles to get the unit_no
        $stmt = $pdo->prepare("
            SELECT r.vehicle_id, r.date_needed, r.odometer, v.unit_no 
            FROM repair_requests r 
            JOIN vehicles v ON r.vehicle_id = v.id 
            WHERE r.id = ?
        ");
        $stmt->execute([$request_id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($data) {
            // 2. Update Repair Request Status
            $stmtUpdate = $pdo->prepare("UPDATE repair_requests SET status = 'Approved' WHERE id = ?");
            $stmtUpdate->execute([$request_id]);

            // 3. Insert into your Maintenance Schedule table
            $stmtSched = $pdo->prepare("
                INSERT INTO maintenance_schedule 
                (request_id, unit_no, maintenance_type, scheduled_date, priority, odometer_reading, status) 
                VALUES (?, ?, 'Repair', ?, 'High', ?, 'Pending')
            ");
            
            $stmtSched->execute([
                $request_id,
                $data['unit_no'],
                $data['date_needed'],
                $data['odometer']
            ]);

            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Approved! Task moved to Maintenance Schedule.']);
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}