<?php
session_start(); // Start the session
include 'db_connect.php';

// Query: fetch books + inventory
$sql = "SELECT b.title, b.author, b.category, b.price, i.quantity
        FROM books b
        LEFT JOIN inventory i ON b.id = i.book_id
        ORDER BY b.created_at DESC
        LIMIT 10
";

$result = $conn->query($sql);


// Fetch data for the cards
// Books by category
$category_query = "SELECT c.name AS category_name, COUNT(bc.book_id) AS book_count 
                  FROM categories c
                  LEFT JOIN book_categories bc ON c.id = bc.category_id
                  GROUP BY c.id, c.name";
$category_result = $conn->query($category_query);
$categories = [];
$book_counts = [];

if ($category_result->num_rows > 0) {
    while ($row = $category_result->fetch_assoc()) {
        $categories[] = $row['category_name'];
        $book_counts[] = $row['book_count'];
    }
}

// Inventory levels per book
$inventory_query = "SELECT b.title, i.quantity 
                   FROM books b
                   JOIN inventory i ON b.id = i.book_id
                   ORDER BY i.quantity ASC";
$inventory_result = $conn->query($inventory_query);
$book_titles = [];
$inventory_levels = [];

if ($inventory_result->num_rows > 0) {
    while ($row = $inventory_result->fetch_assoc()) {
        $book_titles[] = $row['title'];
        $inventory_levels[] = $row['quantity'];
    }
}

// User registration over time (based on created_at timestamp)
$user_reg_query = "SELECT DATE(created_at) AS reg_date, COUNT(*) AS user_count 
                  FROM users 
                  GROUP BY DATE(created_at)
                  ORDER BY reg_date";
$user_reg_result = $conn->query($user_reg_query);
$reg_dates = [];
$user_counts = [];

if ($user_reg_result->num_rows > 0) {
    while ($row = $user_reg_result->fetch_assoc()) {
        $reg_dates[] = $row['reg_date'];
        $user_counts[] = $row['user_count'];
    }
}

// Book format distribution
$format_query = "SELECT format, COUNT(*) AS count 
                FROM books
                GROUP BY format";
$format_result = $conn->query($format_query);
$formats = [];
$format_counts = [];

if ($format_result->num_rows > 0) {
    while ($row = $format_result->fetch_assoc()) {
        $formats[] = $row['format'];
        $format_counts[] = $row['count'];
    }
}

// Get the number of users
$user_query = "SELECT COUNT(*) AS total_users FROM users";
$user_result = $conn->query($user_query);
$user_count = $user_result->fetch_assoc()['total_users'];

// Get the number of books
$book_query = "SELECT COUNT(*) AS total_books FROM books";
$book_result = $conn->query($book_query);
$book_count = $book_result->fetch_assoc()['total_books'];

// Get the number of orders (currently none in the database)
$order_query = "SELECT COUNT(*) AS total_orders FROM orders";
$order_result = $conn->query($order_query);
$order_count = $order_result->fetch_assoc()['total_orders'];

$total_revenue_query = "SELECT SUM(oi.quantity * oi.price) AS total_revenue
                        FROM order_items oi
                        JOIN orders o ON oi.order_id = o.id
                        WHERE o.status = 'Delivered'
";
$total_revenue_result = $conn->query($total_revenue_query);
$total_revenue = $total_revenue_result->fetch_assoc()['total_revenue'];


// Top authors by book count
$author_query = "SELECT author, COUNT(*) as book_count 
                FROM books 
                GROUP BY author 
                ORDER BY book_count DESC 
                LIMIT 10";
$author_result = $conn->query($author_query);
$authors = [];
$author_book_counts = [];

