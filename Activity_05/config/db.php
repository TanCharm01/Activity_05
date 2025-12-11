<?php
// config/db.php

$host = '127.0.0.1';
$user = 'root'; // Default XAMPP user
$pass = '';     // Default XAMPP password
$db_name = 'ashesi_attendance';
$port = 3307;   // Custom port provided by user

$conn = new mysqli($host, $user, $pass, $db_name, $port);

// Check connection
if ($conn->connect_error) {
    // Check if error is "Unknown database" to allow setup script to run
    if ($conn->connect_errno == 1049) {
        // Allow connection without database selected for setup
        $conn = new mysqli($host, $user, $pass, "", $port);
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }
    } else {
        die("Connection failed: " . $conn->connect_error);
    }
}
?>