<?php
session_start();
require 'db_config.php'; 

// --- PHP LOGIC FROM USER_DASHBOARD (FOR NAVBAR & PROFILE) ---
$is_logged_in = isset($_SESSION['user_id']); 
$upload_dir = 'uploads/profile_pictures/'; 
$display_src = $upload_dir . 'default_avatar.png'; 
$username = $_SESSION['username'] ?? 'User';
$user_role = $_SESSION['user_role'] ?? 'guest';

// Redirect to login if not logged in
if (!$is_logged_in) {
    header('Location: login.php');
    exit;
}

// Fetch user data for profile picture
$is_db_connected = isset($pdo) && $pdo instanceof PDO;
if ($is_logged_in && $is_db_connected) {
    $user_id = $_SESSION['user_id'];
    try {
        $stmt = $pdo->prepare("SELECT username, profile_picture FROM users WHERE id = ?");
        if ($stmt) {
            $stmt->execute([$user_id]); 
            $user = $stmt->fetch(PDO::FETCH_ASSOC); 
            if ($user) {
                $username = $user['username'];
                $_SESSION['username'] = $username;
                $image_file = $user['profile_picture'];
                $full_server_path = __DIR__ . DIRECTORY_SEPARATOR . $upload_dir . $image_file;
                
                if (file_exists($full_server_path) && !is_dir($full_server_path) && $image_file != 'default_avatar.png' && !empty($image_file)) {
                    $display_src = $upload_dir . $image_file;
                }
            }
        }
    } catch (PDOException $e) {
        error_log("User Data Fetch Error: " . $e->getMessage());
    }
} 
// --- END PHP LOGIC ---

// Search Term Handling
$search_term = trim($_GET['search'] ?? '');
$vehicle_list = []; 
$error_message = ''; 

