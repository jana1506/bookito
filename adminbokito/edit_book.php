<?php
include 'db_connect.php';
$message = '';
$book = null;

// If book selected
if (isset($_GET['book_id'])) {
    $book_id = $_GET['book_id'];
    $book_result = $conn->query("SELECT * FROM books WHERE id = $book_id");
    $book = $book_result->fetch_assoc();
}

// On update form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['book_id'];
    $title = $_POST['title'];
    $author = $_POST['author'];
    $desc = $_POST['description'];
    $price = $_POST['price'];
    $image = $_POST['image_path'];
    $cat = $_POST['category'];
    $format = $_POST['format'];
    $discount_id = $_POST['discount_id'] ?? null;

    $stmt = $conn->prepare("UPDATE books SET title=?, author=?, description=?, price=?, image_path=?, category=?, format=? WHERE id=?");
    $stmt->bind_param("sssssssi", $title, $author, $desc, $price, $image, $cat, $format, $id);
    $stmt->execute();

    if ($discount_id) {
        $conn->query("DELETE FROM book_discounts WHERE book_id = $id"); //remove old discounts
        $stmt2 = $conn->prepare("INSERT INTO book_discounts (book_id, discount_id) VALUES (?, ?)");
        $stmt2->bind_param("ii", $id, $discount_id);
        $stmt2->execute();
    }

    $message = "✅ Book updated successfully.";
    $book_result = $conn->query("SELECT * FROM books WHERE id = $id");
    $book = $book_result->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Book</title>
  <!-- Select2 CSS -->
 <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
 <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700&family=Material+Icons+Outlined" rel="stylesheet">
  <link rel="stylesheet" href="remove.css">
  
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
      <h1>Edit Book</h1>
    </div>
  </div>

  <div class="card">
    <?php if (!$book): ?>
      <form method="GET" action="">
        <label>Select Book:</label>
        <select name="book_id" class="btn-outline searchable-select" style="width: 100%; padding: 10px;">

          <?php
          $books = $conn->query("SELECT id, title FROM books");
          while ($row = $books->fetch_assoc()) {
              echo "<option value=\"{$row['id']}\">{$row['title']}</option>";
          }
          ?>
        </select><br><br>
        <button class="btn">Edit</button>
      </form>
    <?php else: ?>
      <?php if ($message): ?><p><?= $message ?></p><?php endif; ?>
      <form method="POST">
        <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
        <label>Title:</label>
        <input type="text" name="title" value="<?= $book['title'] ?>" required class="btn-outline" style="width: 100%; padding: 10px;"><br>

        <label>Author:</label>
        <input type="text" name="author" value="<?= $book['author'] ?>" required class="btn-outline" style="width: 100%; padding: 10px;"><br>

        <label>Description:</label>
        <textarea name="description" required class="btn-outline" style="width: 100%; padding: 10px;"><?= $book['description'] ?></textarea><br>

        <label>Price:</label>
        <input type="number" step="0.01" name="price" value="<?= $book['price'] ?>" required class="btn-outline" style="width: 100%; padding: 10px;"><br>

        <label>Image Path:</label>
        <input type="text" name="image_path" value="<?= $book['image_path'] ?>" required class="btn-outline" style="width: 100%; padding: 10px;"><br>

        <label>Category:</label>
        <input type="text" name="category" value="<?= $book['category'] ?>" required class="btn-outline" style="width: 100%; padding: 10px;"><br>

        <label>Format:</label>
        <select name="format" class="btn-outline" style="width: 100%; padding: 10px;">
          <option value="Paperback" <?= $book['format'] == 'Paperback' ? 'selected' : '' ?>>Paperback</option>
          <option value="Hardcover" <?= $book['format'] == 'Hardcover' ? 'selected' : '' ?>>Hardcover</option>
          <option value="Audiobook" <?= $book['format'] == 'Audiobook' ? 'selected' : '' ?>>Audiobook</option>
        </select><br>

        <label>Apply Discount:</label>
        <select name="discount_id" class="btn-outline" style="width: 100%; padding: 10px;">
          <option value="">None</option>
          <?php
          $discounts = $conn->query("SELECT id, discount_percent FROM discounts");
          while ($d = $discounts->fetch_assoc()) {
              echo "<option value=\"{$d['id']}\">{$d['discount_percent']}%</option>";
          }
          ?>
        </select><br>

        <button type="submit" class="btn">Update Book</button>
      </form>
    <?php endif; ?>
  </div>
  </div>
 </div>
</body>
</html>
