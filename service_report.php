<?php
session_start();
require 'db_config.php';

// Check if an ID is provided
if (!isset($_GET['id'])) {
    die("Error: No Request ID provided.");
}

$request_id = $_GET['id'];

try {
    // Fetch data using your specific column request_id from maintenance_schedule 
    // or directly from repair_requests
    $stmt = $pdo->prepare("SELECT r.*, u.username as prepared_by_name 
                            FROM repair_requests r
                            LEFT JOIN users u ON r.user_id = u.id
                            WHERE r.id = ?");
    $stmt->execute([$request_id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$data) {
        die("Error: Request record not found.");
    }

    // Fetch the list of parts
    $stmt_items = $pdo->prepare("SELECT * FROM repair_items WHERE request_id = ?");
    $stmt_items->execute([$request_id]);
    $items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Unit Repair Request - <?= htmlspecialchars($data['series_no']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <style>
        body { background-color: #f8f9fa; font-family: Arial, sans-serif; font-size: 12px; }
        .document-container { 
            width: 8.5in; 
            margin: 20px auto; 
            background: #fff; 
            padding: 40px; 
            border: 1px solid #ccc;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .header-logo { width: 120px; }
        .series-no { color: #d9534f; font-size: 1.1rem; font-weight: bold; }
        .section-header { 
            background-color: #BDD7EE; 
            border: 1px solid #000; 
            font-weight: bold; 
            text-align: center; 
            padding: 4px;
            text-transform: uppercase;
        }
        .table-bordered-dark { border: 1px solid #000; }
        .table-bordered-dark td, .table-bordered-dark th { border: 1px solid #000 !important; padding: 4px 8px; }
        .label-cell { background-color: #f2f2f2; width: 15%; font-weight: bold; }
        .photo-box { border: 1px solid #000; height: 180px; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .photo-box img { width: 100%; height: 100%; object-fit: cover; }
        .signature-line { border-top: 1px solid #000; width: 80%; margin: 40px auto 5px auto; font-weight: bold; }

        @media print {
            body { background: none; margin: 0; }
            .document-container { border: none; box-shadow: none; width: 100%; margin: 0; padding: 20px; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>

<div class="no-print text-center my-3">
    <button class="btn btn-primary px-4" onclick="window.print()">Print Form</button>
    <a href="maintenance.php" class="btn btn-secondary px-4">Back</a>
</div>

<div class="document-container">
    <div class="d-flex align-items-center mb-3">
        <img src="image/LOGO.png" class="header-logo" alt="Logo">
        <div class="text-center flex-grow-1">
            <h4 class="fw-bold mb-0">ASDEC BUILDERS CORPORATION</h4>
            <p class="mb-0">225 BANLAT ROAD, TANDANG SORA QC.</p>
            <p class="mb-0" style="font-size: 0.75rem;">Tel No. 7006-7314 | Email: asdecbuilders@yahoo.com</p>
        </div>
        <div class="text-end">
            <div class="series-no"><?= htmlspecialchars($data['series_no']) ?></div>
            <div class="fw-bold border-top border-dark mt-1">Series Number:</div>
        </div>
    </div>

    <div class="section-header mb-2" style="font-size: 1.3rem; letter-spacing: 2px;">Unit Repair Request</div>

    <table class="table table-bordered-dark mb-3">
        <tr>
            <td class="label-cell">SUBJECT:</td>
            <td class="text-danger fw-bold"><?= strtoupper(htmlspecialchars($data['subject'] ?? 'REPAIR AND REPLACEMENT PARTS')) ?></td>
        </tr>
    </table>

    <div class="section-header small">Location Details</div>
    <table class="table table-bordered-dark mb-3">
        <tr>
            <td class="label-cell">Project Name:</td><td><?= htmlspecialchars($data['project_name']) ?></td>
            <td class="label-cell">Date Request:</td><td><?= date('F d, Y', strtotime($data['date_request'])) ?></td>
        </tr>
        <tr>
            <td class="label-cell">Project Location:</td><td><?= htmlspecialchars($data['project_location']) ?></td>
            <td class="label-cell">Date Needed:</td><td><?= htmlspecialchars($data['date_needed']) ?></td>
        </tr>
    </table>

    <div class="section-header small">Vehicle Details</div>
    <div class="d-flex justify-content-center gap-4 py-1 border border-dark border-bottom-0">
        <div><input type="checkbox" <?= $data['asset_type'] == 'Equipment' ? 'checked' : '' ?>> EQUIPMENT</div>
        <div><input type="checkbox" <?= $data['asset_type'] == 'Vehicle' ? 'checked' : '' ?>> VEHICLE</div>
        <div><input type="checkbox"> ASSET</div>
    </div>
    <table class="table table-bordered-dark mb-3">
        <tr>
            <td class="label-cell">Unit Number:</td><td class="text-danger fw-bold"><?= htmlspecialchars($data['unit_no'] ?? $data['vehicle_id']) ?></td>
            <td class="label-cell">Serial #:</td><td><?= htmlspecialchars($data['serial_no']) ?></td>
            <td class="label-cell">Unit Type:</td><td><?= strtoupper(htmlspecialchars($data['asset_type'])) ?></td>
        </tr>
        <tr>
            <td class="label-cell">Model/Plate #:</td><td><?= htmlspecialchars($data['model']) ?></td>
            <td class="label-cell">Brand:</td><td><?= htmlspecialchars($data['brand']) ?></td>
            <td class="label-cell">Oddo Meter:</td><td><?= htmlspecialchars($data['odometer']) ?> <?= $data['asset_type'] == 'Equipment' ? 'HRS' : 'KM' ?></td>
        </tr>
        <tr>
            <td class="label-cell">Operator:</td><td><?= htmlspecialchars($data['operator_name'] ?? $data['driver_name']) ?></td>
            <td colspan="2"></td>
            <td class="label-cell">Status:</td><td>ACTIVE</td>
        </tr>
    </table>

    <div class="section-header small">Unit Photo</div>
    <div class="row g-0 border border-dark border-top-0 mb-3 text-center">
        <div class="col-5 border-end border-dark">
            <div class="p-1 fw-bold border-bottom border-dark">Tag</div>
            <div class="photo-box m-2">
                <?php 
                    $unit_imgs = json_decode($data['unit_images'], true);
                    if (!empty($unit_imgs)) echo '<img src="'.$unit_imgs[0].'">';
                ?>
            </div>
        </div>
        <div class="col-7">
            <div class="p-1 fw-bold border-bottom border-dark">Unit</div>
            <div class="photo-box m-2">
                 <?php if (isset($unit_imgs[1])) echo '<img src="'.$unit_imgs[1].'">'; ?>
            </div>
        </div>
    </div>

    <div class="section-header small">Unit Photo and Damage Part</div>
    <div class="row g-0 border border-dark border-top-0 mb-3">
        <div class="col-6 border-end border-dark">
            <div class="photo-box m-2">
                <?php 
                    $dmg_imgs = json_decode($data['damage_images'], true);
                    if (!empty($dmg_imgs)) echo '<img src="'.$dmg_imgs[0].'">';
                ?>
            </div>
        </div>
        <div class="col-6">
            <div class="photo-box m-2">
                <?php if (isset($dmg_imgs[1])) echo '<img src="'.$dmg_imgs[1].'">'; ?>
            </div>
        </div>
    </div>

    <div class="section-header small">List Of Part Need to Repair and Replace</div>
    <table class="table table-bordered-dark text-center mb-5">
        <thead>
            <tr class="bg-light">
                <th style="width: 10%;">Qty. unit</th>
                <th style="width: 40%;">Item</th>
                <th style="width: 20%;">Last Repair Date</th>
                <th style="width: 30%;">Reason</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($items as $item): ?>
            <tr>
                <td><?= htmlspecialchars($item['qty']) ?></td>
                <td class="text-start"><?= htmlspecialchars($item['item']) ?></td>
                <td>N/A</td>
                <td class="text-start"><?= htmlspecialchars($item['reason']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div class="section-header small">Maintenance / Repair Service Results</div>
<table class="table table-bordered-dark mb-3">
    <tr>
        <td class="label-cell">Date Completed:</td>
        <td><?= date('F d, Y', strtotime($report['completed_date'])) ?></td>
        <td class="label-cell">Mechanic:</td>
        <td><?= htmlspecialchars($report['mechanic'] ?? 'N/A') ?></td>
    </tr>
    <tr>
        <td class="label-cell">Work Performed:</td>
        <td colspan="3"><?= nl2br(htmlspecialchars($report['notes'])) ?></td>
    </tr>
    <tr>
        <td class="label-cell">Total Cost:</td>
        <td colspan="3" class="fw-bold text-success">₱ <?= number_format($report['maintenance_cost'], 2) ?></td>
    </tr>
</table>

    <div class="row mt-5 text-center"><?php
session_start();
require 'db_config.php';

// We now check for the schedule_id to get completion data
if (!isset($_GET['schedule_id'])) {
    die("Error: No Service Record found.");
}

$schedule_id = $_GET['schedule_id'];

try {
    // Join Maintenance (the results) with Repair Requests (the original info)
    $sql = "SELECT m.*, r.series_no, r.project_name, r.asset_type, r.brand, r.model, r.serial_no 
            FROM maintenance_schedule m
            LEFT JOIN repair_requests r ON m.request_id = r.id
            WHERE m.id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$schedule_id]);
    $report = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$report) die("Report not found.");

} catch (PDOException $e) { die($e->getMessage()); }
?>
        <div class="col-6">
            <div class="signature-line">WHS. Rolly Magno</div>
        </div>
        <div class="col-6">
            <div class="signature-line">PIC. <?= htmlspecialchars($data['noted_by'] ?? 'Cyrem Bonus') ?></div>
        </div>
    </div>
</div>

</body>
</html>