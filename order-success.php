<?php
require 'config/database.php';
session_start();
$orderId = $_GET['id'] ?? null;
if (!$orderId) {
    header('Location: index.php');
    exit;
}
$stmt = $conn->prepare('SELECT o.*, u.name, u.address FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ? AND o.user_id = ?');
$stmt->execute([$orderId, $_SESSION['user_id'] ?? 0]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$order) {
    header('Location: index.php');
    exit;
}
?>
<?php include 'includes/header.php'; ?>
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm text-center py-5">
            <div class="card-body">
                <div class="mb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-check-circle"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
                <h1 class="text-success fw-bold mb-3">Order Placed Successfully!</h1>
                <p class="lead text-muted mb-4">Thank you for your purchase. Your order has been registered.</p>
                
                <div class="text-start border rounded p-4 bg-light mb-4">
                    <h5 class="fw-bold mb-3 border-bottom pb-2">Order Details</h5>
                    <div class="row g-2">
                        <div class="col-sm-4 text-muted">Order ID:</div>
                        <div class="col-sm-8 fw-semibold">#<?php echo htmlspecialchars($order['id']); ?></div>
                        
                        <div class="col-sm-4 text-muted">Customer Name:</div>
                        <div class="col-sm-8 fw-semibold"><?php echo htmlspecialchars($order['name']); ?></div>
                        
                        <div class="col-sm-4 text-muted">Delivery Address:</div>
                        <div class="col-sm-8 fw-semibold"><?php echo nl2br(htmlspecialchars($order['address'])); ?></div>
                        
                        <div class="col-sm-4 text-muted">Total Amount:</div>
                        <div class="col-sm-8 fw-bold text-primary" style="font-size: 1.1rem;">₹<?php echo number_format($order['total_price'], 2); ?></div>
                        
                        <div class="col-sm-4 text-muted">Payment Method:</div>
                        <div class="col-sm-8 fw-semibold">Cash on Delivery (COD)</div>
                        
                        <div class="col-sm-4 text-muted">Est. Delivery Time:</div>
                        <div class="col-sm-8 fw-semibold text-success">3 to 5 Business Days</div>
                    </div>
                </div>
                
                <div class="d-flex gap-3 justify-content-center">
                    <a href="orders.php" class="btn btn-primary px-4 py-2">View My Orders</a>
                    <a href="products.php" class="btn btn-outline px-4 py-2">Continue Shopping</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>