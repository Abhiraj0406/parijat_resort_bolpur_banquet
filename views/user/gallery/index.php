<?php
$current_page = "gallery";
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 3));
if (!isset($pdo)) { require_once ROOT_PATH . '/includes/config.php'; }
require_once ROOT_PATH . '/views/layouts/header.php';

// Helper to normalize category labels so legacy DB tags ('Dining', 'Banquet', 'Pool') match canonical filter categories
function normalizeGalleryCategory(?string $cat): string {
    $c = strtolower(trim((string)$cat));
    if ($c === '' || $c === 'resort') return 'Resort & Exterior';
    if (strpos($c, 'dining') !== false || strpos($c, 'food') !== false || strpos($c, 'restaurant') !== false) return 'Dining & Food';
    if (strpos($c, 'banquet') !== false || strpos($c, 'event') !== false || strpos($c, 'hall') !== false) return 'Banquet & Events';
    if (strpos($c, 'pool') !== false || strpos($c, 'swim') !== false) return 'Swimming Pool';
    if (strpos($c, 'building') !== false || strpos($c, 'premium') !== false) return 'Premium Building';
    if (strpos($c, 'room') !== false || strpos($c, 'cottage') !== false || strpos($c, 'suite') !== false) return 'Rooms & Cottages';
    if (strpos($c, 'reception') !== false || strpos($c, 'lobby') !== false) return 'Reception & Lobby';
    return trim((string)$cat);
}

// Fetch gallery images dynamically added and managed via Admin Panel, keeping only files that exist on disk
$galleryItems = [];
try {
    $stmt = $pdo->query("SELECT * FROM gallery WHERE status = 'active' ORDER BY sort_order ASC, id DESC");
    if ($stmt) {
        while ($row = $stmt->fetch()) {
            $rel = ltrim($row['image_path'] ?? '', '/\\');
            if ($rel !== '' && file_exists(ROOT_PATH . '/' . $rel)) {
                $row['normalized_category'] = normalizeGalleryCategory($row['category'] ?? 'Resort');
                $galleryItems[] = $row;
            }
        }
    }
} catch (Exception $e) {
    $galleryItems = [];
}

// Fallback to verified static resort photos if DB gallery has no existing image files
if (empty($galleryItems)) {
    $staticDefaults = [
        ['image_path' => 'image/about/about_slide_1.webp', 'caption' => 'Resort Ambience & Evening View', 'category' => 'Resort & Exterior'],
        ['image_path' => 'image/about/cottage_exterior_lawn_1.webp', 'caption' => 'Luxury Cottages & Lush Green Lawn', 'category' => 'Rooms & Cottages'],
        ['image_path' => 'image/about/cottage_veranda_1.webp', 'caption' => 'Serene Private Cottage Veranda', 'category' => 'Rooms & Cottages'],
        ['image_path' => 'image/about/premium_building_1.webp', 'caption' => 'Premium Accommodation Building', 'category' => 'Premium Building'],
        ['image_path' => 'image/about/premium_building_5.webp', 'caption' => 'Premium Building Evening Illumination', 'category' => 'Premium Building'],
        ['image_path' => 'image/about/pool_slide_1.webp', 'caption' => 'Crystal Clear Swimming Pool', 'category' => 'Swimming Pool'],
        ['image_path' => 'image/pool1.jpg', 'caption' => 'Poolside Relaxation Deck', 'category' => 'Swimming Pool'],
        ['image_path' => 'image/pool3.jpg', 'caption' => 'Night View of Swimming Pool', 'category' => 'Swimming Pool'],
        ['image_path' => 'image/hall1.jpg', 'caption' => 'Parijat AC Banquet & Conference Hall', 'category' => 'Banquet & Events'],
        ['image_path' => 'image/hall2.jpg', 'caption' => 'Banquet Seating & Stage Setup', 'category' => 'Banquet & Events'],
        ['image_path' => 'image/food2.jpg', 'caption' => 'Labanya\'s Heshel Ghar Authentic Bengali Thali', 'category' => 'Dining & Food'],
        ['image_path' => 'image/about/reception_lobby_1.webp', 'caption' => 'Grand Guest Reception Lobby', 'category' => 'Reception & Lobby'],
        ['image_path' => 'image/about/reception_desk_1.webp', 'caption' => 'Resort Front Office & Welcome Desk', 'category' => 'Reception & Lobby'],
        ['image_path' => 'image/gallery/07.jpg', 'caption' => 'Resort Cottages & Courtyard', 'category' => 'Resort & Exterior'],
        ['image_path' => 'image/gallery/08.jpg', 'caption' => 'Lush Green Resort Grounds', 'category' => 'Resort & Exterior'],
        ['image_path' => 'image/gallery/09.jpg', 'caption' => 'Evening Resort Pathway', 'category' => 'Resort & Exterior'],
    ];
    foreach ($staticDefaults as $item) {
        if (file_exists(ROOT_PATH . '/' . $item['image_path'])) {
            $item['normalized_category'] = $item['category'];
            $galleryItems[] = $item;
        }
    }
}

