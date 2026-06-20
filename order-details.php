<?php
require 'config/database.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$orderId = $_GET['id'] ?? null;
if (!$orderId) {
    header('Location: orders.php');
    exit;
}
$stmt = $conn->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$stmt->execute([$orderId, $_SESSION['user_id']]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$order) {
    header('Location: orders.php');
    exit;
}
$stmt = $conn->prepare('SELECT oi.*, p.product_name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?');
$stmt->execute([$orderId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'includes/header.php'; ?>
<div class="card shadow-sm">
    <div class="card-body">
        <h3>Order #<?php echo $order['id']; ?></h3>
        <p>Status: <strong><?php echo htmlspecialchars($order['status']); ?></strong></p>
        <p>Placed on: <?php echo htmlspecialchars($order['order_date']); ?></p>
        <p>Payment Method: <strong>Cash on Delivery (COD)</strong></p>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td data-label="Product"><?php echo htmlspecialchars($item['product_name']); ?></td>
                            <td data-label="Quantity"><?php echo $item['quantity']; ?></td>
                            <td data-label="Price">₹<?php echo number_format($item['price'], 2); ?></td>
                            <td data-label="Subtotal">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <h4>Total: ₹<?php echo number_format($order['total_price'], 2); ?></h4>
        <a href="orders.php" class="btn btn-secondary">Back to Orders</a>
    </div>
</div>
<?php include 'includes/footer.php'; ?>