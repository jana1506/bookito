<?php
include('server.php');

// Establish database connection
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- Filtering Logic Starts Here ---

// Initialize filter variables with default values
$search_term = '';
$selected_categories = []; // Array to hold selected category names
$selected_formats = [];     // Array to hold selected format names (assuming you have a 'format' column in your 'books' table)
$min_price = 0;
$max_price = 100; // Default max price (adjust based on your book prices)

// Check for GET parameters and sanitize them
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_term = $conn->real_escape_string($_GET['search']);
}

if (isset($_GET['categories']) && is_array($_GET['categories'])) {
    // Sanitize each category name
    $selected_categories = array_map(function($cat) use ($conn) {
        return $conn->real_escape_string($cat);
    }, $_GET['categories']);
} else {
    // If no categories are selected, default to including all categories
    // You might want to fetch all distinct categories from the database here
    // For now, we'll assume if the parameter isn't set, no category filter is applied.
    // If you want checkboxes unchecked by default to mean "show all", remove the else block.
    // If checkboxes checked by default mean "show all", you'll need more complex JS or PHP.
    // Let's assume if the parameter is not sent or empty, no category filter is applied.
     $selected_categories = []; // Explicitly keep empty if not set or empty
}


if (isset($_GET['formats']) && is_array($_GET['formats'])) {
    // Sanitize each format name
    $selected_formats = array_map(function($format) use ($conn) {
        return $conn->real_escape_string($format);
    }, $_GET['formats']);
} else {
     $selected_formats = []; // Explicitly keep empty if not set or empty
}


if (isset($_GET['price_range'])) {
    // Assuming price_range is a single value from the range input
    $max_price = max(0, min(100, (int)$_GET['price_range'])); // Sanitize and cap between 0 and 100
}


// Build the SQL query dynamically based on filters
$sql = "SELECT * FROM books WHERE 1"; // Start with a true condition

// Add search term filter
if (!empty($search_term)) {
    $sql .= " AND (title LIKE '%$search_term%' OR author LIKE '%$search_term%' OR description LIKE '%$search_term%')";
}

// Add category filter
if (!empty($selected_categories)) {
    $sql .= " AND category IN ('" . implode("','", $selected_categories) . "')";
}

// Add format filter (assuming you have a 'format' column in your 'books' table)
// If you don't have a 'format' column, you'll need to adjust this or remove it.
// This assumes the 'format' column stores values like 'Hardcover', 'Paperback', etc.
if (!empty($selected_formats)) {
     // Assuming a single format is selected by default in the sidebar checkboxes (e.g. Hardcover is checked)
    // If you have multiple formats per book, this logic needs adjustment (e.g., JOIN with a book_formats table)
     // For simple filtering where a book has one format:
     $sql .= " AND format IN ('" . implode("','", $selected_formats) . "')";
}


// Add price range filter
$sql .= " AND price BETWEEN $min_price AND $max_price";

// Add ordering
$sql .= " ORDER BY category, id";

// --- Filtering Logic Ends Here ---


// Fetch books based on the constructed query
$books_result = $conn->query($sql);