// Build ordered categories list containing only categories with >= 1 existing image
$categories = [];
$dbCatOrder = [];
try {
    $catStmt = $pdo->query("SELECT name FROM gallery_categories ORDER BY sort_order ASC, name ASC");
    if ($catStmt) {
        $dbCatOrder = $catStmt->fetchAll(PDO::FETCH_COLUMN);
    }
} catch (Exception $e) {}

$categoryCounts = [];
foreach ($galleryItems as $item) {
    $normCat = $item['normalized_category'];
    $categoryCounts[$normCat] = ($categoryCounts[$normCat] ?? 0) + 1;
}

foreach ($dbCatOrder as $cName) {
    $norm = normalizeGalleryCategory($cName);
    if (!empty($categoryCounts[$norm]) && !in_array($norm, $categories)) {
        $categories[] = $norm;
    }
}
foreach (array_keys($categoryCounts) as $norm) {
    if (!in_array($norm, $categories)) {
        $categories[] = $norm;
    }
}

// Category Icon Mapping helper for nice luxury icons
function getCategoryIcon($catName) {
    $c = strtolower(trim($catName));
    if (strpos($c, 'resort') !== false || strpos($c, 'exterior') !== false || strpos($c, 'ambience') !== false) return 'fa-tree';
    if (strpos($c, 'room') !== false || strpos($c, 'cottage') !== false || strpos($c, 'suite') !== false) return 'fa-bed';
    if (strpos($c, 'pool') !== false || strpos($c, 'swim') !== false) return 'fa-tint';
    if (strpos($c, 'banquet') !== false || strpos($c, 'event') !== false || strpos($c, 'hall') !== false) return 'fa-star';
    if (strpos($c, 'dining') !== false || strpos($c, 'food') !== false || strpos($c, 'restaurant') !== false) return 'fa-cutlery';
    if (strpos($c, 'reception') !== false || strpos($c, 'lobby') !== false) return 'fa-info-circle';
    if (strpos($c, 'building') !== false) return 'fa-building';
    return 'fa-picture-o';
}
?>

<!--================Breadcrumb Area =================-->
<section class="breadcrumb_area">
    <div class="overlay bg-parallax" data-stellar-ratio="0.8" data-stellar-vertical-offset="0" data-background=""></div>
    <div class="container">
        <div class="page-cover text-center">
            <h2 class="page-cover-tittle font-weight-bold">Photo Gallery</h2>
            <ol class="breadcrumb">
                <li><a href="<?php echo base_url(); ?>/">Home</a></li>
                <li class="active">Gallery</li>
            </ol>
        </div>
    </div>
</section>
<!--================Breadcrumb Area =================-->

<!-- Gallery Page Scoped Styles Matching Reference UI Exactly -->
<style>
    .gallery-filter-btn {
        border: 1px solid #ffc107;
        background: #ffffff;
        color: #333333;
        padding: 8px 18px;
        margin: 4px;
        border-radius: 30px;
        font-size: 0.88rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    }
    .gallery-filter-btn:hover,
    .gallery-filter-btn.active {
        background: #ffc107 !important;
        color: #212529 !important;
        box-shadow: 0 4px 12px rgba(255, 193, 7, 0.35);
        transform: translateY(-1px);
    }
    .gallery_item .gallery_img {
        background: #000 !important;
        border-radius: 12px !important;
        overflow: hidden !important;
        height: 270px !important;
        position: relative !important;
        padding: 0 !important;
        border: none !important;
        box-shadow: 0 6px 20px rgba(0,0,0,0.12) !important;
        transition: transform 0.3s ease, box-shadow 0.3s ease !important;
    }
    .gallery_item .gallery_img:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 28px rgba(0,0,0,0.22) !important;
    }
    .gallery_item .gallery_img img {
        width: 100% !important;
        height: 100% !important;
        object-fit: cover !important;
        display: block !important;
        border-radius: 0 !important;
        transition: transform 0.4s ease !important;
    }
    .gallery_item .gallery_img:hover img {
        transform: scale(1.08) !important;
    }
    .gallery_item .gallery_img .hover {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 100% !important;
        height: 100% !important;
        background: linear-gradient(to top, rgba(0,0,0,0.85) 0%, rgba(0,0,0,0.2) 60%, transparent 100%) !important;
        display: flex !important;
        flex-direction: column !important;
        justify-content: flex-end !important;
        padding: 18px !important;
        opacity: 0;
        transition: opacity 0.3s ease !important;
        backdrop-filter: none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        border: none !important;
    }
    .gallery_item .gallery_img:hover .hover {
        opacity: 1 !important;
    }
    .gallery_item .gallery_img .hover span,
    .gallery_item .gallery_img .hover a,
    .gallery_item .gallery_img .hover i {
        color: #ffffff !important;
        text-shadow: 1px 1px 4px rgba(0,0,0,0.9) !important;
    }
    .gallery-category-badge {
        position: absolute;
        top: 14px;
        left: 14px;
        background: rgba(0,0,0,0.65);
        color: #ffc107;
        font-size: 0.75rem;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 20px;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        z-index: 2;
        backdrop-filter: blur(4px);
    }
    .gallery_item {
        transition: all 0.35s ease;
    }
