<?php
// pms_fetch_history.php

require 'db_config.php'; 

$unit_id = $_GET['unit_id'] ?? 0;
$unit_type = $_GET['unit_type'] ?? '';

if (!$unit_id || empty($unit_type)) {
    echo '<p class="alert alert-danger">Error: Missing Unit ID or Unit Type.</p>';
    exit;
}

try {
    // 1. Prepare SQL Query (Adjust 'log_id' if your primary key is different)
    $sql = "SELECT 
                logged_at, 
                current_km_hr, 
                pms_cost, 
                pms_details, 
                mechanic_name, 
                notes,
                next_pms_schedule_km_hr  
            FROM pms_logs 
            WHERE unit_reference_id = ? AND unit_type = ? 
            ORDER BY logged_at DESC, pms_id DESC"; 

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$unit_id, $unit_type]);
    $logs = $stmt->fetchAll();

    if (count($logs) > 0) {
        // 2. Generate HTML Table with Borders and Responsive Wrapper
        
        // ADDED: table-responsive wrapper for horizontal scrolling
        echo '<div class="table-responsive">'; 
        
        // MODIFIED: table-bordered added for column separation
        echo '<table class="table table-sm table-striped table-hover table-bordered">';
        
        // Use text-end (right alignment) for numeric headers
        echo '<thead class="table-dark">';
        echo '<tr>';
        echo '<th>Date</th>';
        echo '<th class="text-end">KM/HR</th>';
        echo '<th class="text-end">Cost ($)</th>';
        echo '<th>Mechanic</th>';
        echo '<th>Details</th>';
        echo '<th class="text-end">Next PMS (KM/HR)</th>';
        echo '<th>Notes</th>'; 
        echo '</tr>';
        echo '</thead>';
        
        echo '<tbody>';

        foreach ($logs as $log) {
            echo '<tr>';
            
            // Date (Left)
            echo '<td>' . htmlspecialchars($log['logged_at'] ?? 'N/A') . '</td>';
            
            // KM/HR (Right)
            echo '<td class="text-end">' . htmlspecialchars(number_format($log['current_km_hr'] ?? 0, 2)) . '</td>';
            
            // Cost ($) (Right)
            echo '<td class="text-end">' . htmlspecialchars(number_format($log['pms_cost'] ?? 0, 2)) . '</td>';
            
            // Mechanic (Left)
            echo '<td>' . htmlspecialchars($log['mechanic_name'] ?? 'N/A') . '</td>';
            
            // Details (Left)
            echo '<td>' . htmlspecialchars($log['pms_details'] ?? 'N/A') . '</td>';
            
            // Next PMS (KM/HR) (Right)
            echo '<td class="text-end">' . htmlspecialchars($log['next_pms_schedule_km_hr'] ?? 'N/A') . '</td>';
            
            // Notes (Left)
            echo '<td>' . htmlspecialchars($log['notes'] ?? 'N/A') . '</td>';
            
            echo '</tr>';
        }

        echo '</tbody>';
        echo '</table>';
        
        // CLOSE the table-responsive wrapper
        echo '</div>'; 

    } else {
        echo '<p class="alert alert-info">No PMS logs found for this unit.</p>';
    }

} catch (PDOException $e) {
    echo '<p class="alert alert-danger">Database error: Could not fetch PMS logs.</p>'; 
}
?>