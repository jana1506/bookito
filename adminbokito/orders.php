<?php
// Start the session to access any admin authentication data
session_start();

include 'db_connect.php';
// Fetch orders with necessary joins
$filter = "";
$searchTerm = "";

// Handle search/filter
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $searchTerm = $conn->real_escape_string($_GET['search']);
    $filter .= " AND (o.id LIKE '%$searchTerm%' OR u.fullname LIKE '%$searchTerm%' OR u.email LIKE '%$searchTerm%')";
}

// Handle status filter
if (isset($_GET['status']) && !empty($_GET['status'])) {
    $status = $conn->real_escape_string($_GET['status']);
    $filter .= " AND o.status = '$status'";
}

// Handle date range filter
if (isset($_GET['date_from']) && !empty($_GET['date_from'])) {
    $dateFrom = $conn->real_escape_string($_GET['date_from']);
    $filter .= " AND o.order_date >= '$dateFrom 00:00:00'";
}

if (isset($_GET['date_to']) && !empty($_GET['date_to'])) {
    $dateTo = $conn->real_escape_string($_GET['date_to']);
    $filter .= " AND o.order_date <= '$dateTo 23:59:59'";
}

if (isset($_GET['order_id'])) {
    $order_id = (int)$_GET['order_id'];

    // Fetch order, user, address info
    $order = $conn->query("SELECT o.*, u.fullname, u.email, p.phone_number, a.address_line, a.city, a.state, a.postal_code, a.country
        FROM orders o
        JOIN users u ON o.user_id = u.id
        LEFT JOIN phones p ON u.id = p.user_id
        JOIN addresses a ON o.address_id = a.id
        WHERE o.id = $order_id")->fetch_assoc();

    // Fetch order items
    $items = $conn->query("SELECT oi.*, b.title, b.format
        FROM order_items oi
        JOIN books b ON oi.book_id = b.id
        WHERE oi.order_id = $order_id");

}

// Handle status update
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $new_status = $_POST['status'];
    $conn->query("UPDATE orders SET status = '$new_status' WHERE id = $order_id");
}

// Fetch orders
$query = "
    SELECT o.id, o.order_date, o.status, o.total_amount, 
           u.fullname, u.email, a.address_line, a.city, a.postal_code, a.country
    FROM orders o
    JOIN users u ON o.user_id = u.id
    JOIN addresses a ON o.address_id = a.id
    ORDER BY o.order_date DESC
";
$result = $conn->query($query);

// Get total orders count for pagination
$countSql = "SELECT COUNT(*) as total FROM orders o 
             JOIN users u ON o.user_id = u.id
             WHERE 1=1 $filter";
$countResult = $conn->query($countSql);
$totalOrders = $countResult->fetch_assoc()['total'];

// Pagination settings
$ordersPerPage = 10;
$totalPages = ceil($totalOrders / $ordersPerPage);
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $ordersPerPage;

// Query to get orders with pagination
$sql = "SELECT o.id, o.user_id, u.fullname, u.email, o.total_amount, o.order_date, o.status,
        a.address_line, a.city, a.state, a.postal_code, a.country
        FROM orders o
        JOIN users u ON o.user_id = u.id
        JOIN addresses a ON o.address_id = a.id
        WHERE 1=1 $filter
        ORDER BY o.order_date DESC
        LIMIT $offset, $ordersPerPage";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - View Orders | Bookito</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined" rel="stylesheet">
    <style>
        /* Base Styles */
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
        
        /* Filter Bar */
        .filter-container {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 20px;
            margin-bottom: 24px;
            box-shadow: var(--shadow-md);
        }
        
        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .filter-group label {
            font-size: 14px;
            font-weight: 500;
            color: var(--light);
        }
        
        .filter-group input, .filter-group select {
            background: var(--dark);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            padding: 10px 12px;
            color: white;
            font-size: 14px;
        }
        
        .filter-actions {
            display: flex;
            align-items: flex-end;
            gap: 12px;
        }
        
        .btn-filter {
            padding: 10px 16px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .btn-filter:hover {
            background: var(--primary-light);
        }
        
        .btn-reset {
            padding: 10px 16px;
            background: transparent;
            color: var(--light);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .btn-reset:hover {
            background: rgba(255, 255, 255, 0.05);
        }
        
        /* Orders Table */
        .orders-table-container {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 20px;
            box-shadow: var(--shadow-md);
            overflow-x: auto;
        }
        
        .orders-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            color: var(--light);
        }
        
        .orders-table th {
            text-align: left;
            padding: 16px;
            font-weight: 600;
            color: white;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .orders-table tbody tr {
            transition: var(--transition);
        }
        
        .orders-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.03);
        }
        
        .orders-table td {
            padding: 16px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .order-status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-pending {
            background: rgba(251, 191, 36, 0.2);
            color: var(--warning);
        }
        
        .status-processing {
            background: rgba(58, 134, 255, 0.2);
            color: var(--primary);
        }
        
        .status-shipped {
            background: rgba(16, 185, 129, 0.2);
            color: var(--success);
        }
        
        .status-delivered {
            background: rgba(16, 185, 129, 0.3);
            color: var(--success);
        }
        
        .status-cancelled {
            background: rgba(239, 68, 68, 0.2);
            color: var(--danger);
        }
        
        .action-dropdown {
            position: relative;
            display: inline-block;
        }
        
        .dropdown-toggle {
            background: transparent;
            border: none;
            cursor: pointer;
            color: var(--light);
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        .dropdown-menu {
            position: absolute;
            right: 0;
            top: 100%;
            background: var(--dark);
            border-radius: 8px;
            box-shadow: var(--shadow-lg);
            min-width: 160px;
            z-index: 10;
            display: none;
        }
        
        .action-dropdown.show .dropdown-menu {
            display: block;
        }
        
        .dropdown-item {
            display: block;
            padding: 10px 16px;
            color: var(--light);
            text-decoration: none;
            transition: var(--transition);
        }
        
        .dropdown-item:hover {
            background: rgba(255, 255, 255, 0.05);
        }
        
        .status-form {
            display: flex;
            flex-direction: column;
            gap: 10px;
            padding: 16px;
        }
        
        .status-form select {
            background: var(--darker);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 6px;
            padding: 8px 12px;
            color: white;
        }
        
        .status-form button {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 6px;
            padding: 8px 12px;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .status-form button:hover {
            background: var(--primary-light);
        }
        
        /* Order Details Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 100;
            overflow-y: auto;
        }
        
        .modal-content {
            background: var(--dark);
            border-radius: var(--border-radius);
            margin: 60px auto;
            width: 90%;
            max-width: 800px;
            box-shadow: var(--shadow-lg);
            position: relative;
        }
        
        .modal-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-title {
            font-size: 20px;
            font-weight: 700;
            color: white;
            margin: 0;
        }
        
        .modal-close {
            background: transparent;
            border: none;
            color: var(--light);
            cursor: pointer;
            font-size: 24px;
        }
        
        .modal-body {
            padding: 20px;
        }
        
        .order-details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 24px;
        }
        
        .order-detail-section {
            margin-bottom: 24px;
        }
        
        .order-detail-section h4 {
            font-size: 16px;
            font-weight: 600;
            color: white;
            margin: 0 0 12px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding-bottom: 8px;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        
        .detail-label {
            font-weight: 500;
            color: var(--gray);
        }
        
        .detail-value {
            font-weight: 500;
            color: white;
        }
        
        .order-items-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .order-items-table th {
            text-align: left;
            padding: 12px;
            background: rgba(255, 255, 255, 0.05);
            color: white;
        }
        
        .order-items-table td {
            padding: 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 24px;
            gap: 8px;
        }
        
        .pagination a, .pagination span {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 36px;
            min-width: 36px;
            padding: 0 12px;
            border-radius: 8px;
            background: var(--card-bg);
            color: var(--light);
            text-decoration: none;
            transition: var(--transition);
        }
        
        .pagination a:hover {
            background: rgba(58, 134, 255, 0.15);
            color: var(--primary);
        }
        
        .pagination .active {
            background: var(--primary);
            color: white;
        }
        
        /* Status Update Message */
        .status-message {
            padding: 12px 16px;
            margin-bottom: 16px;
            border-radius: var(--border-radius);
            font-weight: 500;
        }
        
        .status-message-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border-left: 4px solid var(--success);
        }
        
        .status-message-error {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }
        
    </style>
</head>
<body>
    <!-- Grid Container -->
    <div class="grid-container">
        <!-- Sidebar -->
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
                <span class="material-icons-outlined">search</span>
            </div>
            <div class="header-right">
                <span class="material-icons-outlined notification-icon">notifications</span>
                <span class="material-icons-outlined">account_circle</span>
            </div>
        </header>
        
        <!-- Main Content -->
        <main class="main-container">
            <div class="main-header">
                <div class="main-title">
                    <h1>Order Management</h1>
                    <p>View and manage all customer orders</p>
                </div>
            </div>
            
            <!-- Status Update Message -->
            <div class="status-message status-message-success" id="statusMessage" style="display: none;">
                Order status updated successfully
            </div>
            
            <!-- Filter Section -->
            <div class="filter-container">
                <form class="filter-form" method="GET" action="">
                    <div class="filter-group">
                        <label for="search">Search</label>
                        <input type="text" id="search" name="search" placeholder="Order ID or customer name">
                    </div>
                    <div class="filter-group">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="">All Statuses</option>
                            <option value="pending">Pending</option>
                            <option value="processing">Processing</option>
                            <option value="shipped">Shipped</option>
                            <option value="delivered">Delivered</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="date_from">From Date</label>
                        <input type="date" id="date_from" name="date_from">
                    </div>
                    <div class="filter-group">
                        <label for="date_to">To Date</label>
                        <input type="date" id="date_to" name="date_to">
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn-filter">Apply Filters</button>
                        <button type="reset" class="btn-reset">Reset</button>
                    </div>
                </form>
            </div>
            
            <!-- Orders Table -->
            <div class="orders-table-container">
    <table class="orders-table">
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Date</th>
                <th>Total</th>
                <th>Status</th>
                <th>Shipping Address</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td>#<?= $row['id'] ?></td>
                    <td>
                        <div><?= htmlspecialchars($row['fullname']) ?></div>
                        <div style="font-size: 12px; color: #64748b;"><?= htmlspecialchars($row['email']) ?></div>
                    </td>
                    <td><?= date("M d, Y", strtotime($row['order_date'])) ?></td>
                    <td>$<?= number_format($row['total_amount'], 2) ?></td>
                    <td>
                        <span class="order-status status-<?= strtolower($row['status']) ?>">
                            <?= ucfirst($row['status']) ?>
                        </span>
                    </td>
                    <td>
                        <?= "{$row['address_line']}, {$row['city']} {$row['postal_code']}, {$row['country']}" ?>
                    </td>
                    <td>
                        <div class="action-dropdown">
                            <button class="dropdown-toggle">
                                <span class="material-icons-outlined">more_vert</span>
                            </button>
                            <div class="dropdown-menu">
    <!-- ✅ View Details Link -->
                             <a href="#" class="dropdown-item view-details" data-order-id="<?= $row['id'] ?>">View Details</a>

    
                            <div class="dropdown-menu">
                                <a href="#" class="dropdown-item view-details" data-order-id="<?= $row['id'] ?>">View Details</a>
                                <form method="POST" action="">
                                    <input type="hidden" name="order_id" value="<?= $row['id'] ?>">
                                    <select name="status" style="width: 100%;">
                                        <option value="pending" <?= $row['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="processing" <?= $row['status'] == 'processing' ? 'selected' : '' ?>>Processing</option>
                                        <option value="shipped" <?= $row['status'] == 'shipped' ? 'selected' : '' ?>>Shipped</option>
                                        <option value="delivered" <?= $row['status'] == 'delivered' ? 'selected' : '' ?>>Delivered</option>
                                        <option value="cancelled" <?= $row['status'] == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn btn-outline">Update</button>
                                </form>
                            </div>
                        </div>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <div id="orderDetailsModal" class="modal">
                <div id="orderDetailsContent" class="modal-content">
                    <!-- AJAX content will be injected here -->
                </div>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const dropdownToggles = document.querySelectorAll('.dropdown-toggle');
            dropdownToggles.forEach(toggle => {
                toggle.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    this.parentElement.classList.toggle('show');
                });
            });

            document.addEventListener('click', function () {
                document.querySelectorAll('.action-dropdown.show').forEach(dropdown => {
                    dropdown.classList.remove('show');
                });
            });

            const sidebarToggle = document.querySelector('.sidebar-toggle');
            const gridContainer = document.querySelector('.grid-container');
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function () {
                    gridContainer.classList.toggle('sidebar-collapsed');
                    gridContainer.style.gridTemplateColumns = gridContainer.classList.contains('sidebar-collapsed') ? '60px 1fr' : '280px 1fr';
                });
            }

            // ✅ Step 3: AJAX load modal
            const viewDetailsLinks = document.querySelectorAll('.view-details');
            const orderDetailsModal = document.getElementById('orderDetailsModal');
            const orderDetailsContent = document.getElementById('orderDetailsContent');

            viewDetailsLinks.forEach(link => {
                link.addEventListener('click', function (e) {
                    e.preventDefault();
                    const orderId = this.getAttribute('data-order-id');
                    fetch('order_details.php?order_id=' + orderId)
                        .then(res => res.text())
                        .then(html => {
                            orderDetailsContent.innerHTML = html;
                            orderDetailsModal.style.display = 'block';
                        });
                });
            });

            document.querySelectorAll('.modal-close').forEach(button => {
                button.addEventListener('click', function () {
                    orderDetailsModal.style.display = 'none';
                });
            });

            window.addEventListener('click', function (e) {
                if (e.target === orderDetailsModal) {
                    orderDetailsModal.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>
