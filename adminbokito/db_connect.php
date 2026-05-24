<?php
$servername = "localhost";
$username = "root";  // Default MySQL username
$password = "";      // Default MySQL password (empty by default)
$dbname = "bookito"; // Database name


$conn = new mysqli('localhost', 'root', '', 'bookito');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