if ($author_result->num_rows > 0) {
    while ($row = $author_result->fetch_assoc()) {
        $authors[] = $row['author'];
        $author_book_counts[] = $row['book_count'];
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookito Admin Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700&family=Material+Icons+Outlined" rel="stylesheet">
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
 /* General Styles */
body {
  margin: 0;
  padding: 0;
  font-family: 'Inter', 'Montserrat', sans-serif;
  background-color: #10151e;
  color: #e2e8f0;
  line-height: 1.6;
}

/* Custom Properties for Theme */
:root {
  --primary: #3a86ff;
  --primary-light: #4e95ff;
  --secondary: #ff006e;
  --success: #10b981;
  --warning: #fbbf24;
  --danger: #ef4444;
  --dark: #1a1f2b;
  --darker: #151a24;
  --light: #e2e8f0;
  --gray: #64748b;
  --card-bg: #1e293b;
  --sidebar-bg: #1a1f2b;
  --header-bg: #151a24;
  --gradient-1: linear-gradient(135deg, #3a86ff, #00c6ff);
  --gradient-2: linear-gradient(135deg, #ff006e, #ff5757);
  --gradient-3: linear-gradient(135deg, #10b981, #06d6a0);
  --gradient-4: linear-gradient(135deg, #fbbf24, #ffbe0b);
  --shadow-sm: 0 2px 4px rgba(0, 0, 0, 0.3);
  --shadow-md: 0 4px 8px rgba(0, 0, 0, 0.3);
  --shadow-lg: 0 8px 16px rgba(0, 0, 0, 0.35);
  --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
  --border-radius: 12px;
}

/* Scrollbar Styling */
::-webkit-scrollbar {
  width: 8px;
  height: 8px;
}

::-webkit-scrollbar-track {
  background: var(--darker);
}

::-webkit-scrollbar-thumb {
  background: var(--gray);
  border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
  background: var(--primary);
}

/* Material Icons */
.material-icons-outlined {
  font-size: 24px;
  vertical-align: middle;
  cursor: pointer;
  color: var(--light);
  transition: var(--transition);
}

.material-icons-outlined:hover {
  color: var(--primary);
  transform: scale(1.1);
}

/* Grid Layout */
.grid-container {
  display: grid;
  grid-template-columns: 280px 1fr;
  grid-template-rows: 70px 1fr;
  grid-template-areas:
    "sidebar header"
    "sidebar main";
  height: 100vh;
  transition: var(--transition);
}

/* Sidebar */
#sidebar {
  grid-area: sidebar;
  background-color: var(--sidebar-bg);
  padding: 24px 20px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  border-right: 1px solid rgba(255, 255, 255, 0.05);
  box-shadow: var(--shadow-md);
  z-index: 10;
  overflow-y: auto;
}

.sidebar-title {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0 8px;
  margin-bottom: 24px;
}

.sidebar-brand {
  font-size: 24px;
  font-weight: 700;
  background: var(--gradient-1);
  -webkit-background-clip: text;
  background-clip: text;
  -webkit-text-fill-color: transparent;
  letter-spacing: 0.5px;
  display: flex;
  align-items: center;
  gap: 10px;
}

.sidebar-brand img {
  height: 32px;
  width: auto;
}

.sidebar-toggle {
  background: rgba(255, 255, 255, 0.05);
  border-radius: 50%;
  padding: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: var(--transition);
}

.sidebar-toggle:hover {
  background: rgba(255, 255, 255, 0.1);
  transform: rotate(180deg);
}

.sidebar-list {
  list-style: none;
  padding: 0;
  margin: 10px 0;
}

.sidebar-list-item {
  margin-bottom: 8px;
  border-radius: var(--border-radius);
  transition: var(--transition);
  position: relative;
}

.sidebar-list-item a {
  text-decoration: none;
  color: var(--light);
  padding: 12px 16px;
  width: 100%;
  display: flex;
  align-items: center;
  gap: 16px;
  font-weight: 500;
  border-radius: var(--border-radius);
  transition: var(--transition);
}

.sidebar-list-item:hover {
  background-color: rgba(255, 255, 255, 0.05);
}

.sidebar-list-item.active {
  background-color: rgba(58, 134, 255, 0.15);
}

.sidebar-list-item.active a {
  color: var(--primary);
}

.sidebar-list-item.active::before {
  content: '';
  position: absolute;
  left: 0;
  top: 50%;
  transform: translateY(-50%);
  height: 60%;
  width: 4px;
  background: var(--primary);
  border-radius: 0 4px 4px 0;
}

.sidebar-footer {
  margin-top: auto;
  padding-top: 24px;
  border-top: 1px solid rgba(255, 255, 255, 0.05);
}

.user-info {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px;
  background: rgba(255, 255, 255, 0.03);
  border-radius: var(--border-radius);
}

.user-avatar {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: var(--gradient-1);
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: bold;
  color: white;
}

.user-details {
  display: flex;
  flex-direction: column;
}

.user-name {
  font-weight: 600;
  color: white;
}

.user-role {
  font-size: 12px;
  color: var(--gray);
}

/* Header */
.header {
  grid-area: header;
  background-color: var(--header-bg);
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0 32px;
  color: white;
  box-shadow: var(--shadow-sm);
  z-index: 5;
}


.header-right {
  display: flex;
  align-items: center;
  gap: 20px;
}

.notification-icon {
  position: relative;
}

.notification-icon::after {
  content: '';
  position: absolute;
  top: 6px;
  right: 6px;
  width: 8px;
  height: 8px;
  background-color: var(--danger);
  border-radius: 50%;
}

/* Main Content */
.main-container {
  grid-area: main;
  padding: 32px;
  overflow-y: auto;
  position: relative;
}

.main-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 32px;
}

.main-title h1 {
  color: white;
  font-size: 28px;
  font-weight: 700;
  margin: 0;
}

.main-title p {
  color: var(--gray);
  margin: 8px 0 0;
}

.action-buttons {
  display: flex;
  gap: 12px;
}

.btn {
  padding: 10px 20px;
  background: var(--primary);
  color: white;
  border: none;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  display: flex;
  align-items: center;
  gap: 8px;
  transition: var(--transition);
}

.btn:hover {
  background: var(--primary-light);
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}

.btn-outline {
  background: transparent;
  border: 1px solid var(--primary);
  color: var(--primary);
}

.btn-outline:hover {
  background: rgba(58, 134, 255, 0.1);
}

/* Cards Section */
.main-cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
  gap: 24px;
  margin: 32px 0;
}

.card {
  background: var(--card-bg);
  box-shadow: var(--shadow-md);
  border-radius: var(--border-radius);
  padding: 24px;
  transition: var(--transition);
  position: relative;
  overflow: hidden;
}

.card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 4px;
  background: var(--gradient-1);
}

.card:nth-child(2)::before {
  background: var(--gradient-2);
}

.card:nth-child(3)::before {
  background: var(--gradient-3);
}

.card:nth-child(4)::before {
  background: var(--gradient-4);
}

.card:hover {
  transform: translateY(-6px);
  box-shadow: var(--shadow-lg);
}

.card-inner {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
}

.card-content {
  display: flex;
  flex-direction: column;
}

.card-icon {
  background: rgba(255, 255, 255, 0.08);
  border-radius: 12px;
  padding: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.card:nth-child(1) .card-icon {
  color: #3a86ff;
}

.card:nth-child(2) .card-icon {
  color: #ff006e;
}

.card:nth-child(3) .card-icon {
  color: #10b981;
}

.card:nth-child(4) .card-icon {
  color: #fbbf24;
}

.card-number {
  font-size: 32px;
  font-weight: 700;
  color: white;
  margin: 16px 0 6px;
}

.card-title {
  font-size: 14px;
  color: var(--gray);
  margin: 0;
}

.card-chart {
  position: absolute;
  bottom: 0;
  right: 0;
  width: 100px;
  height: 50px;
  opacity: 0.2;
}

.card-footer {
  display: flex;
  align-items: center;
  margin-top: 16px;
  font-size: 14px;
}


/* Charts Section */
.charts {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 24px;
  margin-top: 32px;
}

.charts-card {
  background-color: var(--card-bg);
  border-radius: var(--border-radius);
  box-shadow: var(--shadow-md);
  transition: var(--transition);
  overflow: hidden;
}

.charts-card:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow-lg);
}

.chart-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px 24px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}

