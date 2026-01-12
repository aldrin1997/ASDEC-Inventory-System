<?php
require 'db_config.php';
$id = $_GET['id'] ?? 0;

// Fetch the main request
$stmt = $pdo->prepare("SELECT r.*, u.username FROM repair_requests r LEFT JOIN users u ON r.user_id = u.id WHERE r.id = ?");
$stmt->execute([$id]);
$request = $stmt->fetch();

if (!$request) die("Request not found.");

// Fetch the items list
$item_stmt = $pdo->prepare("SELECT * FROM repair_items WHERE request_id = ?");
$item_stmt->execute([$id]);
$items = $item_stmt->fetchAll();

// If Vehicle, fetch vehicle specific details
$vehicle = null;
if ($request['asset_type'] === 'Vehicle') {
    $v_stmt = $pdo->prepare("SELECT * FROM vehicles WHERE id = ?");
    $v_stmt->execute([$request['vehicle_id']]);
    $vehicle = $v_stmt->fetch();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Print Request - <?= $request['series_no'] ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <style>
        @media print { .no-print { display: none; } }
        .form-box { border: 2px solid #333; padding: 20px; margin-top: 20px; }
    </style>
</head>
<body class="bg-light">
    <div class="container bg-white form-box">
        <div class="text-center mb-4">
            <h3>ASDEC BUILDERS CORPORATION</h3>
            <h5><?= strtoupper($request['asset_type']) ?> REPAIR REQUEST FORM</h5>
        </div>

        <div class="row mb-3">
            <div class="col-6"><strong>Series No:</strong> <?= $request['series_no'] ?></div>
            <div class="col-6 text-end"><strong>Date:</strong> <?= date('F d, Y', strtotime($request['date_request'])) ?></div>
        </div>

        <table class="table table-bordered">
            <tr>
                <th>Unit No:</th><td><?= $request['asset_type'] === 'Vehicle' ? $vehicle['unit_no'] : $request['vehicle_id'] ?></td>
                <th>Reading:</th><td><?= $request['odometer'] ?> <?= $request['asset_type'] === 'Vehicle' ? 'KM' : 'Hrs' ?></td>
            </tr>
            <?php if($vehicle): ?>
            <tr>
                <th>Plate No:</th><td><?= $vehicle['plate_no'] ?></td>
                <th>Brand/Model:</th><td><?= $vehicle['brand'] ?> <?= $vehicle['model'] ?></td>
            </tr>
            <?php endif; ?>
        </table>

        <h6>REPAIR ITEMS / PARTS NEEDED:</h6>
        <table class="table table-bordered">
            <thead class="table-secondary">
                <tr><th>Qty</th><th>Item Description</th><th>Reason/Remarks</th></tr>
            </thead>
            <tbody>
                <?php foreach($items as $i): ?>
                <tr><td><?= $i['qty'] ?></td><td><?= $i['item'] ?></td><td><?= $i['reason'] ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="mt-5 row no-print">
            <div class="col-12 text-center">
                <button onclick="window.print()" class="btn btn-success">Print Form</button>
                <button onclick="window.close()" class="btn btn-secondary">Close</button>
            </div>
        </div>
    </div>
</body>
</html>