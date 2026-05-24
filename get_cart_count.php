<?php
session_start();
include('server.php');

$count = 0;

if (isset($_SESSION['user_id'])) {
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    if (!$conn->connect_error) {
        $user_id = $_SESSION['user_id'];
        $result = $conn->query("SELECT SUM(quantity) as total FROM cart WHERE user_id='$user_id'");
        $row = $result->fetch_assoc();
        $count = $row['total'] ? $row['total'] : 0;
    }
    $conn->close();
}

header('Content-Type: application/json');
echo json_encode(['count' => $count]);
?>