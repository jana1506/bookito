<?php

include('server.php'); // This will also start the session

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
$cart_items = [];
$subtotal = 0;

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
} else {
    $user_id = $_SESSION['user_id'];
    // Using prepared statement to prevent SQL injection
    $stmt = $conn->prepare("SELECT b.id, b.title, b.author, b.price, b.image_path, c.quantity
                            FROM cart c
                            JOIN books b ON c.book_id = b.id
                            WHERE c.user_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $cart_items[] = $row;
                $subtotal += $row['price'] * $row['quantity'];
            }
        } else {
            echo "Error fetching cart items: " . $conn->error; // Log this error properly in production
        }
        $stmt->close();
    } else {
        echo "Error preparing statement: " . $conn->error; // Log this error
    }
}
$conn->close();

$shipping = 5.00; // Fixed shipping cost, only if there are items
$total = 0;
if ($subtotal > 0) {
    $total = $subtotal + $shipping;
} else {
    $shipping = 0; // No shipping cost if cart is empty
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookitoo - Shopping Cart</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Add your existing CSS here */
        /* Ensure you have styles for the header, footer, and basic layout */

        body {
            font-family: 'Arial', sans-serif;
            background-color: #f5f2e9;
            margin: 0;
            padding-top: 80px; /* Adjust based on your header height */
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

         .main-header {
            background-color: #2c1a1d;
            color: #fff;
            padding: 15px 0;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            position: fixed; /* Changed to fixed for consistent top placement */
            top: 0;
            left: 0;
            width: 100%; /* Ensure it spans the full width */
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

        .header-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .header-icon {
            color: #fff;
            font-size: 20px;
            position: relative;
            cursor: pointer;
            transition: color 0.3s ease;
        }
         .header-icon a { /* Ensure links within header-icon are also white by default */
            color: #fff;
            text-decoration: none;
        }

        .header-icon:hover, .header-icon:hover a {
            color: #f2d0a4;
        }


        .cart-count, .wishlist-count { /* Combined for similar styling */
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: #f2d0a4;
            color: #2c1a1d;
            font-size: 10px;
            font-weight: bold;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
        }


        .cart-container {
            max-width: 900px;
            margin: 20px auto;
            padding: 20px;
            background-color: #fff;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            flex-grow: 1; /* Allows footer to be pushed down */
        }

        h1 {
            text-align: center;
            color: #3a2517;
            margin-bottom: 30px;
        }

        .cart-items {
            border-top: 1px solid #eee;
            padding-top: 20px;
        }

        .cart-item {
            display: flex;
            align-items: center;
            border-bottom: 1px solid #eee;
            padding: 20px 0;
            margin-bottom: 20px;
            gap: 15px; /* Added gap for spacing */
        }

        .cart-item-image {
            width: 80px;
            height: 100px; /* Adjusted for typical book proportions */
            object-fit: cover;
            /* margin-right: 20px; */ /* Replaced by gap */
            border-radius: 4px;
            border: 1px solid #ddd;
        }

        .cart-item-details {
            flex-grow: 1;
        }

        .cart-item-details h3 {
            margin: 0 0 5px 0;
            color: #3a2517;
            font-size: 18px;
        }

        .cart-item-details p {
            margin: 0 0 10px 0;
            color: #777;
            font-size: 14px;
        }

        .cart-item-price {
            font-weight: bold;
            color: #8b5a2b;
            font-size: 16px;
            /* margin-right: 20px; */ /* Replaced by gap */
            width: 80px; /* Fixed width for price */
            text-align: right;
        }

        .cart-item-quantity {
            display: flex;
            align-items: center;
            gap: 5px; /* Reduced gap for quantity controls */
            /* margin-right: 20px; */ /* Replaced by gap */
        }

        .quantity-control { /* Renamed from quantity-input for clarity */
            width: 50px; /* Slightly wider for easier interaction */
            padding: 8px; /* Increased padding */
            text-align: center;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 16px;
            -moz-appearance: textfield; /* Hide spinner buttons for Firefox */
        }
         .quantity-control::-webkit-outer-spin-button,
         .quantity-control::-webkit-inner-spin-button {
            -webkit-appearance: none; /* Hide spinner buttons for Chrome/Safari */
            margin: 0;
        }
        .quantity-btn { /* Style for +/- buttons if you add them */
            background-color: #f0f0f0;
            border: 1px solid #ccc;
            color: #333;
            cursor: pointer;
            padding: 8px 10px;
            border-radius: 4px;
            font-size: 16px;
            line-height: 1;
        }
        .quantity-btn:hover {
            background-color: #e0e0e0;
        }


        .remove-item {
            background-color: #d9534f;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            font-size: 14px; /* Adjusted for consistency */
        }

        .remove-item:hover {
            background-color: #c9302c;
        }

        .cart-summary {
            border-top: 1px solid #eee;
            padding-top: 20px;
            margin-top: 20px;
            text-align: right;
        }

        .cart-summary p {
            margin: 5px 0;
            font-size: 16px;
            color: #555;
        }

        .cart-summary .total {
            font-size: 20px;
            font-weight: bold;
            color: #3a2517;
            margin-top: 10px;
        }

        .checkout-button { /* This is the "Proceed to Checkout" button */
            display: block;
            width: 100%;
            padding: 15px;
            background-color: #f2d0a4;
            color: #2c1a1d;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.3s ease;
            margin-top: 30px;
        }

        .checkout-button:hover {
            background-color: #e6c092;
            transform: translateY(-2px);
        }
        .checkout-button:disabled {
            background-color: #ccc;
            cursor: not-allowed;
            transform: none;
        }


         /* Style for the hidden update form */
        .update-cart-form {
            display: none; /* Hide this form */
        }

        /* --- NEW Checkout Information Form Styles --- */
        .checkout-form-section { /* This is for the new form area */
            margin-top: 40px;
            padding-top: 30px;
            border-top: 1px solid #eee;
        }

        .checkout-form-section h2 {
            text-align: center;
            color: #3a2517;
            margin-bottom: 20px;
        }

        .checkout-form { /* This is the <form> element itself */
            display: grid;
            grid-template-columns: 1fr; /* Default to single column */
            gap: 20px;
        }
        @media (min-width: 600px) { /* Two columns for wider screens */
            .checkout-form {
                grid-template-columns: 1fr 1fr;
            }
        }


        .form-group {
            margin-bottom: 15px;
        }
        /* Make address span full width if in two-column layout */
        .form-group.full-width {
            grid-column: 1 / -1;
        }


        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #555;
        }

        .form-group input[type="text"], 
        .form-group input[type="tel"] { /* Added tel for phone */
            width: 100%;
            padding: 12px; /* Increased padding */
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 16px;
            box-sizing: border-box; /* Ensures padding doesn't add to width */
        }

         .confirm-checkout-button { /* This is the "Confirm Order & Complete" button */
            grid-column: 1 / -1; /* Span across all columns */
            padding: 15px;
            background-color: #8b5a2b;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s ease;
            margin-top: 10px;
        }

        .confirm-checkout-button:hover {
            background-color: #6d4726;
        }
         .confirm-checkout-button:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }

        /* --- Empty Cart Message Style --- */
        .empty-cart-message {
            text-align: center;
            font-size: 18px;
            color: #777;
            margin-top: 50px;
            padding: 20px;
            background-color: #fff8f0;
            border: 1px dashed #e6c092;
            border-radius: 8px;
        }
         .empty-cart-message a {
            color: #8b5a2b;
            font-weight: bold;
            text-decoration: underline;
        }
         .empty-cart-message a:hover {
            color: #6d4726;
        }


         /* Animation for cart count */
            .pulse {
                animation: pulseEffect 0.5s ease-in-out;
            }
            @keyframes pulseEffect {
                0% { transform: scale(1); }
                50% { transform: scale(1.3); }
                100% { transform: scale(1); }
            }

         /* Toast Notification Styles (copy from books.php or ensure it's globally available) */
            .toast {
                position: fixed;
                bottom: 20px;
                left: 50%;
                transform: translateX(-50%);
                padding: 12px 24px;
                background: #2c1a1d;
                color: white;
                border-radius: 4px;
                opacity: 0;
                transition: opacity 0.3s ease-in-out, transform 0.3s ease-in-out, bottom 0.3s ease-in-out;
                z-index: 2000; /* Make sure it's above other elements */
                box-shadow: 0 2px 10px rgba(0,0,0,0.2);
                pointer-events: none; /* Allow clicks to pass through */
                max-width: 90%; /* Prevent overflow on small screens */
                text-align: center;
            }
            .toast.show {
                opacity: 1;
                bottom: 40px; /* Move up slightly more when shown */
                transform: translateX(-50%) translateY(0); 
            }
            .toast.error { background: #d9534f; }
            .toast.success { background: #28a745; } 
            .toast.warning { background: #ffc107; color: #333;} 

             .footer {
            background-color: #2c1a1d;
            color: #fff;
            padding: 60px 20px 30px;
            margin-top: auto; /* Push footer to the bottom */
        }

        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); /* Responsive columns */
            gap: 40px;
        }

        .footer-column h3 {
            color: #f2d0a4;
            font-size: 20px;
            margin-bottom: 20px;
            position: relative;
        }

        .footer-column h3:after {
            content: '';
            position: absolute;
            left: 0;
            bottom: -10px;
            width: 40px;
            height: 2px;
            background-color: #f2d0a4;
        }

        .footer-links {
            list-style: none;
            padding: 0; /* Reset default padding */
        }

        .footer-links li {
            margin-bottom: 12px;
        }

        .footer-links a {
            color: #a89a94;
            text-decoration: none;
            transition: color 0.3s ease;
            font-size: 14px;
        }

        .footer-links a:hover {
            color: #f2d0a4;
        }

        .footer-social {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .footer-social a {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 40px;
            height: 40px;
            background-color: #3d2a2e;
            color: #f2d0a4;
            border-radius: 50%;
            transition: all 0.3s ease;
            font-size: 18px; /* Icon size */
        }

        .footer-social a:hover {
            background-color: #f2d0a4;
            color: #2c1a1d;
            transform: translateY(-3px);
        }

        .footer-bottom {
            text-align: center;
            padding-top: 40px;
            margin-top: 40px;
            border-top: 1px solid #3d2a2e;
            color: #a89a94;
            font-size: 14px;
        }
    </style>
</head>
<body>
     <header class="main-header">
        <div class="header-container">
            <a href="index.php" class="logo"> <i class="fas fa-book-open"></i>
                Bookitoo
            </a>
            <nav>
                <ul class="nav-menu">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="books.php">Categories</a></li>
                     <li><a href="acc.php">Shopping Cart</a></li>
                </ul>
            </nav>
            <div class="header-actions">
                <div class="header-icon">
                     <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="logout.php" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
                    <?php else: ?>
                        <a href="login.php" title="Login/Register"><i class="fas fa-user"></i></a>
                    <?php endif; ?>
                </div>
                 <div class="header-icon">
                  <a href="wishlist.php" title="Wishlist">
                    <i class="fas fa-heart"></i>
                      <span class="wishlist-count">0</span> </a>
                </div>
                <div class="header-icon">
                     <a href="acc.php" title="Shopping Cart">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-count">0</span> </a>
                </div>
            </div>
        </div>
    </header>

    <div class="cart-container">
        <h1>Shopping Cart</h1>

        <?php if (empty($cart_items)): ?>
            <p class="empty-cart-message">Your cart is currently empty. <a href="books.php">Start shopping!</a></p>
        <?php else: ?>
            <div class="cart-items">
                <?php foreach ($cart_items as $item): ?>
                    <div class="cart-item" data-book-id="<?= $item['id'] ?>">
                        <img src="<?= htmlspecialchars($item['image_path']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" class="cart-item-image">
                        <div class="cart-item-details">
                            <h3><?= htmlspecialchars($item['title']) ?></h3>
                            <p>by <?= htmlspecialchars($item['author']) ?></p>
                        </div>
                        <div class="cart-item-price" data-price="<?= $item['price'] ?>">$<?= number_format($item['price'], 2) ?></div>
                        <div class="cart-item-quantity">
                            <input type="number" value="<?= $item['quantity'] ?>" min="1" class="quantity-control" data-book-id="<?= $item['id'] ?>" aria-label="Quantity for <?= htmlspecialchars($item['title']) ?>">
                            </div>
                        <div class="cart-item-total" data-total-item-price="<?= $item['price'] * $item['quantity'] ?>">
                            $<?= number_format($item['price'] * $item['quantity'], 2) ?>
                        </div>
                        <button class="remove-item" data-book-id="<?= $item['id'] ?>" aria-label="Remove <?= htmlspecialchars($item['title']) ?> from cart"><i class="fas fa-trash"></i> Remove</button>

                         <form action="server.php" method="POST" class="update-cart-form" id="update-form-<?= $item['id'] ?>">
                             <input type="hidden" name="book_id" value="<?= $item['id'] ?>">
                            <input type="hidden" name="quantity" value="<?= $item['quantity'] ?>" class="hidden-quantity-input">
                            <input type="hidden" name="update_cart_quantity" value="1"> <button type="submit" class="hidden-update-button" style="display: none;">Update</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="cart-summary">
                <p>Subtotal: <span id="cart-subtotal">$<?= number_format($subtotal, 2) ?></span></p>
                <p>Shipping: <span id="cart-shipping">$<?= number_format($shipping, 2) ?></span></p>
                <p class="total">Total: <span id="cart-total">$<?= number_format($total, 2) ?></span></p>
            </div>
            
            <button class="checkout-button" id="proceed-to-user-details" <?php echo empty($cart_items) ? 'disabled' : ''; ?>>Proceed to Enter Details</button>

            <div class="checkout-form-section" id="user-details-form-section" style="display: none;">
                <h2>Shipping & Contact Information</h2>
                <form action="buy_book.php" method="POST" class="checkout-form" id="confirm-order-form">

                    <div class="form-group">
                        <label for="first_name">First Name:</label>
                        <input type="text" id="first_name" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label for="last_name">Last Name:</label>
                        <input type="text" id="last_name" name="last_name" required>
                    </div>
                    <div class="form-group full-width"> 
                        <label for="address">Address:</label>
                        <input type="text" id="address" name="address" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number:</label>
                        <input type="tel" id="phone" name="phone" required pattern="[0-9\s\-+()]*" title="Please enter a valid phone number">
                    </div>
                    
                    <input type="hidden" name="confirm_order_and_clear_cart" value="1">
                    
                    <button type="submit" class="confirm-checkout-button">Confirm Order & Complete</button>
                </form>
            </div>

        <?php endif; ?>

    </div>
    
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-column">
                <h3>About Bookitoo</h3>
                <ul class="footer-links">
                    <li><a href="#">Our Story</a></li>
                    <li><a href="#">Blog</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Customer Service</h3>
                <ul class="footer-links">
                    <li><a href="#">FAQ</a></li>
                    <li><a href="#">Shipping & Returns</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Explore</h3>
                <ul class="footer-links">
                    <li><a href="books.php">New Releases</a></li>
                    <li><a href="books.php">Bestsellers</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Connect With Us</h3>
                <div class="footer-social">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date("Y"); ?> Bookitoo. All rights reserved. | Privacy Policy | Terms of Service</p>
        </div>
    </footer>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // --- Toast Notification Function (ensure it's available) ---
    function showToast(message, type = 'success') {
        const existingToasts = document.querySelectorAll('.toast');
        existingToasts.forEach(t => t.remove());

        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.textContent = message;
        document.body.appendChild(toast);

        setTimeout(() => {
            toast.classList.add('show');
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 500);
            }, 3000);
        }, 100);
    }

    // --- Update Cart Summary ---
    function updateCartSummary() {
        let newSubtotal = 0;
        document.querySelectorAll('.cart-item').forEach(item => {
            const price = parseFloat(item.querySelector('.cart-item-price').dataset.price);
            const quantity = parseInt(item.querySelector('.quantity-control').value);
            if (!isNaN(price) && !isNaN(quantity)) {
                const itemTotal = price * quantity;
                item.querySelector('.cart-item-total').textContent = '$' + itemTotal.toFixed(2);
                item.querySelector('.cart-item-total').dataset.totalItemPrice = itemTotal;
                newSubtotal += itemTotal;
            }
        });

        const shippingCost = newSubtotal > 0 ? 5.00 : 0;
        const newTotal = newSubtotal + shippingCost;

        document.getElementById('cart-subtotal').textContent = '$' + newSubtotal.toFixed(2);
        document.getElementById('cart-shipping').textContent = '$' + shippingCost.toFixed(2);
        document.getElementById('cart-total').textContent = '$' + newTotal.toFixed(2);

        // Enable/disable checkout button based on cart content
        const proceedButton = document.getElementById('proceed-to-user-details');
        if (proceedButton) {
            proceedButton.disabled = newSubtotal === 0;
        }
         if (newSubtotal === 0 && document.querySelector('.cart-items')) { // Check if cart items container exists
            const cartContainer = document.querySelector('.cart-container');
            cartContainer.innerHTML = `<h1>Shopping Cart</h1><p class="empty-cart-message">Your cart is currently empty. <a href="books.php">Start shopping!</a></p>`;
            // Hide the user details form if it was visible
            const userDetailsForm = document.getElementById('user-details-form-section');
            if (userDetailsForm) userDetailsForm.style.display = 'none';
        }
    }


    // --- Quantity Control Logic ---
    document.querySelectorAll('.quantity-control').forEach(input => {
        input.addEventListener('change', function() {
            let newQuantity = parseInt(this.value);
            const bookId = this.dataset.bookId;

            if (isNaN(newQuantity) || newQuantity < 1) {
                newQuantity = 1; // Default to 1 if invalid or less than 1
                this.value = newQuantity;
                showToast('Quantity must be at least 1.', 'warning');
            }
            
            // Update the hidden form's quantity input
            const form = document.getElementById(`update-form-${bookId}`);
            if (form) {
                const hiddenQuantityInput = form.querySelector('.hidden-quantity-input');
                if (hiddenQuantityInput) {
                    hiddenQuantityInput.value = newQuantity;
                }
                // Programmatically submit the hidden form for update
                const updateBtn = form.querySelector('.hidden-update-button');
                if (updateBtn) {
                    updateBtn.click(); // This will submit the form via POST and reload the page
                }
            }
            updateCartSummary(); // Update summary client-side for immediate feedback before reload
        });
    });

    // --- Remove Item Logic ---
    document.querySelectorAll('.remove-item').forEach(button => {
        button.addEventListener('click', function() {
            const bookId = this.dataset.bookId;
            const cartItemElement = this.closest('.cart-item');

            // Optimistically remove from UI and update summary
            if (cartItemElement) {
                cartItemElement.remove();
                updateCartSummary(); 
                updateCartCountHeader(); // Also update header count
            }
            showToast('Item removed from cart.', 'success');

            // Send request to server to remove from DB (this will redirect)
            window.location.href = `server.php?remove_from_cart=${bookId}`;
        });
    });

    // --- Cart Count in Header ---
    function updateCartCountHeader() {
        fetch('get_cart_count.php')
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok for cart count.');
                }
                return response.json();
            })
            .then(data => {
                const cartCountEl = document.querySelector('.main-header .cart-count');
                if (cartCountEl) {
                    cartCountEl.textContent = data.count || '0';
                    if (data.count > 0) { // Add pulse only if count is positive
                        cartCountEl.classList.remove('pulse');
                        void cartCountEl.offsetWidth; // Trigger reflow
                        cartCountEl.classList.add('pulse');
                    } else {
                        cartCountEl.classList.remove('pulse');
                    }
                }
            })
            .catch(error => console.error('Error updating cart count:', error));
    }
    updateCartCountHeader(); // Initial call

    // --- New Checkout Form Display Logic ---
    const proceedToUserDetailsButton = document.getElementById('proceed-to-user-details');
    const userDetailsFormSection = document.getElementById('user-details-form-section');
    const confirmOrderForm = document.getElementById('confirm-order-form');

    if (proceedToUserDetailsButton && userDetailsFormSection) {
        proceedToUserDetailsButton.addEventListener('click', function() {
            userDetailsFormSection.style.display = 'block'; // Or 'grid' if your CSS requires
            proceedToUserDetailsButton.style.display = 'none'; // Hide this button
            userDetailsFormSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }

    if (confirmOrderForm) {
        confirmOrderForm.addEventListener('submit', function(event) {
            const firstName = document.getElementById('first_name').value.trim();
            const lastName = document.getElementById('last_name').value.trim();
            const address = document.getElementById('address').value.trim();
            const phone = document.getElementById('phone').value.trim();
            let isValid = true;

            if (!firstName) {
                showToast('First name is required.', 'error');
                document.getElementById('first_name').focus();
                isValid = false;
            } else if (!lastName) {
                showToast('Last name is required.', 'error');
                 document.getElementById('last_name').focus();
                isValid = false;
            } else if (!address) {
                showToast('Address is required.', 'error');
                 document.getElementById('address').focus();
                isValid = false;
            } else if (!phone) {
                showToast('Phone number is required.', 'error');
                 document.getElementById('phone').focus();
                isValid = false;
            }
            // Basic phone pattern check (very lenient)
            else if (!/^[0-9\s\-+()]*$/.test(phone)) {
                showToast('Please enter a valid phone number.', 'error');
                document.getElementById('phone').focus();
                isValid = false;
            }


            if (!isValid) {
                event.preventDefault(); // Prevent form submission
            } else {
                const confirmButton = this.querySelector('.confirm-checkout-button');
                confirmButton.disabled = true;
                confirmButton.textContent = 'Processing...';
                showToast('Submitting your order...', 'success');
                // Form will submit to server.php
            }
        });
    }

    // --- Display Session Messages from PHP ---
    <?php if (isset($_SESSION['success'])): ?>
        showToast("<?php echo addslashes($_SESSION['success']); ?>", 'success');
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['errors']) && is_array($_SESSION['errors']) && count($_SESSION['errors']) > 0): ?>
        <?php foreach ($_SESSION['errors'] as $error): ?>
            showToast("<?php echo addslashes($error); ?>", 'error');
        <?php endforeach; ?>
        <?php unset($_SESSION['errors']); ?>
    <?php elseif (isset($_SESSION['errors']) && !is_array($_SESSION['errors'])): // Handle single error string ?>
        showToast("<?php echo addslashes($_SESSION['errors']); ?>", 'error');
        <?php unset($_SESSION['errors']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['warning'])): ?>
        showToast("<?php echo addslashes($_SESSION['warning']); ?>", 'warning');
        <?php unset($_SESSION['warning']); ?>
    <?php endif; ?>

    // Initial call to update summary on page load
    if (document.querySelectorAll('.cart-item').length > 0) {
        updateCartSummary();
    }


}); // End DOMContentLoaded
</script>
</body>
</html>