$books_by_category = [];
if ($books_result) {
    while ($book = $books_result->fetch_assoc()) {
        // If categories were filtered, only add books belonging to selected categories
        // (The WHERE clause already handles this, but this is a double check and structures by filtered categories)
        if (empty($selected_categories) || in_array($book['category'], $selected_categories)) {
             $books_by_category[$book['category']][] = $book;
        } else if (isset($_GET['categories']) && count($_GET['categories']) === 0) {
             // If the categories parameter was sent but empty (meaning show no categories),
             // then we don't add this book. The previous condition handles the opposite.
        } else if (!isset($_GET['categories'])) {
             // If the categories parameter was NOT sent, show all categories
            $books_by_category[$book['category']][] = $book;
        }
    }
} else {
    // Handle query error if needed
    echo "Error fetching books: " . $conn->error;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BookHaven - Premium Online Bookstore</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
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

        .header-icon:hover {
            color: #f2d0a4;
        }

        .cart-count {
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
        /* Hero Section */
        .hero-section {
            background: linear-gradient(to right, rgba(44, 26, 29, 0.9), rgba(44, 26, 29, 0.7)), url('book bg2.jpg');
            background-size: cover;
            background-position: center;
            height: 400px;
            display: flex;
            align-items: center;
            padding: 0 20px;
            position: relative;
        }

        .hero-content {
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .hero-text {
            color: #fff;
            max-width: 500px;
        }

        .hero-text h1 {
            font-size: 42px;
            margin-bottom: 20px;
            color: #fff;
            text-align: left;
        }

        .hero-text p {
            font-size: 18px;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .hero-btn {
            display: inline-block;
            background-color: #f2d0a4;
            color: #2c1a1d;
            padding: 12px 30px;
            border-radius: 30px;
            font-size: 16px;
            font-weight: bold;
            text-decoration: none;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .hero-btn:hover {
            background-color: #e6c092;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }

        .featured-book {
            position: relative;
        }

        .featured-book-img {
            width: 220px;
            height: 340px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.5);
            border-radius: 5px;
            transform: rotate(5deg);
            transition: all 0.5s ease;
            border: 1px solid #e0e0e0;
        }

        .featured-book-badge {
            position: absolute;
            top: -15px;
            right: -15px;
            background-color: #f2d0a4;
            color: #2c1a1d;
            font-size: 14px;
            font-weight: bold;
            padding: 8px 15px;
            border-radius: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            transform: rotate(5deg);
        }

        .featured-book:hover .featured-book-img {
            transform: rotate(8deg) scale(1.05);
        }

        /* Sidebar Styles */
        .content-wrapper {
            display: flex;
            flex: 1;
        }

        .sidebar {
            width: 280px;
            background-color: #2c1a1d;
            color: #fff;
            padding: 20px;
            height: 100vh;
            position: sticky;
            top: 80px;
            overflow-y: auto;
            max-height: calc(100vh - 80px);
        }

        .sidebar-title {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 20px;
            color: #f2d0a4;
            padding-bottom: 15px;
            border-bottom: 1px solid #3d2a2e;
        }

        .search-box {
            margin-bottom: 25px;
            position: relative;
        }

        .search-box input {
            width: 100%;
            padding: 12px 15px;
            padding-right: 40px;
            border-radius: 30px;
            border: none;
            background-color: #3d2a2e;
            color: #fff;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            outline: none;
            box-shadow: 0 0 0 2px #f2d0a4;
        }

        .search-box input::placeholder {
            color: #a89a94;
        }

        .search-box i {
            position: absolute;
            right: 15px;
            top: 14px;
            color: #a89a94;
        }

        .filter-section h3 {
            margin-bottom: 15px;
            color: #f2d0a4;
            font-size: 18px;
        }

        .filter-options {
            margin-bottom: 25px;
        }

        .filter-option {
            display: flex;
            align-items: center;
            margin-bottom: 12px;
            cursor: pointer;
        }

        .filter-option input {
            margin-right: 12px;
            cursor: pointer;
            width: 16px;
            height: 16px;
            accent-color: #f2d0a4;
        }

        .filter-option label {
            cursor: pointer;
            user-select: none;
        }

        .price-range {
            margin-top: 15px;
        }

        .price-range input {
            width: 100%;
            background: #3d2a2e;
            -webkit-appearance: none;
            height: 6px;
            border-radius: 5px;
            margin-bottom: 15px;
        }

        .price-range input::-webkit-slider-thumb {
            -webkit-appearance: none;
            width: 18px;
            height: 18px;
            background: #f2d0a4;
            border-radius: 50%;
            cursor: pointer;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }

        .price-labels {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
            color: #a89a94;
        }

        /* Main Content Styles */
        .main-content {
            flex: 1;
            padding: 30px 20px;
            min-height: 100vh;
        }

        .library-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .section-title {
            text-align: center;
            margin: 20px 0 40px;
            color: #3a2517;
            font-size: 32px;
            font-weight: bold;
            position: relative;
        }

        .section-title:after {
            content: "";
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background-color: #d4a76a;
        }

        .bookshelf {
            background-color: #8b5a2b;
            position: relative;
            height: 320px;
            margin-bottom: 70px;
            border-radius: 8px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.4);
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200" viewBox="0 0 200 200"><rect width="200" height="200" fill="%236b4423"/><path d="M0,0 L200,0 L200,200 L0,200 Z" fill="%238b5a2b" fill-opacity="0.7"/><rect x="0" y="0" width="200" height="30" fill="%236b4423"/><rect x="0" y="170" width="200" height="30" fill="%236b4423"/></svg>');
            background-size: cover;
            padding: 35px 0;
            overflow: hidden;
        }

        .shelf-shadow {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 35px;
            background: linear-gradient(to bottom, rgba(0, 0, 0, 0.1), rgba(0, 0, 0, 0.5));
            border-bottom-left-radius: 8px;
            border-bottom-right-radius: 8px;
        }

        .shelf-top {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 12px;
            background-color: #6b4423;
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
        }

        .books-container {
            display: flex;
            justify-content: space-around;
            height: 250px;
            padding: 0 20px;
            align-items: flex-end;
            position: relative;
        }

        .book {
            width: 150px;
            height: 230px;
            box-shadow: 2px 2px 15px rgba(0, 0, 0, 0.5);
            transition: all 0.4s ease;
            position: relative;
            cursor: pointer;
            border-radius: 4px;
            background-color: #fff;
            overflow: hidden;
            margin: 0 15px;
            transform-origin: bottom center;
            border: 1px solid #e0e0e0;
        }

        .book:nth-child(odd) {
            height: 220px;
        }

        .book:nth-child(3n) {
            height: 240px;
        }

        .book img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .book:before {
            content: "";
            position: absolute;
            left: 0;
            top: 0;
            width: 8px;
            height: 100%;
            background: linear-gradient(to right, rgba(0,0,0,0.1), rgba(0,0,0,0));
        }



        .book-info {
            position: absolute;
            bottom: -80px;
            left: 0;
            right: 0;
            padding: 12px;
            background: rgba(0, 0, 0, 0.85);
            color: white;
            transition: all 0.4s ease;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .book:hover {
            transform: translateY(-25px) scale(1.08);
            z-index: 10;
            box-shadow: 0 20px 30px rgba(0, 0, 0, 0.5);
        }

        .book:hover .book-info {
            bottom: 0;
        }

        .book-reflection {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 30%;
            background: linear-gradient(to bottom, rgba(255,255,255,0.1), rgba(255,255,255,0.3));
            transform: scaleY(-1);
            opacity: 0.3;
            filter: blur(1px);
        }

        .book-title {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 5px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .book-author {
            font-size: 12px;
            font-style: italic;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            opacity: 0.8;
        }

        .category-title {
            margin-left: 20px;
            margin-bottom: 25px;
            color: #3a2517;
            font-size: 26px;
            font-weight: bold;
            display: flex;
            align-items: center;
        }

        .category-title:after {
            content: "";
            flex: 1;
            height: 2px;
            background-color: #d4a76a;
            margin-left: 15px;
        }

        /* Subscribe Section */
        .subscribe-section {
            background-color: #3a2517;
            padding: 60px 20px;
            text-align: center;
            margin-top: 40px;
        }

        .subscribe-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .subscribe-section h2 {
            color: #f2d0a4;
            font-size: 32px;
            margin-bottom: 20px;
        }

        .subscribe-section p {
            color: #fff;
            font-size: 16px;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .subscribe-form {
            display: flex;
            max-width: 500px;
            margin: 0 auto;
        }

        .subscribe-form input {
            flex: 1;
            padding: 15px 20px;
            border: none;
            border-radius: 30px 0 0 30px;
            font-size: 16px;
        }

        .subscribe-form button {
            background-color: #f2d0a4;
            color: #3a2517;
            border: none;
            padding: 15px 25px;
            border-radius: 0 30px 30px 0;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .subscribe-form button:hover {
            background-color: #e6c092;
        }

        /* Footer */
        .footer {
            background-color: #2c1a1d;
            color: #fff;
            padding: 60px 20px 30px;
        }

        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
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
        @import url('https://fonts.googleapis.com/css2?family=Playwrite+RO:wght@100..400&display=swap');
        /* Modal styles */
/* Modal base styles */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.8);
    z-index: 200;
    align-items: center;
    justify-content: center;
}

.modal-content {
    width: 90%;
    max-width: 900px;
    height: 500px;
    display: flex;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5);
    position: relative;
    animation: modalFadeIn 0.5s ease;
}

.modal-left {
    width: 40%;
    background: linear-gradient(135deg, #2c3e50 0%, #4a6572 25%, #6d8c99 50%, #9cb6b8 75%, #d1d8d9 100%);
    position: relative;
    display: flex;
    justify-content: center; /* Center book horizontally */
    align-items: center;
}
.modal-right {
    width: 60%;
    background-color: #fff;
    padding: 40px;
    position: relative;
    overflow-y: auto;
}

/* Import French-style fonts */
@import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Playfair+Display:ital,wght@0,400;0,700;1,400&display=swap');


.modal-book-container {
    position: absolute;
    left: 50%;
    top: 50%;
    transform: translate(-50%, -50%);
    z-index: 100;
    width: 220px;
    height: 340px;
}


.modal-book {
    position: relative;
    width: 220px;
    height: 340px;
    perspective: 1500px;
    transform-style: preserve-3d;
}


.book-cover {
    position: absolute;
    width: 100%;
    height: 100%;
    background-size: cover;
    background-position: center;
    transform-origin: left center;
    transition: transform 0.8s cubic-bezier(0.645, 0.045, 0.355, 1);
    box-shadow: 5px 10px 20px rgba(0,0,0,0.4);
    border-radius: 5px 2px 2px 5px;
    backface-visibility: hidden;
    z-index: 10;
    border: 1px solid #e0e0e0;
}

/* Book spine effect */
.book-spin {
    position: absolute;
    left: 0;
    width: 20px;
    height: 100%;
    background: linear-gradient(to right, #5d3a1a, #8b5a2b);
    transform-origin: left center;
    border-radius: 3px 0 0 3px;
    box-shadow: inset -2px 0 5px rgba(0,0,0,0.2);
}
/* Multiple page layers */
.book-pages {
    position: absolute;
    width: 100%;
    height: 100%;
    transform-style: preserve-3d;
}

.page {
    position: absolute;
    width: 96%;
    height: 98%;
    top: 1%;
    left: 3%;
    background: #f5f2e9;
    transform-origin: left center;
    border-radius: 1px 5px 5px 1px;
    overflow: hidden;
    transition: transform 0.6s cubic-bezier(0.645, 0.045, 0.355, 1);
}

/* Page content styling */
.page::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-image:
        linear-gradient(to right, rgba(0,0,0,0.1) 0%, rgba(0,0,0,0) 20%),
        repeating-linear-gradient(#f8f4e8, #f8f4e8 28px, #e9e1d0 28px, #e9e1d0 29px);
    box-shadow: inset 0 0 30px rgba(0,0,0,0.1);
}
* Staggered page transitions with unique content on each page */
.page:nth-child(1) {
    z-index: 6;
    transition: transform 0.7s cubic-bezier(0.645, 0.045, 0.355, 1);
}
.page:nth-child(1)::after {
    content: "Chapter I\A\A Once upon a time... there were a little girl called Cosette. \A\A She was living in a small village with her mother and father. \A\A They were very poor and they had to work hard to survive. \A\A One day, her father left the house and never came back. \A\A Her mother was very sad and she started to cry. \A\A Cosette was very worried about her mother.";
    position: absolute;
    font-family: 'Playwrite RO', serif;
    font-size: 16px;
    color: #3a2517;
    padding: 30px;
    white-space: pre-line;
    line-height: 1.6;
}

.page:nth-child(2) {
    z-index: 5;
    transition: transform 0.6s cubic-bezier(0.645, 0.045, 0.355, 1) 0.05s;
}
.page:nth-child(2)::after {
    content: "The characters:\A\A Jean Valjean:chil girl with \A blue eyes\A Cosette:strong man with\A brown eyes\A Javert:the lover of jean valjean\A Fantine:her old ex";
    position: absolute;
    font-family: 'Playwrite RO', serif;
    font-size: 16px;
    color: #3a2517;
    padding: 30px;
    white-space: pre-line;
    line-height: 1.6;
}

.page:nth-child(3) {
    z-index: 4;
    transition: transform 0.5s cubic-bezier(0.645, 0.045, 0.355, 1) 0.1s;
}
.page:nth-child(3)::after {
    content: '"To love or have loved, that is enough. Ask nothing further. \A that is the essence of romance. \A\A - Victor Hugo \A\A Les Misérables"';
    position: absolute;
    font-family: 'Playwrite RO', serif;
    font-style: italic;
    font-size: 18px;
    color: #3a2517;
    padding: 30px;
    white-space: pre-line;
    text-align: center;
    top: 35%;
}

.page:nth-child(4) {
    z-index: 3;
    transition: transform 0.4s cubic-bezier(0.645, 0.045, 0.355, 1) 0.15s;
}
.page:nth-child(4)::after {
    content: "Paris, 1815\A\A The story begins in one muddy day it was raining and the sun was shining at the same time. \A\A Jean Valjean was walking in the street when he saw a child crying. \A\A He asked the child what happened and the child said that he lost his mother. \A\A Jean Valjean took the child to his house and gave him food and shelter.";
    position: absolute;
    font-family: 'Playwrite RO', serif;
    font-size: 16px;
    color: #3a2517;
    padding: 30px;
    white-space: pre-line;
    line-height: 1.6;
}

/* Book content section with improved styling */
.book-content {
    position: absolute;
    width: 96%;
    height: 98%;
    top: 1%;
    left: 3%;
    background: #f8f4e8;
    padding: 30px;
    font-family: 'Playwrite RO', serif;
    color: #3a2517;
    text-align: center;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    box-shadow: 5px 10px 20px rgba(0,0,0,0.3);
    border-radius: 0 5px 5px 0;
    transform: translateZ(-5px);
    z-index: 1;
    opacity: 0;
    transition: opacity 0.3s ease 0.3s;
    border: 1px solid #e0e0e0;

}

.page::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(to right, rgba(0,0,0,0.1) 0%, rgba(0,0,0,0) 20%);
    box-shadow: inset 0 0 30px rgba(0,0,0,0.1);
}




.book-title-fancy {
    font-family: "Playwrite RO", cursive;
    font-size: 1.8rem;
    font-weight: 700;
    margin-bottom: 20px;
    border-bottom: 1px solid #d4a76a;
    padding-bottom: 10px;
    font-style: italic;
    text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
    letter-spacing: 1px;
    color: #3a2517;
    position: relative;
    padding: 0 20px;
}
.book-title-fancy::before,
.book-title-fancy::after {
    content: "✦";
    position: absolute;
    top: 0;
    font-size: 16px;
    color: #d4a76a;
}

.book-title-fancy::before {
    left: 0;
}

.book-title-fancy::after {
    right: 0;
}

/* Author styling */
.book-author-fancy {
    font-family: 'Playwrite RO', serif;
    font-size: 1.2rem;
    color: #6b4423;
    font-style: italic;
    letter-spacing: 1px;
    margin-bottom: 15px;
}

/* Year published */
.book-year {
    font-family: 'Playwrite RO', serif;
    font-size: 0.9rem;
    color: #8b5a2b;
    margin-top: 10px;
}
/* Smoother book opening animations */
.modal-book:hover .book-cover {
    transform: rotateY(-160deg);
}

.modal-book:hover .page:nth-child(1) {
    transform: rotateY(-150deg);
}

.modal-book:hover .page:nth-child(2) {
    transform: rotateY(-140deg);
}

.modal-book:hover .page:nth-child(3) {
    transform: rotateY(-130deg);
}

.modal-book:hover .page:nth-child(4) {
    transform: rotateY(-120deg);
}

.modal-book:hover .book-content {
    opacity: 1;
}

/* Book closing animation */
.modal-book .book-cover,
.modal-book .page {
    will-change: transform;
}

/* Reset animations when modal is closed */
.modal[style*="display: none"] .modal-book .book-cover,
.modal[style*="display: none"] .modal-book .page {
    transition: transform 0s;
    transform: rotateY(0);
}

/* Adding page flip sound effect trigger */
@keyframes pageTurn {
    0% { opacity: 0; }
    100% { opacity: 0; }
}

.modal-book {
    animation: pageTurn 0.1s;
}

/* Close button styling */
.close-modal {
    position: absolute;
    top: 15px;
    right: 15px;
    font-size: 22px;
    color: #555;
    cursor: pointer;
    width: 36px;
    height: 36px;
    background-color: #f3f3f3;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 200;
    transition: all 0.3s ease;
}

.close-modal:hover {
    background-color: #e0e0e0;
    transform: rotate(90deg);
}

/* Book details styling */
.book-detail-title {
    font-family: 'Playfair Display', serif;
    font-size: 28px;
    font-weight: bold;
    margin-bottom: 10px;
    color: #3a2517;
}

.book-detail-author {
    font-family: 'Cormorant Garamond', serif;
    font-size: 18px;
    font-style: italic;
    margin-bottom: 20px;
    color: #8b5a2b;
}

.book-detail-price {
    font-size: 24px;
    font-weight: bold;
    color: #8b5a2b;
    margin-bottom: 20px;
}

.book-detail-rating {
    margin-bottom: 20px;
    display: flex;
    align-items: center;
}

.rating-stars {
    color: #ffc107;
    margin-right: 10px;
}

.rating-count {
    color: #777;
    font-size: 14px;
}

.book-detail-description {
    font-family: 'Cormorant Garamond', serif;
    line-height: 1.7;
    margin-bottom: 30px;
    color: #555;
}

.book-detail-actions {
    display: flex;
    gap: 15px;
}

.add-to-cart {
    flex: 2;
    background-color: #8b5a2b;
    color: white;
    border: none;
    padding: 14px 20px;
    font-size: 16px;
    border-radius: 30px;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    justify-content: center;
    align-items: center;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}

.add-to-cart i {
    margin-right: 8px;
}

.add-to-cart:hover {
    background-color: #6d4726;
    transform: translateY(-2px);
    box-shadow: 0 6px 12px rgba(0, 0, 0, 0.2);
}

.wishlist-btn {
    flex: 1;
    background-color: #f3f3f3;
    color: #555;
    border: none;
    padding: 14px 0;
    font-size: 16px;
    border-radius: 30px;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    justify-content: center;
    align-items: center;
}

.wishlist-btn:hover {
    background-color: #e0e0e0;
    transform: translateY(-2px);
}

.wishlist-added {
    background-color:rgb(201, 108, 131);
    font-weight: bold;
}
.wishlist-count {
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


.book-detail-meta {
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #e0e0e0;
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.meta-item {
    font-size: 14px;
}

.meta-item strong {
    display: block;
    color: #777;
    margin-bottom: 5px;
}

/* Animation for modal fade in */
@keyframes modalFadeIn {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
    </style>
</head>
<body>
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

    <section class="hero-section">
        <div class="hero-content">
            <div class="hero-text">
                <h1>Discover Your Next Literary Adventure</h1>
                <p>Explore our curated collection of bestsellers, classics, and hidden gems. With BookHaven's premium selection, your next favorite book is just a click away.</p>

            </div>
            <div class="featured-book">
                <img src="cover 1.jpg" alt="Featured Book" class="featured-book-img">
                <div class="featured-book-badge">30% OFF</div>
            </div>
        </div>
    </section>

    <div class="content-wrapper">
        <aside class="sidebar">
            <h2 class="sidebar-title">Refine Your Search</h2>
            <div class="search-box">
                <input type="text" placeholder="Search books...">
                <i class="fas fa-search"></i>
            </div>


        </aside>

        <main class="main-content">
    <div class="library-container">
        <h2 class="section-title">Bestselling Books</h2>

        <?php foreach ($books_by_category as $category => $books): ?>
            <h3 class="category-title"><?= htmlspecialchars($category) ?></h3>
            <?php for ($i = 0; $i < count($books); $i += 6): ?>
                <div class="bookshelf">
                    <div class="shelf-top"></div>
                    <div class="books-container">
                        <?php for ($j = $i; $j < $i + 6 && $j < count($books); $j++):
                            $book = $books[$j]; ?>
                            <div class="book"
                               data-id="<?= $book['id'] ?>"
                               data-title="<?= htmlspecialchars($book['title']) ?>"
                               data-author="<?= htmlspecialchars($book['author']) ?>"
                               data-description="<?= htmlspecialchars($book['description']) ?>"
                               data-price="<?= htmlspecialchars($book['price']) ?>"
                               data-cover="<?= htmlspecialchars($book['image_path']) ?>"
                               data-publisher="<?= htmlspecialchars($book['publisher'] ?? 'N/A') ?>"
                               data-pages="<?= htmlspecialchars($book['pages'] ?? 'N/A') ?>"
                               data-language="<?= htmlspecialchars($book['language'] ?? 'English') ?>"
                               data-isbn="<?= htmlspecialchars($book['isbn'] ?? 'N/A') ?>">

                                <div class="book-spine"></div>
                                <img src="<?= htmlspecialchars($book['image_path']) ?>" alt="<?= htmlspecialchars($book['title']) ?>">
                                <div class="book-info">
                                    <div class="book-title"><?= htmlspecialchars($book['title']) ?></div>
                                    <div class="book-author"><?= htmlspecialchars($book['author']) ?></div>
                                </div>
                                <div class="book-reflection"></div>
                            </div>
                        <?php endfor; ?>
                    </div>
                    <div class="shelf-shadow"></div>
                </div>
            <?php endfor; ?>
        <?php endforeach; ?>
    </div>
</main>
</div>

    </div>

    <section class="subscribe-section">
        <div class="subscribe-container">
            <h2>Stay Updated with Bookitoo</h2>
            <p>Subscribe to our newsletter and be the first to know about new releases, exclusive deals, and literary events.</p>
            <form class="subscribe-form">
                <input type="email" placeholder="Enter your email address">
                <button type="submit">Subscribe</button>
            </form>
        </div>
    </section>

    <footer class="footer">
        <div class="footer-container">
            <div class="footer-column">
                <h3>About BookHaven</h3>
                <ul class="footer-links">
                    <li><a href="#">Our Story</a></li>
                    <li><a href="#">Blog</a></li>
                    <li><a href="#">Careers</a></li>
                    <li><a href="#">Press</a></li>
                    <li><a href="#">Contact Us</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Customer Service</h3>
                <ul class="footer-links">
                    <li><a href="#">FAQ</a></li>
                    <li><a href="#">Shipping & Returns</a></li>
                    <li><a href="#">Payment Methods</a></li>
                    <li><a href="#">Gift Cards</a></li>
                    <li><a href="#">Help Center</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Explore</h3>
                <ul class="footer-links">
                    <li><a href="#">New Releases</a></li>
                    <li><a href="#">Bestsellers</a></li>
                    <li><a href="#">Book Club Picks</a></li>
                    <li><a href="#">Author Events</a></li>
                    <li><a href="#">Gift Ideas</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Connect With Us</h3>
                <p>Follow us on social media for updates, reading recommendations, and literary inspiration.</p>
                <div class="footer-social">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-pinterest"></i></a>
                    <a href="#"><i class="fab fa-goodreads-g"></i></a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2025 BookHaven. All rights reserved. | Privacy Policy | Terms of Service</p>
        </div>
    </footer>

   <div class="modal" id="book-modal">
    <div class="modal-content">
        <div class="modal-left">
            <div class="modal-book-container">
                <div class="modal-book">
                    <div class="book-cover"></div>
                    <div class="book-spin"></div>
                    <div class="book-pages">
                        <div class="page"></div>
                        <div class="page"></div>
                        <div class="page"></div>
                        <div class="page"></div>
                    </div>
                    <div class="book-content">
                        <div class="book-title-fancy"></div>
                        <div class="book-author-fancy"></div>
                        <div class="book-year">First Edition</div>
                        <div class="book-edition">Premium Collection</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-right">
            <span class="close-modal">&times;</span>
            <div class="book-detail-title"></div>
            <div class="book-detail-author"></div>
            <div class="book-detail-price"></div>
            <div class="book-detail-rating">
                <div class="rating-stars">★★★★★</div>
                <div class="rating-count">(128 reviews)</div>
            </div>
            <div class="book-detail-description"></div>
            <div class="book-detail-actions">
            <button class="add-to-cart"><i class="fas fa-shopping-cart"></i> Add to Cart</button>

            <button class="add-to-wishlist"><i class="fas fa-heart"></i> Add to Wishlist</button>


            </div>
            <div class="book-detail-meta">
                <div class="meta-item">
                    <strong>Publisher</strong>
                    <span class="book-detail-publisher">Classic Publications</span>
                </div>
                <div class="meta-item">
                    <strong>Pages</strong>
                    <span class="book-detail-pages">1,232</span>
                </div>
                <div class="meta-item">
                    <strong>Language</strong>
                    <span class="book-detail-language">English</span>
                </div>
                <div class="meta-item">
                    <strong>ISBN</strong>
                    <span class="book-detail-isbn">978-1234567890</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// (Add this inside your existing <script> tags in books.php)

document.addEventListener('DOMContentLoaded', function() {
    // ... (your existing script code) ...

    // Get filter elements
    const searchInput = document.querySelector('.sidebar .search-box input');
    const categoryCheckboxes = document.querySelectorAll('.sidebar input[type="checkbox"][id]'); // Select checkboxes with IDs
    const formatCheckboxes = document.querySelectorAll('.sidebar input[type="checkbox"]'); // Assuming formats have checkboxes
    const priceRangeInput = document.querySelector('.sidebar input[type="range"]');
    const libraryContainer = document.querySelector('.main-content .library-container'); // The div to update

    // Function to collect all current filter values
    function collectFilterValues() {
        const filters = {};

        // Search term
        filters.search = searchInput.value.trim();

        // Categories
        filters.categories = [];
        categoryCheckboxes.forEach(checkbox => {
            // IMPORTANT: Ensure your category checkboxes have a 'name' attribute set to 'categories[]' and a 'value' attribute with the category name
            // e.g., <input type="checkbox" name="categories[]" value="Fiction" id="fiction">
            if (checkbox.checked && checkbox.name === 'categories[]') { // Check name to distinguish from other checkboxes
                filters.categories.push(checkbox.value);
            }
        });

         // Formats
        filters.formats = [];
        formatCheckboxes.forEach(checkbox => {
             // IMPORTANT: Ensure your format checkboxes have a 'name' attribute set to 'formats[]' and a 'value' attribute with the format name
            // e.g., <input type="checkbox" name="formats[]" value="Hardcover" id="hardcover">
             if (checkbox.checked && checkbox.name === 'formats[]') { // Check name
                filters.formats.push(checkbox.value);
            }
        });


        // Price Range
        // IMPORTANT: Ensure your price range input has a 'name' attribute, e.g., name="price_range"
        if (priceRangeInput && priceRangeInput.name) {
             filters.price_range = priceRangeInput.value;
        }


        return filters;
    }

    // Function to apply filters
    function applyFilters() {
        const filters = collectFilterValues();
        const queryParams = new URLSearchParams();

        if (filters.search) {
            queryParams.append('search', filters.search);
        }

        // Append selected categories
        filters.categories.forEach(category => {
            queryParams.append('categories[]', category); // Use [] for array parameters
        });

         // Append selected formats
        filters.formats.forEach(format => {
             queryParams.append('formats[]', format); // Use [] for array parameters
        });


        // Append price range
        if (filters.price_range !== undefined) {
             queryParams.append('price_range', filters.price_range);
        }


        // Construct the URL with query parameters
        const filterUrl = `books.php?${queryParams.toString()}`; // Or your dedicated endpoint URL

        // Use Fetch API to get filtered book HTML
        fetch(filterUrl)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok.');
                }
                return response.text(); // Get the HTML content
            })
            .then(html => {
                // Create a temporary element to parse the fetched HTML
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = html;

                // Find the section containing the books in the fetched HTML
                // You need to ensure this section has a consistent structure in your PHP output
                const filteredLibraryContent = tempDiv.querySelector('.main-content .library-container');

                if (filteredLibraryContent && libraryContainer) {
                    // Replace the current book list with the filtered one
                    libraryContainer.innerHTML = filteredLibraryContent.innerHTML;

                    // Re-attach event listeners to the new book elements
                    attachBookClickListeners(); // You'll need a function for this
                     // Also re-attach add-to-cart listeners if they are added to book elements directly
                } else {
                    console.error('Could not find the library container in the fetched HTML or on the page.');
                    // Maybe display a message like "No books found"
                     libraryContainer.innerHTML = '<p style="text-align: center;">No books found matching your criteria.</p>';
                }
            })
            .catch(error => {
                console.error('Error applying filters:', error);
                // Display an error message to the user
                libraryContainer.innerHTML = '<p style="text-align: center; color: red;">Error loading books. Please try again.</p>';
            });
    }

    // Function to attach click listeners to book elements (needed after AJAX update)
    function attachBookClickListeners() {
        document.querySelectorAll('.book').forEach(book => {
            book.addEventListener('click', () => {
                // ... (Your existing code to populate and show the modal) ...
                 document.querySelector('.book-cover').style.backgroundImage = `url('${book.dataset.cover}')`;
                document.querySelector('.book-title-fancy').textContent = book.dataset.title;
                document.querySelector('.book-author-fancy').textContent = book.dataset.author;
                document.querySelector('.book-detail-title').textContent = book.dataset.title;
                document.querySelector('.book-detail-author').textContent = `by ${book.dataset.author}`;
                document.querySelector('.book-detail-description').textContent = book.dataset.description;
                document.querySelector('.book-detail-price').textContent = `$${parseFloat(book.dataset.price).toFixed(2)}`;
                // document.querySelector('.modal-left').style.background = book.dataset.color; // Check if this is needed/correct
                document.querySelector('.book-detail-publisher').textContent = book.dataset.publisher;
                document.querySelector('.book-detail-pages').textContent = book.dataset.pages;
                document.querySelector('.book-detail-language').textContent = book.dataset.language;
                document.querySelector('.book-detail-isbn').textContent = book.dataset.isbn;

                const modalAddToCartBtn = document.querySelector('#book-modal .add-to-cart');
                 if (modalAddToCartBtn) { // Ensure button exists
                    modalAddToCartBtn.dataset.bookId = book.dataset.id;
                     modalAddToCartBtn.innerHTML = '<i class="fas fa-shopping-cart"></i> Add to Cart'; // Reset button text
                     modalAddToCartBtn.disabled = false; // Ensure button is enabled
                 }


                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden'; // Prevent scrolling when modal is open
            });
        });
    }

    // Attach initial click listeners on page load
    attachBookClickListeners();

    // --- Event Listeners for Filter Changes ---

    // Search input: Trigger filter after a short delay to avoid filtering on every keystroke
    let searchTimeout;
    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(applyFilters, 500); // Filter after 500ms of no typing
    });

    // Checkboxes (Categories and Formats): Trigger filter immediately on change
    categoryCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', applyFilters);
    });
     formatCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', applyFilters);
    });


    // Price Range: Trigger filter on mouseup or change event
    if (priceRangeInput) {
        priceRangeInput.addEventListener('change', applyFilters);
        // Optional: Add 'input' listener for live filtering as the slider moves, but might be resource intensive
        // priceRangeInput.addEventListener('input', applyFilters);
    }


    // You might want an initial call to applyFilters() on page load
    // if you want to apply any default checked filters immediately.
    // applyFilters(); // Uncomment if needed

    // ... (rest of your existing JavaScript code) ...
});



