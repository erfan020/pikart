<?php
require 'config/database.php';
session_start();

if (empty($_GET['id'])) {
    header('Location: products.php');
    exit;
}
$productId = $_GET['id'];
$stmt = $conn->prepare('SELECT p.*, c.category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.id = ?');
$stmt->execute([$productId]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$product) {
    header('Location: products.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
    $quantity = (int)($_POST['quantity'] ?? 1);
    if ($quantity < 1) {
        $quantity = 1;
    }
    $stmt = $conn->prepare('SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?');
    $stmt->execute([$_SESSION['user_id'], $productId]);
    $cartItem = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($cartItem) {
        $newQuantity = $cartItem['quantity'] + $quantity;
        $stmt = $conn->prepare('UPDATE cart SET quantity = ? WHERE id = ?');
        $stmt->execute([$newQuantity, $cartItem['id']]);
    } else {
        $stmt = $conn->prepare('INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)');
        $stmt->execute([$_SESSION['user_id'], $productId, $quantity]);
    }
    header('Location: cart.php');
    exit;
}
?>
<?php include 'includes/header.php'; ?>
<div class="row">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <img src="uploads/<?php echo htmlspecialchars($product['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($product['product_name']); ?>">
        </div>
    </div>
    <div class="col-md-7">
        <div class="card shadow-sm p-4">
            <h2><?php echo htmlspecialchars($product['product_name']); ?></h2>
            <p class="text-muted"><?php echo htmlspecialchars($product['category_name']); ?></p>
            <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
            <h4 class="text-primary">₹<?php echo number_format($product['price'], 2); ?></h4>
            <p><strong>Stock:</strong> <?php echo (int)$product['stock']; ?></p>
            <form method="POST" action="product-details.php?id=<?php echo $product['id']; ?>">
                <div class="mb-3">
                    <label class="form-label">Quantity</label>
                    <input type="number" name="quantity" class="form-control" value="1" min="1" max="<?php echo (int)$product['stock']; ?>">
                </div>
                <button type="submit" class="btn btn-success">Add to Cart</button>
            </form>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>