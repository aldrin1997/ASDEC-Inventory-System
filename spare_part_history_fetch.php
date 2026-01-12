<?php
header('Content-Type: text/html; charset=utf-8');
require 'db_config.php'; 

if (!isset($_GET['material_id']) || !is_numeric($_GET['material_id'])) {
    echo '<p class="alert alert-warning">Error: Invalid material ID provided for history lookup.</p>';
    exit;
}

$material_id = $_GET['material_id'];
$history = [];

try {
    if (!isset($pdo)) {
        throw new Exception("Database connection object (\$pdo) not found.");
    }

    // Query: Join SPARE_PART_TRANSACTIONS with users
    $sql = "
        SELECT 
            tt.transaction_date,
            tt.transaction_type,
            tt.quantity,
            tt.destination_unit,
            tt.reference_doc,
            tt.notes,
            u.username AS responsible_user
        FROM SPARE_PART_TRANSACTIONS tt
        JOIN users u ON tt.user_id = u.id
        WHERE tt.material_id = ?
        ORDER BY tt.transaction_date DESC
        LIMIT 20
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$material_id]);
    
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    error_log("Spare Part History Fetch Error: " . $e->getMessage());
    echo '<p class="alert alert-danger">A database error occurred while fetching the transaction history. (Is the **SPARE_PART_TRANSACTIONS** table created?)</p>';
    exit;
}

if (empty($history)) {
    echo '<p class="text-muted">No Stock IN or Stock OUT transactions recorded for this part yet.</p>';
    exit;
}
?>

<div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
    <table class="table table-sm table-striped small">
        <thead class="table-light sticky-top">
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th class="text-end">Qty</th>
                <th>Location/Unit</th>
                <th>User</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($history as $transaction): 
                $is_in = ($transaction['transaction_type'] === 'IN');
                $type_class = $is_in ? 'success' : 'danger'; 
                $quantity_sign = $is_in ? '+' : '-';
            ?>
            <tr>
                <td><?= date('Y-m-d H:i', strtotime($transaction['transaction_date'])) ?></td>
                <td>
                    <span class="badge bg-<?= $type_class ?>"><?= htmlspecialchars($transaction['transaction_type']) ?></span>
                </td>
                <td class="text-end fw-bold text-<?= $type_class ?>">
                    <?= $quantity_sign . number_format((int)$transaction['quantity']) ?>
                </td>
                <td><?= htmlspecialchars($transaction['destination_unit']) ?></td>
                <td><?= htmlspecialchars($transaction['responsible_user']) ?></td>
                <td title="<?= htmlspecialchars($transaction['notes'] ?? 'N/A') ?>">
                    <?= strlen($transaction['notes'] ?? '') > 30 ? htmlspecialchars(substr($transaction['notes'], 0, 30)) . '...' : htmlspecialchars($transaction['notes'] ?? 'N/A') ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<p class="text-end text-muted small mt-2">Reference Document: <?= htmlspecialchars($transaction['reference_doc'] ?? 'N/A') ?></p>