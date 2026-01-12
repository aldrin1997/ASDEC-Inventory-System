<?php
session_start();
require 'db_config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    exit('<p class="text-danger">Access Denied: Please log in.</p>');
}

// Get the vehicle identifier from the request
$vehicle_id = $_GET['vehicle_id'] ?? '';

if (empty($vehicle_id)) {
    exit('<p class="text-warning">No vehicle ID provided.</p>');
}

try {
    if (isset($pdo)) {
        /**
         * NOTE: This query assumes you have a 'pms_logs' table linked by 'unit_no'.
         * Adjust the table and column names to match your actual database schema.
         */
        $sql = "SELECT log_date, current_km_hr, next_pms_km_hr, pms_cost, notes 
                FROM pms_logs 
                WHERE unit_no = ? 
                ORDER BY log_date DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$vehicle_id]);
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($logs) > 0) {
            echo '<div class="table-responsive">';
            echo '<table class="table table-sm table-hover">';
            echo '<thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Reading (KM/HR)</th>
                        <th>Next Due</th>
                        <th>Cost</th>
                        <th>Notes</th>
                    </tr>
                  </thead>';
            echo '<tbody>';
            foreach ($logs as $log) {
                $date = date('M d, Y', strtotime($log['log_date']));
                $reading = number_format($log['current_km_hr'], 2);
                $next_due = $log['next_pms_km_hr'] ? number_format($log['next_pms_km_hr'], 2) : 'N/A';
                $cost = $log['pms_cost'] ? '₱' . number_format($log['pms_cost'], 2) : 'N/A';
                $notes = htmlspecialchars($log['notes'] ?? '');

                echo "<tr>
                        <td>{$date}</td>
                        <td>{$reading}</td>
                        <td>{$next_due}</td>
                        <td>{$cost}</td>
                        <td class='small text-muted'>{$notes}</td>
                      </tr>";
            }
            echo '</tbody></table></div>';
        } else {
            echo '<div class="alert alert-info py-2">No maintenance history records found for this vehicle.</div>';
        }
    }
} catch (PDOException $e) {
    error_log("History Fetch Error: " . $e->getMessage());
    echo '<p class="text-danger">Error loading history. Please contact the administrator.</p>';
}
?>