// Define modal and button elements globally or in an accessible scope
const modal = document.getElementById('book-modal');
const modalAddToCartBtn = document.querySelector('#book-modal .add-to-cart');

document.querySelectorAll('.book').forEach(book => {
    book.addEventListener('click', () => {
        document.querySelector('.book-cover').style.backgroundImage = `url('${book.dataset.cover}')`;
        document.querySelector('.book-title-fancy').textContent = book.dataset.title;
        document.querySelector('.book-author-fancy').textContent = book.dataset.author;
        document.querySelector('.book-detail-title').textContent = book.dataset.title;
        document.querySelector('.book-detail-author').textContent = `by ${book.dataset.author}`;
        document.querySelector('.book-detail-description').textContent = book.dataset.description;
        document.querySelector('.book-detail-price').textContent = `$${parseFloat(book.dataset.price).toFixed(2)}`;
        document.querySelector('.modal-left').style.background = book.dataset.color; // Note: This might not work as expected if book.dataset.color is not defined
        document.querySelector('.book-detail-publisher').textContent = book.dataset.publisher;
        document.querySelector('.book-detail-pages').textContent = book.dataset.pages;
        document.querySelector('.book-detail-language').textContent = book.dataset.language;
        document.querySelector('.book-detail-isbn').textContent = book.dataset.isbn;

        // Set book ID on the modal's add to cart button
        if (modalAddToCartBtn) { // Ensure button exists before setting dataset
            modalAddToCartBtn.dataset.bookId = book.dataset.id;
             // Also reset the button state when opening the modal
            modalAddToCartBtn.innerHTML = '<i class="fas fa-shopping-cart"></i> Add to Cart';
            modalAddToCartBtn.disabled = false;
        }


        modal.style.display = 'flex';
    });
});

