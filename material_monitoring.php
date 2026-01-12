<?php
session_start();
require 'db_config.php'; 

// --- PHP LOGIC FOR NAVBAR, PROFILE & ROLE ---
$is_logged_in = isset($_SESSION['user_id']); 
$upload_dir = 'uploads/profile_pictures/'; 
$display_src = $upload_dir . 'default_avatar.png'; 
$username = $_SESSION['username'] ?? 'User';

// FIX: Initialize $user_role from session or default to 'guest'
$user_role = $_SESSION['user_role'] ?? 'guest'; 
$current_user_id = $_SESSION['user_id'] ?? null;

if (!$is_logged_in) {
    header('Location: login.php');
    exit;
}

$is_db_connected = isset($pdo) && $pdo instanceof PDO;
if ($is_logged_in && $is_db_connected) {
    try {
        // Fetch fresh user data (including role if not in session)
        $stmt = $pdo->prepare("SELECT username, profile_picture FROM users WHERE id = ?");
        if ($stmt) {
            $stmt->execute([$current_user_id]); 
            $user = $stmt->fetch();
            if ($user) {
                $username = $user['username'];
                $user_role = $user['role']; // Update variable from DB
                $_SESSION['user_role'] = $user_role; // Sync session
                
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
$material_list = [];
$error_message = '';
$module_title = "General Consumable Materials Inventory"; 

try {
    if (isset($pdo)) {
        
        $sql = 'SELECT * FROM MATERIALS';
        $params = [];
        $where_clauses = [];
        $order_by = ' ORDER BY item_code';
        
        // Apply Search Filter
        if (!empty($search_term)) {
            $search_like = '%' . $search_term . '%';
            $where_clauses[] = ' (item_code LIKE ? OR description LIKE ? OR material_type LIKE ? OR unit_of_measure LIKE ? OR part_number LIKE ?)';
            $params = [$search_like, $search_like, $search_like, $search_like, $search_like];
        }
        
        // Finalize SQL Query
        if (!empty($where_clauses)) {
            $sql .= ' WHERE ' . implode(' AND ', $where_clauses);
        }
        $sql .= $order_by;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $material_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } else {
        $error_message = "Database connection is not available. Check db_config.php.";
    }
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
    $error_message = "A database error occurred while fetching materials.";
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
        :root { --primary-teal: #0B666A; --hover-teal: #074d50; --bg-light: #F8FAFC; }
        body { background-color: var(--bg-light); font-family: 'Segoe UI', sans-serif; }
        
        .navbar { box-shadow: 0 1px 4px rgba(0,0,0,0.05); position: fixed; width: 100%; top: 0; z-index: 1030; }
        .navbar-profile-pic { width: 35px; height: 35px; border-radius: 50%; object-fit: cover; border: 2px solid var(--primary-teal); }
        
        #sidebar-menu { width: 260px; background: #fff; height: calc(100vh - 60px); position: sticky; top: 60px; box-shadow: 1px 0 10px rgba(0,0,0,0.03); padding-top: 20px; }
        #sidebar-menu .nav-link { color: var(--primary-teal); padding: 12px 25px; font-weight: 500; margin: 4px 15px; border-radius: 8px; transition: 0.2s; }
        #sidebar-menu .nav-link:hover, #sidebar-menu .nav-link.active { background: var(--primary-teal) !important; color: #fff !important; }
        
        #main-dashboard-content { flex-grow: 1; padding: 2rem; }
        .alert-card { border-radius: 12px; border: none; transition: transform 0.2s; }
        .alert-card:hover { transform: translateY(-3px); }
        .text-teal { color: var(--primary-teal); }
        #main-dashboard-content { flex-grow: 1; padding: 2rem; }

        /* New Module Styles */
        .asset-card, .part-card, .tool-card, .material-row:hover, .asset-row:hover, .part-row:hover, .tool-row:hover { background-color: #fcfcfc; }
        .asset-row, .part-row, .tool-row, .material-row { cursor: pointer; }
    </style>
    <script>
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

<div class="container-fluid mt-4">
    <div class="d-flex align-items-center justify-content-center mb-4">
        <a href="materials.php" class="btn btn-sm btn-outline-secondary me-3" title="Back to Materials Hub">
            <i class="fas fa-arrow-left"></i> Back
        </a>
        <h2 class="mb-0 text-center flex-grow-1"><i class="fas fa-cubes"></i> <?= $module_title ?></h2>
        <div style="width: 80px;"></div> </div>


    <div class="row mb-4 justify-content-center">
        <div class="col-12 col-md-10 col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <form method="GET" action="material_monitoring.php" class="d-flex flex-grow-1 me-2">
                    <input type="search" name="search" class="form-control me-2" placeholder="Search Materials by Code, Description, Part #, or Type..." value="<?= htmlspecialchars($search_term) ?>">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                </form>
                <button class="btn btn-add-item" id="btnAddNewMaterial">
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
        <table class="table table-hover table-striped border" id="materialListTable">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Mat Code</th>
                    <th>Description</th>
                    <th>Type</th>
                    <th>Unit</th>
                    <th class="text-end">Current Stock</th>
                    <th>Min Stock Level</th>
                    <th>Status</th>
                    <th>Part #</th>
                    <th>Brand</th>
                    <th>Location</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($material_list)): ?>
                    <tr>
                        <td colspan="11" class="text-center text-muted">No materials found. <?= !empty($search_term) ? "Try clearing the search term." : "The inventory is currently empty. Consider adding a new material." ?></td>
                    </tr>
                <?php else: ?>
                    <?php $row_num = 1; foreach ($material_list as $material): ?>
                        <?php 
                            $low_stock = $material['current_stock'] <= $material['min_stock_level'];
                            $status = $low_stock ? 'LOW STOCK' : 'IN Stock';
                            $row_class = $low_stock ? 'table-danger' : ''; 
                        ?>
                        <tr class="material-row <?= $row_class ?>" data-material='<?= htmlspecialchars(json_encode($material), ENT_QUOTES, 'UTF-8') ?>' style="cursor: pointer;">
                            <td><?= $row_num++ ?></td>
                            <td>**<?= htmlspecialchars($material['item_code']) ?>**</td>
                            <td><?= htmlspecialchars($material['description']) ?></td>
                            <td><?= htmlspecialchars($material['material_type']) ?></td>
                            <td><?= htmlspecialchars($material['unit_of_measure']) ?></td>
                            <td class="text-end fw-bold"><?= number_format($material['current_stock']) ?></td>
                            <td><?= number_format($material['min_stock_level']) ?></td>
                            <td><span class="badge bg-<?= $low_stock ? 'danger' : 'success' ?>"><?= $status ?></span></td>
                            <td><?= htmlspecialchars($material['part_number'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($material['brand'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($material['site_location']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="materialDetailsModal" tabindex="-1" aria-labelledby="materialDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="materialDetailsModalLabel"><i class="fas fa-info-circle"></i> Material Details: <span id="modalItemCode"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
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
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addEditMaterialModal" tabindex="-1" aria-labelledby="addEditMaterialModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="materialForm" method="POST" action="materials_process.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="addEditMaterialModalLabel"><i class="fas fa-plus"></i> Add New Material</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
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
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="btnSaveMaterial">Save Material</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="transactionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-teal text-white">
                <h5 class="modal-title" id="transactionModalLabel">Stock Transaction</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="transactionForm">
                <div class="modal-body">
                    <div id="transactionCurrentStock" class="alert alert-info py-2">
                        Current Stock: <strong>0</strong>
                    </div>

                    <div class="mb-3">
                        <p class="mb-1">Item: <strong id="transactionMaterialCode">---</strong></p>
                        <p class="mb-0">Type: <span id="transactionTypeTitle" class="badge bg-secondary">---</span></p>
                    </div>

                    <input type="hidden" name="material_id" id="transactionMaterialId">
                    <input type="hidden" name="transaction_type" id="transactionType">

                    <div class="mb-3">
                        <label class="form-label fw-bold">Quantity</label>
                        <input type="number" name="quantity" id="quantity" class="form-control" step="0.001" required min="0.001">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Reference/DR No.</label>
                        <input type="text" name="reference_doc" class="form-control">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Source / Destination</label>
                        <input type="text" name="destination_unit" id="destination_unit" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Notes</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-teal px-4" id="btnExecuteTransaction">Confirm</button>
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
    const materialDetailsModal = new bootstrap.Modal(document.getElementById('materialDetailsModal'));
    const addEditMaterialModal = new bootstrap.Modal(document.getElementById('addEditMaterialModal'));
    const transactionModal = new bootstrap.Modal(document.getElementById('transactionModal'));
    const loginModal = new bootstrap.Modal(document.getElementById('loginModal'));
    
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

    // --- History Loading Function (Assumes material_history_fetch.php exists) ---
    function loadTransactionHistory(materialId) {
        const displayArea = document.getElementById('historyDisplayArea');
        displayArea.innerHTML = '<p class="text-info"><i class="fas fa-spinner fa-spin"></i> Loading history...</p>';

        fetch('material_history_fetch.php?material_id=' + materialId)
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
    
    // --- Navbar Navigation Check ---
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

    document.addEventListener('DOMContentLoaded', function() {
        
        // --- 1. Material Table Row Click Handler (Open Details Modal) ---
        document.querySelectorAll('.material-row').forEach(row => {
            row.addEventListener('click', function() {
                try {
                    // CRITICAL: Parse the escaped JSON data
                    currentMaterialData = JSON.parse(this.getAttribute('data-material'));
                } catch (e) {
                    showAlert("Error parsing material data. Check for unescaped quotes in descriptions/remarks.", 'danger');
                    console.error("JSON Parse Error:", e);
                    return; 
                }
                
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
                
                loadTransactionHistory(currentMaterialData.id);

                materialDetailsModal.show();
            });
        });
        
        // --- 2. ADD NEW ITEM BUTTON Handler ---
        document.getElementById('btnAddNewMaterial').addEventListener('click', function() {
            document.getElementById('materialForm').reset();
            document.getElementById('addEditMaterialModalLabel').textContent = 'Add New Material';
            document.getElementById('materialAction').value = 'add';
            document.getElementById('materialId').value = '';
            document.getElementById('current_stock').value = 0; 
            document.getElementById('min_stock_level').value = 5;
            document.getElementById('site_location').value = 'Warehouse Main';

            addEditMaterialModal.show();
        });


        // --- 3. Open Edit Modal from Details Modal ---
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
        
        // Handle Material Form Submission (Add/Edit)
        document.getElementById('materialForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const action = formData.get('action');

            fetch('materials_process.php', { 
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                const clonedResponse = response.clone();
                return response.json()
                    .catch(() => {
                        return clonedResponse.text().then(text => {
                            throw new Error(`Server returned non-JSON content from materials_process.php. Raw Response: ${text.substring(0, 500)}...`);
                        });
                    });
            })
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    addEditMaterialModal.hide();
                    materialDetailsModal.hide(); 
                    setTimeout(() => window.location.href = 'material_monitoring.php', 1000); 
                } else {
                    showAlert('Error: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                showAlert('A connection error occurred during ' + action + ' operation. ' + error.message, 'danger');
                console.error('Fetch Error:', error);
            });
        });


        // --- 4. Transaction Button Handlers (Stock IN/OUT) ---

        // Function to open transaction modal
        function openTransactionModal(type) {
            if (!currentMaterialData) {
                showAlert("Please select a material first.", 'warning');
                return;
            }
            materialDetailsModal.hide();
            document.getElementById('transactionForm').reset();
            
            // Check for required elements to prevent the TypeError
            const titleElement = document.getElementById('transactionTypeTitle');
            const materialCodeElement = document.getElementById('transactionMaterialCode');
            const button = document.getElementById('btnExecuteTransaction');
            const quantityInput = document.getElementById('quantity');
            const destinationInput = document.getElementById('destination_unit');
            
            // Defensive Check: If any of these critical elements are missing, log an error and stop.
            if (!titleElement || !materialCodeElement || !button || !quantityInput || !destinationInput) {
                console.error("Critical Modal Element Missing. Cannot open transaction modal.");
                showAlert("A critical part of the transaction form is missing (Mismatched IDs in HTML/JS). Check the console.", 'danger');
                return;
            }

            // Set styles based on type
            if (type === 'IN') {
                titleElement.textContent = 'IN';
                button.textContent = 'Stock IN';
                button.className = 'btn btn-success';
                destinationInput.placeholder = 'Source/Supplier Name';
            } else if (type === 'OUT') {
                titleElement.textContent = 'OUT';
                button.textContent = 'Stock OUT';
                button.className = 'btn btn-danger';
                destinationInput.placeholder = 'Unit/Site Name (Purpose)';
            }
            
            // Populate dynamic fields
            document.getElementById('transactionModalLabel').textContent = 'Stock ' + type + ' for ' + currentMaterialData.item_code;
            document.getElementById('transactionMaterialId').value = currentMaterialData.id;
            document.getElementById('transactionType').value = type;
            materialCodeElement.textContent = currentMaterialData.item_code; // Fixed the original issue with the defensive check
            document.getElementById('transactionCurrentStock').innerHTML = `Current Stock: <strong>${currentMaterialData.current_stock}</strong> ${currentMaterialData.unit_of_measure}`;
            
            // Set max quantity for Stock OUT
            if (type === 'OUT') {
                quantityInput.setAttribute('max', currentMaterialData.current_stock);
            } else {
                 quantityInput.removeAttribute('max');
            }

            transactionModal.show();
        }

        // Bind buttons to open the transaction modal
        const btnIn = document.getElementById('btnStockIn');
        const btnOut = document.getElementById('btnStockOut');

        if(btnIn) {
            btnIn.addEventListener('click', () => openTransactionModal('IN'));
        } else {
            console.error("btnStockIn element not found!");
        }
        
        if(btnOut) {
            btnOut.addEventListener('click', () => openTransactionModal('OUT'));
        } else {
            console.error("btnStockOut element not found!");
        }
        
        // Handle Transaction Form Submission
        document.getElementById('transactionForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);

            fetch('materials_transaction_process.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                const clonedResponse = response.clone();
                return response.json()
                    .catch(() => {
                        return clonedResponse.text().then(text => {
                            throw new Error(`Server returned non-JSON content from materials_transaction_process.php. Raw Response: ${text.substring(0, 500)}...`);
                        });
                    });
            })
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    transactionModal.hide();
                    setTimeout(() => window.location.href = 'material_monitoring.php', 1000); 
                } else {
                    showAlert('Transaction Error: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                showAlert('A connection error occurred during the transaction. ' + error.message, 'danger');
                console.error('Fetch Error:', error);
            });
        });
    });

</script>

</body>
</html>