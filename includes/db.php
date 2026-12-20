<?php
// File: includes/db.php
ob_start(); // This line fixes redirect issues!
session_start(); // Starts the login session

$host = 'localhost';
$db_name = 'ocean_voyage';
$username = 'root';
$password = ''; // Default XAMPP password

try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
    die();
}
// Notice: We intentionally do NOT put a ?> 