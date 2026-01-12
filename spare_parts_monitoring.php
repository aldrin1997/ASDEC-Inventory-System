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
$part_list = [];
$error_message = '';
$module_title = "Spare Parts Inventory Monitoring"; 

try {
    if (isset($pdo)) {
        
        // Correct table name: spare_parts
        $sql = 'SELECT * FROM spare_parts'; 
        $params = [];
        $where_clauses = [];
        $order_by = ' ORDER BY item_code';
        
        // Apply Search Filter
        if (!empty($search_term)) {
            $search_like = '%' . $search_term . '%';
            // Search across relevant SPARE_PARTS columns
            $where_clauses[] = ' (item_code LIKE ? OR description LIKE ? OR part_number LIKE ? OR brand LIKE ?)';
            // Ensure parameter count matches placeholder count
            $params = [$search_like, $search_like, $search_like, $search_like];
        }
        
        // Finalize SQL Query
        if (!empty($where_clauses)) {
            $sql .= ' WHERE ' . implode(' AND ', $where_clauses);
        }
        $sql .= $order_by;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $part_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } else {
        $error_message = "Database connection is not available. Check db_config.php.";
    }
} catch (PDOException $e) {
    // Log the error (optional)
    error_log("Database Error: " . $e->getMessage());
    $error_message = "A database error occurred while fetching spare parts. (Check if the 'spare_parts' table exists.)";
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
        <h2 class="mb-0 text-center flex-grow-1"><i class="fas fa-cogs"></i> <?= $module_title ?></h2>
        <div style="width: 80px;"></div> </div>


    <div class="row mb-4 justify-content-center">
        <div class="col-12 col-md-10 col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <form method="GET" action="spare_parts_monitoring.php" class="d-flex flex-grow-1 me-2">
                    <input type="search" name="search" class="form-control me-2" placeholder="Search Parts by Code, Description, Part #, or Brand..." value="<?= htmlspecialchars($search_term) ?>">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                </form>
                <button class="btn btn-add-item" id="btnAddNewPart">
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
        <table class="table table-hover table-striped border" id="partListTable">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Item Code</th>
                    <th>Part #</th>
                    <th>Description</th>
                    <th>Brand</th>
                    <th>Unit</th>
                    <th class="text-end">Current Stock</th>
                    <th>Location</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($part_list)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted">No spare parts found. <?= !empty($search_term) ? "Try clearing the search term." : "The spare parts inventory is currently empty." ?></td>
                    </tr>
                <?php else: ?>
                    <?php $row_num = 1; foreach ($part_list as $part): ?>
                        <?php 
                            // Determine low stock/status (e.g., if stock is 0)
                            $low_stock = $part['current_stock'] <= 0;
                            $status_class = $low_stock ? 'table-danger' : ''; 
                        ?>
                        <tr class="part-row <?= $status_class ?>" data-part='<?= json_encode($part) ?>' style="cursor: pointer;">
                            <td><?= $row_num++ ?></td>
                            <td>**<?= htmlspecialchars($part['item_code']) ?>**</td>
                            <td><?= htmlspecialchars($part['part_number'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($part['description']) ?></td>
                            <td><?= htmlspecialchars($part['brand'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($part['unit_of_measure'] ?? 'PC') ?></td>
                            <td class="text-end fw-bold"><?= number_format($part['current_stock']) ?></td>
                            <td><?= htmlspecialchars($part['site_location']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="partDetailsModal" tabindex="-1" aria-labelledby="partDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="partDetailsModalLabel"><i class="fas fa-cogs"></i> Part Details: <span id="modalPartCode"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-5 border-end">
                        <h6 class="text-primary"><i class="fas fa-info-circle"></i> Part Information</h6>
                        <dl class="row">
                            <dt class="col-sm-4">Part #:</dt><dd class="col-sm-8" id="modalPartNumber"></dd>
                            <dt class="col-sm-4">Description:</dt><dd class="col-sm-8" id="modalDescription"></dd>
                            <dt class="col-sm-4">Brand:</dt><dd class="col-sm-8" id="modalBrand"></dd>
                            <dt class="col-sm-4">Unit:</dt><dd class="col-sm-8" id="modalUnitOfMeasure"></dd>
                            <dt class="col-sm-4">Current Stock:</dt><dd class="col-sm-8 fw-bold fs-4" id="modalCurrentStock"></dd>
                            <dt class="col-sm-4">Site Location:</dt><dd class="col-sm-8" id="modalSiteLocation"></dd>
                            <dt class="col-sm-4">Remarks:</dt><dd class="col-sm-8" id="modalRemarks"></dd>
                        </dl>
                        <div class="d-grid gap-2 mb-3">
                            <button class="btn btn-success" id="btnStockIn"><i class="fas fa-box-open"></i> Stock IN</button>
                            <button class="btn btn-danger" id="btnStockOut"><i class="fas fa-wrench"></i> Stock OUT (Issue)</button>
                            <button class="btn btn-info" id="btnEditPart"><i class="fas fa-edit"></i> Edit Part Details</button>
                        </div>
                    </div>
                    
                    <div class="col-md-7">
                        <h6 class="text-primary"><i class="fas fa-history"></i> Stock Movement History</h6>
                        <div id="historyDisplayArea">
                            <p class="text-muted">Select a part to view its history. (Requires **spare_part_history_fetch.php**)</p>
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

<div class="modal fade" id="addEditPartModal" tabindex="-1" aria-labelledby="addEditPartModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="partForm" method="POST" action="spare_part_process.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="addEditPartModalLabel"><i class="fas fa-plus"></i> Add New Spare Part</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" id="partAction" value="add">
                    <input type="hidden" name="id" id="partId">

                    <div class="mb-3">
                        <label for="item_code" class="form-label">Item Code <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="item_code" name="item_code" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="description" name="description" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="part_number" class="form-label">Part # (OEM/Internal)</label>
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
                            <label for="unit_of_measure" class="form-label">Unit <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="unit_of_measure" name="unit_of_measure" value="PC" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="site_location" class="form-label">Storage Location <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="site_location" name="site_location" value="Parts Warehouse" required>
                    </div>
                    <div class="mb-3">
                        <label for="remarks" class="form-label">Remarks</label>
                        <textarea class="form-control" id="remarks" name="remarks" rows="2"></textarea>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="btnSavePart">Save Part</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="transactionModal" tabindex="-1" aria-labelledby="transactionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="transactionForm" method="POST" action="spare_part_transaction_process.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="transactionModalLabel"><span id="transactionTypeTitle">Stock IN</span> for <span id="transactionPartCode"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="material_id" id="transactionMaterialId"> 
                    <input type="hidden" name="transaction_type" id="transactionType">
                    <div class="alert alert-info" id="transactionCurrentStock"></div>
                    
                    <div class="mb-3">
                        <label for="quantity" class="form-label">Quantity <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="quantity" name="quantity" min="1" value="1" required>
                    </div>
                    <div class="mb-3">
                        <label for="reference_doc" class="form-label">PO / Request #</label>
                        <input type="text" class="form-control" id="reference_doc" name="reference_doc">
                    </div>
                    <div class="mb-3">
                        <label for="destination_unit" class="form-label">Issued To / New Location <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="destination_unit" name="destination_unit" placeholder="For OUT: Equipment/Project; For IN: Supplier/Warehouse" required>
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
    const partDetailsModal = new bootstrap.Modal(document.getElementById('partDetailsModal'));
    const addEditPartModal = new bootstrap.Modal(document.getElementById('addEditPartModal'));
    const transactionModal = new bootstrap.Modal(document.getElementById('transactionModal'));
    const loginModal = new bootstrap.Modal(document.getElementById('loginModal'));
    
    let currentPartData = null; // To hold the data of the currently selected part

    // Helper function to show alerts
    function showAlert(message, type = 'success') {
        const placeholder = document.getElementById('alertPlaceholder');
        const alertHtml = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>`;
        placeholder.innerHTML = alertHtml;
    }

    // --- History Loading Function (Requires spare_part_history_fetch.php) ---
    function loadTransactionHistory(itemId) {
        const displayArea = document.getElementById('historyDisplayArea');
        displayArea.innerHTML = '<p class="text-info"><i class="fas fa-spinner fa-spin"></i> Loading history...</p>';

        // **Requires spare_part_history_fetch.php**
        fetch('spare_part_history_fetch.php?material_id=' + itemId)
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
                displayArea.innerHTML = '<p class="alert alert-danger">Error loading history. Check server logs and ensure **spare_part_history_fetch.php** is set up.</p>';
                console.error('Error fetching history:', error);
            });
    }
    
    // --- Navbar Navigation Check (Reused from materials.php) ---
    function checkNavLogin(type) {
        if (IS_LOGGED_IN) {
            if (type === 'equipment') {
                // Assuming you still want an equipment link, but it's not the primary back navigation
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
        
        // --- 1. Parts Table Row Click Handler (Open Details Modal) ---
        document.querySelectorAll('.part-row').forEach(row => {
            row.addEventListener('click', function() {
                // Parse the JSON data from the row
                currentPartData = JSON.parse(this.getAttribute('data-part'));
                
                // Populate the Details Modal
                document.getElementById('modalPartCode').textContent = currentPartData.item_code;
                document.getElementById('modalPartNumber').textContent = currentPartData.part_number || 'N/A';
                document.getElementById('modalDescription').textContent = currentPartData.description;
                document.getElementById('modalBrand').textContent = currentPartData.brand || 'N/A';
                document.getElementById('modalUnitOfMeasure').textContent = currentPartData.unit_of_measure;
                document.getElementById('modalCurrentStock').textContent = currentPartData.current_stock + ' ' + currentPartData.unit_of_measure;
                document.getElementById('modalSiteLocation').textContent = currentPartData.site_location;
                document.getElementById('modalRemarks').textContent = currentPartData.remarks || 'None';
                
                // Load Transaction History
                loadTransactionHistory(currentPartData.id);

                partDetailsModal.show();
            });
        });
        
        // --- 2. ADD NEW ITEM BUTTON Handler ---
        document.getElementById('btnAddNewPart').addEventListener('click', function() {
            // Reset the form for 'add' operation
            document.getElementById('partForm').reset();
            document.getElementById('addEditPartModalLabel').textContent = 'Add New Spare Part';
            document.getElementById('partAction').value = 'add';
            document.getElementById('partId').value = '';
            document.getElementById('current_stock').value = 0; 
            document.getElementById('unit_of_measure').value = 'PC'; 
            document.getElementById('site_location').value = 'Parts Warehouse'; 

            addEditPartModal.show();
        });


        // --- 3. Open Edit Modal from Details Modal ---
        document.getElementById('btnEditPart').addEventListener('click', function() {
            partDetailsModal.hide();

            document.getElementById('addEditPartModalLabel').textContent = 'Edit Part: ' + currentPartData.item_code;
            document.getElementById('partAction').value = 'edit';
            document.getElementById('partId').value = currentPartData.id;
            
            // Populate form fields for editing
            document.getElementById('item_code').value = currentPartData.item_code;
            document.getElementById('description').value = currentPartData.description;
            document.getElementById('part_number').value = currentPartData.part_number;
            document.getElementById('brand').value = currentPartData.brand;
            document.getElementById('unit_of_measure').value = currentPartData.unit_of_measure;
            document.getElementById('current_stock').value = currentPartData.current_stock;
            document.getElementById('site_location').value = currentPartData.site_location;
            document.getElementById('remarks').value = currentPartData.remarks;

            addEditPartModal.show();
        });
        
        // Handle Part Form Submission (for both Add and Edit)
        document.getElementById('partForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const action = formData.get('action');

            // **Requires spare_part_process.php**
            fetch('spare_part_process.php', { 
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    addEditPartModal.hide();
                    partDetailsModal.hide(); 
                    // Refresh to show changes
                    setTimeout(() => window.location.href = 'spare_parts_monitoring.php', 1000); 
                } else {
                    showAlert('Error: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                showAlert('An error occurred during ' + action + ' operation. (Check **spare_part_process.php**)', 'danger');
                console.error('Error:', error);
            });
        });


        // --- 4. Transaction Button Handlers (Stock IN/OUT) ---

        // Function to open transaction modal
        function openTransactionModal(type) {
            partDetailsModal.hide();
            document.getElementById('transactionForm').reset();
            
            // Set fields based on type
            const titleElement = document.getElementById('transactionTypeTitle');
            const button = document.getElementById('btnExecuteTransaction');
            
            if (type === 'IN') {
                titleElement.textContent = 'Stock IN (Receive)';
                button.textContent = 'Record IN';
                button.className = 'btn btn-success';
                document.getElementById('destination_unit').placeholder = 'Supplier / Receiving Bay';
            } else if (type === 'OUT') {
                titleElement.textContent = 'Stock OUT (Issue)';
                button.textContent = 'Record OUT';
                button.className = 'btn btn-danger';
                document.getElementById('destination_unit').placeholder = 'Equipment Name / Project Site';
            }

            
            // FIX: Use currentPartData.id to populate the expected hidden field name="material_id"
            document.getElementById('transactionMaterialId').value = currentPartData.id;
            document.getElementById('transactionType').value = type;
            document.getElementById('transactionPartCode').textContent = currentPartData.item_code;
            document.getElementById('transactionCurrentStock').innerHTML = `Available Stock: <strong>${currentPartData.current_stock}</strong> ${currentPartData.unit_of_measure}`;
            
            // Set max quantity for Stock OUT
            if (type === 'OUT') {
                document.getElementById('quantity').setAttribute('max', currentPartData.current_stock);
                document.getElementById('quantity').value = 1; 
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

            // **Requires spare_part_transaction_process.php**
            fetch('spare_part_transaction_process.php', { 
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    transactionModal.hide();
                    // Refresh to show changes
                    setTimeout(() => window.location.href = 'spare_parts_monitoring.php', 1000); 
                } else {
                    showAlert('Transaction Error: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                showAlert('An error occurred during the transaction. (Check **spare_part_transaction_process.php**)', 'danger');
                console.error('Error:', error);
            });
        });
    });

</script>

</body>
</html>