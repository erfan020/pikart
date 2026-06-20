<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load database connection to fetch updated wishlist product details
require_once 'config/database.php';

if (!isset($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $productId = isset($data['product_id']) ? (int)$data['product_id'] : 0;
    
    if ($productId > 0) {
        $index = array_search($productId, $_SESSION['wishlist']);
        if ($index !== false) {
            unset($_SESSION['wishlist'][$index]);
            $_SESSION['wishlist'] = array_values($_SESSION['wishlist']); // reindex
            $status = 'removed';
        } else {
            $_SESSION['wishlist'][] = $productId;
            $status = 'added';
        }
        
        // Fetch updated wishlist details
        $items = [];
        if (!empty($_SESSION['wishlist']) && isset($conn)) {
            try {
                $ids = $_SESSION['wishlist'];
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $stmt = $conn->prepare("SELECT id, product_name, price, image FROM products WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                $items = [];
            }
        }
        
        echo json_encode([
            'success' => true,
            'status' => $status,
            'count' => count($_SESSION['wishlist']),
            'items' => $items
        ]);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
exit;
