<?php
session_start();
header('Content-Type: text/html; charset=utf-8');

require 'db_config.php'; 

// 1. Validate Input
$unit_no = trim($_GET['equipment_id'] ?? '');

if (empty($unit_no)) {
    echo '<div class="alert alert-danger small">Error: Invalid Unit No. provided for history lookup.</div>';
    exit;
}

try {
    if (!isset($pdo)) {
        throw new Exception("Database connection not available.");
    }
    
    // 2. Fetch History Data (Adapted to your table structure)
    $sql = "
        SELECT 
            h.change_date,
            h.new_location,
            h.new_status,
            h.notes,
            u.username as changed_by_user
        FROM equipment_history h
        LEFT JOIN users u ON h.user_id = u.id
        WHERE h.equipment_id = ?
        ORDER BY h.change_date DESC
        LIMIT 50
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$unit_no]);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. Output HTML Table
    if (empty($history)) {
        echo '<div class="alert alert-info small">No location or status change history found for this unit.</div>';
    } else {
        echo '<div class="table-responsive">';
        echo '<table class="table table-sm table-striped small">';
        echo '<thead>
                <tr>
                    <th>Date</th>
                    <th>Location</th>
                    <th>Status</th>
                    <th>Notes</th>
                    <th>User</th>
                </tr>
              </thead>';
        echo '<tbody>';
        
        foreach ($history as $log) {
            $new_location = htmlspecialchars($log['new_location'] ?? 'N/A');
            // Assuming status is in the table but might be null
            $new_status = htmlspecialchars($log['new_status'] ?? 'N/A'); 
            $notes = htmlspecialchars($log['notes'] ?? '');
            $user = htmlspecialchars($log['changed_by_user'] ?? 'System');
            
            // Determine status badge color
            $status_badge = match (strtoupper($new_status)) {
                'WORKING' => '<span class="badge bg-success">' . $new_status . '</span>',
                'IN REPAIR' => '<span class="badge bg-warning text-dark">' . $new_status . '</span>',
                'SCRAPPED' => '<span class="badge bg-danger">' . $new_status . '</span>',
                default => $new_status
            };

            echo '<tr>';
            echo '<td>' . date('M d, H:i', strtotime($log['change_date'])) . '</td>';
            echo '<td><span class="badge bg-primary">' . $new_location . '</span></td>';
            echo '<td>' . $status_badge . '</td>';
            echo '<td>' . (!empty($notes) ? $notes : 'N/A') . '</td>';
            echo '<td>' . $user . '</td>';
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
    }

} catch (Exception $e) {
    error_log("Equipment History Fetch Error: " . $e->getMessage());
    echo '<div class="alert alert-danger small">System Error: Could not load history.</div>';
}
?>