</style>

<!--================Gallery Area =================-->
<section class="gallery_area section_gap bg-light">
    <div class="container">
        <div class="section_title text-center mb-4">
            <h2 class="title_color font-weight-bold mt-2">Moments at Parijat Resort</h2>
            <p class="text-muted">Explore authentic photographs of our cottages, swimming pool, dining hall, lawns, and banquet facilities.</p>
        </div>

        <!-- Filter Buttons (Dynamically generated from Admin DB) -->
        <div class="text-center mb-5 d-flex flex-wrap justify-content-center" id="galleryFilterControls">
            <button type="button" class="gallery-filter-btn active" data-filter="all">
                <i class="fa fa-th mr-1"></i> All Photos (<?php echo count($galleryItems); ?>)
            </button>
            <?php foreach ($categories as $cat): 
                $count = $categoryCounts[$cat] ?? 0;
                $icon = getCategoryIcon($cat);
            ?>
            <button type="button" class="gallery-filter-btn" data-filter="<?php echo htmlspecialchars($cat); ?>">
                <i class="fa <?php echo $icon; ?> mr-1"></i> <?php echo htmlspecialchars($cat); ?> (<?php echo $count; ?>)
            </button>
            <?php endforeach; ?>
        </div>

        <!-- Gallery Grid -->
        <div class="row imageGallery1" id="gallery">
            <?php if (!empty($galleryItems)): ?>
                <?php foreach ($galleryItems as $img): 
                    $catVal = $img['normalized_category'] ?? normalizeGalleryCategory($img['category'] ?? 'Resort');
                    $captionText = !empty($img['caption']) ? $img['caption'] : 'Parijat Resort Moment';
                    $imgUrl = base_url(htmlspecialchars($img['image_path']));
                ?>
                <div class="col-lg-4 col-md-6 mb-4 gallery_item" data-category="<?php echo htmlspecialchars($catVal); ?>">
                    <div class="gallery_img" style="height: 270px;">
                        <?php if (!empty($catVal)): ?>
                            <span class="gallery-category-badge"><i class="fa fa-tag mr-1"></i><?php echo htmlspecialchars($catVal); ?></span>
                        <?php endif; ?>
                        <img src="<?php echo $imgUrl; ?>" alt="<?php echo htmlspecialchars($captionText); ?>" loading="lazy" decoding="async">
                        <div class="hover">
                            <span class="font-weight-bold small mb-2"><?php echo htmlspecialchars($captionText); ?></span>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-warning font-weight-bold"><i class="fa fa-map-pin mr-1"></i>Parijat Resort</small>
                                <a href="<?php echo $imgUrl; ?>" class="light" title="<?php echo htmlspecialchars($captionText); ?>" target="_blank" style="background: rgba(255,193,7,0.85); width: 36px; height: 36px; display: inline-flex; align-items: center; justify-content: center; border-radius: 50%; color: #212529 !important;">
                                    <i class="fa fa-expand" style="color: #212529 !important;"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <div class="card p-5 border-0 shadow-sm rounded-lg bg-transparent">
                        <i class="fa fa-picture-o fa-3x text-warning mb-3"></i>
                        <h4 class="font-weight-bold text-white">Gallery Updating Soon</h4>
                        <p class="text-white-50 mb-0">Photos uploaded via the admin panel will appear here automatically.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- WhatsApp Enquiry CTA -->
        <div class="text-center mt-4">
            <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $site_settings['whatsapp_number'] ?? '919830909875'); ?>?text=Hello,%20I%20saw%20the%20resort%20photos%20and%20would%20like%20to%20enquire%20about%20booking." target="_blank" class="btn btn-success px-4 py-2 font-weight-bold rounded-pill shadow-sm">
                <i class="fa fa-whatsapp mr-2"></i> Book Your Stay on WhatsApp
            </a>
        </div>
    </div>
</section>

<!-- Filter Script with Smooth Opacity/Scale Transitions -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    var filterBtns = document.querySelectorAll("#galleryFilterControls .gallery-filter-btn");
    var galleryItems = document.querySelectorAll("#gallery .gallery_item");

    filterBtns.forEach(function(btn) {
        btn.addEventListener("click", function() {
            filterBtns.forEach(function(b) { b.classList.remove("active"); });
            this.classList.add("active");

            var filter = this.getAttribute("data-filter");

            galleryItems.forEach(function(item) {
                var itemCat = item.getAttribute("data-category");
                if (filter === "all" || itemCat.toLowerCase() === filter.toLowerCase()) {
                    item.style.display = "";
                    setTimeout(function() {
                        item.style.opacity = "1";
                        item.style.transform = "scale(1)";
                    }, 50);
                } else {
                    item.style.opacity = "0";
                    item.style.transform = "scale(0.95)";
                    setTimeout(function() {
                        item.style.display = "none";
                    }, 250);
                }
            });
        });
    });
});
</script>

<?php
require_once ROOT_PATH . '/views/layouts/footer.php';
?>
