<?php
// ===============================
// SmartChoice - DB Configuration
// ===============================

// Turn on errors while developing (optional, remove on production)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set timezone (change if needed)
date_default_timezone_set('Asia/Manila');

// Database credentials for XAMPP
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';              // default in XAMPP is empty
$DB_NAME = 'smartchoice_db'; // must match the DB name you created

// Create connection
$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

// Check connection
if ($conn->connect_errno) {
    die('Failed to connect to MySQL: (' . $conn->connect_errno . ') ' . $conn->connect_error);
}

// Optional: set charset to utf8mb4
$conn->set_charset('utf8mb4');
