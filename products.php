<?php
require 'config/database.php';
session_start();

$categoryFilter = $_GET['category'] ?? '';
$search = trim($_GET['search'] ?? '');
$where = [];
$params = [];
$sql = 'SELECT p.*, c.category_name FROM products p JOIN categories c ON p.category_id = c.id';
if ($categoryFilter) {
    $where[] = 'p.category_id = ?';
    $params[] = $categoryFilter;
}
if ($search) {
    $where[] = '(p.product_name LIKE ? OR p.description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY p.product_name ASC';
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->prepare('SELECT * FROM categories ORDER BY category_name ASC');
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'includes/header.php'; ?>
<div class="row">
    <div class="col-lg-3 mb-4">
        <div class="card p-3 shadow-sm">
            <h5>Filter</h5>
            <form method="GET" action="products.php">
                <div class="mb-3">
                    <label class="form-label">Search</label>
                    <input type="text" name="search" class="form-control" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Category</label>
                    <select name="category" class="form-select">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>" <?php echo $categoryFilter == $category['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($category['category_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary w-100">Apply</button>
            </form>
        </div>
    </div>
    <div class="col-lg-9">
        <div class="row gy-4">
            <?php if ($products): ?>
                <?php foreach ($products as $product): ?>
                    <?php 
                    // Mock discount logic for demonstration: 15% off for even IDs
                    $discount = ($product['id'] % 2 === 0) ? 15 : 0; 
                    ?>
                    <div class="col-12 col-sm-6 col-md-6 col-lg-4 col-xxl-3">
                        <div class="product-card">
                            <?php if ($discount > 0): ?>
                                <span class="discount-badge"><?php echo $discount; ?>% OFF</span>
                            <?php endif; ?>
                            
                            <?php 
                            $inWishlist = in_array($product['id'], $_SESSION['wishlist'] ?? []);
                            ?>
                            <a href="#" class="wishlist-btn-overlay<?php echo $inWishlist ? ' active' : ''; ?>" data-product-id="<?php echo $product['id']; ?>" title="Add to Wishlist">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-heart"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                            </a>
                            
                            <div class="product-media">
                                <a href="product-details.php?id=<?php echo $product['id']; ?>">
                                    <img src="uploads/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>">
                                </a>
                            </div>
                            
                            <div class="product-info">
                                <div class="product-meta"><?php echo htmlspecialchars($product['category_name']); ?></div>
                                <div class="product-title"><?php echo htmlspecialchars($product['product_name']); ?></div>
                                
                                <div class="product-rating">
                                    <span class="stars">★★★★★</span>
                                    <span class="rating-text">(5.0)</span>
                                </div>
                                
                                <div class="price-row">
                                    <div class="price">₹<?php echo number_format($product['price'], 2); ?></div>
                                </div>
                            </div>
                            
                            <div class="product-buttons-row">
                                <a href="product-details.php?id=<?php echo $product['id']; ?>" class="btn btn-outline product-btn">Quick View</a>
                                <form method="POST" action="cart.php" class="product-form">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <button type="submit" class="btn btn-primary product-btn w-100">Add to Cart</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info">No products found.</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>