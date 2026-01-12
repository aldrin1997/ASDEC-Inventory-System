<?php
session_start();
require 'db_config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// --- SERIES NUMBER LOGIC ---
$year = date('y'); 
try {
    $stmt = $pdo->query("SELECT COUNT(id) AS total FROM repair_requests");
    $row = $stmt->fetch();
    $next_id = ($row['total'] ?? 0) + 1;
} catch (PDOException $e) {
    $next_id = 1; 
}
$series_no = "VRR-ASD-" . $year . "-HO-" . str_pad($next_id, 3, "0", STR_PAD_LEFT);

// Fetch vehicles for the dropdown
$vehicles = [];
try {
    $vehicles = $pdo->query("SELECT id, unit_no, plate_no, brand, model, unit_type FROM vehicles ORDER BY unit_no ASC")->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching vehicles: " . $e->getMessage());
}

$username = $_SESSION['username'] ?? 'User';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Vehicle Repair Request | ASDEC Builders</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root { --primary-teal: #0B666A; --asdec-yellow: #FFC107; --bg-light: #F4F7F6; --text-red: #b00000; }
        body { background-color: var(--bg-light); font-family: 'Inter', sans-serif; }
        .form-container { background: white; padding: 30px; border: 1px solid #000; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        
        /* Company Header Styling */
        .company-header { text-align: center; margin-bottom: 20px; position: relative; padding: 10px 0; }
        .company-logo { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); height: 50px; width: auto; }
        .company-name { font-weight: 800; font-size: 1.4rem; margin-bottom: 2px; color: #000; letter-spacing: 1px; }
        .company-details { font-size: 0.72rem; line-height: 1.2; color: #333; margin-bottom: 2px; }
        .series-number { position: absolute; right: 0; top: 10px; font-size: 0.8rem; font-weight: bold; text-align: right; }
        
        .section-header { 
            background-color: var(--asdec-yellow); 
            color: black; 
            font-weight: bold; 
            text-align: center; 
            padding: 8px; 
            border: 1px solid #000;
            text-transform: uppercase;
            font-size: 0.9rem;
        }
        
        .table-custom { width: 100%; border-collapse: collapse; margin-bottom: -1px; }
        .table-custom td { border: 1px solid #000; padding: 6px 10px; font-size: 0.85rem; vertical-align: middle; }
        .label-cell { background-color: #fff; width: 15%; font-weight: normal; }
        .form-control-custom { border: none; width: 100%; outline: none; background: transparent; font-size: 0.9rem; color: var(--text-red); font-weight: bold; }
        
        /* Image Box Styling */
        .image-upload-box { 
            border: 1px solid #000; 
            height: 180px; 
            display: flex; 
            flex-direction: column; 
            justify-content: center; 
            align-items: center; 
            background: #fff;
            color: #777;
            cursor: pointer;
            overflow: hidden;
            position: relative;
        }
        .image-preview { 
            width: 100%; 
            height: 100%; 
            object-fit: contain; 
            background-color: #eee; 
            display: none; 
        }
        .upload-label { font-size: 0.65rem; text-transform: uppercase; margin-top: 5px; font-weight: bold; text-align: center; }

        #parts_table thead th { border: 1px solid #000; background-color: #f8f9fa; font-size: 0.8rem; text-transform: uppercase; text-align: center; }
        
        /* Signature Section */
        .sig-container { text-align: center; width: 40%; }
        .sig-label { font-size: 0.75rem; font-weight: bold; display: block; border-top: 1px solid #000; padding-top: 5px; }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="d-flex justify-content-between mb-3" style="max-width: 1100px; margin: auto;">
        <a href="repair_requests.php" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Back to Hub
        </a>
    </div>

    <div class="form-container mx-auto" style="max-width: 1100px;">
        <div class="company-header">
            <img src="image/LOGO.png" class="company-logo" alt="Logo">
            <h2 class="company-name">ASDEC BUILDERS CORPORATION</h2>
            <p class="company-details">225 BANLAT ROAD, TANDANG SORA QC.</p>
            <p class="company-details">Tel No. 7006-7314 Cel Nos. (Sun) 0925-864-5310 (Globe) 0966-143-0147</p>
            <p class="company-details">Email Add: asdecbuilders@yahoo.com</p>
            <div class="series-number">
                Series Number:<br>
                <span class="text-danger"><?php echo $series_no; ?></span>
            </div>
        </div>

        <form id="vrrForm" action="vrr_process.php" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="series_no" value="<?= $series_no ?>">

            <div class="section-header mb-3" style="font-size: 1.2rem; padding: 10px;">Vehicle Repair Request</div>

            <table class="table-custom mb-3">
                <tr>
                    <td class="label-cell">SUBJECT:</td>
                    <td class="input-cell"><input type="text" name="subject" class="form-control-custom" value="REPLACEMENT OF PARTS" required></td>
                </tr>
            </table>

            <div class="section-header">Location Details</div>
            <table class="table-custom mb-3">
                <tr>
                    <td class="label-cell">Project Name:</td>
                    <td class="input-cell"><input type="text" name="project_name" class="form-control-custom" value="HEAD OFFICE"></td>
                    <td class="label-cell">Date Request:</td>
                    <td class="input-cell"><input type="date" name="date_request" class="form-control-custom" value="<?= date('Y-m-d') ?>"></td>
                </tr>
                <tr>
                    <td class="label-cell">Project Location:</td>
                    <td class="input-cell"><input type="text" name="project_location" class="form-control-custom" value="BANLAT QUEZON CITY"></td>
                    <td class="label-cell">Date Needed:</td>
                    <td class="input-cell"><input type="date" name="date_needed" class="form-control-custom" required></td>
                </tr>
            </table>

            <div class="section-header">Vehicle Details</div>
            <table class="table-custom mb-0">
                <tr>
                    <td class="label-cell">Unit Number:</td>
                    <td class="input-cell">
                        <select name="vehicle_id" id="vehicle_select" class="form-control-custom" required>
                            <option value="">-- Choose Vehicle --</option>
                            <?php foreach ($vehicles as $v): ?>
                                <option value="<?= $v['id'] ?>" 
                                        data-plate="<?= $v['plate_no'] ?>" 
                                        data-brand="<?= $v['brand'] ?>" 
                                        data-type="<?= $v['unit_type'] ?>">
                                    <?= htmlspecialchars($v['unit_no']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td class="label-cell">Brand:</td>
                    <td class="input-cell"><input type="text" id="display_brand" class="form-control-custom" readonly placeholder="Auto-filled"></td>
                    <td class="label-cell">Driver:</td>
                    <td class="input-cell"><input type="text" name="driver_name" class="form-control-custom" placeholder="Enter Name"></td>
                </tr>
                <tr>
                    <td class="label-cell">Plate Number:</td>
                    <td class="input-cell"><input type="text" id="display_plate" class="form-control-custom" readonly placeholder="Auto-filled"></td>
                    <td class="label-cell">Unit Type:</td>
                    <td class="input-cell"><input type="text" id="display_type" class="form-control-custom" readonly placeholder="Auto-filled"></td>
                    <td class="label-cell">Oddo Meter:</td>
<td class="data-cell"><input type="text" name="km_hr_reading" class="form-control-custom" placeholder="e.g. 15,000 KM"></td>
                </tr>
            </table>

            <div class="section-header">Unit Image</div>
            <div class="row g-0 mb-3">
                <?php for($i=1; $i<=3; $i++): ?>
                <div class="col-4">
                    <div class="image-upload-box" onclick="document.getElementById('unit_img_<?= $i ?>').click()">
                        <i class="fas fa-truck fa-2x"></i>
                        <span class="upload-label">Unit Photo <?= $i ?></span>
                        <input type="file" name="unit_images[]" id="unit_img_<?= $i ?>" class="d-none" accept="image/*" onchange="previewImg(this, 'up_<?= $i ?>')">
                        <img id="up_<?= $i ?>" class="image-preview">
                    </div>
                </div>
                <?php endfor; ?>
            </div>

            <div class="section-header">Image of the Damage Unit Part</div>
            <div class="row g-0 mb-3">
                <?php for($i=1; $i<=3; $i++): ?>
                <div class="col-4">
                    <div class="image-upload-box" onclick="document.getElementById('dmg_img_<?= $i ?>').click()">
                        <i class="fas fa-exclamation-triangle fa-2x"></i>
                        <span class="upload-label">Damage Photo <?= $i ?></span>
                        <input type="file" name="damage_images[]" id="dmg_img_<?= $i ?>" class="d-none" accept="image/*" onchange="previewImg(this, 'dp_<?= $i ?>')">
                        <img id="dp_<?= $i ?>" class="image-preview">
                    </div>
                </div>
                <?php endfor; ?>
            </div>

            <div class="section-header">List Of Part Need to Repair and Replace</div>
            <table class="table table-bordered border-dark mt-0" id="parts_table">
                <thead>
                    <tr>
                        <th style="width: 15%;">Qty. Unit</th>
                        <th style="width: 35%;">Item</th>
                        <th>Reason</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><input type="text" name="qty[]" class="form-control-custom text-center" placeholder="1 unit"></td>
                        <td><input type="text" name="item[]" class="form-control-custom"></td>
                        <td><input type="text" name="reason[]" class="form-control-custom"></td>
                    </tr>
                </tbody>
            </table>
            <button type="button" class="btn btn-sm btn-dark mt-2" onclick="addRow()">
                <i class="fas fa-plus me-1"></i> Add Item
            </button>

            <div class="d-flex justify-content-between mt-5 pt-4">
                <div class="sig-container">
                    <div class="fw-bold mb-1" style="color: var(--text-red); font-size: 1rem;"><?= strtoupper($username) ?></div>
                    <span class="sig-label">Prepare By: Name and Signature</span>
                </div>
                <div class="sig-container">
                    <input type="text" name="noted_by" class="form-control-custom text-center fw-bold mb-1" 
                           style="color: #000; font-size: 1rem;" placeholder="Enter Name">
                    <span class="sig-label">Noted By: Name and Signature</span>
                </div>
            </div>

            <div class="text-end mt-5 mb-4 no-print">
                <button type="submit" id="submitBtn" class="btn btn-primary px-5 fw-bold">
                    <i class="fas fa-paper-plane me-2"></i>SUBMIT REQUEST
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Handle Vehicle Dropdown Auto-fill
    document.getElementById('vehicle_select').addEventListener('change', function() {
        const opt = this.options[this.selectedIndex];
        document.getElementById('display_plate').value = opt.getAttribute('data-plate') || '';
        document.getElementById('display_brand').value = opt.getAttribute('data-brand') || '';
        document.getElementById('display_type').value = opt.getAttribute('data-type') || '';
    });

    // Handle Image Previews
    function previewImg(input, previewId) {
        const preview = document.getElementById(previewId);
        const box = input.parentElement;
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
                box.querySelectorAll('i, span').forEach(el => el.style.display = 'none');
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    // Add Dynamic Rows for Parts
    function addRow() {
        const tbody = document.querySelector('#parts_table tbody');
        const row = document.createElement('tr');
        row.innerHTML = `
            <td><input type="text" name="qty[]" class="form-control-custom text-center"></td>
            <td><input type="text" name="item[]" class="form-control-custom"></td>
            <td><input type="text" name="reason[]" class="form-control-custom"></td>
        `;
        tbody.appendChild(row);
    }

    // Handle Form Submission Logic
    document.getElementById('vrrForm').addEventListener('submit', function(e) {
        const submitBtn = document.getElementById('submitBtn');
        
        // Simple Validation: Ensure first item is filled
        const firstItem = document.querySelector('input[name="item[]"]').value.trim();
        if (firstItem === "") {
            alert("Please add at least one item to the list of parts.");
            e.preventDefault();
            return;
        }

        // Confirmation before final submission
        if (!confirm("Are you sure all details are correct? Submit repair request?")) {
            e.preventDefault();
            return;
        }

        // Disable button and show loading state
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>SUBMITTING...';
    });
</script>
</body>
</html>