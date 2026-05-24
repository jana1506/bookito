<?php
include 'db_connect.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_id'])) {
    $book_id = $_POST['book_id'];

    $stmt = $conn->prepare("DELETE FROM books WHERE id = ?");
    $stmt->bind_param("i", $book_id);

    if ($stmt->execute()) {
        $message = "✅ Book deleted successfully.";
    } else {
        $message = "❌ Error deleting book.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Remove Book</title>
  <link rel="stylesheet" href="remove.css">
  <!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700&family=Material+Icons+Outlined" rel="stylesheet">
</head>
<!-- jQuery + Select2 JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
  $(document).ready(function() {
    $('.searchable-select').select2({
      width: '100%',
      placeholder: 'Select a book'
    });
  });
</script>

<body>
<div class="grid-container">
        <!-- Sidebar -->
        <aside id="sidebar">
            <div class="sidebar-title">
                <div class="sidebar-brand">
                    <span class="material-icons-outlined">menu_book</span>
                    Bookito Admin
                </div>
                <span class="material-icons-outlined menu-icon" onclick="closeSidebar()">close</span>
            </div>
            <nav>
                <ul class="sidebar-list">
                    <li class="sidebar-list-item active"><a href="index.php"><span class="material-icons-outlined">dashboard</span>Dashboard</a></li>
                    <li class="sidebar-list-item"><a href="user_info.php"><span class="material-icons-outlined">people</span>User Info</a></li>
                    <li class="sidebar-list-item"><a href="add_book.php"><span class="material-icons-outlined">add_circle</span>Add Book</a></li>
                    <li class="sidebar-list-item"><a href="remove_book.php"><span class="material-icons-outlined">remove_circle</span>Remove Book</a></li>
                    <li class="sidebar-list-item"><a href="edit_book.php"><span class="material-icons-outlined">edit</span>Edit Books</a></li>
                    <li class="sidebar-list-item"><a href="orders.php"><span class="material-icons-outlined">shopping_cart</span>View Orders</a></li>
                    <li class="sidebar-list-item"><a href="inventory.php"><span class="material-icons-outlined">inventory</span>Inventory</a></li>
                    <li class="sidebar-list-item"><a href="logout.php"><span class="material-icons-outlined">logout</span>Logout</a></li>
                </ul>
            </nav>
            <div class="sidebar-footer">
                <div class="user-info">
                    <div class="user-avatar">
                        A
                    </div>
                    <div class="user-details">
                        <div class="user-name">Admin User</div>
                        <div class="user-role">Administrator</div>
                    </div>
                </div>
            </div>
        </aside>
 <div class="main-container">
  <div class="main-header">
    <div class="main-title">
      <h1>Remove Book</h1>
    </div>
  </div>

  <div class="card">
    <?php if ($message): ?><p><?= $message ?></p><?php endif; ?>
    <form method="POST" action="">
      <label>Select Book to Remove:</label>
      <select name="book_id" class="btn-outline searchable-select" style="width: 100%; padding: 10px;">

        <?php
        $books = $conn->query("SELECT id, title FROM books");
        while ($book = $books->fetch_assoc()) {
            echo "<option value=\"{$book['id']}\">{$book['title']}</option>";
        }
        ?>
      </select>
      <br><br>
      <button type="submit" class="btn">Delete Book</button>
    </form>
   </div>
 </div>
</div>
</body>
</html>
