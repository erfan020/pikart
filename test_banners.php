<?php
require 'config/database.php';

// Get banners from DB
$stmt = $conn->prepare('SELECT * FROM banners WHERE enabled=1 ORDER BY display_order ASC, id DESC');
$stmt->execute();
$banners = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "=== BANNER PATHS CHECK ===\n\n";

if (empty($banners)) {
    echo "NO BANNERS FOUND!\n";
} else {
    foreach ($banners as $i => $ban) {
        echo "Banner #" . ($i+1) . ": {$ban['title']}\n";
        echo "  ID: {$ban['id']}, Enabled: {$ban['enabled']}\n";
        echo "  Desktop path in DB: {$ban['desktop_image']}\n";
        
        // Simulate what the homepage does
        if (!empty($ban['desktop_image'])) {
            $displayPath = '/' . ltrim($ban['desktop_image'], '/');
            echo "  Generated URL: $displayPath\n";
            
            // Check if file exists
            $fsPath = __DIR__ . $displayPath;
            $fileExists = file_exists($fsPath);
            echo "  File exists at: $fsPath? " . ($fileExists ? 'YES' : 'NO') . "\n";
            
            if ($fileExists) {
                $fileSize = filesize($fsPath);
                $imgInfo = @getimagesize($fsPath);
                echo "  File size: " . number_format($fileSize) . " bytes\n";
                if ($imgInfo) {
                    echo "  Image dimensions: {$imgInfo[0]}x{$imgInfo[1]}\n";
                } else {
                    echo "  WARNING: getimagesize() failed - not a valid image!\n";
                }
            }
        } else {
            echo "  Desktop path is EMPTY!\n";
        }
        echo "\n";
    }
}

// Show what's on disk
echo "\n=== FILES ON DISK ===\n\n";
echo "Banners folder contents:\n";
$files = array_diff(scandir('uploads/banners/'), ['.', '..']);
if (empty($files)) {
    echo "  (empty)\n";
} else {
    foreach ($files as $f) {
        echo "  - $f\n";
    }
}
?>