.chart-title {
  font-size: 18px;
  font-weight: 600;
  color: white;
  margin: 0;
}

.chart-menu {
  background: rgba(255, 255, 255, 0.05);
  border-radius: 4px;
  padding: 4px;
  cursor: pointer;
  transition: var(--transition);
}

.chart-menu:hover {
  background: rgba(255, 255, 255, 0.1);
}

.chart-body {
  padding: 24px;
  height: 300px;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Table Styling */
.table-container {
  margin-top: 32px;
  background-color: var(--card-bg);
  border-radius: var(--border-radius);
  box-shadow: var(--shadow-md);
  overflow: hidden;
}

.table-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px 24px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}

.table-title {
  font-size: 18px;
  font-weight: 600;
  color: white;
  margin: 0;
}

.table-actions {
  display: flex;
  gap: 12px;
}

table {
  width: 100%;
  border-collapse: collapse;
}

thead th {
  background-color: rgba(255, 255, 255, 0.02);
  color: var(--gray);
  font-weight: 600;
  text-align: left;
  padding: 16px 24px;
  font-size: 14px;
}

tbody tr {
  border-bottom: 1px solid rgba(255, 255, 255, 0.05);
  transition: var(--transition);
}

tbody tr:hover {
  background-color: rgba(255, 255, 255, 0.02);
}

