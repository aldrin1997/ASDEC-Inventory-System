<?php
require 'db_config.php';
// The script above sends 'id', so we must catch 'id'
$request_id = $_GET['id'] ?? 0;

if ($request_id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT qty, item, reason FROM repair_items WHERE request_id = ?");
        $stmt->execute([$request_id]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        echo json_encode([]);
    }
} else {
    echo json_encode([]);
}