const modalAddToWishlistBtn = document.querySelector('#book-modal .add-to-wishlist');

document.querySelectorAll('.book').forEach(book => {
    book.addEventListener('click', () => {
        // Existing code...

        // Set book ID for wishlist button
        if (modalAddToWishlistBtn) {
            modalAddToWishlistBtn.dataset.bookId = book.dataset.id;
            modalAddToWishlistBtn.innerHTML = '<i class="fas fa-heart"></i> Add to Wishlist';
            modalAddToWishlistBtn.disabled = false;
        }

        modal.style.display = 'flex';
    });
});

document.querySelector('.add-to-wishlist').addEventListener('click', function () {
    const bookId = this.dataset.bookId;
    if (!bookId) {
        alert("Missing book ID.");
        return;
    }

    fetch('add_to_wishlist.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `book_id=${bookId}`
    })
    .then(response => response.text())
    .then(msg => {
        alert(msg); // Replace with toast if you want
    })
    .catch(err => {
        console.error("Error:", err);
        alert("Something went wrong.");
    });
});

// --- MODIFICATION START ---
// Add event listener to the close button to reset the modal button
document.querySelector('.close-modal').addEventListener('click', () => {
    modal.style.display = 'none'; // Close the modal
    document.body.style.overflow = 'auto'; // Restore body scroll if it was disabled

    // Explicitly reset the modal's add-to-cart button
    if (modalAddToCartBtn) {
        // Reset the button's text and enable it
        modalAddToCartBtn.innerHTML = '<i class="fas fa-shopping-cart"></i> Add to Cart'; // Reset to original HTML
        modalAddToCartBtn.disabled = false; // Enable the button
    }
});

