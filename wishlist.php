<?php
include('server.php');
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);


// Check user login
if (!isset($_SESSION['user_id'])) {
    echo "Please login first.";
    exit;
}
$user_id = $_SESSION['user_id'];

// Handle remove from wishlist
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_book_id'])) {
    $remove_book_id = (int)$_POST['remove_book_id'];
    $stmt = $conn->prepare("DELETE FROM wishlist WHERE user_id = ? AND book_id = ?");
    $stmt->bind_param("ii", $user_id, $remove_book_id);
    $stmt->execute();
    header("Location: wishlist.php");
    exit;
}

// Handle add to cart from wishlist
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart_book_id'])) {
    $cart_book_id = (int)$_POST['add_to_cart_book_id'];
    $stmt = $conn->prepare("INSERT INTO cart (user_id, book_id, quantity) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE quantity = quantity + 1");
    $stmt->bind_param("ii", $user_id, $cart_book_id);
    $stmt->execute();
    header("Location: wishlist.php");
    exit;
}

// Fetch wishlist items
$stmt = $conn->prepare("SELECT b.* FROM wishlist w JOIN books b ON w.book_id = b.id WHERE w.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$wishlist_books = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
     <head>     <meta charset="UTF-8">     <title>My Wishlist - Book Haven</title>     <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">     <style>         /* Base Styles */         
 * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Arial', sans-serif;
}

body {
    background-color: #f5f2e9;
    padding: 0;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
}

/* Header Styles */
.main-header {
    background-color: #2c1a1d;
    color: #fff;
    padding: 15px 0;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    position: sticky;
    top: 0;
    z-index: 100;
}

.header-container {
    max-width: 1400px;
    margin: 0 auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 20px;
}

.logo {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 24px;
    font-weight: bold;
    color: #f2d0a4;
    text-decoration: none;
}

.logo i {
    font-size: 28px;
}

.nav-menu {
    display: flex;
    list-style: none;
    gap: 30px;
}

.nav-menu li a {
    color: #fff;
    text-decoration: none;
    font-size: 16px;
    transition: color 0.3s ease;
    position: relative;
}

.nav-menu li a:after {
    content: '';
    position: absolute;
    width: 0;
    height: 2px;
    background: #f2d0a4;
    bottom: -5px;
    left: 0;
    transition: width 0.3s ease;
}

.nav-menu li a:hover {
    color: #f2d0a4;
}

