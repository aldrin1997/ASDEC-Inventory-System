<?php
require 'db_config.php';

if (isset($_GET['unit_no'])) {
    $unit_no = $_GET['unit_no'];

    try {
        // Fetch completed maintenance for this specific unit
        $stmt = $pdo->prepare("SELECT * FROM maintenance_schedule WHERE unit_no = ? AND status = 'Completed' ORDER BY scheduled_date DESC");
        $stmt->execute([$unit_no]);
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($logs) {
            echo '<div class="table-responsive">';
            echo '<table class="table table-sm table-hover">';
            echo '<thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Reading (KM/HR)</th>
                        <th>Next Due</th>
                        <th>Cost</th>
                        <th>Mechanic</th>
                        <th>Notes</th>
                    </tr>
                  </thead>';
            echo '<tbody>';
            foreach ($logs as $log) {
                $formatted_date = date('M d, Y', strtotime($log['scheduled_date']));
                $cost = $log['cost'] ? '₱' . number_filter($log['cost']) : '₱0.00';
                
                echo "<tr>";
                echo "<td>{$formatted_date}</td>";
                echo "<td><span class='badge bg-info text-dark'>{$log['maintenance_type']}</span></td>";
                echo "<td>" . ($log['km_hr_reading'] ?? '-') . "</td>";
                echo "<td>" . ($log['next_due_km_hr'] ?? '-') . "</td>";
                echo "<td class='text-success fw-bold'>{$cost}</td>";
                echo "<td>" . ($log['mechanic'] ?? '-') . "</td>";
                echo "<td class='small text-muted'>{$log['notes']}</td>";
                echo "</tr>";
            }
            echo '</tbody></table></div>';
        } else {
            echo '<div class="alert alert-light text-center">No maintenance history found for this unit.</div>';
        }
    } catch (PDOException $e) {
        echo "Error fetching logs: " . $e->getMessage();
    }
}

// Helper function for currency formatting
function number_filter($num) {
    return number_format((float)$num, 2, '.', ',');
}
?>