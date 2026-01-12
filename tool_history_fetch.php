<?php
// Set content type to HTML (which will be inserted into the modal by JavaScript)
header('Content-Type: text/html; charset=utf-8');

// The file containing your $pdo connection object
require 'db_config.php'; 

// --- 1. Input Validation ---

// Check for the required tool_id parameter
if (!isset($_GET['tool_id']) || !is_numeric($_GET['tool_id'])) {
    // Exit if the input is missing or invalid
    echo '<p class="alert alert-warning">Error: Invalid tool ID provided for history lookup.</p>';
    exit;
}

$tool_id = $_GET['tool_id'];
$history = [];

try {
    // Ensure PDO object exists
    if (!isset($pdo)) {
        throw new Exception("Database connection object (\$pdo) not found.");
    }

    // --- 2. Database Query ---
    // Join TOOL_TRANSACTIONS with users to get the responsible person's username
    $sql = "
        SELECT 
            tt.transaction_date,
            tt.transaction_type,
            tt.quantity,
            tt.current_stock_before,
            tt.current_stock_after,
            tt.destination_unit,
            tt.reference_doc,
            tt.notes,
            u.username AS responsible_user
        FROM TOOL_TRANSACTIONS tt
        JOIN users u ON tt.user_id = u.id
        WHERE tt.tool_id = ?
        ORDER BY tt.transaction_date DESC
        LIMIT 20 -- Show only the 20 most recent transactions for performance
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$tool_id]);
    
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    // Log error internally and show a user-friendly message
    error_log("History Fetch Error: " . $e->getMessage());
    echo '<p class="alert alert-danger">A database error occurred while fetching the transaction history. (Check server logs)</p>';
    exit;
}

// --- 3. HTML Output Generation ---

if (empty($history)) {
    echo '<p class="text-muted">No Check IN or Check OUT transactions recorded for this item yet.</p>';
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
                // Use Bootstrap classes for visual distinction
                $type_class = $is_in ? 'success' : 'danger'; 
                $quantity_sign = $is_in ? '+' : '-';
            ?>
            <tr>
                <td><?= date('Y-m-d H:i', strtotime($transaction['transaction_date'])) ?></td>
                <td>
                    <span class="badge bg-<?= $type_class ?>"><?= htmlspecialchars($transaction['transaction_type']) ?></span>
                </td>
                <td class="text-end fw-bold text-<?= $type_class ?>">
                    <?= $quantity_sign . number_format($transaction['quantity']) ?>
                </td>
                <td><?= htmlspecialchars($transaction['destination_unit']) ?></td>
                <td><?= htmlspecialchars($transaction['responsible_user']) ?></td>
                <td title="<?= htmlspecialchars($transaction['notes']) ?? 'N/A' ?>">
                    <?= strlen($transaction['notes'] ?? '') > 30 ? htmlspecialchars(substr($transaction['notes'], 0, 30)) . '...' : htmlspecialchars($transaction['notes'] ?? 'N/A') ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<p class="text-end text-muted small mt-2">Reference Doc: <?= htmlspecialchars($transaction['reference_doc'] ?? 'N/A') ?></p>