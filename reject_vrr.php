<?php
session_start();
require 'db_config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'])) {
    $request_id = $_POST['request_id'];
    $remarks = $_POST['remarks'] ?? 'No reason provided';

    try {
// SQL logic in reject_vrr.php
$stmt = $pdo->prepare("UPDATE repair_requests SET status = 'Rejected', remarks = ? WHERE id = ?");
$stmt->execute([$_POST['remarks'], $_POST['request_id']]);

        echo json_encode(['success' => true, 'message' => 'Request rejected with remarks.']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}