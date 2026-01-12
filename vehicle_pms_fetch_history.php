<?php
session_start();
// Use the relative path to your config file
require 'db_config.php'; 

// Check for authorization (good practice)
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo '<p class="alert alert-danger">Error: Not authorized.</p>';
    exit;
}

// 1. Get parameters from GET request
// The 'unit_id' passed from JS is expected to be the primary key of the VEHICLES table
$vehicle_id = filter_input(INPUT_GET, 'unit_id', FILTER_VALIDATE_INT);
$unit_type = trim($_GET['unit_type'] ?? ''); 

// Ensure a valid Vehicle ID is provided and the type is correct
if (!$vehicle_id || $unit_type !== 'Vehicle') {
    echo '<p class="alert alert-warning">No valid Vehicle ID provided or Unit Type mismatch.</p>';
    exit;
}

$history = [];
$error_message = '';

try {
    if (isset($pdo)) {
        
        // REVERTING FIX: Using 'log_date' as confirmed by vehicle_pms_process.php
        $sql = 'SELECT 
                    log_date,  
                    odometer_reading, 
                    pms_type, 
                    next_pms_reading, 
                    cost, 
                    service_provider,
                    notes,
                    attachment_path 
                FROM vehicle_pms_logs 
                WHERE vehicle_id = ? 
                ORDER BY log_date DESC'; // Ordering by the same field
                
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$vehicle_id]);
        $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } else {
        $error_message = "Database connection object (\$pdo) was not initialized.";
    }
} catch (PDOException $e) {
    // Handle database errors like missing table
    if (strpos($e->getMessage(), 'no such table') !== false) {
        $error_message = "Error: The 'PMS_LOGS' table does not exist. Please create it and ensure it links to the VEHICLES table via 'vehicle_id'.";
    } else {
        $error_message = "Error fetching PMS history: " . $e->getMessage();
    }
}

// 2. Output the HTML for the history display area
if ($error_message) {
    echo '<p class="alert alert-danger">' . htmlspecialchars($error_message) . '</p>';
} elseif (count($history) > 0) {
    ?>
    <p class="text-info mt-2">Found **<?php echo count($history); ?>** maintenance records.</p>
    <table class="table table-sm table-striped table-hover">
        <thead class="bg-light">
            <tr>
                <th scope="col">Date</th>
                <th scope="col">Type</th>
                <th scope="col">Reading (km/hr)</th>
                <th scope="col">Next Due</th>
                <th scope="col">Cost (₱)</th>
                <th scope="col">Provider</th>
                <th scope="col">Notes</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($history as $log): 
                // Format numeric values
                $reading = number_format($log['odometer_reading'] ?? 0, 0);
                $next_due = !empty($log['next_pms_reading']) ? number_format($log['next_pms_reading'], 0) : 'N/A';
                $cost = !empty($log['cost']) ? number_format($log['cost'], 2) : '0.00';
            ?>
            <tr>
                <td><?php echo htmlspecialchars($log['log_date'] ?? 'N/A'); ?></td>
                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($log['pms_type'] ?? 'Other'); ?></span></td>
                <td><?php echo $reading; ?></td>
                <td><span class="badge bg-warning text-dark"><?php echo $next_due; ?></span></td>
                <td><?php echo $cost; ?></td>
                <td><?php echo htmlspecialchars($log['service_provider'] ?? 'In-House'); ?></td>
                <td>
                    <span class="d-inline-block text-truncate" style="max-width: 150px;" title="<?php echo htmlspecialchars($log['notes'] ?? ''); ?>">
                        <?php echo htmlspecialchars($log['notes'] ?? ''); ?>
                    </span>
                    <?php if (!empty($log['attachment_path'])): ?>
                        <a href="uploads/pms_attachments/<?php echo htmlspecialchars($log['attachment_path']); ?>" target="_blank" class="text-primary ms-1" title="View Attachment">
                            <i class="fas fa-file-invoice"></i>
                        </a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php
} else {
    // No history found
    echo '<p class="alert alert-info">No PMS history found for this vehicle. Use the form above to add the first log.</p>';
}
?>