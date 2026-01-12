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
$tool_list = [];
$error_message = '';
$module_title = "Power & Hand Tools Monitoring"; 

try {
    if (isset($pdo)) {
        
        // Query the TOOLS table
        $sql = 'SELECT * FROM TOOLS'; 
        $params = [];
        $where_clauses = [];
        $order_by = ' ORDER BY item_code';
        
        // Apply Search Filter
        if (!empty($search_term)) {
            $search_like = '%' . $search_term . '%';
            // Using tool_scope for correct column name
            $where_clauses[] = ' (item_code LIKE ? OR description LIKE ? OR tool_scope LIKE ? OR brand LIKE ?)';
            $params = [$search_like, $search_like, $search_like, $search_like];
        }
        
        // Finalize SQL Query
        if (!empty($where_clauses)) {
            $sql .= ' WHERE ' . implode(' AND ', $where_clauses);
        }
        $sql .= $order_by;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $tool_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } else {
        $error_message = "Database connection is not available. Check db_config.php.";
    }
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
    $error_message = "A database error occurred while fetching tools. (Check if the 'TOOLS' table structure is correct.)";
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
        <h2 class="mb-0 text-center flex-grow-1"><i class="fas fa-tools"></i> <?= $module_title ?></h2>
        <div style="width: 80px;"></div> </div>


    <div class="row mb-4 justify-content-center">
        <div class="col-12 col-md-10 col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <form method="GET" action="tools_monitoring.php" class="d-flex flex-grow-1 me-2">
                    <input type="search" name="search" class="form-control me-2" placeholder="Search Tools by Code, Description, Scope, or Brand..." value="<?= htmlspecialchars($search_term) ?>">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                </form>
                <button class="btn btn-add-item" id="btnAddNewTool">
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
        <table class="table table-hover table-striped border" id="toolListTable">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Tool Code</th>
                    <th>Description</th>
                    <th>Type</th>
                    <th>Brand/Model</th>
                    <th>Condition</th>
                    <th class="text-end">Available Stock</th>
                    <th>Location</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tool_list)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted">No tools found. <?= !empty($search_term) ? "Try clearing the search term." : "The tools inventory is currently empty." ?></td>
                    </tr>
                <?php else: ?>
                    <?php $row_num = 1; foreach ($tool_list as $tool): ?>
                        <?php 
                            $low_stock = $tool['current_stock'] <= 0; 
                            $status_class = $low_stock ? 'table-danger' : ''; 
                            if (isset($tool['condition']) && strtoupper($tool['condition']) === 'DEFECTIVE') {
                                $status_class = 'table-warning';
                            }
                        ?>
                        <tr class="tool-row <?= $status_class ?>" data-tool='<?= json_encode($tool) ?>' style="cursor: pointer;">
                            <td><?= $row_num++ ?></td>
                            <td>**<?= htmlspecialchars($tool['item_code']) ?>**</td>
                            <td><?= htmlspecialchars($tool['description']) ?></td>
                            <td><?= htmlspecialchars($tool['tool_scope']) ?></td>
                            <td><?= htmlspecialchars($tool['brand'] ?? 'N/A') ?> / N/A</td> 
                            <td><span class="badge bg-<?= (strtoupper($tool['condition']) === 'DEFECTIVE' ? 'warning' : 'success') ?>"><?= htmlspecialchars($tool['condition'] ?? 'N/A') ?></span></td>
                            <td class="text-end fw-bold"><?= number_format($tool['current_stock']) ?> <?= htmlspecialchars($tool['unit_of_measure'] ?? 'UNIT') ?></td>
                            <td><?= htmlspecialchars($tool['site_location']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="toolDetailsModal" tabindex="-1" aria-labelledby="toolDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="toolDetailsModalLabel"><i class="fas fa-tools"></i> Tool Details: <span id="modalItemCode"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-5 border-end">
                        <h6 class="text-primary"><i class="fas fa-info-circle"></i> Tool Information</h6>
                        <dl class="row">
                            <dt class="col-sm-4">Description:</dt><dd class="col-sm-8" id="modalDescription"></dd>
                            <dt class="col-sm-4">Type/Scope:</dt><dd class="col-sm-8" id="modalToolScope"></dd>
                            <dt class="col-sm-4">Unit:</dt><dd class="col-sm-8" id="modalUnitOfMeasure"></dd>
                            <dt class="col-sm-4">Brand:</dt><dd class="col-sm-8" id="modalBrandModel"></dd>
                            <dt class="col-sm-4">Condition:</dt><dd class="col-sm-8" id="modalCondition"></dd>
                            <dt class="col-sm-4">Current Stock:</dt><dd class="col-sm-8 fw-bold fs-4" id="modalCurrentStock"></dd>
                            <dt class="col-sm-4">Site Location:</dt><dd class="col-sm-8" id="modalSiteLocation"></dd>
                            <dt class="col-sm-4">Remarks:</dt><dd class="col-sm-8" id="modalRemarks"></dd>
                        </dl>
                        <div class="d-grid gap-2 mb-3">
                            <button class="btn btn-success" id="btnToolIn"><i class="fas fa-check-circle"></i> Check IN (Return)</button>
                            <button class="btn btn-danger" id="btnToolOut"><i class="fas fa-truck-loading"></i> Check OUT (Deployment)</button>
                            <button class="btn btn-info" id="btnEditTool"><i class="fas fa-edit"></i> Edit Tool Details</button>
                        </div>
                    </div>
                    
                    <div class="col-md-7">
                        <h6 class="text-primary"><i class="fas fa-history"></i> Deployment/Return History</h6>
                        <div id="historyDisplayArea">
                            <p class="text-muted">Select a tool to view its history. (Requires **tool_history_fetch.php**)</p>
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

<div class="modal fade" id="addEditToolModal" tabindex="-1" aria-labelledby="addEditToolModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="toolForm" method="POST" action="tool_process.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="addEditToolModalLabel"><i class="fas fa-plus"></i> Add New Tool</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" id="toolAction" value="add">
                    <input type="hidden" name="id" id="toolId">

                    <div class="mb-3">
                        <label for="item_code" class="form-label">Tool/Item Code <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="item_code" name="item_code" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="description" name="description" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="tool_type" class="form-label">Tool Type/Scope <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="tool_type" name="tool_type" required placeholder="e.g., Power Tool, Hand Tool, Formwork">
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
                            <label class="form-label text-muted">Model (Not tracked)</label>
                            <input type="text" class="form-control" disabled value="N/A">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted">Serial Number (Not tracked)</label>
                        <input type="text" class="form-control" disabled value="N/A">
                    </div>
                    <div class="row">
                         <div class="col-md-6 mb-3">
                            <label for="current_stock" class="form-label">Initial/Current Stock <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="current_stock" name="current_stock" min="0" value="1" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="condition" class="form-label">Condition <span class="text-danger">*</span></label>
                            <select class="form-select" id="condition" name="condition" required>
                                <option value="OPERATIONAL">OPERATIONAL</option>
                                <option value="DEFECTIVE">DEFECTIVE</option>
                                <option value="FOR REPAIR">FOR REPAIR</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="site_location" class="form-label">Current Location <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="site_location" name="site_location" value="Tool Room" required>
                    </div>
                    <div class="mb-3">
                        <label for="remarks" class="form-label">Remarks</label>
                        <textarea class="form-control" id="remarks" name="remarks" rows="2"></textarea>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="btnSaveTool">Save Tool</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="transactionModal" tabindex="-1" aria-labelledby="transactionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="transactionForm" method="POST" action="tool_transaction_process.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="transactionModalLabel"><span id="transactionTypeTitle">Check IN</span> for <span id="transactionToolCode"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="tool_id" id="transactionToolId">
                    <input type="hidden" name="user_id" value="<?= $current_user_id ?>">
                    <input type="hidden" name="transaction_type" id="transactionType">
                    
                    <div class="alert alert-info" id="transactionCurrentStock"></div>
                    
                    <div class="mb-3">
                        <label for="quantity" class="form-label">Quantity <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="quantity" name="quantity" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label for="reference_doc" class="form-label">Reference Document / Tool Request #</label>
                        <input type="text" class="form-control" id="reference_doc" name="reference_doc">
                    </div>
                    <div class="mb-3">
                        <label for="destination_unit" class="form-label">Recipient / New Location <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="destination_unit" name="destination_unit" placeholder="For OUT: Site/Project; For IN: Tool Room/Repair Shop" required>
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

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>

<script>
    // Global variables for modals (MUST be initialized before use)
    const toolDetailsModalElement = document.getElementById('toolDetailsModal');
    const addEditToolModal = new bootstrap.Modal(document.getElementById('addEditToolModal'));
    const transactionModal = new bootstrap.Modal(document.getElementById('transactionModal'));
    const loginModal = new bootstrap.Modal(document.getElementById('loginModal'));

    // Create the modal objects using the elements
    const toolDetailsModal = new bootstrap.Modal(toolDetailsModalElement);
    
    let currentToolData = null; // To hold the data of the currently selected tool

    // Helper function to show alerts
    function showAlert(message, type = 'success') {
        const placeholder = document.getElementById('alertPlaceholder');
        const alertHtml = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>`;
        placeholder.innerHTML = alertHtml;
    }

    // --- History Loading Function (ENABLED) ---
    function loadTransactionHistory(toolId) {
        const displayArea = document.getElementById('historyDisplayArea');
        displayArea.innerHTML = '<p class="text-info"><i class="fas fa-spinner fa-spin"></i> Loading history...</p>';

        fetch('tool_history_fetch.php?tool_id=' + toolId)
            .then(response => {
                // Check if the network response was successful
                if (!response.ok) {
                    throw new Error('Network response was not ok, status: ' + response.status);
                }
                return response.text();
            })
            .then(html => {
                // Insert the HTML output from the PHP file into the display area
                displayArea.innerHTML = html;
            })
            .catch(error => {
                // Display error if fetching or PHP execution failed
                displayArea.innerHTML = '<p class="alert alert-danger">Error loading history. (Check **tool_history_fetch.php** file or server logs.)</p>';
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

    // **FUNCTION to open transaction modal - Central function for Check IN/OUT**
    function openTransactionModal(type) {
        if (!currentToolData) {
            console.error("Error: currentToolData not set. Click a row first.");
            showAlert('Please select a tool from the table before attempting a transaction.', 'warning');
            return; 
        }

        toolDetailsModal.hide();
        document.getElementById('transactionForm').reset();
        
        // Get elements once
        const typeTitleElement = document.getElementById('transactionTypeTitle');
        const toolCodeElement = document.getElementById('transactionToolCode');
        const button = document.getElementById('btnExecuteTransaction');
        const quantityInput = document.getElementById('quantity');
        
        // Common setup
        document.getElementById('transactionToolId').value = currentToolData.id;
        document.getElementById('transactionType').value = type;
        document.getElementById('transactionCurrentStock').innerHTML = `Available Stock: <strong>${currentToolData.current_stock}</strong> ${currentToolData.unit_of_measure}`;
        
        // --- CORRECTED TITLE LOGIC ---
        toolCodeElement.textContent = currentToolData.item_code; // Set the tool code span
        
        if (type === 'IN') {
            typeTitleElement.textContent = 'Check IN (Return)';
            button.textContent = 'Check IN';
            button.className = 'btn btn-success';
            document.getElementById('destination_unit').placeholder = "Warehouse/Tool Room/Repair Shop";

            // For Check IN, there is no max limit
            quantityInput.value = 1;
            quantityInput.removeAttribute('max');
            quantityInput.removeAttribute('disabled');
            button.removeAttribute('disabled');
            
        } else if (type === 'OUT') {
            typeTitleElement.textContent = 'Check OUT (Deployment)';
            button.textContent = 'Check OUT';
            button.className = 'btn btn-danger';
            document.getElementById('destination_unit').placeholder = "Site/Project Location";
            
            // Set max quantity for Check OUT
            quantityInput.setAttribute('max', currentToolData.current_stock);
            
            if (currentToolData.current_stock <= 0) {
                quantityInput.value = 0;
                quantityInput.setAttribute('disabled', 'true');
                showAlert('This tool currently has 0 stock and cannot be checked out.', 'warning');
                button.setAttribute('disabled', 'true');
            } else {
                quantityInput.value = 1;
                quantityInput.removeAttribute('disabled');
                button.removeAttribute('disabled');
            }
        }

        transactionModal.show();
    }


    document.addEventListener('DOMContentLoaded', function() {
        
        // --- 1. Tool Table Row Click Handler (Opens Details Modal) ---
        document.querySelectorAll('.tool-row').forEach(row => {
            row.addEventListener('click', function() {
                // Parse the JSON data from the row and store it globally
                currentToolData = JSON.parse(this.getAttribute('data-tool'));
                
                // Populate the Details Modal... 
                document.getElementById('modalItemCode').textContent = currentToolData.item_code;
                document.getElementById('modalDescription').textContent = currentToolData.description;
                document.getElementById('modalToolScope').textContent = currentToolData.tool_scope; 
                document.getElementById('modalUnitOfMeasure').textContent = currentToolData.unit_of_measure;
                document.getElementById('modalBrandModel').textContent = (currentToolData.brand || 'N/A') + ' / N/A';
                document.getElementById('modalCondition').textContent = currentToolData.condition || 'N/A';
                document.getElementById('modalCurrentStock').textContent = currentToolData.current_stock + ' ' + currentToolData.unit_of_measure;
                document.getElementById('modalSiteLocation').textContent = currentToolData.site_location;
                document.getElementById('modalRemarks').textContent = currentToolData.remarks || 'None';
                
                // *** CALL THE CORRECTED HISTORY FUNCTION ***
                loadTransactionHistory(currentToolData.id);

                toolDetailsModal.show();
            });
        });

        // --- 2. BIND CHECK IN/OUT LISTENERS ---
        toolDetailsModalElement.addEventListener('shown.bs.modal', function () {
            // Ensure listeners are clean and attached when the modal opens
            document.getElementById('btnToolIn').removeEventListener('click', handleToolIn);
            document.getElementById('btnToolOut').removeEventListener('click', handleToolOut);
            document.getElementById('btnEditTool').removeEventListener('click', handleEditTool);

            document.getElementById('btnToolIn').addEventListener('click', handleToolIn);
            document.getElementById('btnToolOut').addEventListener('click', handleToolOut);
            document.getElementById('btnEditTool').addEventListener('click', handleEditTool);
        });

        function handleToolIn() {
            openTransactionModal('IN');
        }

        function handleToolOut() {
            openTransactionModal('OUT');
        }

        function handleEditTool() {
            // Edit logic
            toolDetailsModal.hide();
            document.getElementById('addEditToolModalLabel').textContent = 'Edit Tool: ' + currentToolData.item_code;
            document.getElementById('toolAction').value = 'edit';
            document.getElementById('toolId').value = currentToolData.id;
            document.getElementById('item_code').value = currentToolData.item_code;
            document.getElementById('description').value = currentToolData.description;
            document.getElementById('tool_type').value = currentToolData.tool_scope;
            document.getElementById('unit_of_measure').value = currentToolData.unit_of_measure;
            document.getElementById('brand').value = currentToolData.brand || '';
            document.getElementById('current_stock').value = currentToolData.current_stock;
            document.getElementById('condition').value = currentToolData.condition;
            document.getElementById('site_location').value = currentToolData.site_location;
            document.getElementById('remarks').value = currentToolData.remarks || '';
            addEditToolModal.show();
        }
        
        // --- 3. ADD/EDIT Form Handler ---
        document.getElementById('btnAddNewTool').addEventListener('click', function() {
            document.getElementById('toolForm').reset();
            document.getElementById('addEditToolModalLabel').textContent = 'Add New Tool';
            document.getElementById('toolAction').value = 'add';
            document.getElementById('toolId').value = '';
            document.getElementById('current_stock').value = 1;
            document.getElementById('site_location').value = 'Tool Room'; 
            document.getElementById('condition').value = 'OPERATIONAL'; 
            addEditToolModal.show();
        });

        // Handle Tool Form Submission (for both Add and Edit)
        document.getElementById('toolForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const action = formData.get('action');

            fetch('tool_process.php', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    addEditToolModal.hide();
                    toolDetailsModal.hide(); 
                    setTimeout(() => window.location.href = 'tools_monitoring.php', 1000); 
                } else {
                    showAlert('Server Error: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                showAlert(`An error occurred during ${action} operation. (Check tool_process.php)`, 'danger');
                console.error('Fetch/Processing Error:', error);
            });
        });
        
        // --- 4. Handle Transaction Form Submission (tool_transaction_process.php) ---
        document.getElementById('transactionForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);

            fetch('tool_transaction_process.php', { 
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    transactionModal.hide();
                    setTimeout(() => window.location.href = 'tools_monitoring.php', 1000); 
                } else {
                    showAlert('Transaction Error: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                showAlert('An error occurred during the transaction. (Check **tool_transaction_process.php**)', 'danger');
                console.error('Error:', error);
            });
        });
    });

</script>

</body>
</html>