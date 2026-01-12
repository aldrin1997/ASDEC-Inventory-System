<?php
session_start();
require 'db_config.php';

// Set content type to HTML as it outputs a table structure
header('Content-Type: text/html; charset=utf-8');

// Get material ID from GET request
$material_id = intval($_GET['material_id'] ?? 0);

if ($material_id === 0) {
    echo '<p class="text-danger">Invalid Material ID.</p>';
    exit;
}

try {
    if (!isset($pdo)) {
        throw new Exception("Database connection is not available.");
    }

    // Query transactions for the specific material ID, ordered by date/time descending
    $sql = "SELECT 
                mt.*, 
                u.username 
            FROM MATERIAL_TRANSACTIONS mt
            JOIN users u ON mt.user_id = u.id
            WHERE mt.material_id = ?
            ORDER BY mt.created_at DESC
            LIMIT 20"; // Limit to 20 recent transactions

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$material_id]);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($history)) {
        echo '<p class="text-muted">No transaction history found for this material.</p>';
    } else {
        // Output the history table
        echo '<div class="table-responsive" style="max-height: 500px; overflow-y: auto;">';
        echo '<table class="table table-sm table-striped table-hover">';
        echo '<thead><tr><th>Date</th><th>Type</th><th>Qty</th><th>Ref Doc</th><th>Receiver/Source</th><th>User</th></tr></thead>';
        echo '<tbody>';
        
        foreach ($history as $transaction) {
            $date = date('M d, Y', strtotime($transaction['transaction_date']));
            $time = date('h:i A', strtotime($transaction['created_at']));
            $type_class = ($transaction['transaction_type'] === 'IN') ? 'text-success' : 'text-danger';
            $type_badge = ($transaction['transaction_type'] === 'IN') ? 'badge bg-success' : 'badge bg-danger';
            
            echo '<tr>';
            echo "<td><small>{$date}</small><br><small class='text-muted'>{$time}</small></td>";
            echo "<td><span class='{$type_badge}'>{$transaction['transaction_type']}</span></td>";
            echo "<td class='fw-bold {$type_class}'>{$transaction['quantity']}</td>";
            echo "<td>{$transaction['reference_doc']}</td>";
            echo "<td>{$transaction['destination_unit']}</td>";
            echo "<td>{$transaction['username']}</td>";
            echo '</tr>';
            // Optional: Show full notes in a separate row if notes exist
            if (!empty($transaction['notes'])) {
                echo "<tr><td colspan='6'><small class='fst-italic'>Notes: {$transaction['notes']}</small></td></tr>";
            }
        }

        echo '</tbody>';
        echo '</table>';
        echo '</div>';
    }

} catch (Exception $e) {
    // Output error message for the AJAX call
    echo '<p class="alert alert-danger">Error fetching history: ' . htmlspecialchars($e->getMessage()) . '</p>';
}

exit;
?>