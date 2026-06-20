<?php
require 'config/database.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add to cart
    if (isset($_POST['product_id'])) {
        $productId = (int)$_POST['product_id'];
        $quantity = isset($_POST['quantity']) ? max(1, (int)$_POST['quantity']) : 1;
        
        $stmt = $conn->prepare('SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$_SESSION['user_id'], $productId]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing) {
            $newQuantity = $existing['quantity'] + $quantity;
            $stmt = $conn->prepare('UPDATE cart SET quantity = ? WHERE id = ?');
            $stmt->execute([$newQuantity, $existing['id']]);
        } else {
            $stmt = $conn->prepare('INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)');
            $stmt->execute([$_SESSION['user_id'], $productId, $quantity]);
        }
        
        $countStmt = $conn->prepare('SELECT SUM(quantity) FROM cart WHERE user_id = ?');
        $countStmt->execute([$_SESSION['user_id']]);
        $_SESSION['cart_count'] = (int)$countStmt->fetchColumn();
        
        header('Location: cart.php');
        exit;
    }

    if (isset($_POST['update'])) {
        foreach ($_POST['quantities'] as $cartId => $quantity) {
            $quantity = max(1, (int)$quantity);
            $stmt = $conn->prepare('UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?');
            $stmt->execute([$quantity, $cartId, $_SESSION['user_id']]);
        }
    }
    if (isset($_POST['remove'])) {
        $stmt = $conn->prepare('DELETE FROM cart WHERE id = ? AND user_id = ?');
        $stmt->execute([$_POST['remove'], $_SESSION['user_id']]);
    }
    
    // Recalculate session cart count
    $countStmt = $conn->prepare('SELECT SUM(quantity) FROM cart WHERE user_id = ?');
    $countStmt->execute([$_SESSION['user_id']]);
    $_SESSION['cart_count'] = (int)$countStmt->fetchColumn();
    
    header('Location: cart.php');
    exit;
}

$stmt = $conn->prepare('SELECT cart.id AS cart_id, p.*, c.category_name, cart.quantity FROM cart JOIN products p ON cart.product_id = p.id JOIN categories c ON p.category_id = c.id WHERE cart.user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total = 0;
foreach ($cartItems as $item) {
    $total += $item['price'] * $item['quantity'];
}
?>
<?php include 'includes/header.php'; ?>
<div class="card shadow-sm">
    <div class="card-body">
        <h3>Shopping Cart</h3>
        <?php if ($cartItems): ?>
            <form method="POST" action="cart.php">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cartItems as $item): ?>
                                <tr>
                                    <td data-label="Product">
                                        <strong><?php echo htmlspecialchars($item['product_name']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($item['category_name']); ?></small>
                                    </td>
                                    <td data-label="Price">₹<?php echo number_format($item['price'], 2); ?></td>
                                    <td data-label="Quantity"><input type="number" name="quantities[<?php echo $item['cart_id']; ?>]" value="<?php echo $item['quantity']; ?>" min="1" class="form-control" style="width: 90px;"></td>
                                    <td data-label="Subtotal">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                    <td data-label="Action">
                                        <button type="submit" name="remove" value="<?php echo $item['cart_id']; ?>" class="btn btn-sm btn-danger">Remove</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <button type="submit" name="update" class="btn btn-primary">Update Cart</button>
            </form>
            <div class="mt-4 d-flex justify-content-between align-items-center">
                <h4>Total: ₹<?php echo number_format($total, 2); ?></h4>
                <a href="checkout.php" class="btn btn-success">Proceed to Checkout</a>
            </div>
        <?php else: ?>
            <div class="alert alert-info">Your cart is empty.</div>
            <a href="products.php" class="btn btn-primary">Continue Shopping</a>
        <?php endif; ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>