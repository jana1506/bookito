<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'bookito';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

if (isset($_GET['order_id'])) {
    $order_id = (int)$_GET['order_id'];

    $order = $conn->query("SELECT o.*, u.fullname, u.email, p.phone_number, a.address_line, a.city, a.state, a.postal_code, a.country
        FROM orders o
        JOIN users u ON o.user_id = u.id
        LEFT JOIN phones p ON u.id = p.user_id
        JOIN addresses a ON o.address_id = a.id
        WHERE o.id = $order_id")->fetch_assoc();

    $items = $conn->query("SELECT oi.*, b.title, b.format
        FROM order_items oi
        JOIN books b ON oi.book_id = b.id
        WHERE oi.order_id = $order_id");
?>

<div class="modal-header">
    <h3 class="modal-title">Order #<?= $order['id'] ?> Details</h3>
    <button class="modal-close" onclick="document.getElementById('orderDetailsModal').style.display='none'">&times;</button>
</div>
<div class="modal-body">
    <div class="order-details-grid">
        <div>
            <div class="order-detail-section">
                <h4>Order Information</h4>
                <div class="detail-item"><span class="detail-label">Order ID:</span><span class="detail-value">#<?= $order['id'] ?></span></div>
                <div class="detail-item"><span class="detail-label">Date:</span><span class="detail-value"><?= date("M d, Y", strtotime($order['order_date'])) ?></span></div>
                <div class="detail-item"><span class="detail-label">Status:</span>
                    <span class="detail-value">
                        <span class="order-status status-<?= strtolower($order['status']) ?>"><?= ucfirst($order['status']) ?></span>
                    </span>
                </div>
                <div class="detail-item"><span class="detail-label">Payment Method:</span><span class="detail-value">Credit Card (**** 1234)</span></div>
            </div>
        </div>
        <div>
            <div class="order-detail-section">
                <h4>Customer Information</h4>
                <div class="detail-item"><span class="detail-label">Name:</span><span class="detail-value"><?= htmlspecialchars($order['fullname']) ?></span></div>
                <div class="detail-item"><span class="detail-label">Email:</span><span class="detail-value"><?= htmlspecialchars($order['email']) ?></span></div>
                <div class="detail-item"><span class="detail-label">Phone:</span><span class="detail-value"><?= $order['phone_number'] ?? 'N/A' ?></span></div>
            </div>
        </div>
    </div>

    <div class="order-detail-section">
        <h4>Shipping Address</h4>
        <div class="detail-item">
            <span class="detail-value">
                <?= htmlspecialchars($order['fullname']) ?><br>
                <?= htmlspecialchars($order['address_line']) ?><br>
                <?= htmlspecialchars($order['city']) ?> <?= htmlspecialchars($order['postal_code']) ?><br>
                <?= htmlspecialchars($order['country']) ?>
            </span>
        </div>
    </div>

    <div class="order-detail-section">
        <h4>Order Items</h4>
        <table class="order-items-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php $subtotal = 0; while ($item = $items->fetch_assoc()):
                    $line_total = $item['price'] * $item['quantity'];
                    $subtotal += $line_total;
                ?>
                <tr>
                    <td><?= htmlspecialchars($item['title']) ?> (<?= $item['format'] ?>)</td>
                    <td><?= $item['quantity'] ?></td>
                    <td>$<?= number_format($item['price'], 2) ?></td>
                    <td>$<?= number_format($line_total, 2) ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <div class="order-detail-section">
        <h4>Order Summary</h4>
        <div class="detail-item"><span class="detail-label">Subtotal:</span><span class="detail-value">$<?= number_format($subtotal, 2) ?></span></div>
        <div class="detail-item"><span class="detail-label">Shipping:</span><span class="detail-value">$0.00 (Free Shipping)</span></div>
        <div class="detail-item"><span class="detail-label">Tax:</span><span class="detail-value">$0.00</span></div>
        <div class="detail-item" style="font-weight: 700; margin-top: 8px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 8px;">
            <span class="detail-label">Total:</span><span class="detail-value">$<?= number_format($order['total_amount'], 2) ?></span>
        </div>
    </div>

    <div class="order-detail-section">
        <h4>Update Status</h4>
        <form class="status-form" method="POST" action="orders.php">
            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
            <select name="status">
                <?php
                $statuses = ['pending','processing','shipped','delivered','cancelled'];
                foreach ($statuses as $status) {
                    $selected = ($status == $order['status']) ? 'selected' : '';
                    echo "<option value='$status' $selected>" . ucfirst($status) . "</option>";
                }
                ?>
            </select>
            <button type="submit" name="update_status">Update Status</button>
        </form>
    </div>
</div>

<?php } ?>
