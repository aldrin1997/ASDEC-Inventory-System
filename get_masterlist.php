<?php
require 'db_config.php';

// Set header to JSON for the AJAX call
header('Content-Type: application/json');

try {
    // We select r.* to include the new 'remarks' column and the 'status'
    // We also join with vehicles and users to get display names
    $sql = "SELECT 
                r.*, 
                v.unit_no, 
                v.brand, 
                v.model, 
                v.plate_no,
                v.unit_type,
                u.username as prepared_by_name
            FROM repair_requests r
            LEFT JOIN vehicles v ON r.vehicle_id = v.id
            LEFT JOIN users u ON r.user_id = u.id
            ORDER BY r.date_request DESC";
            
    $stmt = $pdo->query($sql);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Return the data as a JSON array
    echo json_encode($results);

} catch (PDOException $e) {
    // Return an error message in JSON format if something fails
    echo json_encode([
        'error' => true,
        'message' => $e->getMessage()
    ]);
}
?>