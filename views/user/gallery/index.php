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

// Extract unique categories dynamically
$categories = [];
foreach ($galleryItems as $item) {
    $cat = trim($item['category'] ?? '');
    if (!empty($cat) && !in_array($cat, $categories)) {
        $categories[] = $cat;
    }
}
?>

<style>
    .gallery-filter-tabs .btn {
        transition: all 0.3s ease;
        font-size: 13px;
        letter-spacing: 0.5px;
    }
    .gallery-filter-tabs .btn.active {
        background-color: #f8b600 !important;
        border-color: #f8b600 !important;
        color: #000 !important;
        box-shadow: 0 4px 15px rgba(248, 182, 0, 0.4);
    }
    .gallery_item .gallery_img {
        background: #000 !important;
        border-radius: 12px !important;
        overflow: hidden !important;
        height: 270px !important;
        position: relative !important;
        padding: 0 !important;
        border: none !important;
        box-shadow: 0 6px 24px rgba(0,0,0,0.4) !important;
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
        transform: scale(1.07) !important;
    }
    .gallery_item .gallery_img .hover {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 100% !important;
        height: 100% !important;
        background: linear-gradient(to top, rgba(0,0,0,0.85) 0%, rgba(0,0,0,0.2) 50%, transparent 100%) !important;
        display: flex !important;
        flex-direction: column !important;
        justify-content: flex-end !important;
        padding: 16px !important;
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
        text-shadow: 1px 1px 3px rgba(0,0,0,0.8) !important;
    }
    .gallery_item .gallery_img .hover .cat-badge {
        font-size: 11px;
        background: rgba(46, 125, 50, 0.85);
        color: #fff;
        padding: 2px 8px;
        border-radius: 12px;
        display: inline-block;
        width: fit-content;
        margin-bottom: 6px;
    }
</style>

<!--================Breadcrumb Area =================-->
<section class="breadcrumb_area">
    <div class="overlay bg-parallax" data-stellar-ratio="0.8" data-stellar-vertical-offset="0" data-background=""></div>
    <div class="container">
        <div class="page-cover text-center">
            <h2 class="page-cover-tittle font-weight-bold">Visual Gallery</h2>
            <ol class="breadcrumb">
                <li><a href="<?php echo base_url(); ?>">Home</a></li>
                <li class="active">Moments &amp; Resort Tour</li>
            </ol>
        </div>
    </div>
</section>
<!--================Breadcrumb Area =================-->

<!--================Gallery Area =================-->
<section class="gallery_area section_gap">
    <div class="container">
        <div class="section_title text-center mb-4 pt-4 mt-2">
            <span class="badge badge-pill badge-warning text-dark font-weight-bold px-3 py-2 text-uppercase text-wrap" style="font-size: 0.85rem; letter-spacing: 1px; white-space: normal; max-width: 100%; display: inline-block;">
                <i class="fa fa-camera mr-1"></i> Visual Tour
            </span>
            <h2 class="title_color font-weight-bold mt-2">Moments at Parijat Resort</h2>
            <p class="text-white mx-auto" style="max-width: 680px;">Explore glimpses of our cottage rooms, swimming pool, dining hall, and green grounds.</p>
        </div>

        <?php if (!empty($categories)): ?>
        <!-- Interactive Category Filters -->
        <div class="gallery-filter-tabs text-center mb-5">
            <button type="button" class="btn btn-warning rounded-pill px-3 py-2 mr-2 mb-2 font-weight-bold active" data-filter="all">
                All (<?php echo count($galleryItems); ?>)
            </button>
            <?php foreach ($categories as $cat): 
                $count = count(array_filter($galleryItems, function($i) use ($cat) { return trim($i['category'] ?? '') === $cat; }));
            ?>
            <button type="button" class="btn btn-outline-warning rounded-pill px-3 py-2 mr-2 mb-2 font-weight-bold" data-filter="<?php echo htmlspecialchars($cat); ?>">
                <?php echo htmlspecialchars($cat); ?> (<?php echo $count; ?>)
            </button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="row imageGallery1" id="galleryGrid">
            <?php if (!empty($galleryItems)): ?>
                <?php foreach ($galleryItems as $img): 
                    $catVal = trim($img['category'] ?? '');
                ?>
                <div class="col-lg-4 col-md-6 mb-4 gallery_item" data-category="<?php echo htmlspecialchars($catVal); ?>">
                    <div class="gallery_img" style="height: 270px;">
                        <img src="<?php echo htmlspecialchars($img['image_path']); ?>" alt="<?php echo htmlspecialchars($img['caption'] ?? 'Parijat Resort Gallery'); ?>" loading="lazy" decoding="async">
                        <div class="hover">
                            <?php if (!empty($img['category'])): ?>
                                <span class="cat-badge font-weight-bold"><?php echo htmlspecialchars($img['category']); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($img['caption'])): ?>
                                <span class="font-weight-bold small mb-2 text-white"><?php echo htmlspecialchars($img['caption']); ?></span>
                            <?php endif; ?>
                            <a href="<?php echo htmlspecialchars($img['image_path']); ?>" class="text-white" title="<?php echo htmlspecialchars($img['caption'] ?? 'View Photo'); ?>" target="_blank">
                                <i class="fa fa-expand fa-lg"></i>
                            </a>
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
            <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $site_settings['whatsapp_number'] ?? ''); ?>?text=Hello,%20I%20saw%20the%20resort%20photos%20and%20would%20like%20to%20enquire%20about%20booking." target="_blank" class="btn btn-success px-4 py-3 font-weight-bold rounded-pill shadow-lg" style="font-size: 1.05rem;">
                <i class="fa fa-whatsapp mr-2 fa-lg"></i> Book Your Stay on WhatsApp
            </a>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var buttons = document.querySelectorAll('.gallery-filter-tabs button');
    var items = document.querySelectorAll('.gallery_item');
    if (buttons.length && items.length) {
        buttons.forEach(function(btn) {
            btn.addEventListener('click', function() {
                buttons.forEach(function(b) {
                    b.classList.remove('active', 'btn-warning');
                    b.classList.add('btn-outline-warning');
                });
                this.classList.add('active', 'btn-warning');
                this.classList.remove('btn-outline-warning');
                var filter = this.getAttribute('data-filter');
                items.forEach(function(item) {
                    var itemCat = item.getAttribute('data-category');
                    if (filter === 'all' || itemCat === filter) {
                        item.style.display = '';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        });
    }
});
</script>

<?php
require_once ROOT_PATH . '/views/layouts/footer.php';
?>
