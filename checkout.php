<?php
require 'config/database.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$stmt = $conn->prepare('SELECT cart.id AS cart_id, p.id AS product_id, p.product_name, p.price, p.stock, cart.quantity FROM cart JOIN products p ON cart.product_id = p.id WHERE cart.user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (!$cartItems) {
    header('Location: cart.php');
    exit;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if (!$name || !$email || !$phone || !$address) {
        $errors[] = 'All fields are required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    foreach ($cartItems as $item) {
        if ($item['quantity'] > $item['stock']) {
            $errors[] = 'Product "' . htmlspecialchars($item['product_name']) . '" does not have enough stock.';
            break;
        }
    }

    if (empty($errors)) {
        // Save shipping details to users table
        $updateUserStmt = $conn->prepare('UPDATE users SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?');
        $updateUserStmt->execute([$name, $email, $phone, $address, $_SESSION['user_id']]);

        $totalPrice = 0;
        foreach ($cartItems as $item) {
            $totalPrice += $item['price'] * $item['quantity'];
        }
        $stmt = $conn->prepare('INSERT INTO orders (user_id, total_price, status, order_date) VALUES (?, ?, ?, NOW())');
        $stmt->execute([$_SESSION['user_id'], $totalPrice, 'Pending']);
        $orderId = $conn->lastInsertId();
        foreach ($cartItems as $item) {
            $stmt = $conn->prepare('INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)');
            $stmt->execute([$orderId, $item['product_id'], $item['quantity'], $item['price']]);
            $stmt = $conn->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
            $stmt->execute([$item['quantity'], $item['product_id']]);
        }
        $stmt = $conn->prepare('DELETE FROM cart WHERE user_id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        header('Location: order-success.php?id=' . $orderId);
        exit;
    }
}

$stmt = $conn->prepare('SELECT name, email, phone, address FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<?php include 'includes/header.php'; ?>
<div class="row">
    <div class="col-md-7">
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h3>Shipping Details</h3>
                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <form method="POST" action="checkout.php">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-control" required value="<?php echo htmlspecialchars($_POST['name'] ?? $user['name']); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($_POST['email'] ?? $user['email']); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" required value="<?php echo htmlspecialchars($_POST['phone'] ?? $user['phone']); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" required><?php echo htmlspecialchars($_POST['address'] ?? $user['address']); ?></textarea>
                    </div>
                    <div class="mb-4 mt-4">
                        <label class="form-label fw-bold">Payment Method</label>
                        <div class="p-3 border rounded bg-light">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="radio" name="payment_method" id="payment_cod" value="COD" checked required>
                                <label class="form-check-label fw-semibold" for="payment_cod">
                                    Cash on Delivery (COD)
                                </label>
                            </div>
                            <small class="text-muted d-block mt-1">Pay when your order is delivered to your doorstep.</small>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success w-100 py-2">Place Order</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h3>Order Summary</h3>
                <ul class="list-group list-group-flush mb-3">
                    <?php foreach ($cartItems as $item): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                                <div class="small text-muted">Qty: <?php echo $item['quantity']; ?></div>
                            </div>
                            <span>₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <h4>Total: ₹<?php echo number_format(array_reduce($cartItems, fn($sum, $item) => $sum + $item['price'] * $item['quantity'], 0), 2); ?></h4>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>