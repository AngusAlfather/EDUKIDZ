<?php
// config/database.php - Database Connection File for EduKids

// Database configuration settings
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'edukids_db';

// Create connection
$conn = mysqli_connect($host, $username, $password, $database);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set character set to UTF-8
mysqli_set_charset($conn, "utf8");

// Enable error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to check database connection
function isDatabaseConnected($conn) {
    return $conn ? true : false;
}

// Function to close connection
function closeDatabaseConnection($conn) {
    mysqli_close($conn);
}

// Function to hash password
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Function to verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}
?>