tbody td {
  padding: 16px 24px;
  color: var(--light);
}

.status {
  display: inline-block;
  padding: 4px 12px;
  border-radius: 100px;
  font-size: 12px;
  font-weight: 600;
}

.status-active {
  background-color: rgba(16, 185, 129, 0.1);
  color: var(--success);
}

.status-pending {
  background-color: rgba(251, 191, 36, 0.1);
  color: var(--warning);
}

.status-inactive {
  background-color: rgba(239, 68, 68, 0.1);
  color: var(--danger);
}

.table-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px 24px;
  border-top: 1px solid rgba(255, 255, 255, 0.05);
}

.table-info {
  color: var(--gray);
  font-size: 14px;
}

.pagination {
  display: flex;
  gap: 8px;
}

.page-btn {
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
  background: rgba(255, 255, 255, 0.05);
  color: var(--light);
  font-weight: 600;
  transition: var(--transition);
  cursor: pointer;
}

.page-btn:hover {
  background: rgba(255, 255, 255, 0.1);
}

.page-btn.active {
  background: var(--primary);
  color: white;
}


    </style>
</head>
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

        <!-- Header -->
        <header class="header">
            <div class="menu-icon">
                <span class="material-icons-outlined" onclick="openSidebar()">menu</span>
            </div>
            
            <div class="header-right">
                <div class="notification-icon">
                    <span class="material-icons-outlined">notifications</span>
                </div>
                <div class="dark-mode-toggle" id="darkModeToggle"></div>
                <span class="material-icons-outlined">account_circle</span>
            </div>
        </header>

        <!-- Main Content -->
        <main class="main-container">
            <!-- Main Title -->
            <div class="main-header">
                <div class="main-title">
                    <h1>Bookstore Overview</h1>
                    <p>Welcome back, Admin. Here's what's happening with your bookstore today.</p>
                </div>
                <div class="action-buttons">
                    <button class="btn"><span class="material-icons-outlined">download</span>Export Report</button>
                    <button class="btn btn-outline"><span class="material-icons-outlined">refresh</span>Refresh</button>
                </div>
            </div>

            <!-- Cards -->
            <div class="main-cards">
                <div class="card">
                    <div class="card-inner">
                        <div class="card-content">
                            <h3 class="card-title">Total Users</h3>
                            <div class="card-number"><?php echo $user_count; ?></div>
                            <div class="card-footer">
                                
                               
                            </div>
                        </div>
                        <div class="card-icon">
                            <span class="material-icons-outlined">person</span>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-inner">
                        <div class="card-content">
                            <h3 class="card-title">Total Books</h3>
                            <div class="card-number"><?php echo $book_count; ?></div>
                            <div class="card-footer">
                               
                            </div>
                        </div>
                        <div class="card-icon">
                            <span class="material-icons-outlined">menu_book</span>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-inner">
                        <div class="card-content">
                            <h3 class="card-title">Total Orders</h3>
                            <div class="card-number"><?php echo $order_count; ?></div>
                            <div class="card-footer">
                                
                            </div>
                        </div>
                        <div class="card-icon">
                            <span class="material-icons-outlined">shopping_cart</span>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-inner">
                        <div class="card-content">
                            <h3 class="card-title">Inventory Value</h3>
                            <div class="card-number">$<?php echo number_format($total_revenue, 2); ?></div>
                            <div class="card-footer">
                                
                            </div>
                        </div>
                        <div class="card-icon">
                            <span class="material-icons-outlined">attach_money</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="charts">
                <!-- Book Format Distribution Chart -->
                <div class="charts-card">
                    <div class="chart-header">
                        <h2 class="chart-title">Book Format Distribution</h2>
                        <span class="material-icons-outlined chart-menu">more_vert</span>
                    </div>
                    <div class="chart-body">
                        <canvas id="bookFormatChart"></canvas>
                    </div>
                </div>

                <!-- Books by Category Chart -->
                <div class="charts-card">
                    <div class="chart-header">
                        <h2 class="chart-title">Books by Category</h2>
                        <span class="material-icons-outlined chart-menu">more_vert</span>
                    </div>
                    <div class="chart-body">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- User Registration Chart -->
            <div class="charts-card">
                <div class="chart-header">
                    <h2 class="chart-title">User Registration Over Time</h2>
                    <span class="material-icons-outlined chart-menu">more_vert</span>
                </div>
                <div class="chart-body">
                    <canvas id="userRegChart"></canvas>
                </div>
            </div>

            <!-- Inventory Levels Chart -->
            <div class="charts-card">
                <div class="chart-header">
                    <h2 class="chart-title">Current Inventory Levels</h2>
                    <span class="material-icons-outlined chart-menu">more_vert</span>
                </div>
                <div class="chart-body">
                    <canvas id="inventoryChart"></canvas>
                </div>
            </div>

            <!-- Top Authors Chart -->
            <div class="charts-card">
                <div class="chart-header">
                    <h2 class="chart-title">Top Authors by Book Count</h2>
                    <span class="material-icons-outlined chart-menu">more_vert</span>
                </div>
                <div class="chart-body">
                    <canvas id="authorChart"></canvas>
                </div>
            </div>

            <!-- Recent Books Table -->
