<?php
require 'config/database.php';

echo "=== BANNERS in DB ===\n";
$stmt = $conn->query('SELECT id, title, desktop_image, tablet_image, mobile_image, enabled FROM banners ORDER BY id');
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $b) {
    echo "ID {$b['id']}: {$b['title']} (enabled={$b['enabled']})\n";
    echo "  desktop: " . ($b['desktop_image'] ?: 'EMPTY') . "\n";
    echo "  tablet:  " . ($b['tablet_image'] ?: 'EMPTY') . "\n";
    echo "  mobile:  " . ($b['mobile_image'] ?: 'EMPTY') . "\n\n";
}

echo "\n=== CATEGORIES in DB ===\n";
$stmt = $conn->query('SELECT c.id, c.category_name, ci.icon_path, ci.visible FROM categories c LEFT JOIN category_icons ci ON c.id=ci.category_id ORDER BY c.id');
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) {
    echo "ID {$c['id']}: {$c['category_name']} (visible={$c['visible']}) -> " . ($c['icon_path'] ?: 'EMPTY') . "\n";
}

echo "\n=== FILES ON DISK ===\n";
echo "\nBanners folder:\n";
$files = array_diff(scandir('uploads/banners/'), ['.', '..']);
foreach ($files as $f) echo "  " . $f . " (" . filesize("uploads/banners/$f") . " bytes)\n";

echo "\nCategories folder:\n";
$files = array_diff(scandir('uploads/categories/'), ['.', '..']);
foreach ($files as $f) echo "  " . $f . " (" . filesize("uploads/categories/$f") . " bytes)\n";
?>
