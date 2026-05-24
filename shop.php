<?php
include 'db_connect.php';

$search = $_GET['search'] ?? '';
$categories = $_GET['category'] ?? [];
$formats = $_GET['format'] ?? [];
$maxPrice = $_GET['price'] ?? 100;

$sql = "SELECT * FROM books WHERE price <= ?";
$params = [$maxPrice];
$types = "d";

// Add search
if (!empty($search)) {
    $sql .= " AND title LIKE ?";
    $params[] = '%' . $search . '%';
    $types .= "s";
}

// Add categories
if (!empty($categories)) {
    $placeholders = implode(',', array_fill(0, count($categories), '?'));
    $sql .= " AND category IN ($placeholders)";
    $params = array_merge($params, $categories);
    $types .= str_repeat("s", count($categories));
}

// Add formats
if (!empty($formats)) {
    $placeholders = implode(',', array_fill(0, count($formats), '?'));
    $sql .= " AND format IN ($placeholders)";
    $params = array_merge($params, $formats);
    $types .= str_repeat("s", count($formats));
}

// Prepare and execute
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    // Output your book cards here
    echo "<div>{$row['title']} by {$row['author']} - \${$row['price']}</div>";
}
?>