<div class="table-container">
    <div class="table-header">
        <h2 class="table-title">Recent Books Added</h2>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Author</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Inventory</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <?php
                            $quantity = (int)$row['quantity'];
                            if ($quantity == 0) {
                                $status = '<span class="status status-inactive">Out of Stock</span>';
                            } elseif ($quantity <= 5) {
                                $status = '<span class="status status-pending">Low Stock</span>';
                            } else {
                                $status = '<span class="status status-active">In Stock</span>';
                            }
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($row['title']) ?></td>
                            <td><?= htmlspecialchars($row['author']) ?></td>
                            <td><?= htmlspecialchars($row['category']) ?></td>
                            <td>$<?= number_format($row['price'], 2) ?></td>
                            <td><?= $quantity ?></td>
                            <td><?= $status ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6">No books found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
</div>
    

    <script>
        // JavaScript for the charts
        window.addEventListener('DOMContentLoaded', (event) => {
            // Book Format Chart
            var ctx = document.getElementById('bookFormatChart').getContext('2d');
            var bookFormatChart = new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: <?php echo json_encode($formats); ?>,
                    datasets: [{
                        label: 'Book Format Distribution',
                        data: <?php echo json_encode($format_counts); ?>,
                        backgroundColor: [
                            'rgba(75, 192, 192, 0.7)', 
                            'rgba(153, 102, 255, 0.7)', 
                            'rgba(255, 159, 64, 0.7)', 
                        ],
                        borderColor: [
                            'rgba(75, 192, 192, 1)',
                            'rgba(153, 102, 255, 1)', 
                            'rgba(255, 159, 64, 1)',
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                color: '#e2e8f0'
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(tooltipItem) {
                                    return tooltipItem.label + ': ' + tooltipItem.raw + ' books'; 
                                }
                            }
                        }
                    }
                }
            });

            // Category Chart
            var ctxCategory = document.getElementById('categoryChart').getContext('2d');
            var categoryChart = new Chart(ctxCategory, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($categories); ?>,
                    datasets: [{
                        label: 'Number of Books',
                        data: <?php echo json_encode($book_counts); ?>,
                        backgroundColor: 'rgba(153, 102, 255, 0.7)',
                        borderColor: 'rgba(153, 102, 255, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: '#e2e8f0'
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.05)'
                            }
                        },
                        x: {
                            ticks: {
                                color: '#e2e8f0'
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.05)'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            labels: {
                                color: '#e2e8f0'
                            }
                        }
                    }
                }
            });

            // User Registration Chart
            var ctxUserReg = document.getElementById('userRegChart').getContext('2d');
            var userRegChart = new Chart(ctxUserReg, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode($reg_dates); ?>,
                    datasets: [{
                        label: 'New Users',
                        data: <?php echo json_encode($user_counts); ?>,
                        borderColor: 'rgba(75, 192, 192, 1)',
                        backgroundColor: 'rgba(75, 192, 192, 0.2)',
                        fill: true,
                        borderWidth: 2,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: '#e2e8f0'
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.05)'
                            }
                        },
                        x: {
                            ticks: {
                                color: '#e2e8f0',
                                maxRotation: 45,
                                minRotation: 45
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.05)'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            labels: {
                                color: '#e2e8f0'
                            }
                        }
                    }
                }
            });

            // Inventory Chart
            var ctxInventory = document.getElementById('inventoryChart').getContext('2d');
            var inventoryChart = new Chart(ctxInventory, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($book_titles); ?>,
                    datasets: [{
                        label: 'Stock Quantity',
                        data: <?php echo json_encode($inventory_levels); ?>,
                        backgroundColor: 'rgba(54, 162, 235, 0.7)',
                        borderColor: 'rgba(54, 162, 235, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: '#e2e8f0'
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.05)'
                            }
                        },
                        x: {
                            ticks: {
                                color: '#e2e8f0',
                                maxRotation: 90,
                                minRotation: 45
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.05)'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            labels: {
                                color: '#e2e8f0'
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'In Stock: ' + context.raw;
                                }
                            }
                        }
                    }
                }
            });

            // Author Chart
            var ctxAuthor = document.getElementById('authorChart').getContext('2d');
            var authorChart = new Chart(ctxAuthor, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($authors); ?>,
                    datasets: [{
                        label: 'Number of Books',
                        data: <?php echo json_encode($author_book_counts); ?>,
                        backgroundColor: 'rgba(255, 159, 64, 0.7)',
                        borderColor: 'rgba(255, 159, 64, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: 'y',
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: {
                                color: '#e2e8f0'
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.05)'
                            }
                        },
                        y: {
                            ticks: {
                                color: '#e2e8f0'
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.05)'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            labels: {
                                color: '#e2e8f0'
                            }
                        }
                    }
                }
            });
        });

        // Sidebar toggle functions
        function openSidebar() {
            document.getElementById("sidebar").classList.add("active");
        }

        function closeSidebar() {
            document.getElementById("sidebar").classList.remove("active");
        }

        // Dark mode toggle
        const darkModeToggle = document.getElementById('darkModeToggle');
        darkModeToggle.addEventListener('click', () => {
            darkModeToggle.classList.toggle('active');
            // Additional dark mode logic could be added here
        });
    </script>
</body>
</html>