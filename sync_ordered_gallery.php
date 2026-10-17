<?php
// sync_ordered_gallery.php
$targetDir = ROOT_PATH . '/public_html/uploads/gallery/';
$sourceDir = ROOT_PATH . '/docs/temp/';

if (!is_dir($targetDir)) {
    mkdir($targetDir, 0755, true);
}

// 1. Ensure categories exist in gallery_categories
$categoryList = [
    ['name' => 'Resort Ambience', 'sort' => 1],
    ['name' => 'Rooms & Cottages', 'sort' => 2],
    ['name' => 'Reception & Lobby', 'sort' => 3],
    ['name' => 'Architecture', 'sort' => 4],
    ['name' => 'Swimming Pool', 'sort' => 5],
];

foreach ($categoryList as $c) {
    try {
        $stmtC = $pdo->prepare("INSERT INTO gallery_categories (name, sort_order) VALUES (:name, :sort)
                                ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order)");
        $stmtC->execute([':name' => $c['name'], ':sort' => $c['sort']]);
    } catch (Exception $e) {}
}

// 2. Clear old/test gallery records to ensure clean sequence as requested
$pdo->exec("DELETE FROM gallery");

// 3. Exact image list in proper user-requested sequence
$orderedSequence = [
    [
        'file' => 'about_slide_1.webp',
        'caption' => 'Resort Ambience & Scenic Evening View',
        'category' => 'Resort Ambience',
        'sort_order' => 1
    ],
    [
        'file' => 'cottage_exterior_lawn_1.webp',
        'caption' => 'Luxury Cottages with Lush Green Lawn',
        'category' => 'Rooms & Cottages',
        'sort_order' => 2
    ],
    [
        'file' => 'cottage_veranda_1.webp',
        'caption' => 'Serene Private Cottage Veranda',
        'category' => 'Rooms & Cottages',
        'sort_order' => 3
    ],
    [
        'file' => 'cottage_veranda_2.webp',
        'caption' => 'Peaceful Cottage Sit-out Area',
        'category' => 'Rooms & Cottages',
        'sort_order' => 4
    ],
    [
        'file' => 'reception_lobby_1.webp',
        'caption' => 'Grand Guest Reception Lobby',
        'category' => 'Reception & Lobby',
        'sort_order' => 5
    ],
    [
        'file' => 'reception_desk_1.webp',
        'caption' => 'Welcome Reception Desk & Helpdesk',
        'category' => 'Reception & Lobby',
        'sort_order' => 6
    ],
    [
        'file' => 'premium_building_1.webp',
        'caption' => 'Grand Premium Resort Building',
        'category' => 'Architecture',
        'sort_order' => 7
    ],
    [
        'file' => 'premium_building_5.webp',
        'caption' => 'Architecture & Natural Greenery',
        'category' => 'Architecture',
        'sort_order' => 8
    ],
    [
        'file' => 'pool_slide_1.webp',
        'caption' => 'Crystal Swimming Pool & Sun Deck',
        'category' => 'Swimming Pool',
        'sort_order' => 9
    ]
];

$inserted = 0;
foreach ($orderedSequence as $item) {
    $src = $sourceDir . $item['file'];
    $destFileName = 'gal_' . $item['file'];
    $dest = $targetDir . $destFileName;
    
    if (file_exists($src)) {
        copy($src, $dest);
    }
    
    $dbPath = 'uploads/gallery/' . $destFileName;
    
    $stmt = $pdo->prepare("INSERT INTO gallery (image_path, caption, category, sort_order, status) VALUES (:path, :caption, :cat, :sort, 'active')");
    $stmt->execute([
        ':path' => $dbPath,
        ':caption' => $item['caption'],
        ':cat' => $item['category'],
        ':sort' => $item['sort_order']
    ]);
    $inserted++;
}

header('Content-Type: text/plain');
echo "Successfully synchronized {$inserted} gallery images in exact sequence!";
