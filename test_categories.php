<?php
require 'config/database.php';

// Get categories from DB
$stmt = $conn->prepare('SELECT c.*, ci.icon_path, ci.visible FROM categories c LEFT JOIN category_icons ci ON c.id=ci.category_id WHERE COALESCE(ci.visible,1)=1 ORDER BY COALESCE(ci.display_order,999), c.category_name ASC');
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "=== CATEGORY ICON PATHS CHECK ===\n\n";

if (empty($categories)) {
    echo "NO CATEGORIES FOUND!\n";
} else {
    foreach ($categories as $cat) {
        echo "Category: {$cat['category_name']} (ID: {$cat['id']})\n";
        echo "  Icon path in DB: " . ($cat['icon_path'] ?: 'EMPTY') . "\n";
        
        if (!empty($cat['icon_path'])) {
            // Check if it's a URL
            if (preg_match('#^(https?:)?//#', $cat['icon_path'])) {
                echo "  Type: URL\n";
                echo "  URL: {$cat['icon_path']}\n";
            } else {
                // Local file
                $displayPath = '/' . ltrim($cat['icon_path'], '/');
                echo "  Type: Local file\n";
                echo "  Generated URL: $displayPath\n";
                
                // Check if file exists
                $fsPath = __DIR__ . $displayPath;
                $fileExists = file_exists($fsPath);
                echo "  File exists? " . ($fileExists ? 'YES' : 'NO') . "\n";
                
                if ($fileExists) {
                    $fileSize = filesize($fsPath);
                    $imgInfo = @getimagesize($fsPath);
                    echo "  File size: " . number_format($fileSize) . " bytes\n";
                    if ($imgInfo) {
                        echo "  Image dimensions: {$imgInfo[0]}x{$imgInfo[1]}\n";
                    } else {
                        echo "  WARNING: Not a valid image file!\n";
                    }
                } else {
                    echo "  MISSING: File not found at $fsPath\n";
                }
            }
        } else {
            echo "  No icon assigned - will use default\n";
        }
        echo "\n";
    }
}

echo "\n=== FILES ON DISK ===\n\n";
echo "Categories folder contents:\n";
$files = array_diff(scandir('uploads/categories/'), ['.', '..']);
if (empty($files)) {
    echo "  (empty)\n";
} else {
    foreach ($files as $f) {
        $info = @getimagesize("uploads/categories/$f");
        if ($info) {
            echo "  - $f ({$info[0]}x{$info[1]})\n";
        } else {
            echo "  - $f (NOT A VALID IMAGE)\n";
        }
    }
}
?>