.nav-menu li a:hover:after {
    width: 100%;
}


        /* Main Content Styles */
        .page-title-container {
            background-color: #e9dfcf;
            padding: 20px 0;
            border-bottom: 1px solid #d4c3a3;
            margin-bottom: 30px;
        }
        
        .wishlist-container { 
            max-width: 1200px; 
            margin: auto; 
            padding: 0 30px 50px; 
        }
         
        .wishlist-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); 
            gap: 30px; 
        }
         
        .wishlist-item { 
            background: #fff; 
            border-radius: 12px; 
            overflow: hidden; 
            box-shadow: 0 6px 15px rgba(0,0,0,0.1); 
            transition: 0.3s;
            border: 1px solid #eae0d1;
        }
        
        .wishlist-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 20px rgba(0,0,0,0.15);
        }
         
        .wishlist-item img { 
            width: 100%; 
            height: 300px; 
            object-fit: cover;
            transition: 0.5s;
        }
        
        .wishlist-item:hover img {
            filter: brightness(1.05);
        }
         
        .wishlist-item-content { 
            padding: 25px 20px; 
        }
         
        .wishlist-item-title { 
            font-size: 18px; 
            font-weight: bold; 
            margin-bottom: 5px; 
            color: #3a2517;
            line-height: 1.3;
        }
         
        .wishlist-item-author { 
            font-size: 14px; 
            font-style: italic; 
            color: #8b5a2b; 
            margin-bottom: 10px; 
        }
         
        .wishlist-item-price { 
            font-size: 18px; 
            color: #6b4423; 
            margin-bottom: 10px;
            font-weight: 600;
        }
         
        .wishlist-item-description { 
            font-size: 14px; 
            color: #4a3a2c; 
            margin-bottom: 20px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
         
        .add-to-cart-btn { 
            background: #8b5a2b; 
            color: white; 
            border: none; 
            padding: 12px; 
            width: 100%; 
            border-radius: 6px; 
            cursor: pointer; 
            transition: 0.3s;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 14px;
        }
         
        .add-to-cart-btn:hover { 
            background: #6d4726; 
        }
        
        .add-to-cart-btn i {
            margin-right: 8px;
        }
         
        .section-title { 
            text-align: center; 
            font-size: 32px; 
            margin: 0; 
            color: #3a2517;
            font-weight: 700;
            padding: 20px 0;
        }
         
        .wishlist-empty { 
            text-align: center; 
            color: #6b4423; 
            padding: 80px 20px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 6px 15px rgba(0,0,0,0.1);
        }
         
        .wishlist-empty i { 
            font-size: 70px; 
            color: #d4a76a;
            margin-bottom: 20px;
        }
        
        .wishlist-empty h3 {
            font-size: 24px;
            margin-bottom: 15px;
        }
        
        .wishlist-empty p {
            font-size: 16px;
            margin-bottom: 25px;
            color: #6b4423;
        }
        
        .wishlist-empty .add-to-cart-btn {
            max-width: 200px;
            display: inline-block;
            text-decoration: none;
            text-align: center;
        }
        
        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .wishlist-grid {
                grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
                gap: 20px;
            }
            
            nav ul li {
                margin-left: 15px;
            }
            
            .logo {
                font-size: 20px;
            }
        }
        
        @media (max-width: 576px) {
            .wishlist-grid {
                grid-template-columns: 1fr;
            }
            
            .section-title {
                font-size: 26px;
            }
        }
     </style> 
   </head> 
 <body>
    <!-- Header -->
    <header class="main-header">
        <div class="header-container">
            <a href="#" class="logo">
                <i class="fas fa-book-open"></i>
                Bookitoo
            </a>
            <nav>
                <ul class="nav-menu">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="books.php">Categories</a></li>
                    <li><a href="acc.php">shopping cart</a></li>
                </ul>
            </nav>
            <div class="header-actions">
                
                <div class="header-icon">
                        <?php if (isset($_SESSION['user_id'])): ?>
                     <a href="logout.php"><i class="fas fa-sign-out-alt"></i></a>
                      <?php else: ?>
                     <a href="login.php"><i class="fas fa-user"></i></a>
                     <?php endif; ?>
                </div>
                <div class="header-icon">
                  <a href="wishlist.php">
                    <i class="fas fa-heart"></i>
                      <span class="wishlist-count">0</span>
                  </a>
            </div>
                <div class="header-icon">
                    <a href="acc.php">
                    <i class="fas fa-shopping-cart"></i>
                </a>
            </div>

        </div>
    </header>

    
    <!-- Page Title -->
    <div class="page-title-container">
        <h1 class="section-title">My Wishlist</h1>
    </div>
     
    <div class="wishlist-container">
    <?php if (empty($wishlist_books)): ?>
        <div class="wishlist-empty">
            <i class="fas fa-heart-broken"></i>
            <h3>Your wishlist is empty</h3>
            <p>Looks like you haven't added any books to your wishlist yet.</p>
            <a href="index.php" class="add-to-cart-btn"><i class="fas fa-book"></i> Browse Books</a>
        </div>
    <?php else: ?>
        <div class="wishlist-grid">
            <?php foreach ($wishlist_books as $book): ?>
                <div class="wishlist-item">
                    <img src="<?= htmlspecialchars($book['image_path']) ?>" alt="<?= htmlspecialchars($book['title']) ?>">
                    <div class="wishlist-item-content">
                        <div class="wishlist-item-title"><?= htmlspecialchars($book['title']) ?></div>
                        <div class="wishlist-item-author">by <?= htmlspecialchars($book['author']) ?></div>
                        <div class="wishlist-item-price">$<?= number_format($book['price'], 2) ?></div>
                        <div class="wishlist-item-description"><?= htmlspecialchars($book['description']) ?></div>
                        <form method="POST" style="margin-bottom: 10px;">
                            <input type="hidden" name="add_to_cart_book_id" value="<?= $book['id'] ?>">
                            <button class="add-to-cart-btn" type="submit">
                                <i class="fas fa-shopping-cart"></i> Add to Cart
                            </button>
                        </form>
                        <form method="POST">
                            <input type="hidden" name="remove_book_id" value="<?= $book['id'] ?>">
                            <button class="add-to-cart-btn" style="background-color: #c0392b;" type="submit">
                                <i class="fas fa-trash"></i> Remove
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
