<?php
session_start();
require 'db_config.php'; // Database configuration

header('Content-Type: text/html');

if (!isset($_SESSION['user_id'])) {
    echo '<p class="text-danger">You must be logged in to view documents.</p>';
    exit;
}

$equipment_id = $_GET['equipment_id'] ?? null;

if (empty($equipment_id)) {
    echo '<p class="text-warning">No equipment ID provided.</p>';
    exit;
}

try {
    if (isset($pdo)) {
        // Query the EQUIPMENT_DOCUMENTS table
        $sql = "SELECT id, doc_type, title, file_path, issue_date, expiry_date, upload_date 
                FROM EQUIPMENT_DOCUMENTS 
                WHERE equipment_id = ? 
                ORDER BY expiry_date DESC, upload_date DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$equipment_id]);
        $documents = $stmt->fetchAll();

        if (count($documents) > 0) {
            echo '<table class="table table-sm table-hover">';
            echo '<thead>';
            echo '<tr>';
            echo '<th scope="col">Type</th>';
            echo '<th scope="col">Title / Description</th>';
            echo '<th scope="col">Issue Date</th>';
            echo '<th scope="col">Expiry Date</th>';
            echo '<th scope="col">Uploaded</th>';
            echo '<th scope="col">Action</th>';
            echo '</tr>';
            echo '</thead>';
            echo '<tbody>';
            
            foreach ($documents as $doc) {
                // Determine expiry status for highlighting
                $expiry_class = '';
                $expiry_text = $doc['expiry_date'] ? htmlspecialchars($doc['expiry_date']) : 'N/A';

                if ($doc['expiry_date']) {
                    $expiry_date_ts = strtotime($doc['expiry_date']);
                    $now_ts = time();
                    $one_month_ts = strtotime('+30 days');

                    if ($expiry_date_ts < $now_ts) {
                        $expiry_class = 'table-danger'; // Expired
                    } elseif ($expiry_date_ts < $one_month_ts) {
                        $expiry_class = 'table-warning'; // Expiring soon
                    } else {
                         $expiry_class = 'table-success'; // Valid
                    }
                }

                echo "<tr class='{$expiry_class}'>";
                echo '<td>' . htmlspecialchars($doc['doc_type']) . '</td>';
                echo '<td>' . htmlspecialchars($doc['title']) . '</td>';
                echo '<td>' . ($doc['issue_date'] ?? 'N/A') . '</td>';
                echo '<td>' . $expiry_text . '</td>';
                echo '<td>' . date('Y-m-d', strtotime($doc['upload_date'])) . '</td>';
                echo '<td>';
                
                // Link to download the file (assuming files are in uploads/equipment_documents/)
                $file_url = 'uploads/equipment_documents/' . urlencode($doc['file_path']);
                echo '<a href="' . $file_url . '" target="_blank" class="btn btn-sm btn-primary me-2" title="View Document"><i class="fas fa-eye"></i></a>';
                
                // Placeholder for Delete functionality
                echo '<button class="btn btn-sm btn-danger" onclick="alert(\'Delete document ID: ' . $doc['id'] . '\')" title="Delete Document"><i class="fas fa-trash-alt"></i></button>';
                
                echo '</td>';
                echo '</tr>';
            }

            echo '</tbody>';
            echo '</table>';
        } else {
            echo '<p class="text-muted">No documents found for this equipment unit.</p>';
        }

    } else {
        echo '<p class="text-danger">Database connection object not initialized.</p>';
    }
} catch (PDOException $e) {
    echo '<p class="alert alert-danger">Error fetching documents: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
?>