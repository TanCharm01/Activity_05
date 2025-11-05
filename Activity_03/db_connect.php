<?php
// =======================================
// Database Connection - Ashesi Attendance
// =======================================

// Load environment variables (recommended)
$env = parse_ini_file(__DIR__ . '/.env');

$dbHost = $env['DB_HOST'] ?? 'localhost';
$dbUser = $env['DB_USER'] ?? 'tanatswa.mhiribidi';
$dbPass = $env['DB_PASS'] ?? 'love1202';
$dbName = $env['DB_NAME'] ?? 'webtech_2025a_tanatswa_mhiribidi';

// Create connection
$conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . htmlspecialchars($conn->connect_error));
}

// Set charset for international compatibility
$conn->set_charset("utf8mb4");
