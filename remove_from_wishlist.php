<?php
session_start();
require 'server.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$book_id = intval($_GET['book_id']);

$stmt = $conn->prepare("DELETE FROM wishlist WHERE user_id = ? AND book_id = ?");
$stmt->bind_param("ii", $user_id, $book_id);
$stmt->execute();

header("Location: wishlist.php");
?>