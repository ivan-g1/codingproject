<?php
// Show errors for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection details (from InfinityFree)
$servername = "sql212.infinityfree.com";
$username   = "if0_40158699";            // your InfinityFree username
$password   = "DWJFFZQR4hN";  // the password you set
$database   = "if0_40158699_flashcards"; // your DB name

// Create connection
$conn = new mysqli($servername, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("❌ Connection failed: " . $conn->connect_error);
}

// echo "✅ Connected successfully";
?>

