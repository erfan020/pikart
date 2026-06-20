<?php
require 'config/database.php';
session_start();

$stmt = $conn->prepare('SELECT p.*, c.category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC LIMIT 8');
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$conn->exec("CREATE TABLE IF NOT EXISTS category_icons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    icon_path VARCHAR(255) DEFAULT '',
    display_order INT DEFAULT 0,
    visible TINYINT(1) DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

// ensure banners table exists (safe no-op if already present)
$conn->exec("CREATE TABLE IF NOT EXISTS banners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) DEFAULT '',
    subtitle VARCHAR(512) DEFAULT '',
    button_text VARCHAR(128) DEFAULT '',
    button_link VARCHAR(255) DEFAULT '',
    position VARCHAR(64) DEFAULT 'center',
    enabled TINYINT(1) DEFAULT 1,
    display_order INT DEFAULT 0,
    desktop_image VARCHAR(255) DEFAULT '',
    tablet_image VARCHAR(255) DEFAULT '',
    mobile_image VARCHAR(255) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

$stmt = $conn->prepare('SELECT c.*, ci.icon_path FROM categories c LEFT JOIN category_icons ci ON c.id=ci.category_id WHERE COALESCE(ci.visible,1)=1 ORDER BY COALESCE(ci.display_order,999), c.category_name ASC LIMIT 12');
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

$icons8CategoryMap = [
    'Mobiles' => 'https://img.icons8.com/fluency/64/smartphone.svg',
    'Laptops' => 'https://img.icons8.com/fluency/64/laptop.svg',
    'Headphones' => 'https://img.icons8.com/fluency/64/headphones.svg',
    'Cameras' => 'https://img.icons8.com/fluency/64/camera.svg',
    'Watches' => 'https://img.icons8.com/fluency/64/smartwatch.svg',
    'Fashion' => 'https://img.icons8.com/fluency/64/t-shirt.svg',
    'Shoes' => 'https://img.icons8.com/fluency/64/sneaker.svg',
    'Bags' => 'https://img.icons8.com/fluency/64/backpack.svg',
    'Beauty' => 'https://img.icons8.com/fluency/64/makeup-bag.svg',
    'Furniture' => 'https://img.icons8.com/fluency/64/sofa.svg',
    'Home & Living' => 'https://img.icons8.com/fluency/64/home.svg',
    'Kitchen' => 'https://img.icons8.com/fluency/64/kitchen.svg',
    'Grocery' => 'https://img.icons8.com/fluency/64/shopping-basket.svg',
    'Sports' => 'https://img.icons8.com/fluency/64/football.svg',
    'Books' => 'https://img.icons8.com/fluency/64/book.svg',
    'Gaming' => 'https://img.icons8.com/fluency/64/game-controller.svg',
    'Jewellery' => 'https://img.icons8.com/fluency/64/diamond-ring.svg',
    'Automotive' => 'https://img.icons8.com/fluency/64/car.svg',
    'Pets' => 'https://img.icons8.com/fluency/64/pet.svg',
];

function resolveCategoryIcon(array $category, array $defaults)
{
    if (!empty($category['icon_path'])) {
        if (preg_match('#^(https?:)?//#', $category['icon_path'])) {
            return $category['icon_path'];
        }
        $localPath = __DIR__ . '/' . ltrim($category['icon_path'], '/');
        if (file_exists($localPath)) {
            return ltrim($category['icon_path'], '/');
        }
    }
    return $defaults[$category['category_name']] ?? 'https://img.icons8.com/fluency/64/category.svg';
}

// load banners for homepage
$stmt = $conn->prepare('SELECT * FROM banners WHERE enabled=1 ORDER BY display_order ASC, id DESC');
$stmt->execute();
$banners = $stmt->fetchAll(PDO::FETCH_ASSOC);

// load 'All Categories' icon
$allCategoriesIcon = 'assets/images/all-categories.svg'; // default
$allCatStmt = $conn->prepare("SELECT icon_path FROM category_icons WHERE category_id = 0 LIMIT 1");
$allCatStmt->execute();
$allCatRow = $allCatStmt->fetch(PDO::FETCH_ASSOC);
if ($allCatRow && !empty($allCatRow['icon_path'])) {
    $allCategoriesIcon = $allCatRow['icon_path'];
}

$allCatIconDisplay = $allCategoriesIcon;
if (!preg_match('#^(https?:)?//#', $allCatIconDisplay)) {
    $allCatIconDisplay = ltrim($allCatIconDisplay, '/');
}
?>

<?php include 'includes/header.php'; ?>

<!-- Hero / Banner Slider -->
<section class="py-4">
    <div class="container">
        <?php if (!empty($banners)): ?>
            <div class="banner-slider">
                <div class="slides">
                    <?php foreach ($banners as $i => $ban): ?>
                        <div class="slide" data-index="<?php echo $i; ?>">
                            <?php 
                            $desktopImg = !empty($ban['desktop_image']) && file_exists(__DIR__ . '/' . ltrim($ban['desktop_image'], '/')) 
                                ? ltrim($ban['desktop_image'], '/') 
                                : 'assets/images/default-banner.png';
                            
                            $tabletImg = !empty($ban['tablet_image']) && file_exists(__DIR__ . '/' . ltrim($ban['tablet_image'], '/')) 
                                ? ltrim($ban['tablet_image'], '/') 
                                : '';
                                
                            $mobileImg = !empty($ban['mobile_image']) && file_exists(__DIR__ . '/' . ltrim($ban['mobile_image'], '/')) 
                                ? ltrim($ban['mobile_image'], '/') 
                                : '';
                            ?>
                            <picture>
                                <?php if (!empty($mobileImg)): ?>
                                    <source media="(max-width:575px)" srcset="<?php echo htmlspecialchars($mobileImg); ?>">
                                <?php endif; ?>
                                <?php if (!empty($tabletImg)): ?>
                                    <source media="(max-width:991px)" srcset="<?php echo htmlspecialchars($tabletImg); ?>">
                                <?php endif; ?>
                                <img class="slide-img" src="<?php echo htmlspecialchars($desktopImg); ?>" alt="<?php echo htmlspecialchars($ban['title']); ?>">
                            </picture>
                            <div class="slide-overlay"></div>
                            <div class="slide-content">
                                <?php if (strpos($ban['title'], '%') !== false): ?>
                                    <div class="badge bg-primary"><?php echo htmlspecialchars($ban['title']); ?></div>
                                <?php else: ?>
                                    <h2 class="slide-title"><?php echo htmlspecialchars($ban['title']); ?></h2>
                                <?php endif; ?>
                                <p class="slide-sub muted"><?php echo htmlspecialchars($ban['subtitle']); ?></p>
                                <?php if ($ban['button_text']): ?>
                                    <a href="<?php echo htmlspecialchars($ban['button_link'] ?: 'products.php'); ?>" class="btn btn-primary mt-2"><?php echo htmlspecialchars($ban['button_text']); ?></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button class="slider-prev icon-btn">&#8249;</button>
                <button class="slider-next icon-btn">&#8250;</button>
                <div class="slider-dots"></div>
            </div>
        <?php else: ?>
            <div class="hero-slider fade-in-up">
                <div class="hero-content">
                    <div class="hero-item">
                        <div class="hero-title">Limited Time Offer — Up to 50% OFF</div>
                        <div class="hero-sub">Handpicked deals on best-selling electronics, fashion and more.</div>
                        <div class="hero-ctas d-flex gap-2">
                            <a href="products.php" class="btn btn-primary">Shop Now</a>
                            <a href="products.php" class="btn btn-outline">Browse Products</a>
                        </div>
                    </div>
                </div>
                <div class="hero-media text-end">
                    <img src="assets/images/hero-product.png" alt="Featured product" class="img-fluid rounded" />
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Categories strip -->
<section class="py-3">
    <div class="container">
        <div class="categories-row">
            <?php foreach ($categories as $cat): ?>
                <?php $catIcon = resolveCategoryIcon($cat, $icons8CategoryMap); ?>
                <a href="products.php?category=<?php echo $cat['id']; ?>" class="cat-card">
                    <div class="cat-icon">
                        <img src="<?php echo htmlspecialchars($catIcon); ?>" alt="<?php echo htmlspecialchars($cat['category_name']); ?>">
                    </div>
                    <div class="small muted"><?php echo htmlspecialchars($cat['category_name']); ?></div>
                </a>
            <?php endforeach; ?>
            <a href="products.php" class="cat-card">
                <div class="cat-icon">
                    <img src="<?php echo htmlspecialchars($allCatIconDisplay); ?>" alt="All Categories">
                </div>
                <div class="small muted">All Categories</div>
            </a>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2>Featured Products</h2>
                <p class="text-muted">Discover best-selling items.</p>
            </div>
            <a href="products.php" class="btn btn-outline-primary">View All</a>
        </div>
        <div class="product-grid">
            <?php foreach ($products as $product): ?>
                <?php 
                // Mock discount logic for demonstration: 15% off for even IDs
                $discount = ($product['id'] % 2 === 0) ? 15 : 0; 
                ?>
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
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="pb-5">
    <div class="container">
        <div class="mb-4">
            <h2>Categories</h2>
            <p class="text-muted">Shop by category.</p>
        </div>
        <div class="row gy-3">
            <?php foreach ($categories as $category): ?>
                <?php $categoryIconUrl = resolveCategoryIcon($category, $icons8CategoryMap); ?>
                <div class="col-6 col-md-3">
                    <div class="card category-card text-center p-4 shadow-sm">
                        <div class="cat-icon mb-3">
                            <img src="<?php echo htmlspecialchars($categoryIconUrl); ?>" alt="<?php echo htmlspecialchars($category['category_name']); ?>">
                        </div>
                        <h5><?php echo htmlspecialchars($category['category_name']); ?></h5>
                        <a href="products.php?category=<?php echo $category['id']; ?>" class="stretched-link"></a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
