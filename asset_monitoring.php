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
// --- END PHP LOGIC FOR PROFILE PICTURE PATH ---

// Search Term Handling
$search_term = trim($_GET['search'] ?? '');

// Initialize variables
$asset_list = [];
$error_message = '';
$module_title = "Heavy Asset / Equipment Monitoring"; 

try {
    if (isset($pdo)) {
        
        // Query the ASSETS table (or EQUIPMENT)
        // **ASSUMPTION: An 'ASSETS' table exists for heavy equipment.**
        $sql = 'SELECT * FROM ASSETS'; 
        $params = [];
        $where_clauses = [];
        $order_by = ' ORDER BY asset_code';
        
        // Apply Search Filter
        if (!empty($search_term)) {
            $search_like = '%' . $search_term . '%';
            // Search across relevant ASSETS columns
            $where_clauses[] = ' (asset_code LIKE ? OR description LIKE ? OR asset_type LIKE ? OR serial_number LIKE ? OR brand LIKE ? OR model LIKE ?)';
            // Ensure parameter count matches placeholder count
            $params = [$search_like, $search_like, $search_like, $search_like, $search_like, $search_like];
        }
        
        // Finalize SQL Query
        if (!empty($where_clauses)) {
            $sql .= ' WHERE ' . implode(' AND ', $where_clauses);
        }
        $sql .= $order_by;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $asset_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } else {
        $error_message = "Database connection is not available. Check db_config.php.";
    }
} catch (PDOException $e) {
    // Log the error (optional)
    error_log("Database Error: " . $e->getMessage());
    // NOTE: If the 'ASSETS' table doesn't exist, this error will be shown.
    $error_message = "A database error occurred while fetching assets. (Check if the 'ASSETS' table exists.)";
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $module_title ?></title>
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
        .navbar { box-shadow: 0 1px 4px rgba(0, 0, 0, 0.05); padding-top: 0.5rem; padding-bottom: 0.5rem; position: fixed; width: 100%; top: 0; z-index: 1030; }
        .navbar-brand .logo-image { max-width: 150px; height: auto; cursor: pointer; }
        .navbar-profile-pic { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; border: 2px solid var(--accent-color); cursor: pointer; margin-left: 15px; }
        #dashboard-wrapper { display: flex; min-height: calc(100vh - 60px); padding-top: 60px; }
        #sidebar-menu { width: 250px; flex-shrink: 0; box-shadow: 1px 0 5px rgba(0, 0, 0, 0.05); background-color: var(--card-bg); position: sticky; top: 60px; height: calc(100vh - 60px); overflow-y: auto; }
        #sidebar-menu .nav-link { padding: 0.75rem 1rem; color: var(--text-color); transition: background-color 0.2s, color 0.2s; }
        #sidebar-menu .nav-link:hover, #sidebar-menu .nav-link.active { background-color: var(--bg-color); color: var(--primary-color); }
        #main-dashboard-content { flex-grow: 1; padding: 2rem; }

        /* New Module Styles */
        .asset-card, .part-card, .tool-card, .material-row:hover, .asset-row:hover, .part-row:hover, .tool-row:hover { background-color: #fcfcfc; }
        .asset-row, .part-row, .tool-row, .material-row { cursor: pointer; }
    </style>
    <script>
        // Set a global variable based on PHP session status
        var IS_LOGGED_IN = <?php echo $is_logged_in ? 'true' : 'false'; ?>; 
    </script>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light bg-white">
    <div class="container-fluid">
        <div class="navbar-brand d-flex align-items-center me-auto">
            <a href="user_dashboard.php"><img src="image/LOGO.png" class="logo-image" alt="Logo"></a>
        </div>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item me-3"><a class="nav-link text-muted" href="#"><i class="fas fa-bell"></i></a></li>
            </ul>
            <?php if ($is_logged_in): ?>
                <a href="profile.php" class="d-flex align-items-center ms-lg-3">
                    <img src="<?php echo htmlspecialchars($display_src); ?>" class="navbar-profile-pic" alt="Profile">
                </a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div id="dashboard-wrapper">
    <div id="sidebar-menu" class="d-none d-lg-flex">
        <ul class="nav nav-pills flex-column mb-auto w-100 p-3">
            <li class="nav-item">
                <a href="user_dashboard.php" class="nav-link link-dark">
                    <i class="fas fa-tachometer-alt me-2"></i> User Dashboard
                </a>
            </li>
            <li>
                <a href="equipment.php" class="nav-link link-dark">
                    <i class="fas fa-truck-monster me-2"></i> Equipment Inventory
                </a>
            </li>
            <li><a href="materials.php" class="nav-link link-dark"><i class="fas fa-boxes me-2"></i> Materials Inventory</a></li>
            <li><a href="maintenance.php" class="nav-link link-dark"><i class="fas fa-wrench me-2"></i> Maintenance</a></li>
            <?php if ($user_role === 'admin'): ?>
                <hr>
                <li><a href="admin_panel.php" class="nav-link link-dark"><i class="fas fa-user-shield me-2"></i> Admin Panel</a></li>
            <?php endif; ?>
            <li class="mt-auto"><a href="logout.php" class="nav-link link-dark"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
        </ul>
    </div>

<div class="container-fluid mt-4">
    <div class="d-flex align-items-center justify-content-center mb-4">
        <a href="materials.php" class="btn btn-sm btn-outline-secondary me-3" title="Back to Materials Hub">
            <i class="fas fa-arrow-left"></i> Back
        </a>
        <h2 class="mb-0 text-center flex-grow-1"><i class="fas fa-truck-monster"></i> <?= $module_title ?></h2>
        <div style="width: 80px;"></div> </div>


    <div class="row mb-4 justify-content-center">
        <div class="col-12 col-md-10 col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <form method="GET" action="asset_monitoring.php" class="d-flex flex-grow-1 me-2">
                    <input type="search" name="search" class="form-control me-2" placeholder="Search Assets by Code, Description, Serial #, Model, or Type..." value="<?= htmlspecialchars($search_term) ?>">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                </form>
                <button class="btn btn-add-item" id="btnAddNewAsset">
                    <i class="fas fa-plus-circle"></i> ADD ITEM
                </button>
            </div>
        </div>
    </div>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger"><?= $error_message ?></div>
    <?php endif; ?>
    <div id="alertPlaceholder" class="mb-3"></div>

    <hr class="mb-4">

    <div class="table-responsive">
        <table class="table table-hover table-striped border" id="assetListTable">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Asset Code</th>
                    <th>Description</th>
                    <th>Type</th>
                    <th>Brand/Model</th>
                    <th>Serial #</th>
                    <th>Condition</th>
                    <th class="text-end">Total Units</th>
                    <th>Location</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($asset_list)): ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted">No assets found. <?= !empty($search_term) ? "Try clearing the search term." : "The asset inventory is currently empty." ?></td>
                    </tr>
                <?php else: ?>
                    <?php $row_num = 1; foreach ($asset_list as $asset): ?>
                        <?php 
                            $low_stock = $asset['current_stock'] <= 0;
                            $status_class = $low_stock ? 'table-danger' : ''; 
                            if (isset($asset['condition']) && strtoupper($asset['condition']) === 'FOR REPAIR') {
                                $status_class = 'table-warning';
                            }
                        ?>
                        <tr class="asset-row <?= $status_class ?>" data-asset='<?= json_encode($asset) ?>' style="cursor: pointer;">
                            <td><?= $row_num++ ?></td>
                            <td>**<?= htmlspecialchars($asset['asset_code']) ?>**</td>
                            <td><?= htmlspecialchars($asset['description']) ?></td>
                            <td><?= htmlspecialchars($asset['asset_type']) ?></td>
                            <td><?= htmlspecialchars($asset['brand'] ?? 'N/A') ?> / **<?= htmlspecialchars($asset['model'] ?? 'N/A') ?>**</td>
                            <td><?= htmlspecialchars($asset['serial_number'] ?? 'N/A') ?></td>
                            <td><span class="badge bg-<?= (strtoupper($asset['condition']) === 'FOR REPAIR' ? 'warning' : 'success') ?>"><?= htmlspecialchars($asset['condition'] ?? 'N/A') ?></span></td>
                            <td class="text-end fw-bold"><?= number_format($asset['current_stock']) ?> <?= htmlspecialchars($asset['unit_of_measure'] ?? 'UNIT') ?></td>
                            <td><?= htmlspecialchars($asset['site_location']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="assetDetailsModal" tabindex="-1" aria-labelledby="assetDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="assetDetailsModalLabel"><i class="fas fa-truck-monster"></i> Asset Details: <span id="modalAssetCode"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-5 border-end">
                        <h6 class="text-primary"><i class="fas fa-info-circle"></i> Asset Information</h6>
                        <dl class="row">
                            <dt class="col-sm-4">Description:</dt><dd class="col-sm-8" id="modalDescription"></dd>
                            <dt class="col-sm-4">Type:</dt><dd class="col-sm-8" id="modalAssetType"></dd>
                            <dt class="col-sm-4">Unit:</dt><dd class="col-sm-8" id="modalUnitOfMeasure"></dd>
                            <dt class="col-sm-4">Brand/Model:</dt><dd class="col-sm-8" id="modalBrandModel"></dd>
                            <dt class="col-sm-4">Serial/Plate #:</dt><dd class="col-sm-8" id="modalSerialNumber"></dd>
                            <dt class="col-sm-4">Condition:</dt><dd class="col-sm-8" id="modalCondition"></dd>
                            <dt class="col-sm-4">Current Units:</dt><dd class="col-sm-8 fw-bold fs-4" id="modalCurrentStock"></dd>
                            <dt class="col-sm-4">Site Location:</dt><dd class="col-sm-8" id="modalSiteLocation"></dd>
                            <dt class="col-sm-4">Remarks:</dt><dd class="col-sm-8" id="modalRemarks"></dd>
                        </dl>
                        <div class="d-grid gap-2 mb-3">
                            <button class="btn btn-success" id="btnAssetIn"><i class="fas fa-warehouse"></i> Check IN (Storage/Maint.)</button>
                            <button class="btn btn-danger" id="btnAssetOut"><i class="fas fa-building"></i> Check OUT (Deployment)</button>
                            <button class="btn btn-info" id="btnEditAsset"><i class="fas fa-edit"></i> Edit Asset Details</button>
                        </div>
                    </div>
                    
                    <div class="col-md-7">
                        <h6 class="text-primary"><i class="fas fa-history"></i> Deployment/Return History</h6>
                        <div id="historyDisplayArea">
                            <p class="text-muted">Select an asset to view its history. (Requires **asset_history_fetch.php**)</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addEditAssetModal" tabindex="-1" aria-labelledby="addEditAssetModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="assetForm" method="POST" action="asset_process.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="addEditAssetModalLabel"><i class="fas fa-plus"></i> Add New Asset</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" id="assetAction" value="add">
                    <input type="hidden" name="id" id="assetId">

                    <div class="mb-3">
                        <label for="asset_code" class="form-label">Asset Code <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="asset_code" name="asset_code" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="description" name="description" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="asset_type" class="form-label">Asset Type/Category <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="asset_type" name="asset_type" required placeholder="e.g., Excavator, Dump Truck, Crane">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="unit_of_measure" class="form-label">Unit <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="unit_of_measure" name="unit_of_measure" value="UNIT" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="brand" class="form-label">Brand</label>
                            <input type="text" class="form-control" id="brand" name="brand">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="model" class="form-label">Model</label>
                            <input type="text" class="form-control" id="model" name="model">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="serial_number" class="form-label">Serial Number / Plate #</label>
                        <input type="text" class="form-control" id="serial_number" name="serial_number">
                    </div>
                    <div class="row">
                         <div class="col-md-6 mb-3">
                            <label for="current_stock" class="form-label">Initial/Current Units <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="current_stock" name="current_stock" min="1" value="1" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="condition" class="form-label">Condition <span class="text-danger">*</span></label>
                            <select class="form-select" id="condition" name="condition" required>
                                <option value="OPERATIONAL">OPERATIONAL</option>
                                <option value="FOR REPAIR">FOR REPAIR</option>
                                <option value="SCRAPPED">SCRAPPED</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="site_location" class="form-label">Current Location <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="site_location" name="site_location" value="Warehouse/Depot" required>
                    </div>
                    <div class="mb-3">
                        <label for="remarks" class="form-label">Remarks</label>
                        <textarea class="form-control" id="remarks" name="remarks" rows="2"></textarea>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="btnSaveAsset">Save Asset</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="transactionModal" tabindex="-1" aria-labelledby="transactionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="transactionForm" method="POST" action="asset_transaction_process.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="transactionModalLabel"><span id="transactionTypeTitle">Check IN</span> for <span id="transactionAssetCode"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="asset_id" id="transactionAssetId">
                    <input type="hidden" name="user_id" value="<?= $current_user_id ?>">
                    <input type="hidden" name="transaction_type" id="transactionType">
                    
                    <div class="alert alert-info" id="transactionCurrentStock"></div>
                    
                    <div class="mb-3">
                        <label for="quantity" class="form-label">Quantity (Units) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="quantity" name="quantity" min="1" value="1" required>
                    </div>
                    <div class="mb-3">
                        <label for="reference_doc" class="form-label">Deployment/Retrieval Order #</label>
                        <input type="text" class="form-control" id="reference_doc" name="reference_doc">
                    </div>
                    <div class="mb-3">
                        <label for="destination_unit" class="form-label">Destination / New Location <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="destination_unit" name="destination_unit" placeholder="For OUT: Project Site; For IN: Warehouse/Repair Shop" required>
                    </div>
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2"></textarea>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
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

<script>
    // Global variables for modals
    const assetDetailsModal = new bootstrap.Modal(document.getElementById('assetDetailsModal'));
    const addEditAssetModal = new bootstrap.Modal(document.getElementById('addEditAssetModal'));
    const transactionModal = new bootstrap.Modal(document.getElementById('transactionModal'));
    const loginModal = new bootstrap.Modal(document.getElementById('loginModal'));
    
    let currentAssetData = null; // To hold the data of the currently selected asset

    // Helper function to show alerts
    function showAlert(message, type = 'success') {
        const placeholder = document.getElementById('alertPlaceholder');
        const alertHtml = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>`;
        placeholder.innerHTML = alertHtml;
    }

    // --- History Loading Function (Requires asset_history_fetch.php) ---
    function loadTransactionHistory(assetId) {
        const displayArea = document.getElementById('historyDisplayArea');
        displayArea.innerHTML = '<p class="text-info"><i class="fas fa-spinner fa-spin"></i> Loading history...</p>';

        fetch('asset_history_fetch.php?asset_id=' + assetId) // **Requires asset_history_fetch.php**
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
                displayArea.innerHTML = '<p class="alert alert-danger">Error loading history. Check server logs and ensure **asset_history_fetch.php** is set up.</p>';
                console.error('Error fetching history:', error);
            });
    }
    
    // --- Navbar Navigation Check (Reused from materials.php) ---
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
        
        // --- 1. Asset Table Row Click Handler (Open Details Modal) ---
        document.querySelectorAll('.asset-row').forEach(row => {
            row.addEventListener('click', function() {
                // Parse the JSON data from the row
                currentAssetData = JSON.parse(this.getAttribute('data-asset'));
                
                // Populate the Details Modal
                document.getElementById('modalAssetCode').textContent = currentAssetData.asset_code;
                document.getElementById('modalDescription').textContent = currentAssetData.description;
                document.getElementById('modalAssetType').textContent = currentAssetData.asset_type;
                document.getElementById('modalUnitOfMeasure').textContent = currentAssetData.unit_of_measure;
                document.getElementById('modalBrandModel').textContent = (currentAssetData.brand || 'N/A') + ' / ' + (currentAssetData.model || 'N/A');
                document.getElementById('modalSerialNumber').textContent = currentAssetData.serial_number || 'N/A';
                document.getElementById('modalCondition').textContent = currentAssetData.condition || 'N/A';
                document.getElementById('modalCurrentStock').textContent = currentAssetData.current_stock + ' ' + currentAssetData.unit_of_measure;
                document.getElementById('modalSiteLocation').textContent = currentAssetData.site_location;
                document.getElementById('modalRemarks').textContent = currentAssetData.remarks || 'None';
                
                // Load Transaction History
                loadTransactionHistory(currentAssetData.id);

                assetDetailsModal.show();
            });
        });
        
        // --- 2. ADD NEW ITEM BUTTON Handler ---
        document.getElementById('btnAddNewAsset').addEventListener('click', function() {
            // Reset the form for 'add' operation
            document.getElementById('assetForm').reset();
            document.getElementById('addEditAssetModalLabel').textContent = 'Add New Asset';
            document.getElementById('assetAction').value = 'add';
            document.getElementById('assetId').value = '';
            document.getElementById('current_stock').value = 1; 
            document.getElementById('site_location').value = 'Warehouse/Depot'; 

            addEditAssetModal.show();
        });


        // --- 3. Open Edit Modal from Details Modal ---
        document.getElementById('btnEditAsset').addEventListener('click', function() {
            assetDetailsModal.hide();

            document.getElementById('addEditAssetModalLabel').textContent = 'Edit Asset: ' + currentAssetData.asset_code;
            document.getElementById('assetAction').value = 'edit';
            document.getElementById('assetId').value = currentAssetData.id;
            
            // Populate form fields for editing
            document.getElementById('asset_code').value = currentAssetData.asset_code;
            document.getElementById('description').value = currentAssetData.description;
            document.getElementById('asset_type').value = currentAssetData.asset_type;
            document.getElementById('unit_of_measure').value = currentAssetData.unit_of_measure;
            document.getElementById('brand').value = currentAssetData.brand;
            document.getElementById('model').value = currentAssetData.model;
            document.getElementById('serial_number').value = currentAssetData.serial_number;
            document.getElementById('current_stock').value = currentAssetData.current_stock;
            document.getElementById('condition').value = currentAssetData.condition;
            document.getElementById('site_location').value = currentAssetData.site_location;
            document.getElementById('remarks').value = currentAssetData.remarks;

            addEditAssetModal.show();
        });
        
        // Handle Asset Form Submission (for both Add and Edit)
        document.getElementById('assetForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const action = formData.get('action');

            fetch('asset_process.php', { // **Requires asset_process.php**
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    addEditAssetModal.hide();
                    assetDetailsModal.hide(); 
                    // Refresh to show changes
                    setTimeout(() => window.location.href = 'asset_monitoring.php', 1000); 
                } else {
                    showAlert('Error: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                showAlert('An error occurred during ' + action + ' operation. (Check **asset_process.php**)', 'danger');
                console.error('Error:', error);
            });
        });


        // --- 4. Transaction Button Handlers (Check IN/OUT) ---

// Function to open transaction modal
function openTransactionModal(type) {
    assetDetailsModal.hide();
    document.getElementById('transactionForm').reset();
    
    // Set fields based on type
    const titleElement = document.getElementById('transactionTypeTitle');
    const button = document.getElementById('btnExecuteTransaction');
    
    if (type === 'IN') {
        titleElement.textContent = 'Check IN (Storage/Maint.)';
        button.textContent = 'Check IN';
        button.className = 'btn btn-success';
    } else if (type === 'OUT') {
        titleElement.textContent = 'Check OUT (Deployment)';
        button.textContent = 'Check OUT';
        button.className = 'btn btn-danger';
    }

    // --- DELETED THE CONFLICTING LINE (line 545) HERE ---
    
    // This part now correctly runs, as the target span elements still exist:
    document.getElementById('transactionAssetId').value = currentAssetData.id;
    document.getElementById('transactionType').value = type;
    document.getElementById('transactionAssetCode').textContent = currentAssetData.asset_code; 
    
    document.getElementById('transactionCurrentStock').innerHTML = `Available Units: <strong>${currentAssetData.current_stock}</strong> ${currentAssetData.unit_of_measure}`;
    
    // Set max quantity for Check OUT
    if (type === 'OUT') {
        document.getElementById('quantity').setAttribute('max', currentAssetData.current_stock);
        document.getElementById('quantity').value = 1; // Default to 1 unit out for equipment
    } else {
         document.getElementById('quantity').removeAttribute('max');
    }

    transactionModal.show();
}

        // Bind buttons
        document.getElementById('btnAssetIn').addEventListener('click', () => openTransactionModal('IN'));
        document.getElementById('btnAssetOut').addEventListener('click', () => openTransactionModal('OUT'));
        
        // Handle Transaction Form Submission
        document.getElementById('transactionForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);

            fetch('asset_transaction_process.php', { // **Requires asset_transaction_process.php**
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    transactionModal.hide();
                    // Refresh to show changes
                    setTimeout(() => window.location.href = 'asset_monitoring.php', 1000); 
                } else {
                    showAlert('Transaction Error: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                showAlert('An error occurred during the transaction. (Check **asset_transaction_process.php**)', 'danger');
                console.error('Error:', error);
            });
        });
    });

</script>

</body>
</html>