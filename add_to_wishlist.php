<?php

include('server.php');
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
if (!isset($_SESSION['user_id'])) {
    echo "Not logged in";
    exit;
}

$user_id = $_SESSION['user_id'];
$book_id = isset($_POST['book_id']) ? (int)$_POST['book_id'] : 0;

if ($book_id <= 0) {
    echo "Invalid book ID";
    exit;
}

// Prevent duplicate
$stmt = $conn->prepare("SELECT id FROM wishlist WHERE user_id = ? AND book_id = ?");
$stmt->bind_param("ii", $user_id, $book_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows > 0) {
    echo "Already in wishlist";
    exit;
}

// Insert
$stmt = $conn->prepare("INSERT INTO wishlist (user_id, book_id) VALUES (?, ?)");
$stmt->bind_param("ii", $user_id, $book_id);
if ($stmt->execute()) {
    echo "Added to wishlist!";
} else {
    echo "Something went wrong";
}
