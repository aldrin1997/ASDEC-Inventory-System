<?php
require 'db_config.php';

$search = $_GET['search'] ?? '';
$params = [];

// Filter for typical vehicle types
$vehicle_types = ['TRUCK', 'VAN', 'SEDAN', 'PICKUP', 'VEHICLE', 'BUS', 'MOTORCYCLE', 'SUV', 'CAR'];
$placeholders = implode(',', array_fill(0, count($vehicle_types), '?'));

$sql = "SELECT * FROM EQUIPMENT WHERE UPPER(item_type) IN ($placeholders)";
$params = $vehicle_types;

if (!empty($search)) {
    $sql .= " AND (unit_no LIKE ? OR item_type LIKE ? OR brand LIKE ? OR plate_number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0 text-primary"><i class="fas fa-truck-pickup me-2"></i>Vehicle Fleet</h2>
        <p class="text-muted">Manage logistics and service vehicles</p>
    </div>
    
    <div class="d-flex gap-2">
        <div class="input-group" style="width: 300px;">
            <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
            <input type="text" id="vehicleSearchInput" class="form-control border-start-0" 
                   placeholder="Search Plate or Unit..." value="<?php echo htmlspecialchars($search); ?>">
            <button class="btn btn-primary" onclick="searchVehicles()">Search</button>
        </div>
        
        <div class="dropdown">
            <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                Category: Vehicles
            </button>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item" href="javascript:void(0)" onclick="loadEquipmentCategory('heavy_equipment')">Heavy Equipment</a></li>
                <li><a class="dropdown-item active" href="#">Vehicles</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Unit / Plate</th>
                    <th>Type</th>
                    <th>Brand & Model</th>
                    <th>Location</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($vehicles)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">No vehicles found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($vehicles as $v): ?>
                        <tr style="cursor: pointer;" onclick='showEquipmentDetails(<?php echo json_encode($v); ?>)'>
                            <td class="ps-4">
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($v['unit_no']); ?></div>
                                <div class="small text-muted"><?php echo htmlspecialchars($v['plate_number'] ?? 'No Plate'); ?></div>
                            </td>
                            <td>
                                <span class="badge bg-info-subtle text-info px-3"><?php echo htmlspecialchars($v['item_type']); ?></span>
                            </td>
                            <td>
                                <div class="fw-semibold"><?php echo htmlspecialchars($v['brand']); ?></div>
                                <div class="small text-muted"><?php echo htmlspecialchars($v['model']); ?></div>
                            </td>
                            <td>
                                <i class="fas fa-map-marker-alt text-danger me-1"></i>
                                <?php echo htmlspecialchars($v['site_location']); ?>
                            </td>
                            <td>
                                <span class="badge rounded-pill bg-success">Operational</span>
                            </td>
                            <td class="text-end pe-4">
                                <button class="btn btn-sm btn-light border"><i class="fas fa-eye"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function searchVehicles() {
    const term = document.getElementById('vehicleSearchInput').value;
    loadEquipmentCategory('vehicles', term);
}   

// Allow "Enter" key to search
document.getElementById('vehicleSearchInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') searchVehicles();
});
</script>