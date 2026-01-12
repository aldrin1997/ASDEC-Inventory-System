<?php
session_start();
// 🛑 CRITICAL CHECK: Ensure the path to your config file is correct 🛑
require 'db_config.php'; 

header('Content-Type: text/html; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    die('<p class="alert alert-danger">Error: Not logged in. Please log in again.</p>');
}

// Ensure the PDO object is available
if (!isset($pdo)) {
    http_response_code(500);
    die('<p class="alert alert-danger">Internal Server Error: Database connection object (\$pdo) not initialized.</p>');
}

$vehicle_id = filter_input(INPUT_GET, 'vehicle_id', FILTER_VALIDATE_INT);

if (!$vehicle_id) {
    http_response_code(400);
    die('<p class="alert alert-warning">Error: No valid Vehicle ID specified.</p>');
}

try {
    // Select documents, ordering by expiry date
    $sql = 'SELECT * FROM VEHICLE_DOCUMENTS WHERE vehicle_id = ? ORDER BY expiry_date DESC, upload_date DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$vehicle_id]);
    $documents = $stmt->fetchAll();

    if (empty($documents)) {
        echo '<p class="text-muted">No documents have been uploaded for this vehicle yet.</p>';
        exit;
    }

    // Start HTML Table Output
    echo '<table class="table table-sm table-hover">';
    echo '<thead><tr><th>Type</th><th>Title</th><th>Issue Date</th><th>Expiry Date</th><th>Status</th><th>Actions</th></tr></thead>';
    echo '<tbody>';

    foreach ($documents as $doc) {
        $expiry_date_display = htmlspecialchars($doc['expiry_date'] ?? 'N/A');
        $status_badge = '<span class="badge bg-secondary">N/A</span>';
        $expiry_class = '';
        
        if ($doc['expiry_date']) {
            $expiry_timestamp = strtotime($doc['expiry_date']);
            $one_month_warning = strtotime('+1 month');
            $expired = time() > $expiry_timestamp;

            if ($expired) {
                $expiry_class = 'table-danger';
                $status_badge = '<span class="badge bg-danger"><i class="fas fa-exclamation-circle"></i> EXPIRED</span>';
            } elseif ($expiry_timestamp < $one_month_warning) {
                $expiry_class = 'table-warning';
                $status_badge = '<span class="badge bg-warning text-dark"><i class="fas fa-exclamation-triangle"></i> Expires Soon</span>';
            } else {
                $status_badge = '<span class="badge bg-success">Active</span>';
            }
        }
        
        echo '<tr class="' . $expiry_class . '">';
        echo '<td>' . htmlspecialchars($doc['doc_type']) . '</td>';
        echo '<td>' . htmlspecialchars($doc['document_title'] ?: '—') . '</td>';
        echo '<td>' . htmlspecialchars($doc['issue_date'] ?: 'N/A') . '</td>';
        echo '<td>' . $expiry_date_display . '</td>';
        echo '<td>' . $status_badge . '</td>';
        echo '<td>';
        
        // Link to view the file
        echo '<a href="' . htmlspecialchars($doc['file_path']) . '" target="_blank" class="btn btn-info btn-sm me-1" title="View Document"><i class="fas fa-eye"></i></a>';
        
        // Add a delete button (assuming you implement deleteDocument() later)
        echo '<button class="btn btn-danger btn-sm" onclick="if(confirm(\'Confirm deletion of ' . htmlspecialchars($doc['document_title'] ?: $doc['doc_type']) . '?\')) { deleteDocument(' . $doc['doc_id'] . '); }" title="Delete Document"><i class="fas fa-trash-alt"></i></button>';
        
        echo '</td>';
        echo '</tr>';
    }

    echo '</tbody>';
    echo '</table>';

} catch (PDOException $e) {
    // Use a 500 status code for internal server errors
    http_response_code(500);
    // Provide the PDO error message in the output for debugging, which you can see in the browser's Network tab
    die('<p class="alert alert-danger">Database error fetching documents. SQL Error: ' . $e->getMessage() . '</p>');
}
?>