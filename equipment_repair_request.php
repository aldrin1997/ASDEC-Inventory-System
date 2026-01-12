<?php
session_start();
require 'db_config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// --- SERIES NUMBER LOGIC (Prefix: ERR) ---
$year = date('y'); 
try {
    $stmt = $pdo->query("SELECT COUNT(id) AS total FROM equipment_repair_requests");
    $row = $stmt->fetch();
    $next_id = ($row['total'] ?? 0) + 1;
} catch (PDOException $e) {
    $next_id = 1; 
}
$series_no = "ERR-ASD-" . $year . "-HO-" . str_pad($next_id, 4, "0", STR_PAD_LEFT);

// Fetch equipment for dropdown using unit_no as the unique value
$equipment_list = [];
try {
    // We select unit_no as the value since 'id' might be missing in your table
    $equipment_list = $pdo->query("SELECT unit_no, model, serial, brand, item_type FROM equipment ORDER BY unit_no ASC")->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching equipment: " . $e->getMessage());
}

$username = $_SESSION['username'] ?? 'User';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Equipment Repair Request | ASDEC Builders</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root { --asdec-blue: #cfe2ff; --text-red: #b00000; }
        body { background-color: #f4f7f6; font-family: Arial, sans-serif; }
        .form-container { background: white; padding: 40px; border: 1px solid #000; box-shadow: 0 4px 15px rgba(0,0,0,0.1); position: relative; }
        
        /* Header Styling */
        .company-header { text-align: center; margin-bottom: 5px; position: relative; }
        .company-logo { position: absolute; left: 0; top: 0; height: 60px; }
        .accounting-copy { position: absolute; right: 0; top: 0; font-size: 0.75rem; color: #666; }
        .company-name { font-weight: 800; font-size: 1.3rem; margin: 0; }
        .company-details { font-size: 0.75rem; margin: 0; }
        .series-container { position: absolute; right: 0; bottom: 0; text-align: right;  min-width: 250px; }
.series-number { position: absolute; right: 0; top: 10px; font-size: 0.8rem; font-weight: bold; text-align: right; }

        /* Form Structure Styling */
        .main-title-header { 
            background-color: var(--asdec-blue); 
            text-align: center; 
            font-weight: bold; 
            border: 2px solid #000; 
            padding: 8px; 
            text-transform: uppercase;
            font-size: 1.2rem;
            margin-bottom: 5px;
        }
        .section-header { 
            background-color: var(--asdec-blue); 
            text-align: center; 
            font-weight: bold; 
            border: 1px solid #000; 
            padding: 3px; 
            text-transform: uppercase;
            font-size: 0.85rem;
        }
        
        .table-custom { width: 100%; border-collapse: collapse; margin-bottom: -1px; }
        .table-custom td { border: 1px solid #000; padding: 4px 8px; font-size: 0.85rem; vertical-align: middle; }
        .label-cell { width: 15%; background-color: #fcfcfc; }
        .form-control-custom { border: none; width: 100%; outline: none; background: transparent; font-size: 0.9rem; color: var(--text-red); }

        /* Image Box Styling */
        .image-upload-box { 
            border: 1px solid #000; 
            height: 150px; 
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
        .image-preview { width: 100%; height: 100%; object-fit: contain; display: none; background-color: #eee; }
        .upload-label { font-size: 0.7rem; text-transform: uppercase; margin-top: 5px; font-weight: bold; }

        /* Signature Section */
        .sig-container { border-top: 1px solid #000; text-align: center; padding-top: 5px; margin-top: 40px; width: 40%; }
        .sig-label { font-size: 0.75rem; font-weight: bold; display: block; }
    </style>
</head>
<body>

<div class="container py-4">
        <div class="d-flex justify-content-between mb-3" style="max-width: 1000px; margin: auto;">
        <a href="repair_requests.php" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Back to Hub
        </a>
        <a href="vehicle_repair_request.php" class="btn btn-primary btn-sm">
            <i class="fas fa-sync me-1"></i> Vehicle Repair Request
        </a>
    </div>
    <div class="form-container mx-auto" style="max-width: 1050px;">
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

<form id="errForm" action="submit_err.php" method="POST" enctype="multipart/form-data">
    
    <input type="hidden" name="series_no" value="<?= $series_no ?>">
            <div class="main-title-header">Equipment Repair Request</div>

            <table class="table-custom mb-2">
                <tr>
                    <td style="width: 10%;">SUBJECT:</td>
                    <td style="width: 40%;"><input type="text" name="subject" class="form-control-custom" value="REPAIR AND REPLACEMENT PARTS" required></td>
                </tr>
            </table>

            <div class="section-header">Location Details</div>
            <table class="table-custom mb-2">
                <tr>
                    <td class="label-cell">Project Name:</td>
                    <td style="width: 35%;"><input type="text" name="project_name" class="form-control-custom" placeholder="Enter Project Name"></td>
                    <td class="label-cell">Date Request:</td>
                    <td style="width: 35%;"><input type="text" name="date_request" class="form-control-custom" value="<?= date('F d, Y') ?>"></td>
                </tr>
                <tr>
                    <td class="label-cell">Project Location:</td>
                    <td><input type="text" name="project_location" class="form-control-custom" placeholder="Enter Location"></td>
                    <td class="label-cell">Date Needed:</td>
                    <td><input type="date" name="date_needed" class="form-control-custom" required></td>
                </tr>
            </table>

            <div class="section-header">Vehicle Details</div>
            <table class="table-custom mb-3">
                <tr>
                    <td class="label-cell">Unit Number:</td>
                    <td style="width: 20%;">
<select name="equipment_id" id="equip_select" class="form-control-custom" required>
    <option value="">-- Choose Unit --</option>
    <?php foreach ($equipment_list as $e): ?>
        <option value="<?= htmlspecialchars($e['unit_no']) ?>" 
                data-model="<?= htmlspecialchars($e['model'] ?? '') ?>" 
                data-serial="<?= htmlspecialchars($e['serial'] ?? '') ?>" 
                data-brand="<?= htmlspecialchars($e['brand'] ?? '') ?>" 
                data-type="<?= htmlspecialchars($e['item_type'] ?? '') ?>">
            <?= htmlspecialchars($e['unit_no']) ?>
        </option>
    <?php endforeach; ?>
</select>
                    </td>
                    <td class="label-cell">Model:</td>
                    <td style="width: 20%;"><input type="text" id="display_model" name="model" class="form-control-custom" readonly></td>
                    <td class="label-cell">Unit Type:</td>
                    <td style="width: 20%;"><input type="text" id="display_type" name="unit_type" class="form-control-custom" readonly></td>
                </tr>
                <tr>
                    <td class="label-cell">Serial Number:</td>
                    <td><input type="text" id="display_serial" name="serial_no" class="form-control-custom" readonly></td>
                    <td class="label-cell">Brand:</td>
                    <td><input type="text" id="display_brand" name="brand" class="form-control-custom" readonly></td>
<td class="label-cell">Oddo Meter:</td>
<td><input type="text" name="km_hr_reading" class="form-control-custom" placeholder="Hours/KM" required></td>
                </tr>
                <tr>
                    <td class="label-cell">Operator:</td>
                    <td colspan="5"><input type="text" name="operator_name" class="form-control-custom" placeholder="Name of Operator"></td>
                </tr>
            </table>

            <div class="section-header">Unit Image</div>
            <div class="row g-0 mb-3">
                <?php for($i=1; $i<=3; $i++): ?>
                <div class="col-4">
                    <div class="image-upload-box" onclick="document.getElementById('unit_img_<?= $i ?>').click()">
                        <i class="fas fa-tools fa-2x"></i>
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
            <table class="table-custom mb-2" id="parts_table">
                <thead>
                    <tr class="text-center fw-bold">
                        <td style="width: 15%;">Qty. unit</td>
                        <td style="width: 40%;">Item</td>
                        <td style="width: 45%;">Reason</td>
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
            <button type="button" class="btn btn-sm btn-outline-dark mb-4" onclick="addRow()">+ Add Row</button>

            <div class="d-flex justify-content-between mt-5">
                <div class="sig-container">
                    <div class="fw-bold" style="color: var(--text-red);"><?= strtoupper($username) ?></div>
                    <span class="sig-label">Prepare By: Name and Signature</span>
                </div>
                <div class="sig-container">
                    <input type="text" name="noted_by" class="form-control-custom text-center fw-bold" 
                           style="color: #000; font-size: 1rem; border-bottom: 1px solid #ccc !important; margin-bottom: 5px;" 
                           placeholder="Enter Name">
                    <span class="sig-label">Noted By: Name and Signature</span>
                </div>
            </div>

            <div class="text-end mt-5 no-print">
                <button type="submit" class="btn btn-primary px-5 fw-bold">SUBMIT REQUEST</button>
            </div>
        </form>
    </div>
</div>

<script>
    // 1. Handle Auto-fill when a unit is selected (Single unified version)
    document.getElementById('equip_select').addEventListener('change', function() {
        const opt = this.options[this.selectedIndex];
        document.getElementById('display_model').value = opt.getAttribute('data-model') || '';
        document.getElementById('display_serial').value = opt.getAttribute('data-serial') || '';
        document.getElementById('display_brand').value = opt.getAttribute('data-brand') || '';
        document.getElementById('display_type').value = opt.getAttribute('data-type') || '';
    });

    // 2. Handle Image Previews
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

    // 3. Handle adding parts rows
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

    // 4. Handle Form Submission Logic (Fixed with correct submitBtn reference)
    document.getElementById('errForm').addEventListener('submit', function(e) {
        // Validation
        const equipment = document.querySelector('select[name="equipment_id"]').value;
        if (!equipment) {
            alert("Please select a piece of equipment.");
            e.preventDefault();
            return;
        }

        if (!confirm("Are you sure you want to submit this Equipment Repair Request?")) {
            e.preventDefault();
            return;
        }

        // Handle the Submit Button (Note: Added id="submitBtn" to your button)
        const submitBtn = e.target.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>SUBMITTING...';
    });
</script>
</body>
</html>