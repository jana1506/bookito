<?php
session_start();

// Database configuration
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'bookito');

// Establish connection
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$errors = [];
$success = "";

// REGISTER USER
if (isset($_POST['register'])) {
    $fullname = $conn->real_escape_string($_POST['fullname']);
    $email = $conn->real_escape_string($_POST['email']);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format (must be name@address.format)";
    }
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    // Form validation
    if (empty($fullname)) { $errors[] = "Full name is required"; }
    if (empty($email)) { $errors[] = "Email is required"; }
    if (empty($_POST['password'])) { $errors[] = "Password is required"; }
    
    // Check if email exists
    $check = $conn->query("SELECT id FROM users WHERE email='$email'");
    
    if ($check->num_rows > 0) {
        $errors[] = "Email already exists";
    } else {
        $insert = $conn->query("INSERT INTO users (fullname, email, password) VALUES ('$fullname', '$email', '$password')");
        
        if ($insert) {
            // Get the newly created user
            $result = $conn->query("SELECT * FROM users WHERE email='$email'");
            $user = $result->fetch_assoc();
            
            // Log user in
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['success'] = "Registration successful!";
            
            header('Location: index.php');
            exit;
        } else {
            $errors[] = "Registration failed";
        }
    }
    
    $_SESSION['errors'] = $errors;
    header('Location: login.php');
    exit;
}

// LOGIN USER
if (isset($_POST['login'])) {
    $email = $conn->real_escape_string($_POST['email']);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format (must be name@address.format)";
    }

    $password = $_POST['password'];
    
    if (empty($email)) {
        $errors[] = "Email is required";
    }
    if (empty($password)) {
        $errors[] = "Password is required";
    }
    
    if (count($errors) == 0) {
        $query = "SELECT * FROM users WHERE email='$email'";
        $result = $conn->query($query);
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['fullname'] = $user['fullname'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['success'] = "You are now logged in";
                
                header('Location: index.php');
                exit;
            } else {
                $errors[] = "Wrong email/password combination";
            }
        } else {
            $errors[] = "Wrong email/password combination";
        }
    }
    
    $_SESSION['errors'] = $errors;
    header('Location: login.php');
    exit;
}

// ADD TO CART
if (isset($_POST['add_to_cart'])) {
    if (!isset($_SESSION['user_id'])) {
        // To ensure JSON response for fetch API if not redirecting
        // header('Content-Type: application/json');
        // echo json_encode(['error' => 'User not logged in', 'redirect' => 'login.php']);
        $_SESSION['errors'] = ["You must be logged in to add items to cart"];
        header('Location: login.php'); // This redirect might be problematic for fetch API calls expecting JSON
        exit;
    }
    
    // It's good practice to re-establish connection if server.php can be long-running
    // or if other parts of the script might close it.
    // However, your current server.php structure has $conn open at the top.
    // $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    // if ($conn->connect_error) { /* handle error */ }


    $user_id = $_SESSION['user_id'];
    $book_id = $conn->real_escape_string($_POST['book_id']);
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    
    if ($quantity <= 0) { // Ensure quantity is positive
        // header('Content-Type: application/json');
        // echo json_encode(['error' => 'Invalid quantity']);
        echo "Invalid quantity!"; // Or return a JSON error
        exit;
    }

    // Check if book already in cart
    $check_stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND book_id = ?");
    $check_stmt->bind_param("ii", $user_id, $book_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update quantity
        $cart_item = $result->fetch_assoc();
        $new_quantity = $cart_item['quantity'] + $quantity;
        $update_stmt = $conn->prepare("UPDATE cart SET quantity = ?, added_at = NOW() WHERE id = ?");
        $update_stmt->bind_param("ii", $new_quantity, $cart_item['id']);
        $update_stmt->execute();
        $update_stmt->close();
    } else {
        // Add new item
        $insert_stmt = $conn->prepare("INSERT INTO cart (user_id, book_id, quantity, added_at) VALUES (?, ?, ?, NOW())");
        $insert_stmt->bind_param("iii", $user_id, $book_id, $quantity);
        $insert_stmt->execute();
        $insert_stmt->close();
    }
    $check_stmt->close();
    
    // Return success message (preferably JSON for fetch API)
    // header('Content-Type: application/json');
    // echo json_encode(['success' => 'Book added to cart!']);
    echo "Book added to cart!"; // Kept original for consistency, but JSON is better for fetch.
    exit;
}
// REMOVE FROM CART
if (isset($_GET['remove_from_cart'])) {
    if (!isset($_SESSION['user_id'])) {
        $errors[] = "You must be logged in to modify your cart";
        $_SESSION['errors'] = $errors;
        header('Location: login.php');
        exit;
    }
    
    $user_id = $_SESSION['user_id'];
    $book_id = $conn->real_escape_string($_GET['remove_from_cart']);
    
    $conn->query("DELETE FROM cart WHERE user_id='$user_id' AND book_id='$book_id'");
    
    $_SESSION['success'] = "Book removed from cart";
    header('Location: acc.php');
    exit;
}

// UPDATE CART QUANTITY
if (isset($_POST['update_quantity'])) {
    if (!isset($_SESSION['user_id'])) {
        $errors[] = "You must be logged in to modify your cart";
        $_SESSION['errors'] = $errors;
        header('Location: login.php');
        exit;
    }
    
    $user_id = $_SESSION['user_id'];
    $book_id = $conn->real_escape_string($_POST['book_id']);
    $quantity = (int)$_POST['quantity'];
    
    if ($quantity > 0) {
        $conn->query("UPDATE cart SET quantity='$quantity' WHERE user_id='$user_id' AND book_id='$book_id'");
    } else {
        $conn->query("DELETE FROM cart WHERE user_id='$user_id' AND book_id='$book_id'");
    }
    
    $_SESSION['success'] = "Cart updated";
    header('Location: acc.php');
    
    exit;
}

// Close connection
$conn->close();
?>