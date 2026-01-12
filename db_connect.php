<?php
// Database credentials (UPDATE THESE)
$host = 'localhost';
$dbname = 'equipment_management'; // The database name we used in the SQL structure
$user = 'root'; // Your MySQL username
$password = ''; // Your MySQL password

try {
    // Connect to MySQL using PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $password);
    // Set the PDO error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // Display error message and terminate script
    die("Could not connect to the database: " . $e->getMessage());
}
?>