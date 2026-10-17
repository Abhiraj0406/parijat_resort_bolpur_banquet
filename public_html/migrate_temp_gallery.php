<?php
// migrate_temp_gallery.php
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}
if (!isset($pdo)) {
    require_once ROOT_PATH . '/includes/config.php';
}

$sourceDir = ROOT_PATH . '/docs/temp/';
$targetDir = ROOT_PATH . '/public_html/uploads/gallery/';

if (!is_dir($targetDir)) {
    mkdir($targetDir, 0755, true);
}

// Ensure categories table exists
$pdo->exec("CREATE TABLE IF NOT EXISTS gallery_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$imagesToMigrate = [
    [
        'file' => 'about_slide_1.webp',
        'caption' => 'Resort Ambience & Scenic Evening View',
        'category' => 'Resort',
        'sort_order' => 1
    ],
    [
        'file' => 'cottage_exterior_lawn_1.webp',
        'caption' => 'Luxury Cottages with Lush Green Lawn',
        'category' => 'Rooms',
        'sort_order' => 2
    ],
    [
        'file' => 'cottage_veranda_1.webp',
        'caption' => 'Serene Private Cottage Veranda',
        'category' => 'Rooms',
        'sort_order' => 3
    ],
    [
        'file' => 'cottage_veranda_2.webp',
        'caption' => 'Peaceful Cottage Sit-out Area',
        'category' => 'Rooms',
        'sort_order' => 4
    ],
    [
        'file' => 'pool_slide_1.webp',
        'caption' => 'Crystal Swimming Pool & Sun Deck',
        'category' => 'Pool',
        'sort_order' => 5
    ],
    [
        'file' => 'premium_building_1.webp',
        'caption' => 'Grand Premium Resort Building',
        'category' => 'Premium Building',
        'sort_order' => 6
    ],
    [
        'file' => 'premium_building_5.webp',
        'caption' => 'Architecture & Natural Greenery',
        'category' => 'Premium Building',
        'sort_order' => 7
    ],
    [
        'file' => 'reception_desk_1.webp',
        'caption' => 'Welcome Reception Desk & Helpdesk',
        'category' => 'Reception',
        'sort_order' => 8
    ],
    [
        'file' => 'reception_lobby_1.webp',
        'caption' => 'Grand Guest Reception Lobby',
        'category' => 'Reception',
        'sort_order' => 9
    ],
];

// Register categories
foreach (['Resort', 'Rooms', 'Pool', 'Premium Building', 'Reception', 'Banquet', 'Dining'] as $idx => $cName) {
    try {
        $stmtCat = $pdo->prepare("INSERT IGNORE INTO gallery_categories (name, sort_order) VALUES (:name, :sort)");
        $stmtCat->execute([':name' => $cName, ':sort' => $idx + 1]);
    } catch (Exception $e) {}
}

$migrated = 0;
foreach ($imagesToMigrate as $item) {
    $src = $sourceDir . $item['file'];
    if (!file_exists($src)) continue;

    $destFileName = 'gal_' . $item['file'];
    $dest = $targetDir . $destFileName;
    copy($src, $dest);

    $dbPath = 'uploads/gallery/' . $destFileName;

    // Check if already in gallery table
    $stmtCheck = $pdo->prepare("SELECT id FROM gallery WHERE image_path = :path");
    $stmtCheck->execute([':path' => $dbPath]);
    $existing = $stmtCheck->fetch();

    if (!$existing) {
        $stmtIns = $pdo->prepare("INSERT INTO gallery (image_path, caption, category, sort_order, status) VALUES (:path, :caption, :category, :sort, 'active')");
        $stmtIns->execute([
            ':path'     => $dbPath,
            ':caption'  => $item['caption'],
            ':category' => $item['category'],
            ':sort'     => $item['sort_order']
        ]);
        $migrated++;
    }
}

echo "Migrated {$migrated} images successfully to gallery!";
