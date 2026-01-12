<?php
session_start();
require 'db_config.php'; 

// --- PHP LOGIC FOR NAVBAR & PROFILE (Integrated from Dashboard) ---
$is_logged_in = isset($_SESSION['user_id']); 
$upload_dir = 'uploads/profile_pictures/'; 
$display_src = $upload_dir . 'default_avatar.png'; 
$username = $_SESSION['username'] ?? 'User';
$user_role = $_SESSION['user_role'] ?? 'guest';
$current_user_id = $_SESSION['user_id'] ?? null;

if (!$is_logged_in) {
    header('Location: login.php');
    exit;
}

$is_db_connected = isset($pdo) && $pdo instanceof PDO;
if ($is_logged_in && $is_db_connected) {
    try {
        $stmt = $pdo->prepare("SELECT username, profile_picture FROM users WHERE id = ?");
        if ($stmt) {
            $stmt->execute([$_SESSION['user_id']]); 
            $user = $stmt->fetch();
            if ($user) {
                $username = $user['username'];
                $image_file = $user['profile_picture'];
                if (!empty($image_file) && file_exists(__DIR__ . '/' . $upload_dir . $image_file)) {
                    $display_src = $upload_dir . $image_file;
                }
            }
        }
    } catch (PDOException $e) { error_log($e->getMessage()); }
}

// --- MATERIALS LOGIC ---
$search_term = trim($_GET['search'] ?? '');
$module_view = $_GET['module'] ?? ''; // Added to track which module is active
$materials_list = [];

// FIX: Define the missing variable
// Show list if there is a search term OR if a specific module is selected
$show_inventory_list = !empty($search_term) || !empty($module_view);

try {
    if ($is_db_connected) {
        $sql = "SELECT * FROM materials";
        $params = [];
        
        // If searching, filter results
        if (!empty($search_term)) {
            $sql .= " WHERE item_code LIKE ? OR description LIKE ? OR material_type LIKE ?";
            $search_like = '%' . $search_term . '%';
            $params = [$search_like, $search_like, $search_like];
        } 
        // If a module is selected but no search, you might want to filter by category
        else if (!empty($module_view)) {
            $sql .= " WHERE category = ?";
            $params = [$module_view];
        }

        $sql .= " ORDER BY description ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $materials_list = $stmt->fetchAll(); // Ensure this matches the variable name in your loop ($material_list vs $materials_list)
    }
} catch (PDOException $e) { 
    $error_message = $e->getMessage(); 
}
// Get the current page filename (e.g., 'equipment.php')
$current_page = basename($_SERVER['PHP_SELF']);

