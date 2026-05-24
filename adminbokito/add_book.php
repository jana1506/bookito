<?php
include 'db_connect.php';

$message = '';
$message_type = '';

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = $_POST['title'];
    $author = $_POST['author'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $image_path = $_POST['image_path'];
    $category = $_POST['category'];
    $format = $_POST['format'];
    $quantity = $_POST['quantity'];
    $publisher = $_POST['publisher'];
    $pages = $_POST['pages'];
    $language = $_POST['language'];
    $isbn = $_POST['isbn'];
    $color = $_POST['color'];
    
    $stmt = $conn->prepare("INSERT INTO books (title, author, description, price, image_path, category, format, publisher, pages, language, isbn, color) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssssssss", $title, $author, $description, $price, $image_path, $category, $format, $publisher, $pages, $language, $isbn, $color);
    
    if ($stmt->execute()) {
        $book_id = $stmt->insert_id;

        // Insert inventory for the book
        $inv_stmt = $conn->prepare("INSERT INTO inventory (book_id, quantity) VALUES (?, ?)");
        $inv_stmt->bind_param("ii", $book_id, $quantity);
        if ($inv_stmt->execute()) {
            $message = "Book and inventory added successfully.";
            $message_type = "success";
        } else {
            $message = "Book added but failed to add inventory.";
            $message_type = "error";
        }
    } else {
        $message = "Error adding book: " . $stmt->error;
        $message_type = "error";
    }
}

