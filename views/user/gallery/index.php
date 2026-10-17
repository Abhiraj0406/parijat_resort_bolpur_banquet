<?php
$current_page = "gallery";
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 3));
if (!isset($pdo)) { require_once ROOT_PATH . '/includes/config.php'; }
require_once ROOT_PATH . '/views/layouts/header.php';

// Fetch gallery images dynamically added and managed via Admin Panel
$galleryItems = [];
try {
    $stmt = $pdo->query("SELECT * FROM gallery WHERE status = 'active' ORDER BY sort_order ASC, id DESC");
    $galleryItems = $stmt ? $stmt->fetchAll() : [];
} catch (Exception $e) {
    $galleryItems = [];
}

// Fetch categories dynamically from gallery_categories table (ordered) or fallback to items
$categories = [];
try {
    $catStmt = $pdo->query("SELECT name FROM gallery_categories ORDER BY sort_order ASC, name ASC");
    if ($catStmt) {
        $categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);
    }
} catch (Exception $e) {}

// If gallery_categories is empty, extract from active gallery items dynamically
if (empty($categories)) {
    foreach ($galleryItems as $item) {
        $cat = trim($item['category'] ?? '');
        if (!empty($cat) && !in_array($cat, $categories)) {
            $categories[] = $cat;
        }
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

        <!-- Featured Gallery Highlights Carousel (Auto-changes every 3 seconds) -->
        <?php if (!empty($galleryItems) && count($galleryItems) > 1): 
            $featuredSlides = array_slice($galleryItems, 0, 10);
        ?>
        <div class="row mb-5 justify-content-center">
            <div class="col-lg-12">
                <div class="card border-0 shadow-lg overflow-hidden" style="border-radius: 16px; border: 1px solid rgba(0,0,0,0.06); padding: 0 !important;">
                    <div id="galleryFeaturedCarousel" class="carousel slide" data-ride="carousel" data-interval="3000" data-pause="false">
                        <ol class="carousel-indicators" style="margin-bottom: 20px; z-index: 3;">
                            <?php foreach ($featuredSlides as $fIdx => $fSlide): ?>
                                <li data-target="#galleryFeaturedCarousel" data-slide-to="<?php echo $fIdx; ?>" class="<?php echo $fIdx === 0 ? 'active' : ''; ?>"></li>
                            <?php endforeach; ?>
                        </ol>
                        <div class="carousel-inner" style="height: 480px; max-height: 60vh;">
                            <?php foreach ($featuredSlides as $fIdx => $fSlide): 
                                $fCat = trim($fSlide['category'] ?? 'Resort');
                                $fCap = !empty($fSlide['caption']) ? $fSlide['caption'] : 'Parijat Resort Bolpur Moment';
                                $fUrl = base_url(htmlspecialchars(ltrim($fSlide['image_path'], '/\\')));
                            ?>
                                <div class="carousel-item <?php echo $fIdx === 0 ? 'active' : ''; ?> h-100">
                                    <img src="<?php echo $fUrl; ?>" class="d-block w-100 h-100" alt="<?php echo htmlspecialchars($fCap); ?>" style="object-fit: cover;">
                                    <div class="carousel-caption d-none d-md-block text-left" style="background: linear-gradient(to top, rgba(0,0,0,0.85) 0%, rgba(0,0,0,0.4) 60%, transparent 100%); left: 0; right: 0; bottom: 0; padding: 25px 35px;">
                                        <span class="badge bg-warning text-dark font-weight-bold mb-2 px-3 py-1 text-uppercase" style="letter-spacing: 0.8px;"><i class="fa fa-camera mr-1"></i><?php echo htmlspecialchars($fCat); ?></span>
                                        <h4 class="text-white font-weight-bold mb-1" style="text-shadow: 1px 1px 4px rgba(0,0,0,0.85);"><?php echo htmlspecialchars($fCap); ?></h4>
                                        <p class="text-white-50 small mb-0"><i class="fa fa-refresh mr-1 text-warning"></i> Auto-changing every 3 seconds &bull; Parijat Resort, Bolpur</p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <a class="carousel-control-prev" href="#galleryFeaturedCarousel" role="button" data-slide="prev" style="width: 8%; z-index: 4;">
                            <span class="carousel-control-prev-icon" aria-hidden="true" style="background-color: rgba(0,0,0,0.6); border-radius: 50%; padding: 18px;"></span>
                            <span class="sr-only">Previous</span>
                        </a>
                        <a class="carousel-control-next" href="#galleryFeaturedCarousel" role="button" data-slide="next" style="width: 8%; z-index: 4;">
                            <span class="carousel-control-next-icon" aria-hidden="true" style="background-color: rgba(0,0,0,0.6); border-radius: 50%; padding: 18px;"></span>
                            <span class="sr-only">Next</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Filter Buttons (Dynamically generated from Admin DB) -->
        <div class="text-center mb-5 d-flex flex-wrap justify-content-center" id="galleryFilterControls">
            <button type="button" class="gallery-filter-btn active" data-filter="all">
                <i class="fa fa-th mr-1"></i> All Photos (<?php echo count($galleryItems); ?>)
            </button>
            <?php foreach ($categories as $cat): 
                $count = count(array_filter($galleryItems, function($i) use ($cat) { return trim($i['category'] ?? '') === $cat; }));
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
                    $catVal = trim($img['category'] ?? 'Resort');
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