function display_data($data) { return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8'); }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>General Material Inventory List</title>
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
        :root { --primary-teal: #0B666A; --hover-teal: #074d50; --bg-light: #F8FAFC; }
        body { background-color: var(--bg-light); font-family: 'Segoe UI', sans-serif; }
        
        .navbar { box-shadow: 0 1px 4px rgba(0,0,0,0.05); position: fixed; width: 100%; top: 0; z-index: 1030; }
        .navbar-profile-pic { width: 35px; height: 35px; border-radius: 50%; object-fit: cover; border: 2px solid var(--primary-teal); }
        
        #dashboard-wrapper { display: flex; padding-top: 60px; min-height: 100vh; }
        #sidebar-menu { width: 260px; background: #fff; height: calc(100vh - 60px); position: sticky; top: 60px; box-shadow: 1px 0 10px rgba(0,0,0,0.03); padding-top: 20px; }
        #sidebar-menu .nav-link { color: var(--primary-teal); padding: 12px 25px; font-weight: 500; margin: 4px 15px; border-radius: 8px; transition: 0.2s; }
        #sidebar-menu .nav-link:hover, #sidebar-menu .nav-link.active { background: var(--primary-teal) !important; color: #fff !important; }
      
        .alert-card { border-radius: 12px; border: none; transition: transform 0.2s; }
        .alert-card:hover { transform: translateY(-3px); }
        .text-teal { color: var(--primary-teal); }
        #main-dashboard-content { flex-grow: 1; padding: 2rem; }

        /* New Module Styles */
        .asset-card, .part-card, .tool-card, .material-row:hover, .asset-row:hover, .part-row:hover, .tool-row:hover { background-color: #fcfcfc; }
        .asset-row, .part-row, .tool-row, .material-row { cursor: pointer; }
    
    </style>
    <script>
        // Set a global variable based on PHP session status (Copied from index.php)
        var IS_LOGGED_IN = <?php echo $is_logged_in ? 'true' : 'false'; ?>; 
    </script>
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
            <li class="nav-item"><a href="equipment.php" class="nav-link "><i class="fas fa-tools me-2"></i> Equipment</a></li>
            <li class="nav-item"><a href="materials.php" class="nav-link active"><i class="fas fa-boxes me-2"></i> Materials</a></li>
            <li class="nav-item"><a href="repair_requests.php" class="nav-link"><i class="fas fa-clipboard-list me-2"></i> Repair Requests</a></li>
            <li class="nav-item"><a href="maintenance.php" class="nav-link "><i class="fas fa-wrench me-2"></i> Maintenance</a></li>
            <li class="nav-item"><a href="renewals.php" class="nav-link"><i class="fas fa-file-contract me-2"></i> Renewals</a></li>
            <li class="nav-item mt-5"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
        </ul>
</div>
    

<div class="container-fluid mt-4">
    <h2 class="mb-4 text-center"><i class="fas fa-boxes"></i> General Material Inventory List</h2>

    <div class="row mb-4 justify-content-center">
        <div class="col-12 col-md-8">
            <form method="GET" action="materials.php" class="d-flex">
                <?php if ($show_inventory_list): ?>
                    <input type="hidden" name="module" value="<?= htmlspecialchars($module_view) ?>">
                <?php endif; ?>

                <input type="search" name="search" class="form-control me-2" placeholder="Search Materials by Code, Description, Part #, or Type..." value="<?= htmlspecialchars($search_term) ?>">
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
            </form>
        </div>
    </div>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger"><?= $error_message ?></div>
    <?php endif; ?>
    <div id="alertPlaceholder" class="mb-3"></div>

    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-4 g-4 mb-5">
        
        <div class="col">
            <a href="material_monitoring.php" class="nav-card-link">
    <div class="card text-white bg-primary h-100 shadow">
                    <div class="card-body text-center">
                        <i class="fas fa-cubes fa-3x mb-3"></i>
                        <h5 class="card-title">Material Monitoring</h5>
                        <p class="card-text">General consumables, bulk materials, safety gear.</p>
                    </div>
                </div>
            </a>
        </div>
        
        <div class="col">
            <a href="tools_monitoring.php" class="nav-card-link">
    <div class="card text-white bg-primary h-100 shadow">
                    <div class="card-body text-center">
                        <i class="fas fa-toolbox fa-3x mb-3"></i>
                        <h5 class="card-title">Power tools/hand tools monitoring</h5>
                        <p class="card-text">Power tools, hand tools, scaffolding, formworks.</p>
                    </div>
                </div>
            </a>
        </div>
        
        <div class="col">
            <a href="asset_monitoring.php?category=fixed_assets" class="nav-card-link">
                <div class="card text-white bg-warning h-100 shadow">
                    <div class="card-body text-center">
                        <i class="fas fa-desktop fa-3x mb-3"></i>
                        <h5 class="card-title">Asset Monitoring</h5>
                        <p class="card-text">Generators, CCTV, computers, printers, Air Conditioning, and other large fixed assets.</p>
                    </div>
                </div>
            </a>
        </div>
        
        <div class="col">
             <a href="spare_parts_monitoring.php?module=spare_parts" class="nav-card-link">
                <div class="card text-white bg-secondary h-100 shadow">
                    <div class="card-body text-center">
                        <i class="fas fa-cogs fa-3x mb-3"></i>
                        <h5 class="card-title">Spare parts monitoring</h5>
                        <p class="card-text">Filters, lubricants, engine/machine replacement parts.</p>
                    </div>
                </div>
            </a>
        </div>
    </div>
    <hr class="mb-4">

    <?php 
        // Display the Material Inventory List only if a search is active OR if the module is set to show the inventory
        if ($show_inventory_list): 
    ?>
    
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4" id="materialListGrid">
            <?php if (empty($material_list)): ?>
                <div class="col-12"><p class="text-muted">No materials found. <?= !empty($search_term) ? "Try clearing the search term." : "Select a module above or use the search bar." ?></p></div>
            <?php else: ?>
                <?php foreach ($material_list as $material): ?>
                    <?php 
                        $low_stock = $material['current_stock'] <= $material['min_stock_level'];
                        $stock_class = $low_stock ? 'low-stock' : '';
                    ?>
                    <div class="col">
                        <div class="card shadow-sm h-100 material-card <?= $stock_class ?>" data-material='<?= json_encode($material) ?>'>
                            <div class="card-body">
                                <h5 class="card-title text-truncate"><?= htmlspecialchars($material['description']) ?></h5>
                                <h6 class="card-subtitle mb-2 text-muted">Code: **<?= htmlspecialchars($material['item_code']) ?>**</h6>
                                <p class="card-text mb-1">
                                    <i class="fas fa-cubes"></i> **Stock:** <span class="fw-bold fs-5 <?= $low_stock ? 'text-danger' : 'text-success' ?>"><?= number_format($material['current_stock']) ?></span> <?= htmlspecialchars($material['unit_of_measure']) ?>
                                </p>
                                <small class="text-muted">Type: <?= htmlspecialchars($material['material_type']) ?></small>
                                <?php if (!empty($material['part_number'])): ?>
                                    <br><small class="text-info">Part #: <?= htmlspecialchars($material['part_number']) ?></small>
                                <?php endif; ?>
                                <?php if ($low_stock): ?>
                                    <span class="badge bg-danger float-end">LOW STOCK</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    </div>

<div class="modal fade" id="materialDetailsModal" tabindex="-1" aria-labelledby="materialDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="materialDetailsModalLabel"><i class="fas fa-info-circle"></i> Material Details: <span id="modalItemCode"></span></h5>
                <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-5 border-end">
                        <h6 class="text-primary"><i class="fas fa-pallet"></i> Stock Information</h6>
                        <dl class="row">
                            <dt class="col-sm-4">Description:</dt><dd class="col-sm-8" id="modalDescription"></dd>
                            <dt class="col-sm-4">Type:</dt><dd class="col-sm-8" id="modalMaterialType"></dd>
                            <dt class="col-sm-4">Unit of Measure:</dt><dd class="col-sm-8" id="modalUnitOfMeasure"></dd>
                            <dt class="col-sm-4">Current Stock:</dt><dd class="col-sm-8 fw-bold fs-4" id="modalCurrentStock"></dd>
                            <dt class="col-sm-4">Min Stock Level:</dt><dd class="col-sm-8" id="modalMinStockLevel"></dd>
                            <dt class="col-sm-4">Part Number:</dt><dd class="col-sm-8" id="modalPartNumber"></dd>
                            <dt class="col-sm-4">Brand:</dt><dd class="col-sm-8" id="modalBrand"></dd>
                            <dt class="col-sm-4">Site Location:</dt><dd class="col-sm-8" id="modalSiteLocation"></dd>
                            <dt class="col-sm-4">Remarks:</dt><dd class="col-sm-8" id="modalRemarks"></dd>
                        </dl>
                        <div class="d-grid gap-2 mb-3">
                            <button class="btn btn-primary" id="btnStockIn"><i class="fas fa-sign-in-alt"></i> Stock IN</button>
                            <button class="btn btn-danger" id="btnStockOut"><i class="fas fa-sign-out-alt"></i> Stock OUT</button>
                            <button class="btn btn-info" id="btnEditMaterial"><i class="fas fa-edit"></i> Edit Material Details</button>
                        </div>
                    </div>
                    
                    <div class="col-md-7">
                        <h6 class="text-primary"><i class="fas fa-history"></i> Transaction History</h6>
                        <div id="historyDisplayArea">
                            <p class="text-muted">Select a material to view its history.</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addEditMaterialModal" tabindex="-1" aria-labelledby="addEditMaterialModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="materialForm" method="POST" action="material_process.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="addEditMaterialModalLabel"><i class="fas fa-plus"></i> Add New Material</h5>
                    <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" id="materialAction" value="add">
                    <input type="hidden" name="id" id="materialId">

                    <div class="mb-3">
                        <label for="item_code" class="form-label">Item Code <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="item_code" name="item_code" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Item Description <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="description" name="description" required>
                    </div>
                    <div class="mb-3">
                        <label for="material_type" class="form-label">Material Type/Category <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="material_type" name="material_type" required>
                    </div>
                    <div class="mb-3">
                        <label for="unit_of_measure" class="form-label">Unit of Measure <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="unit_of_measure" name="unit_of_measure" placeholder="e.g., Pc's, Kgs, Bags" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="part_number" class="form-label">Part Number</label>
                            <input type="text" class="form-control" id="part_number" name="part_number">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="brand" class="form-label">Brand</label>
                            <input type="text" class="form-control" id="brand" name="brand">
                        </div>
                    </div>
                    <div class="row">
                         <div class="col-md-6 mb-3">
                            <label for="current_stock" class="form-label">Initial/Current Stock <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="current_stock" name="current_stock" min="0" value="0" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="min_stock_level" class="form-label">Min Stock Level <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="min_stock_level" name="min_stock_level" min="0" value="5" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="site_location" class="form-label">Site Location <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="site_location" name="site_location" value="Warehouse Main" required>
                    </div>
                    <div class="mb-3">
                        <label for="remarks" class="form-label">Remarks</label>
                        <textarea class="form-control" id="remarks" name="remarks" rows="2"></textarea>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="btnSaveMaterial">Save Material</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="transactionModal" tabindex="-1" aria-labelledby="transactionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="transactionForm" method="POST" action="material_transaction_process.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="transactionModalLabel">Stock <span id="transactionTypeTitle">IN</span> for <span id="transactionMaterialCode"></span></h5>
                    <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="material_id" id="transactionMaterialId">
                    <input type="hidden" name="user_id" value="<?= $current_user_id ?>">
                    <input type="hidden" name="transaction_type" id="transactionType">
                    
                    <div class="alert alert-info" id="transactionCurrentStock"></div>
                    
                    <div class="mb-3">
                        <label for="quantity" class="form-label">Quantity <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="quantity" name="quantity" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label for="reference_doc" class="form-label">Reference Document / PO #</label>
                        <input type="text" class="form-control" id="reference_doc" name="reference_doc">
                    </div>
                    <div class="mb-3">
                        <label for="destination_unit" class="form-label">Destination Unit / Receiver <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="destination_unit" name="destination_unit" placeholder="For OUT: Unit/Site Name; For IN: Source/Supplier" required>
                    </div>
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2"></textarea>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success" id="btnExecuteTransaction">Execute Transaction</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="loginModalLabel">Login Required</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="login.php" method="POST">
                <div class="modal-body">
                    <?php 
                    if (isset($_SESSION['login_error'])) {
                        echo '<div class="alert alert-danger" role="alert">' . htmlspecialchars($_SESSION['login_error']) . '</div>';
                        unset($_SESSION['login_error']); 
                    }
                    ?>
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="create_user.php" class="btn btn-outline-success me-auto">Create Account</a>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success">Login</button>
                </div>
            </form>
        </div>
    </div>
</div>


<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.0/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/5.0.0-alpha1/js/bootstrap.min.js"></script>

<script>
    // Global variables for modals
    const materialDetailsModal = new bootstrap.Modal(document.getElementById('materialDetailsModal'));
    const addEditMaterialModal = new bootstrap.Modal(document.getElementById('addEditMaterialModal'));
    const transactionModal = new bootstrap.Modal(document.getElementById('transactionModal'));
    const loginModal = new bootstrap.Modal(document.getElementById('loginModal'));
    
    // REMOVED: navigationInfoModal initialization

    let currentMaterialData = null; // To hold the data of the currently selected material

    // Helper function to show alerts
    function showAlert(message, type = 'success') {
        const placeholder = document.getElementById('alertPlaceholder');
        const alertHtml = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>`;
        placeholder.innerHTML = alertHtml;
    }

   // --- Updated History Loading Function ---
function loadTransactionHistory(materialId) {
    const displayArea = document.getElementById('historyDisplayArea');
    displayArea.innerHTML = '<p class="text-info"><i class="fas fa-spinner fa-spin"></i> Loading history...</p>';

    // CHANGED: Changed 'material_id=' to 'id=' to match what PHP expects
    fetch('material_history_fetch.php?id=' + materialId) 
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.text();
        })
        .then(html => {
            displayArea.innerHTML = html;
        })
        .catch(error => {
            displayArea.innerHTML = '<p class="alert alert-danger">Error loading history. Check server logs and ensure **material_history_fetch.php** is set up.</p>';
            console.error('Error fetching history:', error);
        });
}
    function fetchMaterialHistory(materialId) {
    const container = document.getElementById('historyDisplayArea');
    if (container) {
        container.innerHTML = '<div class="text-center p-3"><div class="spinner-border text-teal"></div></div>';
        
        // Ensure the URL matches your fetch file name and variable name
        fetch('material_history_fetch.php?id=' + itemId)
            .then(response => {
                if (!response.ok) throw new Error('File not found');
                return response.text();
            })
            .then(html => {
                container.innerHTML = html;
            })
            .catch(error => {
                container.innerHTML = '<div class="alert alert-danger">Error: Make sure <b>material_history_fetch.php</b> exists in your folder.</div>';
                console.error('Fetch Error:', error);
            });
    }
}
    
    // --- Navbar Navigation Check (Copied from index.php) ---
    function checkNavLogin(type) {
        if (IS_LOGGED_IN) {
            if (type === 'equipment') {
                window.location.href = 'equipment.php';
            } else if (type === 'material') {
                window.location.href = 'materials.php';
            }
        } else {
            loginModal.show();
        }
    }
    // --- End Navbar Navigation Check ---

    document.addEventListener('DOMContentLoaded', function() {
        // --- 1. Material Card Click Handler (Open Details Modal) ---
        // Only bind this if the inventory list is visible
        if (document.getElementById('materialListGrid')) {
            document.querySelectorAll('.material-card').forEach(card => {
                card.addEventListener('click', function() {
                    // Parse the JSON data from the card
                    currentMaterialData = JSON.parse(this.getAttribute('data-material'));
                    
                    // Populate the Details Modal
                    document.getElementById('modalItemCode').textContent = currentMaterialData.item_code;
                    document.getElementById('modalDescription').textContent = currentMaterialData.description;
                    document.getElementById('modalMaterialType').textContent = currentMaterialData.material_type;
                    document.getElementById('modalUnitOfMeasure').textContent = currentMaterialData.unit_of_measure;
                    document.getElementById('modalCurrentStock').textContent = currentMaterialData.current_stock + ' ' + currentMaterialData.unit_of_measure;
                    document.getElementById('modalMinStockLevel').textContent = currentMaterialData.min_stock_level + ' ' + currentMaterialData.unit_of_measure;
                    document.getElementById('modalPartNumber').textContent = currentMaterialData.part_number || 'N/A';
                    document.getElementById('modalBrand').textContent = currentMaterialData.brand || 'N/A';
                    document.getElementById('modalSiteLocation').textContent = currentMaterialData.site_location;
                    document.getElementById('modalRemarks').textContent = currentMaterialData.remarks || 'None';
                    
                    // Load Transaction History
                    loadTransactionHistory(currentMaterialData.id);

                    materialDetailsModal.show();
                });
            });
        }

        // The 'Add New Material' button has been removed, so we only handle the 'Edit Material' from the details modal.
        
        // Open Edit Modal from Details Modal
        document.getElementById('btnEditMaterial').addEventListener('click', function() {
            materialDetailsModal.hide();

            document.getElementById('addEditMaterialModalLabel').textContent = 'Edit Material: ' + currentMaterialData.item_code;
            document.getElementById('materialAction').value = 'edit';
            document.getElementById('materialId').value = currentMaterialData.id;
            
            // Populate form fields for editing
            document.getElementById('item_code').value = currentMaterialData.item_code;
            document.getElementById('description').value = currentMaterialData.description;
            document.getElementById('material_type').value = currentMaterialData.material_type;
            document.getElementById('unit_of_measure').value = currentMaterialData.unit_of_measure;
            document.getElementById('part_number').value = currentMaterialData.part_number;
            document.getElementById('brand').value = currentMaterialData.brand;
            document.getElementById('current_stock').value = currentMaterialData.current_stock;
            document.getElementById('min_stock_level').value = currentMaterialData.min_stock_level;
            document.getElementById('site_location').value = currentMaterialData.site_location;
            document.getElementById('remarks').value = currentMaterialData.remarks;

            addEditMaterialModal.show();
        });
        
        // Handle Material Form Submission (Edit only, as Add button is removed)
        document.getElementById('materialForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const action = formData.get('action');

            fetch('material_process.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    addEditMaterialModal.hide();
                    materialDetailsModal.hide(); // Hide details in case it was open
                    // Simple refresh to show changes (better: update grid via JS)
                    setTimeout(() => window.location.reload(), 1000); 
                } else {
                    showAlert('Error: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                showAlert('An error occurred during ' + action + ' operation.', 'danger');
                console.error('Error:', error);
            });
        });


        // --- 3. Transaction Button Handlers (Stock IN/OUT) ---

        // Function to open transaction modal
        function openTransactionModal(type) {
            materialDetailsModal.hide();
            document.getElementById('transactionForm').reset();
            
            // Set fields based on type
            const titleElement = document.getElementById('transactionTypeTitle');
            const button = document.getElementById('btnExecuteTransaction');
            
            if (type === 'IN') {
                titleElement.textContent = 'IN';
                button.textContent = 'Stock IN';
                button.className = 'btn btn-success';
            } else if (type === 'OUT') {
                titleElement.textContent = 'OUT';
                button.textContent = 'Stock OUT';
                button.className = 'btn btn-danger';
            }

            document.getElementById('transactionModalLabel').textContent = 'Stock ' + type + ' for ' + currentMaterialData.item_code;
            document.getElementById('transactionMaterialId').value = currentMaterialData.id;
            document.getElementById('transactionType').value = type;
            document.getElementById('transactionMaterialCode').textContent = currentMaterialData.item_code;
            document.getElementById('transactionCurrentStock').innerHTML = `Current Stock: <strong>${currentMaterialData.current_stock}</strong> ${currentMaterialData.unit_of_measure}`;
            
            // Set max quantity for Stock OUT
            if (type === 'OUT') {
                document.getElementById('quantity').setAttribute('max', currentMaterialData.current_stock);
            } else {
                 document.getElementById('quantity').removeAttribute('max');
            }

            transactionModal.show();
        }

        // Bind buttons
        document.getElementById('btnStockIn').addEventListener('click', () => openTransactionModal('IN'));
        document.getElementById('btnStockOut').addEventListener('click', () => openTransactionModal('OUT'));
        
        // Handle Transaction Form Submission
        document.getElementById('transactionForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);

            fetch('material_transaction_process.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    transactionModal.hide();
                    // Simple refresh to show changes
                    setTimeout(() => window.location.reload(), 1000); 
                } else {
                    showAlert('Transaction Error: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                showAlert('An error occurred during the transaction.', 'danger');
                console.error('Error:', error);
            });
        });
        
        // REMOVED: Navigation Card Click Handler (Open Info Modal)
    });

</script>

</body>
</html>