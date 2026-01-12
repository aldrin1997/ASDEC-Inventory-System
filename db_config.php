<?php
// --- DATABASE CONNECTION DETAILS ---
$host = 'localhost';
$db   = 'equipment_management';
$user = 'root'; 
$pass = ''; // !!! ENSURE THIS IS YOUR CORRECT XAMPP/WAMP PASSWORD !!!
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// Use a try...catch block to connect and create the $pdo object
try {
    // This line creates the $pdo object that all your other pages expect
    $pdo = new PDO($dsn, $user, $pass, $options); 
} catch (\PDOException $e) {
    // Log error, and stop the script if connection fails
    error_log("Failed to connect to MySQL (PDO): " . $e->getMessage());
    die("ERROR: Database connection failed. Please check server logs.");
}

// The $pdo variable is now initialized and ready for use in all files that require 'config.php'.

// (Optional: You can remove the define() constants as they are no longer used)