<?php
session_start();
require 'db_config.php'; 

// --- AUTH & PROFILE LOGIC ---
$is_logged_in = isset($_SESSION['user_id']); 
$upload_dir = 'uploads/profile_pictures/'; 
$username = $_SESSION['username'] ?? 'User';
$user_role = ''; // Default role
$display_src = "";    // Start empty to force the logic to find the file

if (!$is_logged_in) { header('Location: login.php'); exit; }

$is_db_connected = isset($pdo) && $pdo instanceof PDO;
if ($is_db_connected) {
    try {
        // 1. Fetch with role included
        $stmt = $pdo->prepare("SELECT username, profile_picture FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]); 
        
        // 2. Use FETCH_ASSOC to match user_dashboard.php logic
        $user = $stmt->fetch(PDO::FETCH_ASSOC); 
        
        if ($user) {
            $username = $user['username'];
            $user_role = $user['role'] ?? 'guest';
            
            // 3. Construct the absolute path for the server to check
            $full_path = __DIR__ . DIRECTORY_SEPARATOR . $upload_dir . $user['profile_picture'];
            
            // 4. Verification logic
            if (!empty($user['profile_picture']) && file_exists($full_path)) {
                $display_src = $upload_dir . $user['profile_picture'];
            }
        }
    } catch (PDOException $e) { error_log($e->getMessage()); }
}

// --- FETCH EQUIPMENT & VEHICLES FOR DROPDOWN ---
$unit_options = [];
if ($is_db_connected) {
    try {
        $units = $pdo->query("
            (SELECT unit_no, brand, model, 'Equipment' as category FROM equipment)
            UNION
            (SELECT unit_no, brand, model, 'Vehicle' as category FROM vehicles)
            ORDER BY unit_no ASC
        ")->fetchAll();
    } catch (PDOException $e) { error_log($e->getMessage()); }
}

// --- FETCH MAINTENANCE LISTS ---
$pending_maintenance = [];
$completed_maintenance = [];

if ($is_db_connected) {
    try {
        // We use LEFT JOIN so tasks show up even if they don't have a linked Repair Request
        $sql = "SELECT m.*, 
                       r.series_no, r.asset_type, r.subject, r.project_name, 
                       r.project_location, r.date_needed, r.model, r.brand, 
                       r.serial_no, r.odometer, r.operator_name, r.driver_name,
                       r.unit_images, r.damage_images, r.status as request_status,
                       u.username as prepared_by_name
                FROM maintenance_schedule m
                LEFT JOIN repair_requests r ON m.repair_request_id = r.id 
                LEFT JOIN users u ON r.user_id = u.id
                WHERE m.status = 'Pending' 
                ORDER BY m.scheduled_date ASC";
        
        // Update this line to select all columns (which includes request_id)

        // Completed tasks
        $completed_maintenance = $pdo->query("SELECT * FROM maintenance_schedule WHERE status = 'Completed' ORDER BY completed_date DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { 
        error_log($e->getMessage()); 
        // Fallback: If the JOIN fails because repair_request_id doesn't exist yet
        $pending_maintenance = $pdo->query("SELECT * FROM maintenance_schedule WHERE status = 'Pending'")->fetchAll(PDO::FETCH_ASSOC);
    }
}
// --- FETCH SERVICE REPORTS (Completed Repairs) ---
$service_reports = [];
if ($is_db_connected) {
    try {
        $sql_reports = "SELECT m.*, r.series_no, r.asset_type, r.project_name 
                        FROM maintenance_schedule m
                        INNER JOIN repair_requests r ON m.repair_request_id = r.id 
                        WHERE m.status = 'Completed' 
                        ORDER BY m.completed_date DESC LIMIT 10";
        $service_reports = $pdo->query($sql_reports)->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { 
        error_log("Service Report Error: " . $e->getMessage()); 
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance Scheduler | Fleet Management</title>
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
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .btn-teal { background-color: var(--primary-teal); color: white; border: none; }
        .btn-teal:hover { background-color: var(--hover-teal); color: white; }
        .badge-low { background-color: #e2e8f0; color: #475569; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="#"><img src="image/LOGO.png" height="35"></a>
        <div class="ms-auto d-flex align-items-center">
            <div class="text-end me-3 d-none d-md-block">
                <p class="mb-0 fw-bold small"><?php echo htmlspecialchars($username); ?></p>
                <p class="mb-0 text-muted small" style="font-size: 0.75rem;"><?php echo ucwords($user_role); ?></p>
            </div>
            <img src="<?php echo $display_src; ?>" class="navbar-profile-pic">
        </div>
    </div>
</nav>

<div class="d-flex">
    <div id="sidebar-menu" class="pt-4">
        <ul class="nav flex-column">
            <li class="nav-item"><a href="user_dashboard.php" class="nav-link"><i class="fas fa-th-large me-2"></i> Dashboard</a></li>
            <li class="nav-item"><a href="equipment.php" class="nav-link"><i class="fas fa-tools me-2"></i> Equipment</a></li>
            <li class="nav-item"><a href="materials.php" class="nav-link"><i class="fas fa-boxes me-2"></i> Materials</a></li>
            <li class="nav-item"><a href="repair_requests.php" class="nav-link"><i class="fas fa-clipboard-list me-2"></i> Repair Requests</a></li>
            <li class="nav-item"><a href="maintenance.php" class="nav-link active"><i class="fas fa-wrench me-2"></i> Maintenance</a></li>
            <li class="nav-item"><a href="renewals.php" class="nav-link"><i class="fas fa-file-contract me-2"></i> Renewals</a></li>
            <li class="nav-item mt-5"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
        </ul>
    </div>

    <main class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold m-0">Maintenance Scheduler</h4>
            <button class="btn btn-teal" data-bs-toggle="modal" data-bs-target="#addMaintenanceModal">
                <i class="fas fa-plus me-2"></i>Schedule Maintenance
            </button>
        </div>

        <div class="card mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="m-0 fw-bold text-teal">Upcoming / Pending Tasks</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light small">
                            <tr>
                                <th class="ps-4">Unit No.</th>
                                <th>Type</th>
                                <th>Due Date</th>
                                <th>Priority</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($pending_maintenance)): ?>
                                <tr><td colspan="5" class="text-center py-4 text-muted">No pending maintenance scheduled.</td></tr>
                            <?php else: foreach($pending_maintenance as $row): ?>
                                <tr>
                                    <td class="ps-4 fw-bold"><?php echo htmlspecialchars($row['unit_no']); ?></td>
                                    <td><?php echo htmlspecialchars($row['maintenance_type']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($row['scheduled_date'])); ?></td>
                                    <td>
                                        <?php 
                                        // Priority Fallback Logic to prevent undefined key error
                                        $priority = $row['priority'] ?? 'Medium'; 
                                        $badge_class = 'bg-info'; 

                                        if ($priority == 'High') {
                                            $badge_class = 'bg-danger';
                                        } elseif ($priority == 'Medium') {
                                            $badge_class = 'bg-warning text-dark';
                                        }
                                        ?>
                                        <span class="badge rounded-pill <?php echo $badge_class; ?>">
                                            <?php echo htmlspecialchars($priority); ?>
                                        </span>
<td class="text-center">
    <?php if (!empty($row['series_no'])): ?>
        <button class="btn btn-sm btn-outline-primary view-btn" 
                data-info='<?= json_encode($row) ?>'>
            <i class="fas fa-eye me-1"></i>View VRR
        </button>
    <?php else: ?>
        <span class="badge badge-low">No Linked VRR</span>
    <?php endif; ?>
    
    <button class="btn btn-sm btn-outline-success" 
            onclick="confirmCompletion(<?php echo $row['id']; ?>, '<?php echo $row['unit_no']; ?>')">
        <i class="fas fa-check me-1"></i>Done
    </button>
</td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="m-0 fw-bold text-muted">Recent Maintenance History</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="bg-light small">
                            <tr>
                                <th class="ps-4">Unit No.</th>
                                <th>Type</th>
                                <th>Completed On</th>
                                <th>Cost</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($completed_maintenance)): ?>
                                <tr><td colspan="5" class="text-center py-3 text-muted">No records found.</td></tr>
                            <?php else: foreach($completed_maintenance as $row): ?>
                                <tr class="text-muted">
                                    <td class="ps-4 small"><?php echo htmlspecialchars($row['unit_no']); ?></td>
                                    <td class="small"><?php echo htmlspecialchars($row['maintenance_type']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($row['completed_date'])); ?></td>
                                    <td class="small">₱<?php echo number_format($row['cost'] ?? 0, 2); ?></td>
                                    <td class="small text-truncate" style="max-width: 200px;"><?php echo htmlspecialchars($row['notes'] ?? ''); ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="card shadow-sm mt-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 fw-bold text-primary"><i class="fas fa-file-contract me-2"></i>Unit Service Reports</h6>
        <span class="badge bg-primary">Completed Repairs</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light small">
                    <tr>
                        <th class="ps-4">Series No.</th>
                        <th>Unit No.</th>
                        <th>Project</th>
                        <th>Completion Date</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($service_reports)): ?>
                        <tr><td colspan="5" class="text-center py-4 text-muted">No service reports available.</td></tr>
                    <?php else: foreach($service_reports as $report): ?>
                        <tr>
                            <td class="ps-4 fw-bold text-danger"><?php echo htmlspecialchars($report['series_no']); ?></td>
                            <td><?php echo htmlspecialchars($report['unit_no']); ?></td>
                            <td><?php echo htmlspecialchars($report['project_name'] ?? 'N/A'); ?></td>
                            <td><?php echo date('M d, Y', strtotime($report['completed_date'])); ?></td>
                            <td class="text-center">
                                <a href="service_report.php?id=<?php echo $report['repair_request_id']; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-print me-1"></i> Generate Report
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
        
    </main>
    <div class="modal fade" id="addMaintenanceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 15px; border: none;">
            <div class="modal-header border-0 pt-4 px-4">
                <h5 class="modal-title fw-bold text-teal">Schedule Maintenance</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="maintenance_process.php" method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="schedule_maintenance">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Select Unit (Equipment/Vehicle)</label>
                        <select name="unit_no" class="form-select" required>
                            <option value="">-- Choose Unit --</option>
                            <?php foreach ($units as $u): ?>
                                <option value="<?php echo htmlspecialchars($u['unit_no']); ?>">
                                    <?php echo htmlspecialchars($u['unit_no'] . " - " . $u['brand'] . " " . $u['model']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Maintenance Type</label>
                        <select name="maintenance_type" class="form-select" required>
                            <option value="Change Oil">Change Oil</option>
                            <option value="Tire Rotation">Tire Rotation</option>
                            <option value="Brake Inspection">Brake Inspection</option>
                            <option value="General Checkup">General Checkup</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-bold">Scheduled Date</label>
                            <input type="date" name="scheduled_date" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-bold">Priority</label>
                            <select name="priority" class="form-select">
                                <option value="Low">Low</option>
                                <option value="Medium" selected>Medium</option>
                                <option value="High">High</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pb-4 px-4">
                    <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-teal px-4">Save Schedule</button>
                </div>
            </form>
        </div>
    </div>
</div>
</div>
<div class="modal fade" id="viewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0">
            <div class="modal-header" id="modalHeaderColor">
                <h5 class="modal-title text-uppercase fw-bold" id="viewModalLabel">Maintenance Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0" id="modal_content"></div>
            <div class="modal-footer bg-light d-print-none">
                <button type="button" class="btn btn-dark" onclick="printForm()">
                    <i class="fas fa-print me-2"></i>Print Form
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="completeMaintenanceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border-radius: 15px; border: none;">
            <div class="modal-header border-0 pt-4 px-4">
                <h5 class="modal-title fw-bold text-success">Finalize Service Report</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="complete_maintenance.php" method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="task_id" id="complete_task_id">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-bold">Unit Number</label>
                            <input type="text" id="display_unit_no" class="form-control bg-light" readonly>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-bold">Completion Date</label>
                            <input type="date" name="completed_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Mechanic / Technician Name</label>
                        <input type="text" name="mechanic" class="form-control" placeholder="Enter name of person who performed the work" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Work Performed / Notes</label>
                        <textarea name="notes" class="form-control" rows="4" placeholder="Describe the repairs and parts replaced..." required></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-bold">Maintenance Cost (₱)</label>
                            <input type="number" step="0.01" name="cost" class="form-control" placeholder="0.00" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-bold">Current Odometer/Hour Reading</label>
                            <input type="number" step="0.1" name="km_hr_reading" class="form-control" placeholder="Current reading" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pb-4 px-4">
                    <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4 text-white">Finalize & Move to History</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script>
function confirmCompletion(taskId, unitNo) {
    // Populate the modal fields
    document.getElementById('complete_task_id').value = taskId;
    document.getElementById('display_unit_no').value = unitNo;
    
    // Show the modal
    const completeModal = new bootstrap.Modal(document.getElementById('completeMaintenanceModal'));
    completeModal.show();
}
$(document).ready(function() {
    $(document).on('click', '.view-btn', function() {
        const data = $(this).data('info');
        if (!data) return;

        const isEquipment = (data.asset_type === 'Equipment');
        const header = $('#modalHeaderColor');
        
        // Match header styling from repair_requests.php
        if (isEquipment) {
            $('#viewModalLabel').text('EQUIPMENT REPAIR REQUEST ARCHIVE');
            header.removeClass('bg-warning text-dark').addClass('bg-primary text-white');
        } else {
            $('#viewModalLabel').text('VEHICLE REPAIR REQUEST ARCHIVE');
            header.removeClass('bg-primary text-white').addClass('bg-warning text-dark');
        }

        // Professional Template from repair_requests.php
        document.getElementById('modal_content').innerHTML = `
            <div id="printableArea" class="p-4 bg-white mx-auto" style="color: #000; font-family: Arial, sans-serif;">
                <div class="d-flex align-items-center mb-2 pb-2 border-bottom border-dark">
                    <div style="flex: 0 0 100px;"><img src="image/LOGO.png" style="width: 90px;"></div>
                    <div class="text-center flex-grow-1">
                        <h5 class="fw-bold mb-0">ASDEC BUILDERS CORPORATION</h5>
                        <p class="small mb-0">225 BANLAT ROAD, TANDANG SORA QC.</p>
                        <p style="font-size: 0.65rem;" class="mb-0">Tel No. 7006-7314 | Email: asdecbuilders@yahoo.com</p>
                    </div>
                    <div class="text-end" style="flex: 0 0 180px;">
                        <div class="fw-bold small">Series Number:<br>
                        <span class="text-danger" style="font-size: 1.1rem;">${data.series_no}</span></div>
                    </div>
                </div>

                <div class="${isEquipment ? 'bg-primary text-white' : 'bg-warning text-dark'} text-center fw-bold py-1 border border-dark mb-2 text-uppercase">
                    ${isEquipment ? 'Equipment' : 'Vehicle'} Repair Request (Archive)
                </div>

                <table class="table table-bordered border-dark table-sm mb-2 small">
                    <tr>
                        <td class="bg-light fw-bold" style="width:15%">SUBJECT:</td>
                        <td class="fw-bold text-danger text-uppercase">${data.subject || 'REPAIR AND REPLACEMENT PARTS'}</td>
                    </tr>
                </table>

                <div class="bg-light border border-dark border-bottom-0 text-center fw-bold py-1 small">LOCATION DETAILS</div>
                <table class="table table-bordered border-dark table-sm mb-2 small">
                    <tr>
                        <td class="bg-light fw-bold w-20">Project Name:</td><td>${data.project_name || 'N/A'}</td>
                        <td class="bg-light fw-bold w-20">Date Request:</td><td>${data.date_request}</td>
                    </tr>
                    <tr>
                        <td class="bg-light fw-bold">Location:</td><td>${data.project_location || data.location || 'N/A'}</td>
                        <td class="bg-light fw-bold">Date Needed:</td><td>${data.date_needed || 'N/A'}</td>
                    </tr>
                </table>

                <div class="bg-light border border-dark border-bottom-0 text-center fw-bold py-1 small">${isEquipment ? 'EQUIPMENT' : 'VEHICLE'} DETAILS</div>
                <table class="table table-bordered border-dark table-sm mb-2 small">
                    <tr>
                        <td class="bg-light fw-bold w-15">Unit No:</td><td class="fw-bold">${isEquipment ? data.vehicle_id : data.unit_no}</td>
                        <td class="bg-light w-15">Model:</td><td>${data.model || 'N/A'}</td>
                        <td class="bg-light w-15">Brand:</td><td>${data.brand || 'N/A'}</td>
                    </tr>
                    <tr>
                        <td class="bg-light">Serial No:</td><td>${data.serial_no || 'N/A'}</td>
                        <td class="bg-light">Reading:</td><td>${data.odometer} ${isEquipment ? 'Hrs' : 'KM'}</td>
                        <td class="bg-light">${isEquipment ? 'Operator:' : 'Driver:'}</td><td>${data.operator_name || data.driver_name || 'N/A'}</td>
                    </tr>
                </table>

                <div class="bg-light border border-dark border-bottom-0 text-center fw-bold py-1 small">LIST OF PARTS TO REPAIR/REPLACE</div>
                <table class="table table-bordered border-dark table-sm mb-3 text-center small">
                    <thead><tr class="bg-light"><th>Qty</th><th>Item Description</th><th>Reason</th></tr></thead>
                    <tbody id="modal_parts_body"><tr><td colspan="3">Loading items...</td></tr></tbody>
                </table>

                <div class="row g-1 mb-4">
                    <div class="col-6">
                        <div class="bg-light border border-dark text-center fw-bold py-1 small">UNIT PHOTOS</div>
                        <div id="modal_unit_imgs" class="d-flex gap-1 flex-wrap border border-dark p-2" style="min-height: 80px;"></div>
                    </div>
                    <div class="col-6">
                        <div class="bg-light border border-dark text-center fw-bold py-1 small">DAMAGE PHOTOS</div>
                        <div id="modal_dmg_imgs" class="d-flex gap-1 flex-wrap border border-dark p-2" style="min-height: 80px;"></div>
                    </div>
                </div>

                ${data.status === 'Rejected' ? `
                    <div class="alert alert-danger mb-4">
                        <strong>Reason for Denial:</strong> ${data.rejection_reason || 'No reason provided.'}
                    </div>
                ` : ''}

                <div class="row mt-5 text-center small signatory-row">
                    <div class="col-4">
                        <div class="border-bottom border-dark mx-auto w-75 fw-bold text-uppercase">${data.prepared_by_name || 'Requester'}</div>
                        <div class="fw-bold mt-1">Prepared By:</div>
                    </div>
                    <div class="col-4">
                        <div class="border-bottom border-dark mx-auto w-75 fw-bold text-uppercase">${data.noted_by || ''}</div>
                        <div class="fw-bold mt-1">Noted By:</div>
                    </div>
                    <div class="col-4">
                        <div class="border-bottom border-dark mx-auto w-75 fw-bold text-uppercase text-success">${data.status === 'Approved' ? 'APPROVED' : '&nbsp;'}</div>
                        <div class="fw-bold mt-1">Status:</div>
                    </div>
                </div>
            </div>
        `;

        // Fetch Dynamic Rows (Parts)
        fetch(`get_request_items.php?id=${data.id}`)
            .then(res => res.json())
            .then(items => {
                const tbody = document.getElementById('modal_parts_body');
                tbody.innerHTML = '';
                if(items.length > 0) {
                    items.forEach(i => {
                        tbody.innerHTML += `<tr><td>${i.qty}</td><td class="text-start ps-2">${i.item}</td><td class="text-start ps-2">${i.reason}</td></tr>`;
                    });
                } else {
                    tbody.innerHTML = '<tr><td colspan="3">No parts listed.</td></tr>';
                }
            });

        // Image Rendering logic from repair_requests.php
        const renderImgs = (json, containerId) => {
            const container = document.getElementById(containerId);
            try {
                const paths = (typeof json === 'string') ? JSON.parse(json) : json;
                if(paths && Array.isArray(paths) && paths.length > 0) {
                    paths.forEach(p => {
                        container.innerHTML += `<img src="${p}" style="width:70px; height:70px; object-fit:cover; border:1px solid #ddd;">`;
                    });
                } else { throw new Error(); }
            } catch(e) { container.innerHTML = '<span class="text-muted small p-2">No photos.</span>'; }
        };

        renderImgs(data.unit_images, 'modal_unit_imgs');
        renderImgs(data.damage_images, 'modal_dmg_imgs');

        const viewModal = new bootstrap.Modal(document.getElementById('viewModal'));
        viewModal.show();
    });
});
</script>
</body>
</html>