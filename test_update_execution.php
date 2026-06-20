<?php
require 'config/database.php';

echo "=== TESTING UPDATE & DELETION LOGIC ===\n\n";

// 1. Setup a dummy banner record
$conn->exec("INSERT INTO banners (title, desktop_image, enabled) VALUES ('Test Temp Banner', 'uploads/banners/test_dummy.jpg', 1)");
$bannerId = $conn->lastInsertId();
echo "Created temp banner with ID: $bannerId\n";

// Create the dummy file on disk
$dummyFile = __DIR__ . '/uploads/banners/test_dummy.jpg';
if (!is_dir(dirname($dummyFile))) {
    mkdir(dirname($dummyFile), 0755, true);
}
file_put_contents($dummyFile, 'dummy image content');
echo "Created dummy file on disk: $dummyFile (Exists: " . (file_exists($dummyFile) ? 'YES' : 'NO') . ")\n";

// 2. Simulate updating with a delete checkbox checked
$_POST['delete_desktop_image'] = '1';
$desktop = ''; // simulating no new file uploaded

// Fetch existing path
$stmt = $conn->prepare('SELECT desktop_image FROM banners WHERE id=?');
$stmt->execute([$bannerId]);
$existing = $stmt->fetch(PDO::FETCH_ASSOC);

$sql = 'UPDATE banners SET title=?';
$params = ['Updated Title'];

$deleteDesktop = isset($_POST['delete_desktop_image']) && $_POST['delete_desktop_image'] === '1';

if ($desktop || $deleteDesktop) {
    if ($existing && !empty($existing['desktop_image']) && file_exists(__DIR__ . '/' . ltrim($existing['desktop_image'], '/'))) {
        @unlink(__DIR__ . '/' . ltrim($existing['desktop_image'], '/'));
        echo "Deleted old file successfully.\n";
    }
    $sql .= ', desktop_image=?';
    $params[] = $desktop;
}
$sql .= ' WHERE id=?';
$params[] = $bannerId;

$stmt = $conn->prepare($sql);
$stmt->execute($params);
echo "Executed SQL Update.\n";

// 3. Verify in DB and on disk
$stmt = $conn->prepare('SELECT desktop_image, title FROM banners WHERE id=?');
$stmt->execute([$bannerId]);
$updated = $stmt->fetch(PDO::FETCH_ASSOC);

echo "Updated Desktop Path in DB: '" . $updated['desktop_image'] . "' (Should be empty)\n";
echo "Dummy file exists on disk? " . (file_exists($dummyFile) ? 'YES' : 'NO') . " (Should be NO)\n";

// 4. Clean up temp banner
$conn->exec("DELETE FROM banners WHERE id = $bannerId");
echo "Cleaned up temp banner record.\n";

echo "\n=== CATEGORY DELETION LOGIC TEST ===\n\n";

// Setup temp category icon record
// First, find or insert a temp category
$conn->exec("INSERT INTO categories (category_name) VALUES ('Test Temp Category')");
$catId = $conn->lastInsertId();
echo "Created temp category with ID: $catId\n";

$conn->exec("INSERT INTO category_icons (category_id, icon_path) VALUES ($catId, 'uploads/categories/cat_dummy.jpg')");
echo "Created temp category icon record.\n";

// Create dummy file on disk
$dummyCatFile = __DIR__ . '/uploads/categories/cat_dummy.jpg';
if (!is_dir(dirname($dummyCatFile))) {
    mkdir(dirname($dummyCatFile), 0755, true);
}
file_put_contents($dummyCatFile, 'dummy icon content');
echo "Created dummy icon file on disk: $dummyCatFile (Exists: " . (file_exists($dummyCatFile) ? 'YES' : 'NO') . ")\n";

// Simulate delete_icon checkbox checked
$_POST['delete_icon'] = '1';
$iconPath = '';

// Fetch existing path
$stmt = $conn->prepare('SELECT icon_path FROM category_icons WHERE category_id=?');
$stmt->execute([$catId]);
$meta = $stmt->fetch(PDO::FETCH_ASSOC);

$deleteIcon = isset($_POST['delete_icon']) && $_POST['delete_icon'] === '1';

if ($iconPath || $deleteIcon) {
    if ($meta && !empty($meta['icon_path']) && !preg_match('#^(https?:)?//#', $meta['icon_path'])) {
        $oldFile = __DIR__ . '/' . ltrim($meta['icon_path'], '/');
        if (file_exists($oldFile)) {
            @unlink($oldFile);
            echo "Deleted old icon file successfully.\n";
        }
    }
}

$stmt = $conn->prepare('SELECT id FROM category_icons WHERE category_id=?');
$stmt->execute([$catId]);
$iconRecordExists = $stmt->fetch(PDO::FETCH_ASSOC);

if ($iconRecordExists) {
    $sql = 'UPDATE category_icons SET display_order=?, visible=?';
    $params = [0, 1];
    if ($iconPath || $deleteIcon) {
        $sql .= ', icon_path=?';
        $params[] = $iconPath;
    }
    $sql .= ' WHERE category_id=?';
    $params[] = $catId;
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    echo "Executed SQL Update for Category Icon.\n";
}

// Verify category icon in DB and disk
$stmt = $conn->prepare('SELECT icon_path FROM category_icons WHERE category_id=?');
$stmt->execute([$catId]);
$updatedCat = $stmt->fetch(PDO::FETCH_ASSOC);

echo "Updated Category Icon Path in DB: '" . $updatedCat['icon_path'] . "' (Should be empty)\n";
echo "Dummy icon file exists on disk? " . (file_exists($dummyCatFile) ? 'YES' : 'NO') . " (Should be NO)\n";

// Clean up
$conn->exec("DELETE FROM category_icons WHERE category_id = $catId");
$conn->exec("DELETE FROM categories WHERE id = $catId");
echo "Cleaned up temp category records.\n";

?>