// Define gradients array
$gradient_options = [
    "Midnight Steel" => "#37474F,#455A64,#607D8B,#90A4AE,#CFD8DC",
    "Lavender Dream" => "#c7b0e0,#dab6e3,#e4cfe8,#d9ecf4,#f4f9ff",
    "Dark Bronze" => "#0a0a0f,#1b1e25,#2b2f38,#3c3e44,#9c7a4f",
    "Golden Light" => "#c9b37f,#d8c89a,#e6dab6,#f3e8cd,#fffaf0",
    "Mars Sunset" => "#2c0a00,#73180c,#bf3d16,#f76d2b,#ff9a5c",
    "Blood & Ash" => "#0a0a0a,#1e1e1e,#3a3a3a,#5a2a2a,#a33d3d",
    "Ocean Depths" => "#071f3b,#0d2f5b,#12467a,#1e6aa1,#ffe066",
    "Cotton Candy" => "#f273b3,#f69ac3,#fcbfe0,#fddde8,#fff4fa",
    "Deep Sea" => "#142d3b,#1e4759,#376a7b,#6b9eb1,#a7ceda",
    "Royal Velvet" => "#1c113f,#2b1f60,#4d3790,#7156b3,#a697d1",
    "Rose Night" => "#280b10,#58132a,#872f45,#b84c64,#e37c8a",
    "Peach Blossom" => "#ff9a9e,#fad0c4",
    "Sky Breeze" => "#a1c4fd,#c2e9fb",
    "Twilight Mist" => "#667eea,#764ba2",
    "Ice Blue" => "#89f7fe,#66a6ff",
    "Pink Lemonade" => "#ff758c,#ff7eb3",
    "Emerald Coast" => "#43cea2,#185a9d",
    "Purple Fire" => "#4568dc,#b06ab3",
    "Stormy Dusk" => "#614385,#516395",
    "Candy Sky" => "#fc5c7d,#6a82fb",
    "Forest Mist" => "#2c3e50,#4ca1af,#c4e0e5",
    "Crimson Twilight" => "#4a0d67,#8d0b56,#db2a34",
    "Amber Glow" => "#ff4e00,#ec9f05,#ffb78c",
    "Neon Dreams" => "#12c2e9,#c471ed,#f7797d",
    "Blueberry Wine" => "#360940,#682860,#9a5088",
    "Vintage Paper" => "#e8cbc0,#d9a7c7,#ae8ca3",
    "Emerald Depths" => "#004d40,#00796b,#48a999",
    "Desert Sun" => "#f8b195,#f67280,#c06c84",
    "Cosmic Fusion" => "#330867,#8e2de2,#b06ab3",
    "Arctic Frost" => "#74ebd5,#9face6,#ccd1ff",
    "Charcoal Ember" => "#232526,#414345,#656565",
    "Sakura Bloom" => "#ffafbd,#ffc3a0,#ffdde1",
    "Electric Indigo" => "#0c0032,#190061,#240090",
    "Autumn Whisper" => "#fb8c00,#f57c00,#ff9e80",
    "Deep Jungle" => "#1F1C18,#2b4d59,#4b7f52",
    "Coral Reef" => "#ff9966,#ff5e62,#ff7b89",
    "Midnight Plum" => "#240b36,#431f6a,#7f5a83",
    "Summer Breeze" => "#3cdbc0,#96e6a1,#d4fc79",
    "Slate & Copper" => "#474a51,#606d80,#bb864e",
    "Winter Dawn" => "#a6c1ee,#c5d8ff,#fbc2eb"     
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add Book | Book Store Admin</title>
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css">
  <link rel="stylesheet" href="add_book.css">
</head>
<body>
  
  <div class="main-container">
    <div class="main-header">
      <div class="main-title">
        <h1>Add New Book</h1>
        <p>Enter book details including inventory</p>
      </div>
    </div>

    <div class="card">
      <?php if ($message): ?>
        <div class="message <?= $message_type ?>">
          <span class="material-icons-outlined"><?= $message_type === 'success' ? 'check_circle' : 'error' ?></span>
          <span><?= htmlspecialchars($message) ?></span>
        </div>
      <?php endif; ?>

      <form action="add_book.php" method="POST">
        <!-- Book Basic Information -->
        <div class="form-section">
          <h3 class="form-section-title">Basic Information</h3>
          <div class="form-grid">
            <div>
              <label for="title">Title:</label>
              <input type="text" name="title" id="title" required class="btn-outline">
            </div>

            <div>
              <label for="author">Author:</label>
              <input type="text" name="author" id="author" required class="btn-outline">
            </div>
          </div>

          <div style="margin-top: 16px;">
            <label for="description">Description:</label>
            <textarea name="description" id="description" required class="btn-outline" rows="4"></textarea>
          </div>
        </div>

        <!-- Book Details -->
        <div class="form-section">
          <h3 class="form-section-title">Book Details</h3>
          <div class="form-grid">
            <div>
              <label for="price">Price ($):</label>
              <input type="number" name="price" id="price" step="1.00" required class="btn-outline">
            </div>

            <div>
              <label for="quantity">Inventory Quantity:</label>
              <input type="number" name="quantity" id="quantity" min="0" required class="btn-outline">
            </div>

            <div>
              <label for="category">Category:</label>
              <select name="category" id="category" required class="btn-outline">
                <?php
                $cats = $conn->query("SELECT name FROM categories");
                while ($cat = $cats->fetch_assoc()) {
                    echo "<option value=\"{$cat['name']}\">{$cat['name']}</option>";
                }
                ?>
              </select>
            </div>

            <div>
              <label for="format">Format:</label>
              <select name="format" id="format" class="btn-outline">
                <option value="Paperback">Paperback</option>
                <option value="Hardcover">Hardcover</option>
                <option value="Audiobook">Audiobook</option>
                <option value="E-book">E-book</option>
              </select>
            </div>

            <div>
              <label for="publisher">Publisher:</label>
              <input type="text" name="publisher" id="publisher" class="btn-outline">
            </div>

            <div>
              <label for="pages">Pages:</label>
              <input type="number" name="pages" id="pages" min="1" class="btn-outline">
            </div>

            <div>
              <label for="language">Language:</label>
              <input type="text" name="language" id="language" class="btn-outline" value="English">
            </div>

            <div>
              <label for="isbn">ISBN:</label>
              <input type="text" name="isbn" id="isbn" class="btn-outline">
            </div>
          </div>
        </div>

        <!-- Image Information -->
        <div class="form-section">
          <h3 class="form-section-title">Image & Appearance</h3>
          <div>
            <label for="image_path">Image Path (e.g., cover.jpg):</label>
            <input type="text" name="image_path" id="image_path" required class="btn-outline">
          </div>

          <!-- Color Gradient Preview -->
          <div style="margin-top: 20px;">
            <label>Color Gradient Theme:</label>
            
            <!-- Large preview of selected gradient -->
            <div id="gradientPreview" class="gradient-current-preview">
              <span id="gradientName" class="gradient-current-name">Select a gradient</span>
            </div>
            
            <!-- Grid of gradient options -->
            <div class="color-gradient-container">
              <?php foreach ($gradient_options as $name => $colors): ?>
                <?php $css = "linear-gradient(135deg, $colors)"; ?>
                <label class="gradient-option">
                  <input type="radio" name="color" value="<?= $css ?>" required 
                         data-name="<?= $name ?>" data-colors="<?= $colors ?>">
                  <div class="gradient-preview" style="background: <?= $css ?>;"></div>
                  <span class="gradient-name"><?= $name ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <!-- Submit Button -->
        <div style="margin-top: 24px; text-align: center;">
          <button type="submit" class="btn">
            <span class="material-icons-outlined">add_circle</span>
            Add Book
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- JavaScript for Color Gradient Preview -->
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const gradientOptions = document.querySelectorAll('input[name="color"]');
      const gradientPreview = document.getElementById('gradientPreview');
      const gradientName = document.getElementById('gradientName');
      
      // Set initial gradient (first option)
      if (gradientOptions.length > 0) {
        const firstOption = gradientOptions[0];
        firstOption.checked = true;
        updatePreview(firstOption);
      }
      
      // Add click event listeners to all gradient options
      gradientOptions.forEach(option => {
        option.addEventListener('change', function() {
          if (this.checked) {
            updatePreview(this);
          }
        });
        
        // Also add click event to parent label for better UX
        option.parentElement.addEventListener('click', function() {
          const radio = this.querySelector('input[type="radio"]');
          radio.checked = true;
          updatePreview(radio);
        });
      });
      
      // Function to update the large preview
      function updatePreview(selectedOption) {
        const gradientValue = selectedOption.value;
        const gradientNameText = selectedOption.dataset.name;
        
        gradientPreview.style.background = gradientValue;
        gradientName.textContent = gradientNameText;
        
        
      }
    });
  </script>
</body>
</html>