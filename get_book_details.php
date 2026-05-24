<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

// server.php is included, which establishes $conn
// No need to include it again if it's already included globally or die()s on error.
// However, if server.php can be included multiple times or $conn might not be global,
// ensure it's available. For this script, $conn is expected from server.php.
// The existing server.php establishes $conn but also has other logic.
// For a dedicated API endpoint like this, it's better if server.php mainly provides DB config
// and this script handles its own connection if server.php doesn't exit after its tasks.

// Assuming server.php defines DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME
// and $conn might be closed at the end of server.php if it runs completely.
// Let's ensure a fresh connection for this API endpoint.
define('DB_SERVER_BOOKITO', 'localhost');
define('DB_USERNAME_BOOKITO', 'root');
define('DB_PASSWORD_BOOKITO', '');
define('DB_NAME_BOOKITO', 'bookito');

$conn_details = new mysqli(DB_SERVER_BOOKITO, DB_USERNAME_BOOKITO, DB_PASSWORD_BOOKITO, DB_NAME_BOOKITO);

if ($conn_details->connect_error) {
    echo json_encode(["error" => "DB Connection Failed: " . $conn_details->connect_error]);
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(["error" => "Invalid or missing book ID"]);
    $conn_details->close();
    exit();
}

$bookId = (int)$_GET['id'];

// Query to fetch all relevant book details
$query = "SELECT id, title, author, description, price, image_path, category FROM books WHERE id = ? LIMIT 1";

$stmt = $conn_details->prepare($query);
if (!$stmt) {
    echo json_encode(["error" => "Prepare Failed: " . $conn_details->error]);
    $conn_details->close();
    exit();
}

$stmt->bind_param("i", $bookId);
if (!$stmt->execute()) {
    echo json_encode(["error" => "Execute Failed: " . $stmt->error]);
    $stmt->close();
    $conn_details->close();
    exit();
}

$result = $stmt->get_result();
if ($result->num_rows === 0) {
    echo json_encode(["error" => "Book Not Found"]);
} else {
    echo json_encode($result->fetch_assoc());
}

$stmt->close();
$conn_details->close(); // Close the connection for this script
?>