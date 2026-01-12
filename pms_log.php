<?php
session_start();
require 'db_config.php'; 

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// 1. Get Vehicle ID from URL parameter (using correct column name)
$vehicle_id = filter_input(INPUT_GET, 'vehicle_id', FILTER_VALIDATE_INT);
$error_message = '';
$pms_logs = [];
$vehicle_info = null;

if (!$vehicle_id) {
    $error_message = "Invalid vehicle ID specified.";
} else {
    try {
        if (isset($pdo)) {
            // Fetch vehicle details (using the correct vehicle_id column)
            $stmt_vehicle = $pdo->prepare('SELECT vehicle_id, unit_no, brand, model, unit_type FROM VEHICLES WHERE vehicle_id = ?');
            $stmt_vehicle->execute([$vehicle_id]);
            $vehicle_info = $stmt_vehicle->fetch(PDO::FETCH_ASSOC);

            if (!$vehicle_info) {
                $error_message = "Vehicle not found.";
            } else {
                // Fetch PMS Logs for the vehicle (using the new table name)
                $stmt_logs = $pdo->prepare('SELECT * FROM VEHICLE_PMS_LOGS WHERE vehicle_id = ? ORDER BY log_date DESC, id DESC');
                $stmt_logs->execute([$vehicle_id]);
                $pms_logs = $stmt_logs->fetchAll(PDO::FETCH_ASSOC);
            }

        } else {
            $error_message = "Database connection object (\$pdo) was not initialized.";
        }
    } catch (PDOException $e) {
        $error_message = "Database Error: " . $e->getMessage();
    }
}

// Helper function for display
function display_data($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PMS Logs: <?php echo $vehicle_info ? display_data($vehicle_info['unit_no']) : 'Vehicle'; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        :root { --primary-green: #005000; --accent-green: #007B37; }
        .text-primary-green { color: var(--primary-green) !important; }
        .bg-primary-green { background-color: var(--primary-green) !important; color: white; }
        .pms-log-card { border-left: 5px solid var(--primary-green); }
    </style>
</head>
<body>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <?php if ($vehicle_info): ?>
                <h2 class="text-primary-green">
                    <i class="fas fa-clipboard-list me-2"></i>PMS Logs for 
                    **<?php echo display_data($vehicle_info['unit_no']); ?>** </h2>
                <p class="text-muted">
                    <?php echo display_data($vehicle_info['brand'] . ' ' . $vehicle_info['model'] . ' (' . $vehicle_info['unit_type'] . ')'); ?>
                </p>
            <?php else: ?>
                <h2 class="text-danger"><i class="fas fa-exclamation-triangle me-2"></i>Error</h2>
            <?php endif; ?>
        </div>
        <div>
            <a href="vehicle.php" class="btn btn-secondary me-2"><i class="fas fa-arrow-left me-1"></i> Back to Inventory</a>
            <?php if ($vehicle_info): ?>
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addPmsLogModal">
                    <i class="fas fa-plus me-1"></i> Add New PMS Log
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($error_message): ?>
        <div class="alert alert-danger"><?php echo $error_message; ?></div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['pms_status_message'])): ?>
        <div class="alert alert-info"><?php echo $_SESSION['pms_status_message']; ?></div>
        <?php unset($_SESSION['pms_status_message']); ?>
    <?php endif; ?>

    <?php if ($vehicle_info && empty($pms_logs)): ?>
        <div class="alert alert-info text-center">
            No Preventive Maintenance System logs found for this vehicle.
        </div>
    <?php endif; ?>
    
    <?php foreach ($pms_logs as $log): ?>
    <div class="card mb-3 pms-log-card shadow-sm">
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <h5 class="card-title text-primary-green">
                        <i class="fas fa-check-circle me-1"></i> <?php echo display_data($log['pms_type']); ?>
                    </h5>
                    <p class="card-text mb-1">
                        **Date:** <?php echo date('F j, Y', strtotime($log['log_date'])); ?>
                    </p>
                    <p class="card-text mb-1">
                        **Odometer:** <?php echo number_format($log['odometer_reading'], 2); ?>
                    </p>
                </div>
                <div class="col-md-4">
                    <p class="card-text mb-1">
                        **Cost:** <span class="fw-bold text-danger">$<?php echo number_format($log['cost'], 2); ?></span>
                    </p>
                    <p class="card-text mb-1">
                        **Provider:** <?php echo display_data($log['service_provider'] ?? 'In-House'); ?>
                    </p>
                    <p class="card-text mb-1">
                        **Next Service @:** <span class="fw-bold text-primary-green">
                            <?php echo $log['next_pms_reading'] ? number_format($log['next_pms_reading'], 2) : 'N/A'; ?>
                        </span>
                    </p>
                </div>
                <div class="col-md-4 text-end">
                    <button class="btn btn-sm btn-outline-info" 
                            onclick="alert('Notes: <?php echo display_data($log['notes']); ?>')">
                        <i class="fas fa-eye me-1"></i> View Details
                    </button>
                    <?php if (!empty($log['attachment_path'])): ?>
                    <a href="uploads/pms_attachments/<?php echo display_data($log['attachment_path']); ?>" 
                       target="_blank" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-file-pdf me-1"></i> View Receipt
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    </div>

<div class="modal fade" id="addPmsLogModal" tabindex="-1" aria-labelledby="addPmsLogModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="addPmsLogModalLabel"><i class="fas fa-plus me-1"></i> Add New PMS Log</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form action="vehicle_pms_process.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="vehicle_id" value="<?php echo $vehicle_id; ?>">
                <input type="hidden" name="action" value="add_pms_log">

                <div class="modal-body row g-3">
                    <div class="col-md-4">
                        <label for="log_date" class="form-label">Log Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="log_date" name="log_date" required value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="odometer_reading" class="form-label">Current KM/HR Reading <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" class="form-control" id="odometer_reading" name="odometer_reading" required>
                    </div>
                    <div class="col-md-4">
                        <label for="pms_type" class="form-label">Service Type <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="pms_type" name="pms_type" placeholder="e.g., Oil Change, 5k Service" required>
                    </div>
                    
                    <div class="col-md-4">
                        <label for="cost" class="form-label">Service Cost</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" step="0.01" class="form-control" id="cost" name="cost">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="service_provider" class="form-label">Service Provider</label>
                        <input type="text" class="form-control" id="service_provider" name="service_provider">
                    </div>
                    <div class="col-md-4">
                        <label for="next_pms_reading" class="form-label">Next Service @ (KM/HR)</label>
                        <input type="number" step="0.01" class="form-control" id="next_pms_reading" name="next_pms_reading">
                    </div>

                    <div class="col-12">
                        <label for="notes" class="form-label">Notes/Items Replaced</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                    </div>

                    <div class="col-12">
                        <label for="attachment" class="form-label">Upload Receipt/Report</label>
                        <input type="file" class="form-control" id="attachment" name="attachment" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save me-1"></i> Save Log</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>