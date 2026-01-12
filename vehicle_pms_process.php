<?php
session_start();
// Use the relative path to your config file
require 'db_config.php'; 

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Search Term Handling
$search_term = trim($_GET['search'] ?? '');

// Initialize variables
$vehicle_list = []; // Renamed from equipment_list for clarity
$error_message = ''; 

try {
    if (isset($pdo)) {
        
        // 🛑 Query the VEHICLES table 🛑
        // NOTE: Ensure your VEHICLES table includes a column for current mileage/hour reading 
        // (e.g., 'current_odometer') for accurate PMS calculation.
        $sql = 'SELECT * FROM VEHICLES';
        $params = [];
        $where_clauses = [];
        $order_by = ' ORDER BY brand, model, unit_no';
        
        // Apply Search Filter 
        if (!empty($search_term)) {
            $search_like = '%' . $search_term . '%';
            // Search across relevant VEHICLE columns
            $where_clauses[] = ' (unit_no LIKE ? OR unit_type LIKE ? OR brand LIKE ? OR model LIKE ? OR plate_no LIKE ? OR serial_no LIKE ?)';
            $params = [$search_like, $search_like, $search_like, $search_like, $search_like, $search_like];
        }
        
        // Finalize SQL Query
        if (!empty($where_clauses)) {
            $sql .= ' WHERE ' . implode(' AND ', $where_clauses);
        }
        $sql .= $order_by;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $vehicle_list = $stmt->fetchAll();

    } else {
        $error_message = "Database connection object (\$pdo) was not initialized.";
    }
    
} catch (PDOException $e) {
    // If the VEHICLES table does not exist, provide a helpful error
    if (strpos($e->getMessage(), 'base table or view not found') !== false) {
         $error_message = "Error: The 'VEHICLES' table does not exist. Please run the provided SQL script to create it.";
    } else {
        $error_message = "Error fetching vehicle data: " . $e->getMessage();
    }
}

