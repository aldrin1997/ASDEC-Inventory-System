<?php
require 'db_config.php';

$category = $_GET['category'] ?? 'heavy_equipment';
$search = $_GET['search'] ?? '';

// Path relative to your htdocs/Inventory_System folder
$img_folder = 'uploads/equioment_images/'; 

$vehicle_types = ['TRUCK', 'VAN', 'SEDAN', 'PICKUP', 'VEHICLE', 'BUS', 'MOTORCYCLE', 'SUV', 'CAR'];

try {
    $where = [];
    $params = [];
    $in_list = "'" . implode("','", $vehicle_types) . "'";

    if ($category === 'heavy_equipment') {
        $where[] = "UPPER(item_type) NOT IN ($in_list)";
    } else {
        $where[] = "UPPER(item_type) IN ($in_list)";
    }

    if (!empty($search)) {
        $where[] = "(unit_no LIKE ? OR brand LIKE ? OR item_type LIKE ?)";
        $s = "%$search%";
        array_push($params, $s, $s, $s);
    }

    $sql = "SELECT * FROM EQUIPMENT WHERE " . implode(" AND ", $where);
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0"><?php echo ($category === 'vehicles' ? 'Vehicles' : 'Heavy Equipment'); ?></h2>
        <div>
            <div class="btn-group me-2">
                <button class="btn btn-outline-primary btn-sm" onclick="loadEquipment('heavy_equipment')">Heavy Eq.</button>
                <button class="btn btn-outline-primary btn-sm" onclick="loadEquipment('vehicles')">Vehicles</button>
            </div>
            <button class="btn btn-success" onclick="openAddForm('<?php echo $category; ?>')">
                <i class="fas fa-plus me-1"></i> Add New
            </button>
        </div>
    </div>

    <div class="input-group mb-4 shadow-sm">
        <input type="text" id="eqSearch" class="form-control" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>">
        <button class="btn btn-primary" onclick="triggerSearch()">Search</button>
    </div>

    <div class="row row-cols-1 row-cols-md-3 g-4">
        <?php foreach ($items as $item): 
            // Look for the image file
            $file_name = $item['item_image']; // Assumes database column is 'item_image'
            $src = $img_folder . $file_name;

            // If file is empty or missing, use a placeholder
            if (empty($file_name) || !file_exists($src)) {
                $src = 'https://via.placeholder.com/400x300?text=No+Image+Found';
            }
        ?>
            <div class="col">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-img-container">
                        <img src="<?php echo $src; ?>" alt="Equipment Image">
                    </div>
                    <div class="card-body">
                        <h5 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($item['unit_no']); ?></h5>
                        <p class="text-muted small mb-2"><?php echo htmlspecialchars($item['item_type']); ?></p>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-secondary small"><?php echo htmlspecialchars($item['brand']); ?></span>
                            <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($item['site_location'] ?? 'N/A'); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
} catch (PDOException $e) { echo "Query failed."; }