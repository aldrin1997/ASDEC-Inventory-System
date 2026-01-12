<?php
session_start();
require 'db_config.php';

$is_logged_in = isset($_SESSION['user_id']);
if (!$is_logged_in) {
    header('Location: login.php');
    exit;
}

$is_db_connected = isset($pdo) && $pdo instanceof PDO;
$current_page = 'renewals.php';
$renewals = [];

if ($is_db_connected) {
    try {
        // Corrected Query: Uses 'brand' instead of 'make' to match your schema
        $query = "SELECT 
                    v.id, 
                    v.unit_no, 
                    v.brand, 
                    v.model,
                    (SELECT expiry_date FROM vehicle_documents 
                     WHERE vehicle_id = v.id AND doc_type = 'Insurance' 
                     ORDER BY expiry_date DESC LIMIT 1) as insurance_expiry,
                    (SELECT expiry_date FROM vehicle_documents 
                     WHERE vehicle_id = v.id AND doc_type = 'Registration' 
                     ORDER BY expiry_date DESC LIMIT 1) as reg_expiry,
                    (SELECT DATEDIFF(expiry_date, CURDATE()) FROM vehicle_documents 
                     WHERE vehicle_id = v.id AND doc_type = 'Insurance' 
                     ORDER BY expiry_date DESC LIMIT 1) as ins_days,
                    (SELECT DATEDIFF(expiry_date, CURDATE()) FROM vehicle_documents 
                     WHERE vehicle_id = v.id AND doc_type = 'Registration' 
                     ORDER BY expiry_date DESC LIMIT 1) as reg_days
                  FROM vehicles v 
                  ORDER BY v.unit_no ASC";
        
        $renewals = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Renewal Page Error: " . $e->getMessage());
    }
}

// Helper function for badges
function getStatusBadge($days) {
    if ($days === null) return '<span class="badge bg-secondary">No Record</span>';
    if ($days < 0) return '<span class="badge bg-danger">Expired</span>';
    if ($days <= 30) return '<span class="badge bg-warning text-dark">Expiring Soon</span>';
    return '<span class="badge bg-success">Valid</span>';
}

// Helper function to format dates and avoid 1970
function formatDate($date) {
    if (empty($date) || $date == '0000-00-00') return '<span class="text-muted">Not Set</span>';
    return date('M d, Y', strtotime($date));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compliance & Renewals | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root { --primary-teal: #0B666A; --bg-light: #F4F7F6; }
        body { background-color: var(--bg-light); font-family: 'Inter', sans-serif; }
        #sidebar-menu { width: 260px; background: #fff; height: calc(100vh - 60px); position: sticky; top: 60px; box-shadow: 1px 0 10px rgba(0,0,0,0.03); padding-top: 20px; }
        #sidebar-menu .nav-link { color: var(--primary-teal); padding: 12px 25px; font-weight: 500; margin: 4px 15px; border-radius: 8px; transition: 0.2s; }
        #sidebar-menu .nav-link:hover, #sidebar-menu .nav-link.active { background: var(--primary-teal) !important; color: #fff !important; }
        .renewal-card { border: none; border-radius: 15px; transition: 0.2s; }
        .table-container { background: white; border-radius: 15px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
    </style>
</head>
<body>

<div class="d-flex">
    <div id="sidebar-menu" class="pt-4">
        <div class="px-4 mb-4"><img src="image/LOGO.png" height="35"></div>
        <ul class="nav flex-column">
            <li class="nav-item"><a href="user_dashboard.php" class="nav-link"><i class="fas fa-th-large me-2"></i> Dashboard</a></li>
            <li class="nav-item"><a href="equipment.php" class="nav-link "><i class="fas fa-tools me-2"></i> Equipment</a></li>
            <li class="nav-item"><a href="materials.php" class="nav-link"><i class="fas fa-boxes me-2"></i> Materials</a></li>
            <li class="nav-item"><a href="repair_requests.php" class="nav-link"><i class="fas fa-clipboard-list me-2"></i> Repair Requests</a></li>
            <li class="nav-item"><a href="maintenance.php" class="nav-link "><i class="fas fa-wrench me-2"></i> Maintenance</a></li>
            <li class="nav-item"><a href="renewals.php" class="nav-link active"><i class="fas fa-file-contract me-2"></i> Renewals</a></li>
            <li class="nav-item mt-5"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
        </ul>
    </div>

    <main class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold m-0">Vehicle Compliance Tracker</h4>
            <button class="btn btn-primary btn-sm" onclick="window.print()"><i class="fas fa-print me-2"></i>Print Report</button>
        </div>

        <div class="table-container">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Unit Details</th>
                            <th>Insurance Expiry</th>
                            <th>Status</th>
                            <th>Registration Expiry</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
<?php foreach ($renewals as $row): ?>
<tr>
    <td>
        <div class="fw-bold" style="color: #0B666A;"><?php echo htmlspecialchars($row['unit_no']); ?></div>
        <div class="small text-muted">
            <?php echo htmlspecialchars($row['brand'] . ' ' . $row['model']); ?>
        </div>
    </td>
    <td><?php echo formatDate($row['insurance_expiry']); ?></td>
    <td><?php echo getStatusBadge($row['ins_days']); ?></td>
    <td><?php echo formatDate($row['reg_expiry']); ?></td>
    <td><?php echo getStatusBadge($row['reg_days']); ?></td>
    <td>
        <a href="vehicle.php?search=<?php echo urlencode($row['unit_no']); ?>" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-edit"></i>
        </a>
    </td>
</tr>
<?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

</body>
</html>