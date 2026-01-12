<?php
session_start();
require 'db_config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'], $_POST['status'])) {
    $id = $_POST['id'];
    $status = $_POST['status'];
    $denial_reason = $_POST['denial_reason'] ?? null;
    $unit_no = $_POST['unit_no'] ?? null;

    try {
        $pdo->beginTransaction();

        if ($status === 'Rejected') {
            $stmt = $pdo->prepare("UPDATE repair_requests SET status = ?, rejection_reason = ? WHERE id = ?");
            $stmt->execute([$status, $denial_reason, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE repair_requests SET status = ? WHERE id = ?");
            $stmt->execute([$status, $id]);
        }

        // Fix: Insert into maintenance_schedule if approved
        if ($status === 'Approved') {
            // First, fetch the subject from the request to use as the maintenance type
            $reqStmt = $pdo->prepare("SELECT subject FROM repair_requests WHERE id = ?");
            $reqStmt->execute([$id]);
            $reqData = $reqStmt->fetch();
            $maintType = $reqData['subject'] ?? 'Repair Request';

            $stmtMaint = $pdo->prepare("INSERT INTO maintenance_schedule 
                (unit_no, maintenance_type, scheduled_date, priority, status, repair_request_id) 
                VALUES (?, ?, CURDATE(), 'High', 'Pending', ?)");
            $stmtMaint->execute([$unit_no, $maintType, $id]);
        }

        $pdo->commit();
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}