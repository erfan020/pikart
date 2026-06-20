<?php
require 'config/database.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$stmt = $conn->prepare('SELECT o.*, COUNT(oi.id) AS item_count FROM orders o JOIN order_items oi ON o.id = oi.order_id WHERE o.user_id = ? GROUP BY o.id ORDER BY o.order_date DESC');
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'includes/header.php'; ?>
<div class="card shadow-sm">
    <div class="card-body">
        <h3>My Orders</h3>
        <?php if ($orders): ?>
            <div class="list-group">
                <?php foreach ($orders as $order): ?>
                    <a href="order-details.php?id=<?php echo $order['id']; ?>" class="list-group-item list-group-item-action">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-1">Order #<?php echo $order['id']; ?></h5>
                                <p class="mb-1 text-muted small">Placed on: <?php echo htmlspecialchars($order['order_date']); ?></p>
                                <p class="mb-1 text-muted small">Payment Method: Cash on Delivery (COD)</p>
                                <p class="mb-0">Items: <?php echo $order['item_count']; ?></p>
                            </div>
                            <div class="text-end">
                                <p class="mb-1 fw-bold text-primary">₹<?php echo number_format($order['total_price'], 2); ?></p>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($order['status']); ?></span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info">You have no orders yet.</div>
        <?php endif; ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>