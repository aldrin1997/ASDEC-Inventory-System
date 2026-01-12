<?php
session_start();
require 'db_config.php'; 

// --- AUTH & PROFILE LOGIC ---
$is_logged_in = isset($_SESSION['user_id']); 
$upload_dir = 'uploads/profile_pictures/'; 
$display_src = $upload_dir . 'default_avatar.png'; 
$username = $_SESSION['username'] ?? 'User';
$current_page = basename($_SERVER['PHP_SELF']);

if (!$is_logged_in) {
    header('Location: login.php');
    exit;
}

// --- INITIALIZE ALL VARIABLES ---
$pending_list = [];
$upcoming_renewals = []; 
$recent_transactions = [];
$active_units_count = 0;
$eq_count = 0;
$vh_count = 0;

$is_db_connected = isset($pdo) && $pdo instanceof PDO;

if ($is_db_connected) {
    try {
        // 1. Fetch User Info
        $stmt = $pdo->prepare("SELECT username, profile_picture FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]); 
        $user = $stmt->fetch(PDO::FETCH_ASSOC); 
        if ($user) {
            $username = $user['username'];
            if (!empty($user['profile_picture']) && file_exists(__DIR__ . DIRECTORY_SEPARATOR . $upload_dir . $user['profile_picture'])) {
                $display_src = $upload_dir . $user['profile_picture'];
            }
        }

        // 2. FETCH ACTIVE UNITS
        try {
            $eq_count = (int)$pdo->query("SELECT COUNT(*) FROM equipment")->fetchColumn();
        } catch (Exception $e) { $eq_count = 0; }
        
        try {
            $vh_count = (int)$pdo->query("SELECT COUNT(*) FROM vehicles")->fetchColumn();
        } catch (Exception $e) { $vh_count = 0; }
        
        $active_units_count = $eq_count + $vh_count;

        // 3. FETCH PENDING MAINTENANCE
        $pending_list = $pdo->query("SELECT m.*, e.brand, e.model FROM maintenance_schedule m 
                                     LEFT JOIN equipment e ON m.unit_no = e.unit_no 
                                     WHERE m.status = 'Pending' ORDER BY m.scheduled_date ASC LIMIT 5")->fetchAll();

        // 4. FETCH UPCOMING RENEWALS (Driven by your vehicle_documents table)
        try {
            $upcoming_renewals = $pdo->query("
                SELECT v.unit_no, v.brand, v.model, d.expiry_date, d.doc_type
                FROM vehicles v
                JOIN vehicle_documents d ON v.id = d.vehicle_id
                WHERE d.doc_type IN ('Insurance', 'Registration')
                AND d.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                ORDER BY d.expiry_date ASC 
                LIMIT 5
            ")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) { 
            $upcoming_renewals = []; 
        }

        // 5. FETCH RECENT ACTIVITY
        try {
            $recent_transactions = $pdo->query("SELECT t.*, m.item_name FROM material_transactions t 
                                                JOIN materials m ON t.item_id = m.id 
                                                ORDER BY t.transaction_date DESC LIMIT 5")->fetchAll();
        } catch (Exception $e) { $recent_transactions = []; }

    } catch (PDOException $e) { 
        error_log("Dashboard Data Error: " . $e->getMessage()); 
    } 
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root { --primary-teal: #0B666A; --hover-teal: #074d50; --bg-light: #F4F7F6; }
        body { background-color: var(--bg-light); font-family: 'Inter', sans-serif; }
        .navbar { box-shadow: 0 2px 4px rgba(0,0,0,0.08); background: #fff !important; }
        .navbar-profile-pic { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid var(--primary-teal); }
        #sidebar-menu { width: 260px; background: #fff; height: calc(100vh - 60px); position: sticky; top: 60px; box-shadow: 1px 0 10px rgba(0,0,0,0.03); padding-top: 20px; }
        #sidebar-menu .nav-link { color: var(--primary-teal); padding: 12px 25px; font-weight: 500; margin: 4px 15px; border-radius: 8px; transition: 0.2s; }
        #sidebar-menu .nav-link:hover, #sidebar-menu .nav-link.active { background: var(--primary-teal) !important; color: #fff !important; }
        .stat-card { border: none; border-radius: 15px; transition: transform 0.2s; height: 100%; border-left: 5px solid transparent; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 4px 15px rgba(0,0,0,0.1) !important; }
        .icon-box { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; }
        .table-card { border-radius: 15px; border: none; overflow: hidden; }
        .text-teal { color: var(--primary-teal); }
        a.card-link { text-decoration: none; color: inherit; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="#"><img src="image/LOGO.png" height="35"></a>
        <div class="ms-auto d-flex align-items-center">
            <div class="text-end me-3 d-none d-md-block">
                <p class="mb-0 fw-bold small"><?php echo htmlspecialchars($username); ?></p>
                <p class="mb-0 text-muted small" style="font-size: 0.75rem;">Administrator</p>
            </div>
            <img src="<?php echo $display_src; ?>" class="navbar-profile-pic shadow-sm">
        </div>
    </div>
</nav>

<div class="d-flex">
    <div id="sidebar-menu" class="pt-4">
        <ul class="nav flex-column">
            <li class="nav-item"><a href="user_dashboard.php" class="nav-link active"><i class="fas fa-th-large me-2"></i> Dashboard</a></li>
            <li class="nav-item"><a href="equipment.php" class="nav-link"><i class="fas fa-tools me-2"></i> Equipment</a></li>
            <li class="nav-item"><a href="materials.php" class="nav-link"><i class="fas fa-boxes me-2"></i> Materials</a></li>
            <li class="nav-item"><a href="repair_requests.php" class="nav-link"><i class="fas fa-clipboard-list me-2"></i> Repair Requests</a></li>
            <li class="nav-item"><a href="maintenance.php" class="nav-link "><i class="fas fa-wrench me-2"></i> Maintenance</a></li>
            <li class="nav-item"><a href="renewals.php" class="nav-link"><i class="fas fa-file-contract me-2"></i> Renewals</a></li>
            <li class="nav-item mt-5"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
        </ul>
    </div>

    <main class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold m-0">System Dashboard</h4>
            <span class="text-muted small fw-medium"><i class="far fa-calendar-alt me-1"></i> <?php echo date('l, F j, Y'); ?></span>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <a href="maintenance.php" class="card-link">
                    <div class="card stat-card shadow-sm border-primary">
                        <div class="card-body d-flex align-items-center">
                            <div class="icon-box bg-primary bg-opacity-10 text-primary me-3"><i class="fas fa-clock fa-lg"></i></div>
                            <div><p class="text-muted mb-0 small fw-bold">Pending Maint.</p><h4 class="mb-0 fw-bold"><?php echo count($pending_list); ?></h4></div>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="equipment.php" class="card-link">
                    <div class="card stat-card shadow-sm border-success">
                        <div class="card-body d-flex align-items-center">
                            <div class="icon-box bg-success bg-opacity-10 text-success me-3"><i class="fas fa-check-double fa-lg"></i></div>
                            <div><p class="text-muted mb-0 small fw-bold">Active Units</p><h4 class="mb-0 fw-bold"><?php echo $active_units_count; ?></h4></div>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="materials.php" class="card-link">
                    <div class="card stat-card shadow-sm border-info">
                        <div class="card-body d-flex align-items-center">
                            <div class="icon-box bg-info bg-opacity-10 text-info me-3"><i class="fas fa-exchange-alt fa-lg"></i></div>
                            <div><p class="text-muted mb-0 small fw-bold">Movement Log</p><h4 class="mb-0 fw-bold"><?php echo count($recent_transactions); ?></h4></div>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card table-card shadow-sm mb-4">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 fw-bold text-teal">Upcoming Maintenance</h6>
                        <a href="maintenance.php" class="btn btn-sm btn-link text-decoration-none p-0">View All</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light small">
                                    <tr><th class="ps-4">Unit No.</th><th>Type</th><th>Due Date</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($pending_list)): ?>
                                        <tr><td colspan="4" class="text-center py-4 text-muted">No pending tasks</td></tr>
                                    <?php else: foreach($pending_list as $row): ?>
                                        <tr>
                                            <td class="ps-4 fw-bold"><?php echo htmlspecialchars($row['unit_no']); ?></td>
                                            <td><span class="small"><?php echo htmlspecialchars($row['maintenance_type']); ?></span></td>
                                            <td class="text-danger small fw-bold"><?php echo date('M d, Y', strtotime($row['scheduled_date'])); ?></td>
                                            <td><span class="badge rounded-pill bg-warning text-dark">Pending</span></td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card table-card shadow-sm">
                    <div class="card-header bg-white py-3"><h6 class="m-0 fw-bold text-teal">Recent Inventory Activity</h6></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="bg-light small"><tr><th class="ps-4">Item</th><th>Action</th><th>Qty</th><th>Date</th></tr></thead>
                                <tbody>
                                    <?php if(empty($recent_transactions)): ?>
                                        <tr><td colspan="4" class="text-center py-4 text-muted">No recent movements</td></tr>
                                    <?php else: foreach($recent_transactions as $t): ?>
                                        <tr>
                                            <td class="ps-4 small fw-bold"><?php echo htmlspecialchars($t['item_name']); ?></td>
                                            <td><span class="badge <?php echo ($t['type'] == 'IN') ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'; ?>"><?php echo $t['type']; ?></span></td>
                                            <td><?php echo $t['quantity']; ?></td>
                                            <td class="small text-muted"><?php echo date('M d, H:i', strtotime($t['transaction_date'])); ?></td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card table-card shadow-sm h-100">
                    <div class="card-header bg-white py-3"><h6 class="m-0 fw-bold text-primary">Compliance & Renewals</h6></div>
                    <div class="card-body px-3">
                        <?php if(empty($upcoming_renewals)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-shield-alt fa-3x text-success mb-3 opacity-25"></i>
                                <p class="text-muted">No immediate renewals</p>
                            </div>
                        <?php else: foreach($upcoming_renewals as $v): ?>
                            <div class="p-3 mb-3 border rounded-3 bg-light bg-opacity-50">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1 fw-bold small text-uppercase"><?php echo htmlspecialchars($v['unit_no']); ?></h6>
                                        <p class="mb-0 text-muted small"><?php echo htmlspecialchars($v['brand'] . ' ' . $v['model']); ?></p>
                                    </div>
                                    <span class="badge bg-warning text-dark" style="font-size: 0.7rem;">
                                        <?php echo htmlspecialchars($v['doc_type']); ?>
                                    </span>
                                </div>
                                <div class="mt-2 pt-2 border-top">
                                    <div class="d-flex justify-content-between small">
                                        <span>Expiry Date:</span>
                                        <span class="fw-bold text-danger">
                                            <?php echo date('M d, Y', strtotime($v['expiry_date'])); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <div class="text-center mt-3"><a href="renewals.php" class="btn btn-sm btn-outline-primary w-100">View All Renewals</a></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>