try {
    if ($is_db_connected) {
        $sql = 'SELECT * FROM VEHICLES';
        $params = [];
        $where_clauses = [];
        $order_by = ' ORDER BY brand, model, unit_no';
        
        if (!empty($search_term)) {
            $search_like = '%' . $search_term . '%';
            $where_clauses[] = ' (unit_no LIKE ? OR unit_type LIKE ? OR brand LIKE ? OR model LIKE ? OR plate_no LIKE ? OR serial_no LIKE ?)';
            $params = [$search_like, $search_like, $search_like, $search_like, $search_like, $search_like];
        }
        
        if (!empty($where_clauses)) {
            $sql .= ' WHERE ' . implode(' AND ', $where_clauses);
        }
        $sql .= $order_by;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $vehicle_list = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $error_message = "Error fetching vehicle data: " . $e->getMessage();
}

// Bootstrap Alert Logic
$bootstrap_alert = '';
if (isset($_SESSION['status_message'])) {
    $status_type = $_SESSION['status_type'] ?? 'info';
    $alert_class = ($status_type === 'success') ? 'alert-success' : (($status_type === 'error') ? 'alert-danger' : 'alert-info');
    $icon_class = ($status_type === 'success') ? 'fas fa-check-circle' : 'fas fa-info-circle';
    $bootstrap_alert = '<div class="alert '.$alert_class.' alert-dismissible fade show" role="alert"><i class="'.$icon_class.' me-2"></i>'.$_SESSION['status_message'].'<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    unset($_SESSION['status_message'], $_SESSION['status_type']);
}

function display_data($data) { return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8'); }

function get_vehicle_image_path($unit_type) {
    $type = strtolower(str_replace(' ', '_', $unit_type));
    if (strpos($type, 'truck') !== false) return 'image/truck.png';
    if (strpos($type, 'van') !== false) return 'image/van.png';
    if (strpos($type, 'pickup') !== false) return 'image/pickup.png';
    return 'image/default_vehicle.png';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Inventory</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        /* Define Custom Color Variables (Deep Teal Motif) */
        :root {
            --primary-color: #0B666A; /* Deep Teal/Corporate */
            --accent-color: #35A29F; /* Medium Teal/Supporting */
            --bg-color: #F0F8FF; /* Light Blue-ish White */
            --card-bg: #ffffff; /* White card background */
            --text-color: #333333; /* Darker text for readability */
            /* Add inventory specific colors for consistency */
            --equipment-color: var(--primary-color);
            --materials-color: #CC9900; /* Gold/Bronze for materials */
            --tools-color: #8D6E63; /* Brown/Earth Tone for Tools */
            --assets-color: #4A148C; /* Deep Purple for Assets */
            --parts-color: #36454F; /* Slate Gray for Spare Parts */
        }

        /* --- Global Styles & Overrides (KEPT) --- */
        :root { --primary-teal: #0B666A; --hover-teal: #074d50; --bg-light: #F8FAFC; }
        body { background-color: var(--bg-light); font-family: 'Segoe UI', sans-serif; }
        body { background-color: var(--bg-color); position: relative; min-height: 100vh; color: var(--text-color); margin: 0; }
        .text-primary-color { color: var(--primary-color) !important; }
        .text-equipment-color { color: var(--equipment-color) !important; }
        .text-materials-color { color: var(--materials-color) !important; }
        .bg-equipment-color { background-color: var(--equipment-color) !important; color: white; }
        .bg-materials-color { background-color: var(--materials-color) !important; color: white; }
        
        .btn-success, .bg-success { background-color: var(--primary-color) !important; border-color: var(--primary-color) !important; color: white !important; }
        .btn-success:hover { background-color: #074749 !important; border-color: #074749 !important; }
        
        .btn-primary { background-color: var(--accent-color) !important; border-color: var(--accent-color) !important; }
        .btn-primary:hover { background-color: var(--primary-color) !important; border-color: var(--primary-color) !important; }

        /* --- Dashboard Layout (KEPT) --- */
.navbar { box-shadow: 0 1px 4px rgba(0,0,0,0.05); position: fixed; width: 100%; top: 0; z-index: 1030; }
        .navbar-profile-pic { width: 35px; height: 35px; border-radius: 50%; object-fit: cover; border: 2px solid var(--primary-teal); }
        
        #dashboard-wrapper { display: flex; padding-top: 60px; min-height: 100vh; }
        #sidebar-menu { width: 260px; background: #fff; height: calc(100vh - 60px); position: sticky; top: 60px; box-shadow: 1px 0 10px rgba(0,0,0,0.03); padding-top: 20px; }
        #sidebar-menu .nav-link { color: var(--primary-teal); padding: 12px 25px; font-weight: 500; margin: 4px 15px; border-radius: 8px; transition: 0.2s; }
        #sidebar-menu .nav-link:hover, #sidebar-menu .nav-link.active { background: var(--primary-teal) !important; color: #fff !important; }
        
        #main-content { flex-grow: 1; padding: 2rem; }
        .btn-teal { background: var(--primary-teal); color: #fff; border: none; }
        .btn-teal:hover { background: var(--hover-teal); color: #fff; }
        
        .equipment-card { border: none; border-radius: 12px; transition: transform 0.2s; cursor: pointer; }
        .equipment-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; }
        #main-dashboard-content { flex-grow: 1; padding: 2rem; }

        /* New Module Styles */
        .asset-card, .part-card, .tool-card, .material-row:hover, .asset-row:hover, .part-row:hover, .tool-row:hover { background-color: #fcfcfc; }
        .asset-row, .part-row, .tool-row, .material-row { cursor: pointer; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-white px-4">
    <a class="navbar-brand" href="#"><img src="image/LOGO.png" height="30"></a>
    <div class="ms-auto d-flex align-items-center">
        <span class="me-3 d-none d-md-inline text-muted">Welcome, <strong><?php echo htmlspecialchars($username); ?></strong></span>
        <img src="<?php echo $display_src; ?>" class="navbar-profile-pic">
    </div>
</nav>

<div id="dashboard-wrapper">
<div id="sidebar-menu">
    <ul class="nav flex-column">
        <li class="nav-item">
            <a href="user_dashboard.php" class="nav-link <?php echo ($current_page == 'user_dashboard.php') ? 'active' : ''; ?>">
                <i class="fas fa-home me-2"></i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a href="equipment.php" class="nav-link <?php echo ($current_page == 'equipment.php') ? 'active' : ''; ?>">
                <i class="fas fa-tools me-2"></i> Equipment
            </a>
        </li>
        <li class="nav-item">
            <a href="materials.php" class="nav-link <?php echo ($current_page == 'materials.php') ? 'active' : ''; ?>">
                <i class="fas fa-boxes me-2"></i> Materials
            </a>
        </li>
        <li class="nav-item">
            <a href="maintenance.php" class="nav-link <?php echo ($current_page == 'maintenance.php') ? 'active' : ''; ?>">
                <i class="fas fa-wrench me-2"></i> Maintenance
            </a>
        </li>
        <li class="nav-item"><a href="renewals.php" class="nav-link <?php echo ($current_page == 'renewals.php') ? 'active' : ''; ?>"><i class="fas fa-file-contract me-2"></i> Renewals</a></li>
        <li class="nav-item">
            <a href="logout.php" class="nav-link mt-4 text-danger">
                <i class="fas fa-sign-out-alt me-2"></i> Logout
            </a>
        </li>
    </ul>
</div>



<div class="container py-4">
    <?php echo $bootstrap_alert; ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        
        <div class="d-flex align-items-center">
            <h2 class="text-primary-blue me-3">
                <i class="fas fa-car me-2"></i>
                Vehicle Inventory
            </h2>

            <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    Category: 
                    <span class="fw-bold">Vehicles</span>
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="equipment.php">Heavy Equipment</a></li>
                    <li><a class="dropdown-item active" href="vehicle.php">Vehicles</a></li>
                </ul>
            </div>
        </div>
        <div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addVehicleModal">
                <i class="fas fa-plus me-1"></i> Add New Vehicle
            </button>
        </div>
    </div>
    
    <div class="mb-4">
        <form action="vehicle.php" method="GET" class="d-flex">
            <input 
                type="search" 
                name="search" 
                class="form-control me-2" 
                placeholder="Search by Unit No., Type, Plate No., Brand, Model, or Serial..." 
                value="<?php echo htmlspecialchars($search_term); ?>"
            >
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search me-1"></i> Search
            </button>
            <?php if (!empty($search_term)): ?>
                <a href="vehicle.php" class="btn btn-outline-secondary ms-2">
                    <i class="fas fa-times me-1"></i> Clear
                </a>
            <?php endif; ?>
        </form>
    </div>
    
    <?php if ($error_message): ?>
        <div class="alert alert-danger"><?php echo $error_message; ?></div>
    <?php endif; ?>
    
    <?php if (!empty($search_term)): ?>
        <h5 class="text-muted mb-3">
            Showing results for: "<strong><?php echo htmlspecialchars($search_term); ?></strong>" (<?php echo count($vehicle_list); ?> units found)
        </h5>
    <?php endif; ?>
    <div class="row row-cols-1 row-cols-md-3 row-cols-lg-4 g-4">
        <?php if (count($vehicle_list) > 0): ?>
            <?php foreach ($vehicle_list as $vehicle): 
                // Ensure correct key names match your VEHICLES table structure
                $image_src = !empty($vehicle['image_path']) ? 'uploads/vehicle_images/' . display_data($vehicle['image_path']) : get_vehicle_image_path($vehicle['unit_type']);
                // Use json_encode for the data object to pass to JavaScript
                $vehicle_json = htmlspecialchars(json_encode($vehicle), ENT_QUOTES, 'UTF-8');
            ?>
                <div class="col">
                    <div class="card h-100 vehicle-card" 
                          onclick="showVehicleDetails(<?php echo $vehicle_json; ?>)">
                        
                        <img src="<?php echo htmlspecialchars($image_src); ?>" 
                              class="card-img-top vehicle-img" 
                              alt="<?php echo display_data($vehicle['unit_type']); ?>">
                        
                        <div class="card-body text-center">
                            <h5 class="card-title text-primary-blue fw-bold mb-1">
                                <?php echo display_data($vehicle['unit_no']); ?>
                            </h5>
                            <p class="card-text text-muted mb-0">
                                <?php echo display_data($vehicle['brand']); ?> <?php echo display_data($vehicle['model']); ?>
                            </p>
                            <span class="badge bg-secondary"><?php echo display_data($vehicle['plate_no']); ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12 text-center">
                <div class="alert alert-info">
                    <?php 
                        if (!empty($search_term)) {
                            echo "No vehicles found matching '<strong>" . htmlspecialchars($search_term) . "</strong>'. Try a different search term.";
                        } else {
                            echo "No vehicle records found. Click \"Add New Vehicle\" to begin.";
                        }
                    ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="pmsLogModal" tabindex="-1" aria-labelledby="pmsLogModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="pmsLogModalLabel">Manage PMS Logs for: <span id="pmsUnitLabel"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
<form action="pms_process.php" method="POST">
    
    <div class="modal-body">
        <div id="pmsScrollArea" style="max-height: 60vh; overflow-y: auto; padding-right: 15px;"> 
            <input type="hidden" name="action" value="add_pms_log">
            <input type="hidden" name="unit_type" id="pmsUnitType" value="Vehicle">
            <input type="hidden" name="unit_reference_id" id="pmsUnitRefId">

            <h6 class="text-primary-blue">Add New PMS Record</h6>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label for="log_date" class="form-label">Date of PMS <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="log_date" name="log_date" required>
                </div>
                
                <div class="col-md-4">
                    <label for="next_pms_km_hr" class="form-label">Next PMS KM/HR Due</label>
                    <input type="number" step="0.01" class="form-control" id="next_pms_km_hr" name="next_pms_km_hr" placeholder="e.g., 5500">
                </div>
                
                <div class="col-md-4">
                    <label for="current_km_hr" class="form-label">KM/HR Reading</label>
                    <input type="number" step="0.01" class="form-control" id="current_km_hr" name="current_km_hr" placeholder="e.g., 5000">
                </div>
                
                <div class="col-md-4">
                    <label for="pms_cost" class="form-label">Total Cost ($)</label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" step="0.01" class="form-control" id="pms_cost" name="pms_cost" placeholder="e.g., 150.00">
                    </div>
                </div>

                <div class="col-md-8">
                    <label for="mechanic_name" class="form-label">Mechanic Name</label>
                    <input type="text" class="form-control" id="mechanic_name" name="mechanic_name">
                </div>

                <div class="col-12">
                    <label for="pms_details" class="form-label">PMS Details / Work Done <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="pms_details" name="pms_details" rows="3" required placeholder="e.g., Engine oil changed, filter replaced, 50-point inspection completed."></textarea>
                </div>

                <div class="col-12">
                    <label for="notes" class="form-label">Additional Notes</label>
                    <input type="text" class="form-control" id="notes" name="notes">
                </div>
            </div> <hr class="mt-4">
            <h6 class="text-primary-blue">PMS History</h6>
            <div id="pmsHistoryDisplay" class="table-responsive">
                <p class="text-muted">Loading history...</p>
            </div>

        </div> </div> <div class="modal-footer">
        <button type="submit" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Add Log</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
    </div>

</form>
        </div> 
    </div> 
</div> 

<div class="modal fade" id="addVehicleModal" tabindex="-1" aria-labelledby="addVehicleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary-blue text-white">
                <h5 class="modal-title" id="addVehicleModalLabel"><i class="fas fa-plus me-1"></i> Add New Vehicle Unit</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form action="vehicle_process.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body row g-3">
                    <input type="hidden" name="action" value="add_vehicle">
                    
                    <div class="col-12">
                        <label for="unit_image" class="form-label">Vehicle Image Upload (JPG, PNG, GIF)</label>
                        <input type="file" class="form-control" id="unit_image" name="unit_image" accept=".jpg,.jpeg,.png,.gif">
                        <p class="form-text text-muted">Optional. Max 5MB file size.</p>
                    </div>

                    <hr class="mt-0">
                    
                    <div class="col-md-4">
                        <label for="unit_no" class="form-label">1. Unit No. (e.g., TRK-01) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="unit_no" name="unit_no" required>
                    </div>
                    <div class="col-md-4">
                        <label for="unit_type" class="form-label">2. Unit Type (e.g., TRUCK, VAN) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="unit_type" name="unit_type" required>
                    </div>
                    <div class="col-md-4">
                        <label for="plate_no" class="form-label">3. Plate No. <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="plate_no" name="plate_no" required>
                    </div>

                    <div class="col-md-4">
                        <label for="site_location" class="form-label">4. Current Site Location <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="site_location" name="site_location" required placeholder="e.g., Site A, Depot">
                    </div>
                    <div class="col-md-4">
                        <label for="brand" class="form-label">5. Brand</label>
                        <input type="text" class="form-control" id="brand" name="brand">
                    </div>
                    <div class="col-md-4">
                        <label for="model" class="form-label">6. Model</label>
                        <input type="text" class="form-control" id="model" name="model">
                    </div>
                    
                    <div class="col-md-4">
                        <label for="serial_no" class="form-label">7. Serial No. (Chassis)</label>
                        <input type="text" class="form-control" id="serial_no" name="serial_no">
                    </div>
                    <div class="col-md-4">
                        <label for="engine_no" class="form-label">8. Engine No.</label>
                        <input type="text" class="form-control" id="engine_no" name="engine_no">
                    </div>
                    <div class="col-md-4">
                        <label for="date_purchase" class="form-label">9. Date of Purchase</label>
                        <input type="date" class="form-control" id="date_purchase" name="date_purchase">
                    </div>
                    
                    <div class="col-md-4">
                        <label for="amount" class="form-label">10. Purchase Amount</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" step="0.01" class="form-control" id="amount" name="amount">
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <label for="supplier" class="form-label">11. Supplier</label>
                        <input type="text" class="form-control" id="supplier" name="supplier">
                    </div>
                    <div class="col-md-4">
                        <label for="current_odometer" class="form-label">12. Current Odometer/HR</label>
                        <input type="number" step="0.01" class="form-control" id="current_odometer" name="current_odometer" placeholder="e.g., 12500.5">
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Save Vehicle</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editVehicleModal" tabindex="-1" aria-labelledby="editVehicleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary-blue text-white">
                <h5 class="modal-title" id="editVehicleModalLabel"><i class="fas fa-edit me-1"></i> Edit Vehicle Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form id="editVehicleForm" action="vehicle_process.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body row g-3">
                    <input type="hidden" name="action" id="editFormAction" value="edit_vehicle"> 
                    <input type="hidden" name="vehicle_id" id="edit_vehicle_id">
                    <input type="hidden" name="original_unit_no" id="originalUnitNoEdit" value=""> 

                    <div class="col-12 text-center mb-3">
                         <img id="editUnitImagePreview" src="" alt="Unit Image" style="width: 100px; height: 100px; object-fit: cover; border-radius: 50%;">
                         <p class="mt-2 text-muted" id="editUnitNoLabel"></p>
                    </div>

                    <div class="col-12">
                        <label for="edit_unit_image" class="form-label">Update Unit Image (JPG, PNG, GIF)</label>
                        <input type="file" class="form-control" id="edit_unit_image" name="unit_image" accept=".jpg,.jpeg,.png,.gif">
                        <p class="form-text text-muted">Leave blank to keep current image.</p>
                    </div>

                    <hr class="mt-0">
                    
                    <div class="col-md-4">
                        <label for="edit_unit_no" class="form-label">1. Unit No. <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_unit_no" name="unit_no" required>
                    </div>
                    <div class="col-md-4">
                        <label for="edit_unit_type" class="form-label">2. Unit Type <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_unit_type" name="unit_type" required>
                    </div>
                    <div class="col-md-4">
                        <label for="edit_plate_no" class="form-label">3. Plate No. <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_plate_no" name="plate_no" required>
                    </div>

                    <div class="col-md-4">
                        <label for="edit_site_location" class="form-label">4. Current Site Location <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_site_location" name="site_location" required>
                    </div>
                    <div class="col-md-4">
                        <label for="edit_brand" class="form-label">5. Brand</label>
                        <input type="text" class="form-control" id="edit_brand" name="brand">
                    </div>
                    <div class="col-md-4">
                        <label for="edit_model" class="form-label">6. Model</label>
                        <input type="text" class="form-control" id="edit_model" name="model">
                    </div>
                    
                    <div class="col-md-4">
                        <label for="edit_serial_no" class="form-label">7. Serial No. (Chassis)</label>
                        <input type="text" class="form-control" id="edit_serial_no" name="serial_no">
                    </div>
                    <div class="col-md-4">
                        <label for="edit_engine_no" class="form-label">8. Engine No.</label>
                        <input type="text" class="form-control" id="edit_engine_no" name="engine_no">
                    </div>
                    <div class="col-md-4">
                        <label for="edit_date_purchase" class="form-label">9. Date of Purchase</label>
                        <input type="date" class="form-control" id="edit_date_purchase" name="date_purchase">
                    </div>
                    
                    <div class="col-md-4">
                        <label for="edit_amount" class="form-label">10. Purchase Amount</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" step="0.01" class="form-control" id="edit_amount" name="amount">
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <label for="edit_supplier" class="form-label">11. Supplier</label>
                        <input type="text" class="form-control" id="edit_supplier" name="supplier">
                    </div>
                    <div class="col-md-4">
                        <label for="edit_current_odometer" class="form-label">12. Current Odometer/HR</label>
                        <input type="number" step="0.01" class="form-control" id="edit_current_odometer" name="current_odometer" placeholder="e.g., 12500.5">
                    </div>

                </div>
                <div class="modal-footer">
                     <button type="button" class="btn btn-danger me-auto" id="deleteVehicleBtn"><i class="fas fa-trash-alt me-1"></i> Delete Vehicle</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Update Vehicle</button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="detailsModal" tabindex="-1" aria-labelledby="detailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary-blue">
                <h5 class="modal-title" id="detailsModalLabel" style="color: white;">Vehicle Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="vehicleDetailsContent">
                    </div>
                
                <hr>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-3">
                    <button class="btn btn-sm btn-outline-primary" id="managePmsLogBtn">
                        <i class="fas fa-wrench me-1"></i> Manage PMS Logs
                    </button>
                    
                    <button class="btn btn-sm btn-outline-info" id="viewDocumentsBtn">
                        <i class="fas fa-file-alt me-1"></i> View Documents
                    </button>
                    <button class="btn btn-sm btn-outline-secondary" id="viewHistoryBtn">
                        <i class="fas fa-map-marker-alt me-1"></i> View History
                    </button>
                    <button class="btn btn-sm btn-warning text-dark" id="editVehicleBtn">
                        <i class="fas fa-edit me-1"></i> Edit Vehicle
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-info mt-2" 
                         onclick="event.stopPropagation(); openMaintenanceLog('<?php echo $vehicle['unit_no']; ?>')">
                        <i class="fas fa-tools me-1"></i> Maintenance Logs
                    </button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="documentsModal" tabindex="-1" aria-labelledby="documentsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary-blue">
                <h5 class="modal-title" id="documentsModalLabel" style="color: white;">Vehicle Documents for: <span id="docUnitLabel"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form id="addDocumentForm" action="vehicle_docs_process.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_document">
                    <input type="hidden" name="vehicle_id" id="docFormVehicleId">
                    
                    <h6 class="text-primary-blue"><i class="fas fa-upload me-1"></i> Upload New Document</h6>

                    <div class="row g-3 mb-4 border p-3 rounded">
                        <div class="col-md-4">
                            <label for="doc_type" class="form-label">Document Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="doc_type" name="doc_type" required>
                                <option value="">Select Type</option>
                                <option value="Registration">Registration / OR/CR</option>
                                <option value="Insurance">Insurance Certificate</option>
                                <option value="Permit">Operating Permit</option>
                                <option value="Title">Ownership Title/Papers</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="document_title" class="form-label">Title/Description</label>
                            <input type="text" class="form-control" id="document_title" name="document_title" placeholder="e.g., 2024 Renewal Sticker">
                        </div>
                        <div class="col-md-4">
                            <label for="doc_file" class="form-label">File (PDF, JPG, PNG) <span class="text-danger">*</span></label>
                            <input type="file" class="form-control" id="doc_file" name="doc_file" accept=".pdf,.jpg,.jpeg,.png" required>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="issue_date" class="form-label">Issue Date</label>
                            <input type="date" class="form-control" id="issue_date" name="issue_date">
                        </div>
                        <div class="col-md-4">
                            <label for="expiry_date" class="form-label">Expiry Date (Optional)</label>
                            <input type="date" class="form-control" id="expiry_date" name="expiry_date">
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100"><i class="fas fa-upload me-1"></i> Upload Document</button>
                        </div>
                    </div>
                    
                    <hr class="mt-4">
                    <h6 class="text-primary-blue"><i class="fas fa-list-alt me-1"></i> Existing Documents</h6>
                    <div id="documentHistoryDisplay" class="table-responsive">
                        <p class="text-muted">Loading documents...</p>
                    </div>
                </div> 
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </form>
        </div> 
    </div> 
</div>

<div class="modal fade" id="historyModal" tabindex="-1" aria-labelledby="historyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary-blue">
                <h5 class="modal-title" id="historyModalLabel" style="color: white;">Location & Status History for: <span id="historyUnitLabel"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body">
                <h6 class="text-primary-blue mb-3"><i class="fas fa-history me-1"></i> Timeline of Changes</h6>
                <div id="historyDisplayArea" class="table-responsive">
                    <p class="text-muted">Loading history...</p>
                </div>
            </div> 
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div> 
    </div> 
</div>
<div class="modal fade" id="maintenanceLogModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="fas fa-wrench me-2"></i>Maintenance History: <span id="maintUnitLabel"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="maintLogContent">
                    </div>
            </div>
        </div>
    </div>
</div>


<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>

<script>
    // 🛠️ Global variables for modal instances and data
    let detailsModalInstance = null;
    let pmsLogModalInstance = null;
    let documentsModalInstance = null;
    let historyModalInstance = null;
    let editVehicleModalInstance = null; 
    let currentVehicleData = {}; 

    // Define get_vehicle_image_path (PHP function proxy)
    function get_vehicle_image_path(unit_type) {
        const type = unit_type.toLowerCase().replace(' ', '_');
        if (type.includes('truck')) return 'image/truck.png';
        if (type.includes('van')) return 'image/van.png';
        if (type.includes('pickup')) return 'image/pickup.png';
        return 'image/default_vehicle.png';
    }

    function formatCurrency(amount) {
        if (amount === null || amount === undefined || amount === "" || amount === "0.00") {
            return 'N/A';
        }
        return new Intl.NumberFormat('en-US', { 
            style: 'currency',
            currency: 'USD',
            minimumFractionDigits: 2,
        }).format(amount);
    }
    let maintModalInstance;

function openMaintenanceLog(unitNo) {
    // 1. Hide the Details Modal if it's open
    if (detailsModalInstance) {
        detailsModalInstance.hide();
    }

    // 2. Hide the Edit Modal if it's open
    if (editVehicleModalInstance) {
        editVehicleModalInstance.hide();
    }

    // 3. Set the label and loading state in the Maintenance Modal
    document.getElementById('maintUnitLabel').textContent = unitNo;
    const content = document.getElementById('maintLogContent');
    content.innerHTML = '<div class="text-center p-4"><i class="fas fa-spinner fa-spin fa-2x"></i><p>Fetching records...</p></div>';
    
    // 4. Initialize and show the Maintenance Log Modal
    // Ensure you have the 'maintenanceLogModal' HTML at the bottom of your file
    if (!maintModalInstance) {
        maintModalInstance = new bootstrap.Modal(document.getElementById('maintenanceLogModal'));
    }
    maintModalInstance.show();

    // 5. Fetch the data from your universal fetcher
    fetch('fetch_maintenance_logs.php?unit_no=' + encodeURIComponent(unitNo))
        .then(response => response.text())
        .then(html => {
            content.innerHTML = html;
        })
        .catch(error => {
            content.innerHTML = '<div class="alert alert-danger">Error loading maintenance logs.</div>';
        });
}

    /**
     * Shows the vehicle details modal and dynamically sets button actions.
     */
    function showVehicleDetails(data) {
        currentVehicleData = data; // Store the data globally
        
        const detailsModalEl = document.getElementById('detailsModal');
        if (!detailsModalInstance) {
            detailsModalInstance = new bootstrap.Modal(detailsModalEl);
        }
        
        const contentDiv = document.getElementById('vehicleDetailsContent');
        
        const defaultImagePath = get_vehicle_image_path(data.unit_type);
        const imagePath = data.image_path ? 'uploads/vehicle_images/' + data.image_path : defaultImagePath;
        
        contentDiv.innerHTML = `
            <div class="row mb-4">
                <div class="col-12 text-center">
                    <img src="${imagePath}" alt="${data.unit_type}" style="width: 100px; height: 100px; object-fit: cover; border-radius: 50%; margin-bottom: 15px;">
                    <h4 class="text-primary-blue fw-bold">${data.unit_no} - ${data.unit_type}</h4>
                    <p class="text-muted">${data.brand || 'N/A'} ${data.model || 'N/A'} (Plate: ${data.plate_no || 'N/A'})</p>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Serial/Chassis No:</strong> ${data.serial_no || 'N/A'}</p>
                    <p><strong>Engine No:</strong> ${data.engine_no || 'N/A'}</p>
                    <p><strong>Supplier:</strong> ${data.supplier || 'N/A'}</p>
                    <p><strong>Current Odometer:</strong> ${data.current_odometer || 'N/A'} KM/HR</p>
                </div>
                <div class="col-md-6">
                    <p><strong>Purchase Date:</strong> ${data.date_purchase || 'N/A'}</p>
                    <p><strong>Purchase Amount:</strong> <span class="fw-bold text-danger">${formatCurrency(data.amount)}</span></p>
                    <p><strong>Current Location:</strong> <span class="badge bg-info">${data.site_location || 'N/A'}</span></p>
                    <p><strong>Current Status:</strong> <span class="badge bg-success">OPERATIONAL</span></p>
                </div>
            </div>
        `;

        document.getElementById('detailsModalLabel').textContent = `${data.unit_no} Details`;
        
        // PMS Button Binding 
        const pmsBtn = document.getElementById('managePmsLogBtn');
        if (pmsBtn && data.id) {
            const safeUnitNo = data.unit_no.replace(/'/g, "\\'"); 
            // Assuming 'id' is the primary key for the VEHICLES table
            pmsBtn.setAttribute('onclick', `openPmsLogManager('${data.id}', '${safeUnitNo}', 'Vehicle')`);
            pmsBtn.style.display = ''; 
        } else if (pmsBtn) {
            pmsBtn.style.display = 'none'; 
        }
        
        // DOCUMENT BUTTON BINDING (Assumes vehicle_docs_fetch.php exists)
        const docsBtn = document.getElementById('viewDocumentsBtn');
        if (docsBtn && data.id) {
            const safeUnitNo = data.unit_no.replace(/'/g, "\\'"); 
            docsBtn.setAttribute('onclick', `openDocumentManager('${data.id}', '${safeUnitNo}')`);
            docsBtn.style.display = '';
        } else if (docsBtn) {
            docsBtn.style.display = 'none';
        }
        
        // LOCATION/STATUS HISTORY BUTTON BINDING (Assumes vehicle_history_fetch.php exists)
        const historyBtn = document.getElementById('viewHistoryBtn');
        if (historyBtn && data.unit_no) { 
            const safeUnitNo = data.unit_no.replace(/'/g, "\\'"); 
            historyBtn.setAttribute('onclick', `openHistoryManager('${safeUnitNo}')`);
            historyBtn.style.display = '';
        } else if (historyBtn) {
            historyBtn.style.display = 'none';
        }

        // EDIT UNIT BUTTON BINDING 
        const editBtn = document.getElementById('editVehicleBtn');
        if (editBtn && data.id) {
            // Replaces the placeholder alert with a call to the new edit function
            editBtn.setAttribute('onclick', `openEditVehicleForm(currentVehicleData)`);
            editBtn.style.display = '';
        } else if (editBtn) {
            editBtn.style.display = 'none';
        }
        
        detailsModalInstance.show(); 
    }
    
    // --- EDIT VEHICLE FORM HANDLER ---

    /**
     * Populates the form and opens the modal for EDITING an existing vehicle.
     */
    function openEditVehicleForm(data) {
        const modalEl = document.getElementById('editVehicleModal');
        
        if (detailsModalInstance) {
            detailsModalInstance.hide();
        }
        
        // 1. Set Form State
        document.getElementById('editFormAction').value = 'edit_vehicle';
        document.getElementById('edit_vehicle_id').value = data.id || '';
        document.getElementById('originalUnitNoEdit').value = data.unit_no || ''; 
        
        // 2. Populate Fields
        document.getElementById('edit_unit_no').value = data.unit_no || '';
        document.getElementById('edit_unit_type').value = data.unit_type || '';
        document.getElementById('edit_plate_no').value = data.plate_no || '';
        document.getElementById('edit_site_location').value = data.site_location || '';
        document.getElementById('edit_brand').value = data.brand || '';
        document.getElementById('edit_model').value = data.model || '';
        document.getElementById('edit_serial_no').value = data.serial_no || '';
        document.getElementById('edit_engine_no').value = data.engine_no || '';
        document.getElementById('edit_date_purchase').value = data.date_purchase || ''; 
        document.getElementById('edit_amount').value = data.amount ? parseFloat(data.amount).toFixed(2) : '';
        document.getElementById('edit_supplier').value = data.supplier || '';
        document.getElementById('edit_current_odometer').value = data.current_odometer || '';

        // 3. Set Labels/Image
        document.getElementById('editUnitNoLabel').textContent = `Editing Unit: ${data.unit_no}`;
        
        const defaultImagePath = get_vehicle_image_path(data.unit_type);
        const imagePath = data.image_path ? 'uploads/vehicle_images/' + data.image_path : defaultImagePath;
        document.getElementById('editUnitImagePreview').src = imagePath;
        
        // 4. Show Modal
        if (!editVehicleModalInstance) {
            editVehicleModalInstance = new bootstrap.Modal(modalEl);
        }
        editVehicleModalInstance.show();
    }
    // --- END EDIT VEHICLE FORM HANDLER ---

    // Pms Log Manager (Unchanged)
    function openPmsLogManager(unitId, unitNo, unitType) {
        if (detailsModalInstance) { detailsModalInstance.hide(); }
        document.getElementById('pmsUnitLabel').textContent = unitNo;
        document.getElementById('pmsUnitRefId').value = unitId;
        document.getElementById('pmsUnitType').value = unitType;
        loadPmsHistory(unitId, unitType);
        if (!pmsLogModalInstance) { pmsLogModalInstance = new bootstrap.Modal(document.getElementById('pmsLogModal')); }
        pmsLogModalInstance.show();
    }

    // Load PMS History (Unchanged)
    function loadPmsHistory(unitId, unitType) {
        const displayArea = document.getElementById('pmsHistoryDisplay');
        displayArea.innerHTML = '<p class="text-info"><i class="fas fa-spinner fa-spin"></i> Loading history...</p>';
        fetch('pms_fetch_history.php?unit_id=' + unitId + '&unit_type=' + unitType)
            .then(response => { if (!response.ok) { throw new Error('Network response was not ok'); } return response.text(); })
            .then(html => { displayArea.innerHTML = html; })
            .catch(error => {
                displayArea.innerHTML = '<p class="alert alert-danger">Error loading PMS history. Check server logs.</p>';
                console.error('Error fetching PMS history:', error);
            });
    }

    // Document Manager (Needs vehicle_docs_fetch.php)
    function openDocumentManager(unitId, unitNo) {
        if (detailsModalInstance) { detailsModalInstance.hide(); }
        document.getElementById('docUnitLabel').textContent = unitNo;
        document.getElementById('docFormVehicleId').value = unitId;
        loadDocuments(unitId);
        if (!documentsModalInstance) { documentsModalInstance = new bootstrap.Modal(document.getElementById('documentsModal')); }
        documentsModalInstance.show();
    }
    
    // Load Documents (Assumes vehicle_docs_fetch.php exists)
    function loadDocuments(unitId) {
        const displayArea = document.getElementById('documentHistoryDisplay');
        displayArea.innerHTML = '<p class="text-info"><i class="fas fa-spinner fa-spin"></i> Loading documents...</p>';
        fetch('vehicle_docs_fetch.php?vehicle_id=' + unitId)
            .then(response => { if (!response.ok) { throw new Error('Network response was not ok'); } return response.text(); })
            .then(html => { displayArea.innerHTML = html; })
            .catch(error => {
                displayArea.innerHTML = '<p class="alert alert-danger">Error loading documents. Check server logs and ensure **vehicle_docs_fetch.php** is set up.</p>';
                console.error('Error fetching documents:', error);
            });
    }
    
    // History Manager (Assumes vehicle_history_fetch.php exists)
    function openHistoryManager(unitNo) {
        if (detailsModalInstance) { detailsModalInstance.hide(); }
        document.getElementById('historyUnitLabel').textContent = unitNo;
        loadLocationHistory(unitNo);
        if (!historyModalInstance) { historyModalInstance = new bootstrap.Modal(document.getElementById('historyModal')); }
        historyModalInstance.show();
    }
    
    // Load Location History (Assumes vehicle_history_fetch.php exists)
    function loadLocationHistory(unitNo) {
        const displayArea = document.getElementById('historyDisplayArea');
        displayArea.innerHTML = '<p class="text-info"><i class="fas fa-spinner fa-spin"></i> Loading history...</p>';
        fetch('vehicle_history_fetch.php?unit_no=' + unitNo) // Note the change to use unit_no here
            .then(response => { if (!response.ok) { throw new Error('Network response was not ok'); } return response.text(); })
            .then(html => { displayArea.innerHTML = html; })
            .catch(error => {
                displayArea.innerHTML = '<p class="alert alert-danger">Error loading history. Check server logs and ensure **vehicle_history_fetch.php** is set up.</p>';
                console.error('Error fetching location history:', error);
            });
    }

    document.addEventListener('DOMContentLoaded', function() {
        // Initialize the Delete Vehicle button handler
        const deleteBtn = document.getElementById('deleteVehicleBtn');
        if (deleteBtn) {
            deleteBtn.addEventListener('click', function() {
                const vehicleId = document.getElementById('edit_vehicle_id').value;
                const unitNo = document.getElementById('edit_unit_no').value;

                if (!vehicleId || !confirm(`WARNING: Are you sure you want to PERMANENTLY DELETE vehicle ${unitNo}? This action cannot be undone.`)) {
                    return;
                }

                // **NOTE: This requires vehicle_process.php to handle the 'delete_vehicle' action**
                const formData = new FormData();
                formData.append('action', 'delete_vehicle');
                formData.append('vehicle_id', vehicleId);
                
                 fetch('vehicle_process.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // This client-side alert is only for the DELETE action, as it's an AJAX call.
                        alert('Success: ' + data.message);
                        editVehicleModalInstance.hide();
                        setTimeout(() => window.location.reload(), 500); // Reload page to reflect change
                    } else {
                        alert('Deletion Error: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('An error occurred during the deletion. Check console for details.');
                    console.error('Error:', error);
                });
            });
        }
    });

</script>

</body>
</html>