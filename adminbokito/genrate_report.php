<?php
// Include autoloader - this is the critical step many people miss
require_once 'dompdf/autoload.inc.php';

// Reference the Dompdf namespace
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Generate a PDF report for admin
 * 
 * @param array $reportData Data to be included in the report
 * @param string $filename Name for the PDF file
 * @return void
 */
// Get report type from request
$report_type = $_GET['type'] ?? 'sales';

// Database connection

$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "bookito";

// Create MySQLi connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}



// Generate all 3 reports into one HTML string
$html = '';
$html .= generateSalesReport($conn);
$html .= '<div style="page-break-after: always;"></div>'; // page break between sections
$html .= generateInventoryReport($conn);
$html .= '<div style="page-break-after: always;"></div>';
$html .= generateUsersReport($conn);

$filename = 'full_summary_report_' . date('Y-m-d') . '.pdf';

// Generate PDF
$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Output the generated PDF
$dompdf->stream($filename, ['Attachment' => true]);



// Report generation functions
function generateSalesReport($conn) {
    $stmt = $conn->query("
        SELECT o.id, u.fullname, o.total_amount, o.order_date, o.status, 
               COUNT(oi.id) as items_count
        FROM orders o
        JOIN users u ON o.user_id = u.id
        LEFT JOIN order_items oi ON o.id = oi.order_id
        GROUP BY o.id
        ORDER BY o.order_date DESC
    ");

    $orders = [];
    while ($row = $stmt->fetch_assoc()) {
        $orders[] = $row;
    }

    $result = $conn->query("SELECT SUM(total_amount) AS total FROM orders");
    $total_sales = $result->fetch_assoc()['total'] ?? 0;

    ob_start(); ?>
    <h1>Sales Report</h1>
    <p>Generated on: <?= date('Y-m-d H:i:s') ?></p>
    <p>Total Sales: $<?= number_format($total_sales, 2) ?></p>
    <table border="1" cellspacing="0" cellpadding="5" width="100%">
        <tr>
            <th>Order ID</th>
            <th>Customer</th>
            <th>Date</th>
            <th>Items</th>
            <th>Amount</th>
            <th>Status</th>
        </tr>
        <?php foreach ($orders as $order): ?>
        <tr>
            <td><?= $order['id'] ?></td>
            <td><?= htmlspecialchars($order['fullname']) ?></td>
            <td><?= $order['order_date'] ?></td>
            <td><?= $order['items_count'] ?></td>
            <td>$<?= number_format($order['total_amount'], 2) ?></td>
            <td><?= ucfirst($order['status']) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php return ob_get_clean();
}


function generateInventoryReport($conn) {
    $stmt = $conn->query("
        SELECT b.id, b.title, b.author, b.price, i.quantity, c.name AS category
        FROM books b
        JOIN inventory i ON b.id = i.book_id
        LEFT JOIN book_categories bc ON b.id = bc.book_id
        LEFT JOIN categories c ON bc.category_id = c.id
        ORDER BY i.quantity ASC
    ");

    $inventory = [];
    while ($row = $stmt->fetch_assoc()) {
        $inventory[] = $row;
    }

    ob_start(); ?>
    <h1>Inventory Report</h1>
    <p>Generated on: <?= date('Y-m-d H:i:s') ?></p>
    <table border="1" cellspacing="0" cellpadding="5" width="100%">
        <tr>
            <th>Book ID</th>
            <th>Title</th>
            <th>Author</th>
            <th>Category</th>
            <th>Price</th>
            <th>Stock</th>
        </tr>
        <?php foreach ($inventory as $item): ?>
        <tr>
            <td><?= $item['id'] ?></td>
            <td><?= htmlspecialchars($item['title']) ?></td>
            <td><?= htmlspecialchars($item['author']) ?></td>
            <td><?= $item['category'] ?? 'N/A' ?></td>
            <td>$<?= number_format($item['price'], 2) ?></td>
            <td style="<?= $item['quantity'] <= 3 ? 'color:red;font-weight:bold;' : '' ?>">
                <?= $item['quantity'] ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php return ob_get_clean();
}


function generateUsersReport($conn) {
    $stmt = $conn->query("
        SELECT u.id, u.fullname, u.email, u.created_at, 
               COUNT(o.id) AS orders_count,
               COALESCE(SUM(o.total_amount), 0) AS total_spent
        FROM users u
        LEFT JOIN orders o ON u.id = o.user_id
        GROUP BY u.id
        ORDER BY u.created_at DESC
    ");

    $users = [];
    while ($row = $stmt->fetch_assoc()) {
        $users[] = $row;
    }

    ob_start(); ?>
    <h1>Users Report</h1>
    <p>Generated on: <?= date('Y-m-d H:i:s') ?></p>
    <p>Total Users: <?= count($users) ?></p>
    <table border="1" cellspacing="0" cellpadding="5" width="100%">
        <tr>
            <th>User ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Registered</th>
            <th>Orders</th>
            <th>Total Spent</th>
        </tr>
        <?php foreach ($users as $user): ?>
        <tr>
            <td><?= $user['id'] ?></td>
            <td><?= htmlspecialchars($user['fullname']) ?></td>
            <td><?= htmlspecialchars($user['email']) ?></td>
            <td><?= $user['created_at'] ?></td>
            <td><?= $user['orders_count'] ?></td>
            <td>$<?= number_format($user['total_spent'], 2) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php return ob_get_clean();
}
