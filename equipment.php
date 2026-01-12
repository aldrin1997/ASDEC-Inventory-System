<?php
session_start();
require 'db_config.php'; 

$is_logged_in = isset($_SESSION['user_id']); 
$upload_dir = 'uploads/profile_pictures/'; 
$username = $_SESSION['username'] ?? 'User';
$user_role = 'guest'; // Default role to prevent undefined warnings

if (!$is_logged_in) {
    header('Location: login.php');
    exit;
}

// Fetch user data including the 'role' column
$is_db_connected = isset($pdo) && $pdo instanceof PDO;
if ($is_db_connected) {
    try {
        // ADDED 'role' to the SELECT statement
        $stmt = $pdo->prepare("SELECT username, profile_picture FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]); 
        $user = $stmt->fetch(PDO::FETCH_ASSOC); 
        
        if ($user) {
            $username = $user['username'];
            $user_role = $user['role'] ?? 'guest'; // Sets the role correctly
            
            $image_file = $user['profile_picture'];
            $full_server_path = __DIR__ . DIRECTORY_SEPARATOR . $upload_dir . $image_file;
            
            if (!empty($image_file) && file_exists($full_server_path)) {
                $display_src = $upload_dir . $image_file;
            }
        }
    } catch (PDOException $e) { 
        error_log("Equipment Page Profile Error: " . $e->getMessage()); 
    }
}
// Fetch all maintenance records grouped by unit_no for easy access in the loop
$all_maintenance = [];
try {
    $m_stmt = $pdo->query("SELECT * FROM maintenance_schedule ORDER BY scheduled_date DESC");
    while ($row = $m_stmt->fetch(PDO::FETCH_ASSOC)) {
        $all_maintenance[$row['unit_no']][] = $row;
    }
} catch (PDOException $e) { error_log($e->getMessage()); }

// 🛑 Equipment-Specific Category Handling 🛑
$category = trim($_GET['category'] ?? 'heavy_equipment');
$search_term = trim($_GET['search'] ?? '');

if ($category === 'vehicles') {
    $redirect_url = 'vehicle.php';
    if (!empty($search_term)) { $redirect_url .= '?search=' . urlencode($search_term); }
    header("Location: $redirect_url");
    exit;
}

$equipment_list = []; 
$error_message = ''; 

// Fetch Equipment Data
try {
    if ($is_db_connected) {
        $sql = 'SELECT unit_no AS id, item_type, unit_no, brand, model, serial, image_path, item_no, size, date_purchase, amount, supplier, length_of_service, site_location FROM EQUIPMENT';
        $params = [];
        $where_clauses = [];
        
        if ($category === 'heavy_equipment') {
            $where_clauses[] = "item_type NOT IN ('TRUCK', 'VAN', 'SEDAN', 'PICKUP')";
        }
        if (!empty($search_term)) {
            $search_like = '%' . $search_term . '%';
            $where_clauses[] = ' (unit_no LIKE ? OR item_type LIKE ? OR brand LIKE ? OR model LIKE ? OR serial LIKE ?)';
            $params = [$search_like, $search_like, $search_like, $search_like, $search_like];
        }
        if (!empty($where_clauses)) { $sql .= ' WHERE ' . implode(' AND ', $where_clauses); }
        $sql .= ' ORDER BY item_type, unit_no';
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $equipment_list = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $error_message = "Error: " . $e->getMessage();
}

// Session Alert Logic
$bootstrap_alert = '';
if (isset($_SESSION['status_message'])) {
    $status_type = $_SESSION['status_type'] ?? 'info';
    $alert_class = ($status_type === 'success') ? 'alert-success' : (($status_type === 'error') ? 'alert-danger' : 'alert-info');
    $icon_class = ($status_type === 'success') ? 'fas fa-check-circle' : 'fas fa-info-circle';
    $bootstrap_alert = '<div class="alert '.$alert_class.' alert-dismissible fade show"><i class="'.$icon_class.' me-2"></i>'.$_SESSION['status_message'].'<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    unset($_SESSION['status_message'], $_SESSION['status_type']);
}
function get_equipment_image_path($image_name) {
    $upload_dir = 'uploads/equipment/';
    if (!empty($image_name)) {
        $full_path = __DIR__ . DIRECTORY_SEPARATOR . $upload_dir . $image_name;
        if (file_exists($full_path)) {
            return $upload_dir . $image_name;
        }
    }
    // Return a default image if no image is found
    return 'image/default_equipment.png'; 
}

function display_data($data) { return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Equipment Inventory</title>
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
        .navbar { box-shadow: 0 2px 4px rgba(0,0,0,0.08); background: #fff !important; }
        .navbar-profile-pic { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid var(--primary-teal); }
        #dashboard-wrapper { display: flex; padding-top: 60px; min-height: 100vh; }
        #sidebar-menu { width: 260px; background: #fff; height: calc(100vh - 60px); position: sticky; top: 60px; box-shadow: 1px 0 10px rgba(0,0,0,0.03); padding-top: 20px; }
        #sidebar-menu .nav-link { color: var(--primary-teal); padding: 12px 25px; font-weight: 500; margin: 4px 15px; border-radius: 8px; transition: 0.2s; }
        #sidebar-menu .nav-link:hover, #sidebar-menu .nav-link.active { background: var(--primary-teal) !important; color: #fff !important; }
        
        #main-content { flex-grow: 1; padding: 2rem; }
        .btn-teal { background: var(--primary-teal); color: #fff; border: none; }
        .btn-teal:hover { background: var(--hover-teal); color: #fff; }
        
/* Card Container */
.equipment-card {
    height: 400px; /* Set a fixed total height for all cards */
    display: flex;
    flex-direction: column;
}

/* Image occupies exactly 80% */
.card-img-container {
    height: 80%; 
    width: 100%;
    overflow: hidden;
    background-color: #f8f9fa; /* Background color for non-standard image ratios */
    display: flex;
    align-items: center;
    justify-content: center;
}

.card-img-container img {
    max-width: 100%;
    max-height: 100%;
    width: 100%;
    height: 100%;
    object-fit: cover; /* Use 'contain' if you don't want any part of the image cropped */
}

/* Details occupy exactly 20% */
.card-details-container {
    height: 20%;
    padding: 10px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    border-top: 1px solid #eee;
}

.equipment-title {
    font-size: 0.9rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-bottom: 2px;
}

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
            <li class="nav-item"><a href="user_dashboard.php" class="nav-link"><i class="fas fa-th-large me-2"></i> Dashboard</a></li>
            <li class="nav-item"><a href="equipment.php" class="nav-link active"><i class="fas fa-tools me-2"></i> Equipment</a></li>
            <li class="nav-item"><a href="materials.php" class="nav-link"><i class="fas fa-boxes me-2"></i> Materials</a></li>
            <li class="nav-item"><a href="repair_requests.php" class="nav-link"><i class="fas fa-clipboard-list me-2"></i> Repair Requests</a></li>
            <li class="nav-item"><a href="maintenance.php" class="nav-link "><i class="fas fa-wrench me-2"></i> Maintenance</a></li>
            <li class="nav-item"><a href="renewals.php" class="nav-link"><i class="fas fa-file-contract me-2"></i> Renewals</a></li>
            <li class="nav-item mt-5"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
        </ul>
</div>



<div class="container py-4">
    <?php echo $bootstrap_alert; ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        
        <div class="d-flex align-items-center">
            <h2 class="text-primary-green me-3">
                <i class="fas fa-truck-monster me-2"></i>
                <?php echo ($category === 'heavy_equipment') ? 'Heavy Equipment' : 'Vehicle'; ?> Inventory
            </h2>

            <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    Category: 
                    <span class="fw-bold">
                        <?php echo ($category === 'heavy_equipment') ? 'Heavy Equipment' : 'Vehicles'; ?>
                    </span>
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item <?php echo ($category === 'heavy_equipment' ? 'active' : ''); ?>" href="equipment.php?category=heavy_equipment<?php echo !empty($search_term) ? '&search=' . urlencode($search_term) : ''; ?>">Heavy Equipment</a></li>
                    <li><a class="dropdown-item <?php echo ($category === 'vehicles' ? 'active' : ''); ?>" href="equipment.php?category=vehicles<?php echo !empty($search_term) ? '&search=' . urlencode($search_term) : ''; ?>">Vehicles</a></li>
                </ul>
            </div>
        </div>
        <div>
        
            <button class="btn btn-success" id="btnAddNewUnit">
                <i class="fas fa-plus me-1"></i> Add New Unit
            </button>
        </div>
    </div>
    
    <div class="mb-4">
        <form action="equipment.php" method="GET" class="d-flex">
            <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
            
            <input 
                type="search" 
                name="search" 
                class="form-control me-2" 
                placeholder="Search by Unit No., Type, Brand, Model, or Serial..." 
                value="<?php echo htmlspecialchars($search_term); ?>"
            >
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search me-1"></i> Search
            </button>
            <?php if (!empty($search_term)): ?>
                <a href="equipment.php?category=<?php echo htmlspecialchars($category); ?>" class="btn btn-outline-secondary ms-2">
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
            Showing results for: "<strong><?php echo htmlspecialchars($search_term); ?></strong>" (<?php echo count($equipment_list); ?> units found)
        </h5>
    <?php endif; ?>
    <div class="row row-cols-1 row-cols-md-3 row-cols-lg-4 g-4">
<?php if (count($equipment_list) > 0): ?>
    <?php foreach ($equipment_list as $equipment): 
        // 1. Prepare image path and data
        $image_src = !empty($equipment['image_path']) ? 'uploads/equipment_images/' . display_data($equipment['image_path']) : get_equipment_image_path($equipment['item_type']);
        $equipment_json = htmlspecialchars(json_encode($equipment), ENT_QUOTES, 'UTF-8');
    ?>
        <div class="col">
            <div class="card shadow-sm border-0 equipment-card" 
                 style="height: 300px; width: 100%; display: flex; flex-direction: column; overflow: hidden; cursor: pointer;"
                 onclick="showEquipmentDetails(<?php echo $equipment_json; ?>)">
                
                <div class="image-wrapper" style="height: 315px; width: 100%; background: #f8f9fa; overflow: hidden; position: relative;">
                    <img src="<?php echo htmlspecialchars($image_src); ?>" 
                         style="width: 100%; height: 100%; object-fit: cover; display: block;" 
                         alt="<?php echo display_data($equipment['item_type']); ?>">
                </div>

                <div class="details-wrapper" style="height: 105px; padding: 12px; display: flex; flex-direction: column; justify-content: space-between; border-top: 1px solid #eee; background: white;">
                    <div>
                        <h5 class="card-title text-green fw-bold mb-1" style="font-size: 0.85rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin: 0;">
                            <?php echo display_data($equipment['brand']); ?> - <?php echo display_data($equipment['model']); ?>
                        </h5>
                        
                        <p class="mb-0 text-muted" style="font-size: 0.75rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            <i class="fas fa-map-marker-alt text-danger me-1"></i>
                            <strong>Location:</strong> <?php echo display_data($equipment['site_location']); ?>
                        </p>
                    </div>

                    <p class="card-text text-muted mb-0" style="font-size: 0.75rem;">
                        Unit #: <span class="fw-bold"><?php echo display_data($equipment['unit_no']); ?></span>
                    </p>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="col-12 text-center">
        <div class="alert alert-info">No units found.</div>
    </div>
<?php endif; ?>
    </div>
</div>

<div class="modal fade" id="pmsLogModal" tabindex="-1" aria-labelledby="pmsLogModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="pmsLogModalLabel">Manage PMS Logs for: <span id="pmsUnitLabel"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
<form action="pms_process.php" method="POST">
    
    <div class="modal-body">
        <div id="pmsScrollArea" style="max-height: 60vh; overflow-y: auto; padding-right: 15px;"> 
            <input type="hidden" name="action" value="add_pms_log">
            <input type="hidden" name="unit_type" id="pmsUnitType" value="Equipment">
            <input type="hidden" name="unit_reference_id" id="pmsUnitRefId">

            <h6 class="text-primary-green">Add New PMS Record</h6>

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
                    <label for="pms_cost" class="form-label">Total Cost (₱)</label>
                    <div class="input-group">
                        <span class="input-group-text">₱</span>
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
            <h6 class="text-primary-green">PMS History</h6>
            <div id="pmsHistoryDisplay" class="table-responsive">
                <p class="text-muted">Loading history...</p>
            </div>

        </div> </div> <div class="modal-footer">
        <button type="submit" class="btn btn-success"><i class="fas fa-plus me-1"></i> Add Log</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
    </div>

</form>
        </div> 
    </div> 
</div> 

<div class="modal fade" id="addEquipmentModal" tabindex="-1" aria-labelledby="unitFormModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="unitFormModalLabel"><i class="fas fa-plus me-1"></i> Add New Equipment Unit</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form id="unitForm" action="equipment_process.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body row g-3">
                    <input type="hidden" name="action" id="formAction" value="add_equipment">
                    <input type="hidden" name="original_unit_no" id="originalUnitNo" value=""> <div class="col-12">
                        <label for="unit_image" class="form-label">Unit Image Upload (JPG, PNG, GIF)</label>
                        <input type="file" class="form-control" id="unit_image" name="unit_image" accept=".jpg,.jpeg,.png,.gif">
                        <p class="form-text text-muted">Optional. Max 5MB file size.</p>
                    </div>

                    <hr class="mt-0">
                    
                    <div class="col-md-4">
                        <label for="item_no" class="form-label">1. Item No.</label>
                        <input type="number" class="form-control" id="item_no" name="item_no">
                    </div>
                    <div class="col-md-4">
                        <label for="unit_no" class="form-label">2. Unit No. (e.g., BH-01) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="unit_no" name="unit_no" required>
                    </div>
                    <div class="col-md-4">
                        <label for="item_type" class="form-label">3. Item Type (e.g., EXCAVATOR) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="item_type" name="item_type" required>
                    </div>

                    <div class="col-md-4">
                        <label for="site_location" class="form-label">4. Site Location <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="site_location" name="site_location" required placeholder="e.g., Site A, Warehouse Main">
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
                        <label for="serial" class="form-label">7. Serial No. (Unique)</label>
                        <input type="text" class="form-control" id="serial" name="serial">
                    </div>
                    <div class="col-md-4">
                        <label for="size" class="form-label">8. Size/Specification</label>
                        <input type="text" class="form-control" id="size" name="size">
                    </div>
                    <div class="col-md-4">
                        <label for="date_purchase" class="form-label">9. Date of Purchase</label>
                        <input type="date" class="form-control" id="date_purchase" name="date_purchase">
                    </div>
                    
                    <div class="col-md-4">
                        <label for="amount" class="form-label">10. Purchase Amount</label>
                        <div class="input-group">
                            <span class="input-group-text">₱</span>
                            <input type="number" step="0.01" class="form-control" id="amount" name="amount">
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <label for="supplier" class="form-label">11. Supplier</label>
                        <input type="text" class="form-control" id="supplier" name="supplier">
                    </div>
                    <div class="col-md-4">
                        <label for="length_of_service" class="form-label">12. Length of Service</label>
                        <input type="text" class="form-control" id="length_of_service" name="length_of_service" placeholder="Calculated field (optional input)">
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success" id="unitFormSaveBtn"><i class="fas fa-save me-1"></i> Save Equipment</button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="detailsModal" tabindex="-1" aria-labelledby="detailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary-green">
                <h5 class="modal-title" id="detailsModalLabel" style="color: white;">Unit Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="equipmentDetailsContent">
                </div>
                
                <hr>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-3">
                    <button class="btn btn-sm btn-outline-success" id="managePmsLogBtn">
                        <i class="fas fa-wrench me-1"></i> Manage PMS Logs
                    </button>
                    
                    <button class="btn btn-sm btn-outline-info" id="viewDocumentsBtn">
                        <i class="fas fa-file-alt me-1"></i> View Documents
                    </button>
                    <button class="btn btn-sm btn-outline-primary" id="viewHistoryBtn">
                        <i class="fas fa-map-marker-alt me-1"></i> View History
                    </button>
                    <button class="btn btn-sm btn-danger" id="editUnitBtn">
                        <i class="fas fa-edit me-1"></i> Edit Unit
                    </button>

<button type="button" class="btn btn-sm btn-outline-info mt-2" 
        onclick="event.stopPropagation(); openMaintenanceLog('<?php echo $equipment['unit_no']; ?>')">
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
            <div class="modal-header bg-primary-green">
                <h5 class="modal-title" id="documentsModalLabel" style="color: white;">Equipment Documents for: <span id="docUnitLabel"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form id="addDocumentForm" action="equipment_docs_process.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_document">
                    <input type="hidden" name="equipment_id" id="docFormEquipmentId">
                    
                    <h6 class="text-primary-green"><i class="fas fa-upload me-1"></i> Upload New Document</h6>

                    <div class="row g-3 mb-4 border p-3 rounded">
                        <div class="col-md-4">
                            <label for="doc_type" class="form-label">Document Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="doc_type" name="doc_type" required>
                                <option value="">Select Type</option>
                                <option value="Manual">Operator/Service Manual</option>
                                <option value="Warranty">Warranty Certificate</option>
                                <option value="ThirdPartyCert">Third Party Certification</option>
                                <option value="Title">Ownership Title/Papers</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="document_title" class="form-label">Title/Description</label>
                            <input type="text" class="form-control" id="document_title" name="document_title" placeholder="e.g., 2024 Inspection Report">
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
                            <button type="submit" class="btn btn-success w-100"><i class="fas fa-upload me-1"></i> Upload Document</button>
                        </div>
                    </div>
                    
                    <hr class="mt-4">
                    <h6 class="text-primary-green"><i class="fas fa-list-alt me-1"></i> Existing Documents</h6>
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
            <div class="modal-header bg-primary-green">
                <h5 class="modal-title" id="historyModalLabel" style="color: white;">Location & Status History for: <span id="historyUnitLabel"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body">
                <h6 class="text-primary-green mb-3"><i class="fas fa-history me-1"></i> Timeline of Changes</h6>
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
    let unitFormModalInstance = null; // NEW: For Add/Edit form
    let currentEquipmentData = {}; 

    // Define get_equipment_image_path (Unchanged)
    function get_equipment_image_path(item_type) {
        const type = item_type.toLowerCase().replace(' ', '_');
        if (type.includes('excavator')) return 'image/excavator.png';
        if (type.includes('bulldozer')) return 'image/bulldozer.png';
        return 'image/default_equipment.png';
    }

    /**
     * UPDATED: Formats currency using PHP (Philippine Peso)
     */
    function formatCurrency(amount) {
        if (amount === null || amount === undefined || amount === "") {
            return 'N/A';
        }
        return new Intl.NumberFormat('en-PH', { 
            style: 'currency',
            currency: 'PHP',
            minimumFractionDigits: 2,
        }).format(amount);
    }


    /**
     * Shows the equipment details modal and dynamically sets button actions.
     */
    function showEquipmentDetails(data) {
        currentEquipmentData = data; // Store the data globally
        
        const detailsModalEl = document.getElementById('detailsModal');
        if (!detailsModalInstance) {
            detailsModalInstance = new bootstrap.Modal(detailsModalEl);
        }
        
        const contentDiv = document.getElementById('equipmentDetailsContent');
        
        contentDiv.innerHTML = `
            <div class="row mb-4">
                <div class="col-12 text-center">
                    <img src="${data.image_path ? 'uploads/equipment_images/' + data.image_path : get_equipment_image_path(data.item_type)}" alt="${data.item_type}" style="width: 100px; height: 100px; object-fit: cover; border-radius: 50%; margin-bottom: 15px;">
                    <h4 class="text-green fw-bold">${data.unit_no} - ${data.item_type}</h4>
                    <p class="text-muted">${data.brand || 'N/A'} ${data.model || 'N/A'} (S/N: ${data.serial || 'N/A'})</p>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Item #:</strong> ${data.item_no || 'N/A'}</p>
                    <p><strong>Size/Spec:</strong> ${data.size || 'N/A'}</p>
                    <p><strong>Supplier:</strong> ${data.supplier || 'N/A'}</p>
                    <p><strong>Length of Service:</strong> ${data.length_of_service || 'N/A'}</p>
                </div>
                <div class="col-md-6">
                    <p><strong>Purchase Date:</strong> ${data.date_purchase || 'N/A'}</p>
                    <p><strong>Purchase Amount:</strong> <span class="fw-bold text-danger">${formatCurrency(data.amount)}</span></p>
                    <p><strong>Current Location:</strong> <span class="badge bg-info">${data.site_location || 'N/A'}</span></p>
                    <p><strong>Current Status:</strong> <span class="badge bg-success">WORKING</span></p>
                </div>
            </div>
        `;

        document.getElementById('detailsModalLabel').textContent = `${data.unit_no} Details`;
        
        // PMS Button Binding (Unchanged)
        const pmsBtn = document.getElementById('managePmsLogBtn');
        if (pmsBtn && data.id) {
            const safeUnitNo = data.unit_no.replace(/'/g, "\\'"); 
            pmsBtn.setAttribute('onclick', `openPmsLogManager('${data.id}', '${safeUnitNo}', 'Equipment')`);
            pmsBtn.style.display = ''; 
        } else if (pmsBtn) {
            pmsBtn.style.display = 'none'; 
        }
        
        // DOCUMENT BUTTON BINDING (Unchanged)
        const docsBtn = document.getElementById('viewDocumentsBtn');
        if (docsBtn && data.id) {
            const safeUnitNo = data.unit_no.replace(/'/g, "\\'"); 
            docsBtn.setAttribute('onclick', `openDocumentManager('${data.id}', '${safeUnitNo}')`);
            docsBtn.style.display = '';
        } else if (docsBtn) {
            docsBtn.style.display = 'none';
        }
        
        // LOCATION/STATUS HISTORY BUTTON BINDING (Unchanged)
        const historyBtn = document.getElementById('viewHistoryBtn');
        if (historyBtn && data.unit_no) { 
            const safeUnitNo = data.unit_no.replace(/'/g, "\\'"); 
            historyBtn.setAttribute('onclick', `openHistoryManager('${safeUnitNo}')`);
            historyBtn.style.display = '';
        } else if (historyBtn) {
            historyBtn.style.display = 'none';
        }

        // 🎯 MODIFIED: EDIT UNIT BUTTON BINDING 🎯
        const editBtn = document.getElementById('editUnitBtn');
        if (editBtn && data.unit_no && data.item_type) {
            
            // Set dynamic button text
            editBtn.innerHTML = `<i class="fas fa-edit me-1"></i> Edit ${data.unit_no}`;
            
            // Replaces the placeholder alert with a call to the new edit function
            editBtn.setAttribute('onclick', `openEditForm(currentEquipmentData)`);
            editBtn.style.display = '';
        } else if (editBtn) {
            editBtn.style.display = 'none';
        }
        // 🎯 END MODIFIED 🎯
        
        detailsModalInstance.show(); 
    }
    
    // --- NEW ADD/EDIT FORM HANDLERS ---

    /**
     * Resets the form and opens the modal for ADDING a new unit.
     */
    function openAddForm() {
        const form = document.getElementById('unitForm');
        const modalEl = document.getElementById('addEquipmentModal');
        
        // 1. Reset Form State to 'Add'
        form.reset();
        document.getElementById('formAction').value = 'add_equipment';
        document.getElementById('originalUnitNo').value = '';
        
        // 2. Set Modal Titles/Buttons for 'Add'
        document.getElementById('unitFormModalLabel').innerHTML = '<i class="fas fa-plus me-1"></i> Add New Equipment Unit';
        document.getElementById('unitFormSaveBtn').innerHTML = '<i class="fas fa-save me-1"></i> Save Equipment';
        
        // 3. Show Modal
        if (!unitFormModalInstance) {
            unitFormModalInstance = new bootstrap.Modal(modalEl);
        }
        unitFormModalInstance.show();
    }


    let maintModalInstance;

    function openMaintenanceLog(unitNo) {
    // 1. Hide the Detail Modal if it's currently open
    if (detailsModalInstance) {
        detailsModalInstance.hide();
    }

    // 2. Set the label and loading state
    document.getElementById('maintUnitLabel').textContent = unitNo;
    const content = document.getElementById('maintLogContent');
    content.innerHTML = '<div class="text-center p-4"><i class="fas fa-spinner fa-spin fa-2x"></i><p>Fetching records...</p></div>';
    
    // 3. Initialize and show the Maintenance Log Modal
    if (!maintModalInstance) {
        maintModalInstance = new bootstrap.Modal(document.getElementById('maintenanceLogModal'));
    }
    maintModalInstance.show();

    // 4. Fetch the data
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
     * Populates the form and opens the modal for EDITING an existing unit.
     */
    function openEditForm(data) {
        const form = document.getElementById('unitForm');
        const modalEl = document.getElementById('addEquipmentModal');
        
        if (detailsModalInstance) {
            detailsModalInstance.hide();
        }
        
        // 1. Set Form State to 'Edit'
        document.getElementById('formAction').value = 'edit_equipment';
        document.getElementById('originalUnitNo').value = data.unit_no; // Use the current unit_no as the original identifier
        
        // 2. Populate Fields
        // Use default values for nulls to avoid errors
        document.getElementById('item_no').value = data.item_no || '';
        document.getElementById('unit_no').value = data.unit_no || '';
        document.getElementById('item_type').value = data.item_type || '';
        document.getElementById('site_location').value = data.site_location || '';
        document.getElementById('brand').value = data.brand || '';
        document.getElementById('model').value = data.model || '';
        document.getElementById('serial').value = data.serial || '';
        document.getElementById('size').value = data.size || '';
        // Date input needs YYYY-MM-DD format, which the PHP query provides
        document.getElementById('date_purchase').value = data.date_purchase || ''; 
        // Amount needs to be a number string
        document.getElementById('amount').value = data.amount ? parseFloat(data.amount).toFixed(2) : '';
        document.getElementById('supplier').value = data.supplier || '';
        document.getElementById('length_of_service').value = data.length_of_service || '';
        
        // 3. Set Modal Titles/Buttons for 'Edit'
        document.getElementById('unitFormModalLabel').innerHTML = `<i class="fas fa-edit me-1"></i> Edit Unit: ${data.unit_no}`;
        document.getElementById('unitFormSaveBtn').innerHTML = '<i class="fas fa-save me-1"></i> Update Equipment';
        
        // 4. Show Modal
        if (!unitFormModalInstance) {
            unitFormModalInstance = new bootstrap.Modal(modalEl);
        }
        unitFormModalInstance.show();
    }
    // --- END NEW ADD/EDIT FORM HANDLERS ---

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

    // Document Manager (Unchanged)
    function openDocumentManager(unitId, unitNo) {
        if (detailsModalInstance) { detailsModalInstance.hide(); }
        document.getElementById('docUnitLabel').textContent = unitNo;
        document.getElementById('docFormEquipmentId').value = unitId;
        loadDocuments(unitId);
        if (!documentsModalInstance) { documentsModalInstance = new bootstrap.Modal(document.getElementById('documentsModal')); }
        documentsModalInstance.show();
    }
    
    // Load Documents (Unchanged)
    function loadDocuments(unitId) {
        const displayArea = document.getElementById('documentHistoryDisplay');
        displayArea.innerHTML = '<p class="text-info"><i class="fas fa-spinner fa-spin"></i> Loading documents...</p>';
        fetch('equipment_docs_fetch.php?equipment_id=' + unitId)
            .then(response => { if (!response.ok) { throw new Error('Network response was not ok'); } return response.text(); })
            .then(html => { displayArea.innerHTML = html; })
            .catch(error => {
                displayArea.innerHTML = '<p class="alert alert-danger">Error loading documents. Check server logs.</p>';
                console.error('Error fetching documents:', error);
            });
    }
    
    // History Manager (Unchanged)
    function openHistoryManager(unitNo) {
        if (detailsModalInstance) { detailsModalInstance.hide(); }
        document.getElementById('historyUnitLabel').textContent = unitNo;
        loadLocationHistory(unitNo);
        if (!historyModalInstance) { historyModalInstance = new bootstrap.Modal(document.getElementById('historyModal')); }
        historyModalInstance.show();
    }
    
    // Load Location History (Unchanged)
    function loadLocationHistory(unitNo) {
        const displayArea = document.getElementById('historyDisplayArea');
        displayArea.innerHTML = '<p class="text-info"><i class="fas fa-spinner fa-spin"></i> Loading history...</p>';
        fetch('equipment_history_fetch.php?equipment_id=' + unitNo)
            .then(response => { if (!response.ok) { throw new Error('Network response was not ok'); } return response.text(); })
            .then(html => { displayArea.innerHTML = html; })
            .catch(error => {
                displayArea.innerHTML = '<p class="alert alert-danger">Error loading history. Check server logs and ensure **equipment_history_fetch.php** is set up.</p>';
                console.error('Error fetching location history:', error);
            });
    }

    document.addEventListener('DOMContentLoaded', function() {
        // Initialize the Add New Unit button to call the new openAddForm function
        document.getElementById('btnAddNewUnit').addEventListener('click', function() {
            openAddForm();
        });
    });

</script>

</body>
</html>