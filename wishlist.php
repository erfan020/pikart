<?php
require 'config/database.php';
session_start();

$wishlistItems = [];
if (!empty($_SESSION['wishlist']) && isset($conn)) {
    try {
        $ids = $_SESSION['wishlist'];
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $conn->prepare("SELECT p.*, c.category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.id IN ($placeholders)");
        $stmt->execute($ids);
        $wishlistItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $wishlistItems = [];
    }
}
?>
<?php include 'includes/header.php'; ?>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold">My Wishlist</h2>
            <p class="text-muted mb-0">Manage your saved items.</p>
        </div>
        <a href="products.php" class="btn btn-outline">Continue Shopping</a>
    </div>

    <?php if (!empty($wishlistItems)): ?>
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 g-4 wishlist-page-grid">
            <?php foreach ($wishlistItems as $product): ?>
                <div class="col wishlist-page-item-card" data-id="<?php echo $product['id']; ?>">
                    <div class="product-card h-100 shadow-sm border rounded-3 p-3 d-flex flex-column position-relative">
                        <!-- Remove button overlay -->
                        <button class="btn btn-sm btn-danger rounded-circle position-absolute wishlist-remove-btn" 
                                data-product-id="<?php echo $product['id']; ?>" 
                                style="top: 15px; right: 15px; width: 32px; height: 32px; padding: 0; display: flex; align-items: center; justify-content: center; z-index: 10;" 
                                title="Remove from Wishlist">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                        </button>
                        
                        <div class="product-media text-center mb-3" style="height: 180px; display: flex; align-items: center; justify-content: center;">
                            <a href="product-details.php?id=<?php echo $product['id']; ?>">
                                <img src="uploads/<?php echo htmlspecialchars($product['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($product['product_name']); ?>" 
                                     style="max-height: 100%; max-width: 100%; object-fit: contain;">
                            </a>
                        </div>
                        
                        <div class="product-info flex-grow-1">
                            <span class="product-meta badge bg-light text-primary mb-2 text-uppercase" style="font-size: 10px;"><?php echo htmlspecialchars($product['category_name']); ?></span>
                            <h5 class="product-title fw-bold text-truncate" style="font-size: 16px;"><?php echo htmlspecialchars($product['product_name']); ?></h5>
                            <div class="price-row mb-3">
                                <span class="price fw-bold text-dark fs-5">₹<?php echo number_format($product['price'], 2); ?></span>
                            </div>
                        </div>
                        
                        <div class="product-buttons-row mt-auto">
                            <form method="POST" action="cart.php" class="w-100">
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="btn btn-primary w-100 py-2" style="font-size: 14px;">Add to Cart</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center my-5">
            <div class="py-5">
                <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="text-muted mb-4"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                <h3 class="fw-bold text-dark mb-2">Your wishlist is empty</h3>
                <p class="text-muted mb-4">Explore our wide selection of products and save your favorites!</p>
                <a href="products.php" class="btn btn-primary px-4 py-2">Discover Products</a>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