// Function definitions
if (isset($_SESSION['status_message'])) {
    // Note: It's better to display session messages once in the HTML body
}
function display_data($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Determines the image path (adapted for common vehicles)
 */
function get_vehicle_image_path($unit_type) {
    $type = strtolower(str_replace(' ', '_', $unit_type));
    
    // Check based on type
    if (strpos($type, 'truck') !== false) return 'image/truck.png';
    if (strpos($type, 'van') !== false) return 'image/van.png';
    if (strpos($type, 'pickup') !== false) return 'image/pickup.png';
    return 'image/default_vehicle.png'; // Make sure you have a default_vehicle.png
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
        :root { --primary-green: #005000; --accent-green: #007B37; }
        .bg-primary-green { background-color: var(--primary-green) !important; color: white; }
        .btn-success { background-color: var(--primary-green); border-color: var(--primary-green); }
        .btn-success:hover { background-color: var(--accent-green); border-color: var(--accent-green); }
        .vehicle-card { cursor: pointer; transition: transform 0.2s, box-shadow 0.2s; border-radius: 10px; }
        .vehicle-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15); }
        .vehicle-img { height: 200px; object-fit: cover; border-top-left-radius: 10px; border-top-right-radius: 10px; }
        .modal-body strong { color: var(--primary-green); }
    </style>
</head>
<body>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        
        <div class="d-flex align-items-center">
            <h2 class="text-primary-green me-3"><i class="fas fa-car me-2"></i>Vehicle Inventory</h2>

            <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    Category: 
                    <span class="fw-bold">Vehicles</span>
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="equipment.php<?php echo !empty($search_term) ? '?search=' . urlencode($search_term) : ''; ?>">Heavy Equipment</a></li>
                    <li><a class="dropdown-item active" href="vehicle.php<?php echo !empty($search_term) ? '?search=' . urlencode($search_term) : ''; ?>">Vehicles</a></li>
                </ul>
            </div>
            </div>
        <div>
            <a href="index.php" class="btn btn-secondary me-2"><i class="fas fa-home me-1"></i> Home</a>
            <button class="btn btn-success" id="btnAddNewUnit">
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
                placeholder="Search by Plate No., Unit No., Brand, or Model..." 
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
    
    <?php if (isset($_SESSION['status_message'])): ?>
        <div class="alert alert-info"><?php echo $_SESSION['status_message']; ?></div>
        <?php unset($_SESSION['status_message']); ?>
    <?php endif; ?>

    <?php if (!empty($search_term)): ?>
        <h5 class="text-muted mb-3">
            Showing results for: "<strong><?php echo htmlspecialchars($search_term); ?></strong>" (<?php echo count($vehicle_list); ?> units found)
        </h5>
    <?php endif; ?>

    <div class="row row-cols-1 row-cols-md-3 row-cols-lg-4 g-4">
        <?php if (count($vehicle_list) > 0): ?>
            <?php foreach ($vehicle_list as $vehicle): 
                // Use image_path if available, otherwise use the type function
                $image_src = !empty($vehicle['image_path']) ? 'uploads/vehicle_images/' . display_data($vehicle['image_path']) : get_vehicle_image_path($vehicle['unit_type']);

                // Encode the entire vehicle array for the JavaScript detail function
                $vehicle_json = htmlspecialchars(json_encode($vehicle), ENT_QUOTES, 'UTF-8');
            ?>
                <div class="col">
                    <div class="card h-100 vehicle-card" 
                          onclick="showVehicleDetails(<?php echo $vehicle_json; ?>)">
                        
                        <img src="<?php echo htmlspecialchars($image_src); ?>" 
                              class="card-img-top vehicle-img" 
                              alt="<?php echo display_data($vehicle['unit_type']); ?>">
                        
                        <div class="card-body text-center">
                            <h5 class="card-title text-green fw-bold mb-1">
                                <?php echo display_data($vehicle['unit_no']); ?>
                            </h5>
                            <p class="card-text text-muted mb-0">
                                <i class="fas fa-hashtag me-1"></i><?php echo display_data($vehicle['plate_no']); ?>
                            </p>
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

<div class="modal fade" id="addVehicleModal" tabindex="-1" aria-labelledby="addVehicleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="addVehicleModalLabel"><i class="fas fa-plus me-1"></i> Add New Vehicle</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form action="vehicle_process.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body row g-3">
                    <input type="hidden" name="action" value="add_vehicle">
                    
                    <div class="col-12">
                        <label for="unit_image" class="form-label">Vehicle Image Upload</label>
                        <input type="file" class="form-control" id="unit_image" name="unit_image" accept=".jpg,.jpeg,.png,.gif">
                    </div>

                    <hr class="mt-0">
                    
                    <div class="col-md-4">
                        <label for="unit_no" class="form-label">Unit No. (e.g., V-01) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="unit_no" name="unit_no" required>
                    </div>
                    <div class="col-md-4">
                        <label for="plate_no" class="form-label">Plate No. (Unique) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="plate_no" name="plate_no" required>
                    </div>
                    <div class="col-md-4">
                        <label for="unit_type" class="form-label">Vehicle Type (e.g., TRUCK) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="unit_type" name="unit_type" required>
                    </div>
                    
                    <div class="col-md-4">
                        <label for="brand" class="form-label">Brand</label>
                        <input type="text" class="form-control" id="brand" name="brand">
                    </div>
                    <div class="col-md-4">
                        <label for="model" class="form-label">Model</label>
                        <input type="text" class="form-control" id="model" name="model">
                    </div>
                    <div class="col-md-4">
                        <label for="serial_no" class="form-label">Serial No.</label>
                        <input type="text" class="form-control" id="serial_no" name="serial_no">
                    </div>

                    <div class="col-md-4">
                        <label for="date_purchase" class="form-label">Date of Purchase</label>
                        <input type="date" class="form-control" id="date_purchase" name="date_purchase">
                    </div>
                    <div class="col-md-4">
                        <label for="amount" class="form-label">Purchase Amount</label>
                        <div class="input-group">
                            <span class="input-group-text">₱</span> <input type="number" step="0.01" class="form-control" id="amount" name="amount">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="supplier" class="form-label">Supplier</label>
                        <input type="text" class="form-control" id="supplier" name="supplier">
                    </div>
                    
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save me-1"></i> Save Vehicle</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="detailsModal" tabindex="-1" aria-labelledby="detailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary-green">
                <h5 class="modal-title" id="detailsModalLabel" style="color: white;">Vehicle Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="vehicleDetailsContent">
                </div>
                
                <hr>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-3">
                    <button class="btn btn-sm btn-outline-success" id="btnManagePmsLog">
                        <i class="fas fa-wrench me-1"></i> Manage PMS Logs
                    </button>
                    
                    <button class="btn btn-sm btn-outline-primary" onclick="alert('Linking to Registration/Insurance Records.')">
                        <i class="fas fa-file-invoice me-1"></i> View Documents
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="alert('Linking to Edit/Delete functionality for this vehicle.')">
                        <i class="fas fa-edit me-1"></i> Edit Vehicle
                    </button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="pmsLogModal" tabindex="-1" aria-labelledby="pmsLogModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="pmsLogModalLabel">Manage PMS Logs for: <span id="pmsUnitLabel"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form id="addPmsLogForm" action="vehicle_pms_process.php" method="POST">
                <div class="modal-body">
                    <div id="pmsScrollArea" style="max-height: 60vh; overflow-y: auto; padding-right: 15px;"> 
                        <input type="hidden" name="action" value="add_pms_log">
                        <input type="hidden" name="unit_type" id="pmsUnitType" value="Vehicle">
                        <input type="hidden" name="unit_ref_id" id="formUnitRefId"> <h6 class="text-primary-green">Add New PMS Record</h6>

                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label for="log_date" class="form-label">Date of PMS <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="log_date" name="pms_date" required>
                            </div>
                            
                            <div class="col-md-4">
                                <label for="pms_type" class="form-label">Type of Service</label>
                                <select class="form-select" id="pms_type" name="pms_type" required>
                                    <option value="">Select Service Type</option>
                                    <option value="PMS">Preventive Maintenance Service</option>
                                    <option value="Repair">Major Repair/Overhaul</option>
                                    <option value="Tire">Tire Change/Repair</option>
                                    <option value="Oil">Oil Change/Fluid Check</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            
                            <div class="col-md-4">
                                <label for="current_km_hr" class="form-label">Mileage/Hour Reading</label>
                                <input type="number" step="0.01" class="form-control" id="current_km_hr" name="mileage_hour" placeholder="e.g., 5000">
                            </div>
                            
                            <div class="col-md-4">
                                <label for="pms_cost" class="form-label">Total Cost (₱)</label>
                                <input type="number" step="0.01" class="form-control" id="pms_cost" name="cost" placeholder="e.g., 150.00">
                            </div>

                            <div class="col-md-8">
                                <label for="vendor" class="form-label">Service Vendor/Mechanic</label>
                                <input type="text" class="form-control" id="vendor" name="vendor">
                            </div>

                            <div class="col-12">
                                <label for="description" class="form-label">Description of Work Done <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="description" name="description" rows="3" required placeholder="e.g., Engine oil changed, filter replaced, 50-point inspection completed."></textarea>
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
                    </div> 
                </div> 
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success"><i class="fas fa-plus me-1"></i> Add Log</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </form>
        </div> 
    </div> 
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>

<script>
    // 1. Declare global variables for modal instances
    let detailsModalInstance = null;
    let pmsLogModalInstance = null;
    let addUnitModalInstance = null; 
    let currentVehicleData = {}; 

    /**
     * Helper function for currency formatting. 
     * Uses Philippine Peso (PHP) and 'en-PH' locale.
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
    
    // NEW HELPER FUNCTION: Format mileage/hour reading
    function formatMileage(reading) {
        if (reading === null || reading === undefined || reading === "") {
            return 'N/A';
        }
        // Format with thousands separator and append 'km' or 'hr' (defaulting to km for vehicles)
        return new Intl.NumberFormat().format(reading) + ' km';
    }
    
    // Helper function for image path (Kept for completeness)
    function get_vehicle_image_path_js(unit_type) {
         const type = unit_type.toLowerCase().replace(' ', '_');
         if (type.includes('truck')) return 'image/truck.png';
         if (type.includes('van')) return 'image/van.png';
         if (type.includes('pickup')) return 'image/pickup.png';
         return 'image/default_vehicle.png';
    }

    /**
     * Called when clicking a vehicle card. Populates details and shows #detailsModal.
     */
    function showVehicleDetails(data) {
        currentVehicleData = data; 
        
        const contentDiv = document.getElementById('vehicleDetailsContent');
        const imagePath = data.image_path ? 'uploads/vehicle_images/' + data.image_path : get_vehicle_image_path_js(data.unit_type);

        // --- NEXT PMS CALCULATION LOGIC ---
        // 1. Define the standard PMS interval (e.g., every 5,000 units/km)
        const PMS_INTERVAL = 5000; 
        
        // 2. Get the current odometer reading. 
        // IMPORTANT: Replace 'current_odometer' with the actual column name from your database 
        // if it's different. Using 45000 as a temporary placeholder if the field is empty or missing.
        const currentReading = parseFloat(data.current_odometer || 45000); 
        
        // 3. Calculate the Next PMS Schedule
        // This calculates the next nearest multiple of the interval that is greater than the current reading.
        let nextPmsMileage = Math.ceil(currentReading / PMS_INTERVAL) * PMS_INTERVAL;

        // Fallback check (shouldn't be needed with Math.ceil but safer)
        if (nextPmsMileage <= currentReading) {
             nextPmsMileage += PMS_INTERVAL;
        }

        const nextPmsText = nextPmsMileage ? formatMileage(nextPmsMileage) : 'Interval not set';
        // --- END CALCULATION LOGIC ---

        // Populate the content dynamically (using VEHICLE fields)
        contentDiv.innerHTML = `
            <div class="row mb-4">
                <div class="col-12 text-center">
                    <img src="${imagePath}" alt="${data.unit_type}" style="width: 100px; height: 100px; object-fit: cover; border-radius: 50%; margin-bottom: 15px;">
                    <h4 class="text-green fw-bold">${data.unit_no} - ${data.unit_type}</h4>
                    <p class="text-muted">${data.brand || 'N/A'} ${data.model || 'N/A'} (S/N: ${data.serial_no || 'N/A'})</p>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Plate No:</strong> ${data.plate_no || 'N/A'}</p>
                    <p><strong>Brand:</strong> ${data.brand || 'N/A'}</p>
                    <p><strong>Model:</strong> ${data.model || 'N/A'}</p>
                    <p><strong>Chassis No:</strong> ${data.chassis_no || 'N/A'}</p>
                </div>
                <div class="col-md-6">
                    <p><strong>Purchase Date:</strong> ${data.date_purchase || 'N/A'}</p>
                    <p><strong>Purchase Amount:</strong> <span class="fw-bold text-danger">${formatCurrency(data.amount)}</span></p>
                    <p><strong>Current Reading:</strong> <strong>${formatMileage(currentReading)}</strong></p>
                    <p><strong>Next PMS Schedule:</strong> <span class="badge bg-warning text-dark fs-6">${nextPmsText}</span></p>
                </div>
            </div>
        `;

        document.getElementById('detailsModalLabel').textContent = `${data.unit_no} Details`;
        
        if (detailsModalInstance) {
            detailsModalInstance.show(); 
        }
    }
    
    /**
     * Opens the main PMS Log modal (#pmsLogModal), sets unit data, and triggers history load.
     */
    function openPmsLogManager(unitId, unitNo, unitType) {
        
        // Close the Details Modal first
        if (detailsModalInstance) {
            detailsModalInstance.hide();
        }

        // Set the Modal Title and Hidden Inputs
        document.getElementById('pmsUnitLabel').textContent = unitNo;
        
        // Hidden inputs in the modal body for AJAX and form submission
        // FIXED: Using 'formUnitRefId' to match the updated HTML name 'unit_ref_id'
        document.getElementById('formUnitRefId').value = unitId; 
        document.getElementById('pmsUnitType').value = unitType;

        // Load History via AJAX
        loadPmsHistory(unitId, unitType);
        
        // Show the main PMS Log Modal
        if (pmsLogModalInstance) {
            pmsLogModalInstance.show();
        }
    }

    /**
     * Function to fetch and display PMS history via AJAX. (Required for the PMS modal content)
     */
    function loadPmsHistory(unitId, unitType) {
        const displayArea = document.getElementById('pmsHistoryDisplay');
        displayArea.innerHTML = '<p class="text-info"><i class="fas fa-spinner fa-spin"></i> Loading history...</p>';

        fetch('pms_fetch_history.php?unit_id=' + unitId + '&unit_type=' + unitType)
            .then(response => {
                if (!response.ok) throw new Error('Network response was not ok');
                return response.text();
            })
            .then(html => {
                displayArea.innerHTML = html;
            })
            .catch(error => {
                displayArea.innerHTML = '<p class="alert alert-danger">Error loading history. Check network or server logs.</p>';
                console.error('Error fetching PMS history:', error);
            });
    }

    /**
     * DOMContentLoaded Listener to instantiate all modals and bind the PMS button logic.
     */
    document.addEventListener('DOMContentLoaded', function () {
        // 1. Details Modal
        const detailsModalEl = document.getElementById('detailsModal');
        detailsModalInstance = detailsModalEl ? new bootstrap.Modal(detailsModalEl) : null;
        
        // 2. Add New Unit Modal
        const addUnitModalElement = document.getElementById('addVehicleModal');
        addUnitModalInstance = addUnitModalElement ? new bootstrap.Modal(addUnitModalElement) : null;
        
        // 3. PMS Log Modal (The big one with history/forms)
        const pmsLogModalElement = document.getElementById('pmsLogModal');
        pmsLogModalInstance = pmsLogModalElement ? new bootstrap.Modal(pmsLogModalElement) : null;
        
        // 4. Bind "Add New Unit" button
        const addUnitButton = document.getElementById('btnAddNewUnit');
        if (addUnitButton && addUnitModalInstance) {
            addUnitButton.addEventListener('click', function() {
                addUnitModalInstance.show();
            });
        }
        
        // 5. Bind "Manage PMS Logs" button inside the details modal
        const managePmsBtn = document.getElementById('btnManagePmsLog');
        if (managePmsBtn) {
            managePmsBtn.addEventListener('click', function() {
                
                // Check if data is loaded
                if (currentVehicleData && currentVehicleData.unit_no) {
                    
                    // Use 'id' for the database ID, falling back to 'unit_no' if the 'id' field is undefined/null.
                    const unitDbId = currentVehicleData.id || currentVehicleData.unit_no;
                    
                    // Call the function to open the PMS log modal
                    openPmsLogManager(unitDbId, currentVehicleData.unit_no, 'Vehicle');
                } else {
                    alert("Please select a vehicle card first to view its details.");
                }
            });
        }
    });

</script>

</body>
</html>