// Add event listener to the window to close modal when clicking outside and reset button
window.addEventListener('click', e => {
    if (e.target === modal) { // Check if the click was directly on the modal overlay
        modal.style.display = 'none'; // Close the modal
        document.body.style.overflow = 'auto'; // Restore body scroll

         // Explicitly reset the modal's add-to-cart button
         if (modalAddToCartBtn) {
            // Reset the button's text and enable it
            modalAddToCartBtn.innerHTML = '<i class="fas fa-shopping-cart"></i> Add to Cart'; // Reset to original HTML
            modalAddToCartBtn.disabled = false; // Enable the button
        }
    }

    // Rest of your window click logic (like handling the modalAddToCartBtn click)
    // This section seems to be duplicating the event listener already added to modalAddToCartBtn.
    // It's better to attach the 'click' listener directly to the button element itself, as done below.
});
// --- MODIFICATION END ---


document.addEventListener('DOMContentLoaded', function() {
    // Event listener for the Add to Cart button inside the modal
    // Moved this listener inside DOMContentLoaded to ensure the button is available
    if (modalAddToCartBtn) {
        modalAddToCartBtn.addEventListener('click', function () {
            const bookId = this.dataset.bookId;
            if (!bookId) {
                showToast('Cannot add to cart: Book ID is missing.', 'error');
                return;
            }
            // Pass 'this' (the button element) to the addToCart function
            addToCart(bookId, 1, this);
        });
    } else {
         console.error('Modal Add to Cart button not found!');
    }

    // Listener for add-to-cart forms (if any exist outside the modal, or fallback)
    document.body.addEventListener('submit', function(e) {
        if (e.target.classList.contains('add-to-cart-form')) {
            e.preventDefault();
            const form = e.target;
            const bookIdInput = form.querySelector('input[name="book_id"]');
            const submitButton = form.querySelector('button[type="submit"]');

            if (!bookIdInput || !bookIdInput.value) {
                 showToast('Cannot add to cart: Book ID is missing from form.', 'error');
                return;
            }
            const bookId = bookIdInput.value;
            // Pass the submitButton element
            addToCart(bookId, 1, submitButton);
        }
    });


    function addToCart(bookId, quantity, buttonElement = null) {
        let originalButtonHTML = ''; // Use HTML to preserve icons
        let isRedirecting = false; // Flag to explicitly track redirection

        if (buttonElement) {
            originalButtonHTML = buttonElement.innerHTML; // Store original HTML
            buttonElement.disabled = true;
            buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
        }

        const formData = new FormData();
        formData.append('book_id', bookId);
        formData.append('quantity', quantity);
        formData.append('add_to_cart', '1'); // Keep this flag for server.php

        fetch('server.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
             // Check for JSON response first for success/error messages
            const contentType = response.headers.get("content-type");
            if (contentType && contentType.indexOf("application/json") !== -1) {
                 return response.json().then(data => {
                    if (data.redirect) {
                         isRedirecting = true; // Set flag
                         window.location.href = data.redirect; // Redirect
                         // Throw an error to prevent processing this as a successful JSON response
                         throw new Error('Redirecting to login');
                    }
                    // If it's JSON but not a redirect, process as success/error
                    if (data.success) {
                         showToast(data.success, 'success');
                         updateCartCount(); // Update cart count on success
                         // Special handling for modal button after successful add
                         if (buttonElement === modalAddToCartBtn && modal.style.display === 'flex') {
                             setTimeout(() => {
                                modal.style.display = 'none';
                                document.body.style.overflow = 'auto';
                                // Button state is already reset by modal close listener
                             }, 1500);
                         }
                    } else if (data.error) {
                         showToast(data.error, 'error');
                    } else {
                        showToast('Unknown response from server.', 'warning');
                    }
                 });
            } else {
                // Fallback for non-JSON responses (like plain text echoes or PHP errors)
                 // This might happen if server.php has unexpected output before the JSON.
                 // You might want more robust error handling here based on expected output.
                 return response.text().then(text => {
                    console.warn("Received non-JSON response:", text);
                    // Attempt to treat as a potential success message, or a generic error
                    if (response.ok) {
                         showToast(text || 'Operation successful!');
                         updateCartCount(); // Assuming success, update count
                    } else {
                        throw new Error(text || `Server error: ${response.status}`);
                    }
                 });
            }
        })
        .catch(error => {
            // This catch block will handle network errors, failed fetch,
            // and the 'Redirecting to login' error thrown above.
            if (error.message !== 'Redirecting to login') {
                console.error('Error adding to cart:', error);
                 // Show a generic error toast unless it was a redirect
                showToast(error.message || 'Failed to add to cart. Please try again.', 'error');
            }
             // No need to reset button here if isRedirecting is true, as navigation is happening
        })
        .finally(() => {
            // Always reset the button if it exists AND we are not in the process of redirecting
            // Resetting happens here if the fetch completes without a redirect
            if (buttonElement && !isRedirecting) {
                buttonElement.disabled = false;
                buttonElement.innerHTML = originalButtonHTML; // Restore original HTML
            }
            // If isRedirecting is true, the page is changing, so button state doesn't matter on this page.
        });
    }

    function updateCartCount() {
        fetch('get_cart_count.php')
            .then(response => {
                if (!response.ok) throw new Error('Network response was not ok for cart count.');
                return response.json();
            })
            .then(data => {
                const cartCountEl = document.querySelector('.cart-count');
                if (cartCountEl) {
                    cartCountEl.textContent = data.count || '0';
                    // Add a pulse animation class briefly
                    cartCountEl.classList.remove('pulse'); // Remove to restart animation
                    void cartCountEl.offsetWidth; // Trigger reflow
                    cartCountEl.classList.add('pulse');
                }
            })
            .catch(error => {
                console.error('Error updating cart count:', error);
            });
    }
    // Initial cart count update on page load
    updateCartCount();

    function showToast(message, type = 'success') {
        // Prevent multiple toasts from appearing too quickly if they overlap
        const existingToasts = document.querySelectorAll('.toast');
        existingToasts.forEach(t => t.remove()); // Remove any existing toasts

        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.textContent = message;
        document.body.appendChild(toast);

        // Show toast
        setTimeout(() => {
            toast.classList.add('show');
            // Hide toast after 3 seconds
            setTimeout(() => {
                toast.classList.remove('show');
                // Remove toast from DOM after animation
                setTimeout(() => toast.remove(), 500); // Match CSS transition duration
            }, 3000); // How long the toast is visible
        }, 100); // Delay before showing toast
    }

    // Add CSS for toast notifications if not already present
    if (!document.querySelector('style[data-custom-styles]')) {
        const style = document.createElement('style');
        style.dataset.customStyles = "true"; // Mark it to avoid adding multiple times
        style.textContent = `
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
                transition: opacity 0.3s ease-in-out, transform 0.3s ease-in-out;
                z-index: 2000; /* Make sure it's above other elements */
                box-shadow: 0 2px 10px rgba(0,0,0,0.2);
                pointer-events: none; /* Allow clicks to pass through */
                max-width: 90%; /* Prevent overflow on small screens */
                text-align: center;
            }
            .toast.show {
                opacity: 1;
                transform: translateX(-50%) translateY(-10px); /* Move up slightly */
            }
            .toast.error { background: #d9534f; }
            .toast.success { background: #28a745; } /* Optional: add a success style */
            .toast.warning { background: #ffc107; color: #333;} /* Optional: add a warning style */

             /* Animation for cart count */
            .pulse {
                animation: pulseEffect 0.5s ease-in-out;
            }
            @keyframes pulseEffect {
                0% { transform: scale(1); }
                50% { transform: scale(1.3); }
                100% { transform: scale(1); }
            }
        `;
        document.head.appendChild(style);
    }

    // Listener for Add to Wishlist button (assuming this logic exists and needs bookId)
    const modalAddToWishlistBtn = document.querySelector('#book-modal .add-to-wishlist'); // Target button inside modal
    if (modalAddToWishlistBtn) {
        modalAddToWishlistBtn.addEventListener('click', function () {
            const bookId = this.dataset.bookId; // Get bookId from the button's data attribute
            if (!bookId) {
                showToast('Cannot add to wishlist: Book ID is missing.', 'error');
                return;
            }

            // Assuming add_to_wishlist.php handles the logic and returns text/JSON
            fetch(`add_to_wishlist.php?book_id=${bookId}`) // Using GET as per original snippet
                .then(response => {
                    if (!response.ok) throw new Error('Failed to add to wishlist.');
                     // You might want to check content type and parse JSON here if add_to_wishlist.php returns JSON
                    return response.text(); // Or .json() if it returns JSON
                })
                .then(resultText => { // Or resultJson if using .json()
                    showToast('Book added to wishlist!', 'success');
                    this.classList.add('wishlist-added'); // Visually indicate it's added
                    // You might want to update a wishlist count header icon here too
                })
                .catch(err => {
                    console.error(err);
                    showToast('Something went wrong adding to wishlist.', 'error'); // Provide user feedback
                });
        });
    }

}); // End DOMContentLoaded

</script>
</body>
</html>