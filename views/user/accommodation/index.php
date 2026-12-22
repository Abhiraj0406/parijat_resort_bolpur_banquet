<?php
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 3));
if (!isset($pdo)) { require_once ROOT_PATH . '/includes/config.php'; }

$page_title = "Rooms & Cottages with Balcony | Parijat Resort Bolpur";
$current_page = "accomodation";
$meta_description = "Explore 19 convertible AC/Non-AC rooms and cottages across 4 categories with private balconies, deluxe amenities, and family suites in Bolpur Shantiniketan.";
$meta_keywords = "rooms in bolpur, cottages in bolpur, deluxe rooms shantiniketan, parijat resort accommodation";
$og_title = "Rooms & Cottages | Parijat Resort Bolpur";
$og_description = "Explore our 19 convertible rooms and cottages with balconies.";
$og_image = function_exists('base_url') ? base_url('image/banner/banner-2.jpg') : 'image/banner/banner-2.jpg';

require_once ROOT_PATH . '/views/layouts/header.php';

// Fetch Active Room Categories with images and rates (All managed via Admin Panel)
$rooms = [];
try {
    $stmt = $pdo->query("SELECT c.*, 
            (SELECT image_path FROM room_images WHERE category_id = c.id AND status = 'active' ORDER BY sort_order ASC, id ASC LIMIT 1) as custom_image
            FROM room_categories c 
            WHERE c.status = 'active' 
            ORDER BY c.id ASC");
    $rooms = $stmt ? $stmt->fetchAll() : [];
} catch (Exception $e) {
    try {
        $stmt = $pdo->query("SELECT * FROM room_categories WHERE status = 'active' ORDER BY id ASC");
        $rooms = $stmt ? $stmt->fetchAll() : [];
    } catch (Exception $e2) {
        $rooms = [];
    }
}

// Calculate total rooms dynamically from database
$totalRoomCount = 0;
foreach ($rooms as $r) {
    $totalRoomCount += (int)($r['total_rooms'] ?? 0);
}
if ($totalRoomCount === 0) { $totalRoomCount = 19; }

// Ensure Premium Building system category exists in database
try {
    $pdo->exec("INSERT INTO gallery_categories (name, sort_order, is_system) 
                VALUES ('Premium Building', 4, 1) 
                ON DUPLICATE KEY UPDATE is_system = 1, sort_order = 4");
} catch (Exception $e) {}

// Dynamic Premium Building Architecture Slides (Managed from Admin UI Gallery Category)
$premiumBuildingSlides = [];
try {
    $bldgStmt = $pdo->prepare("SELECT id, image_path, caption FROM gallery 
                               WHERE (category = 'Premium Building' 
                                  OR LOWER(TRIM(category)) IN ('premium building', 'building', 'premium', 'cottage', 'cottages') 
                                  OR LOWER(TRIM(category)) LIKE '%building%' 
                                  OR LOWER(TRIM(category)) LIKE '%premium%') 
                               AND status = 'active' 
                               ORDER BY sort_order ASC, id ASC");
    $bldgStmt->execute();
    while ($row = $bldgStmt->fetch()) {
        $cleanPath = ltrim($row['image_path'], '/\\');
        $fullPath1 = ROOT_PATH . '/' . $cleanPath;
        if (!empty($cleanPath) && file_exists($fullPath1)) {
            $premiumBuildingSlides[] = $row;
        }
    }
} catch (Exception $e) {}

$bldgBreadcrumbBg = !empty($premiumBuildingSlides[0]['image_path']) ? $premiumBuildingSlides[0]['image_path'] : 'image/banner_bg.jpg';
?>

<!--================Breadcrumb Area =================-->
<section class="breadcrumb_area" style="position: relative; overflow: hidden;">
    <div class="overlay bg-parallax" data-stellar-ratio="0.8" data-stellar-vertical-offset="0" data-background="" style="background: linear-gradient(rgba(0,0,0,0.55), rgba(0,0,0,0.55)), url('<?php echo base_url(htmlspecialchars($bldgBreadcrumbBg)); ?>') no-repeat scroll center center / cover; opacity: 1;"></div>
    <div class="container">
        <div class="page-cover text-center">
            <h2 class="page-cover-tittle font-weight-bold text-white">Resort Accommodation</h2>
            <ol class="breadcrumb">
                <li><a href="<?php echo base_url(); ?>/">Home</a></li>
                <li class="active">Rooms &amp; Cottages</li>
            </ol>
        </div>
    </div>
</section>
<!--================Breadcrumb Area =================-->

<!--================ Detailed Accomodation Area =================-->
<section class="accomodation_area section_gap">
    <div class="container">
        <!-- Premium Building Architecture (Morning & Night Views) -->
        <?php if (!empty($premiumBuildingSlides)): ?>
        <div class="row mb-5 justify-content-center">
            <div class="col-lg-11">
                <div class="card border-0 shadow-lg rounded-xl overflow-hidden" style="border-radius: 16px; padding: 0 !important;">
                    <div id="premiumBuildingCarousel" class="carousel slide" data-ride="carousel" data-interval="3000" data-pause="false">
                        <?php if (count($premiumBuildingSlides) > 1): ?>
                        <ol class="carousel-indicators" style="margin-bottom: 20px; z-index: 3;">
                            <?php foreach ($premiumBuildingSlides as $bIdx => $bSlide): ?>
                                <li data-target="#premiumBuildingCarousel" data-slide-to="<?php echo $bIdx; ?>" class="<?php echo $bIdx === 0 ? 'active' : ''; ?>"></li>
                            <?php endforeach; ?>
                        </ol>
                        <?php endif; ?>
                        <div class="carousel-inner" style="height: 420px; max-height: 55vh;">
                            <?php foreach ($premiumBuildingSlides as $bIdx => $bSlide): ?>
                                <div class="carousel-item <?php echo $bIdx === 0 ? 'active' : ''; ?> h-100">
                                    <img src="<?php echo base_url(htmlspecialchars($bSlide['image_path'])); ?>" class="d-block w-100 h-100" alt="<?php echo htmlspecialchars($bSlide['caption'] ?: 'Premium Accommodation Building'); ?>" style="object-fit: cover;">
                                    <?php if (!empty($bSlide['caption'])): ?>
                                    <div class="carousel-caption d-none d-md-block" style="background: rgba(0,0,0,0.65); border-radius: 8px; padding: 8px 18px; bottom: 25px;">
                                        <h5 class="text-white font-weight-bold mb-0"><i class="fa fa-building text-warning mr-2"></i><?php echo htmlspecialchars($bSlide['caption']); ?></h5>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if (count($premiumBuildingSlides) > 1): ?>
                        <a class="carousel-control-prev" href="#premiumBuildingCarousel" role="button" data-slide="prev" style="width: 12%; z-index: 4;">
                            <span class="carousel-control-prev-icon" aria-hidden="true" style="background-color: rgba(0,0,0,0.6); border-radius: 50%; padding: 16px;"></span>
                            <span class="sr-only">Previous</span>
                        </a>
                        <a class="carousel-control-next" href="#premiumBuildingCarousel" role="button" data-slide="next" style="width: 12%; z-index: 4;">
                            <span class="carousel-control-next-icon" aria-hidden="true" style="background-color: rgba(0,0,0,0.6); border-radius: 50%; padding: 16px;"></span>
                            <span class="sr-only">Next</span>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="section_title text-center pt-2 mt-2">
            <span class="text-uppercase text-warning font-weight-bold text-wrap" style="letter-spacing: 1px; white-space: normal; display: inline-block; max-width: 100%;"><?php echo $totalRoomCount; ?> Serene Units</span>
            <h2 class="title_color mt-1">Our Room Categories</h2>
            <p>Every room at <?php echo htmlspecialchars($resort_name ?? 'Parijat Resort Bolpur'); ?> is convertible to <strong>AC or Non-AC</strong> and includes a <strong>private balcony</strong> with serene views.</p>
        </div>

        <div class="row">
            <?php if (!empty($rooms)): ?>
                <?php 
                foreach ($rooms as $room): 
                    // Fetch dynamic images uploaded through Admin Panel for this room category, keeping only existing files
                    $room_images_list = [];
                    try {
                        $stmt_imgs = $pdo->prepare("SELECT image_path, alt_text FROM room_images WHERE category_id = ? AND status = 'active' ORDER BY sort_order ASC, id ASC");
                        $stmt_imgs->execute([$room['id']]);
                        $room_images_list = array_values(array_filter($stmt_imgs->fetchAll(), function ($img) {
                            $rel = ltrim($img['image_path'] ?? '', '/\\');
                            return $rel !== '' && file_exists(ROOT_PATH . '/' . $rel);
                        }));
                    } catch (Exception $e) {
                        $room_images_list = [];
                    }
                    $custom_rel = ltrim($room['custom_image'] ?? '', '/\\');
                    $category_fallbacks = [
                        1 => 'image/about/cottage_exterior_lawn_1.webp',
                        2 => 'image/room1.jpg',
                        3 => 'image/about/premium_building_1.webp',
                        4 => 'image/room2.jpg',
                    ];
                    $default_fallback = $category_fallbacks[(int)$room['id']] ?? 'image/room1.jpg';
                    if (!file_exists(ROOT_PATH . '/' . $default_fallback)) {
                        $default_fallback = 'image/room1.jpg';
                    }
                    $fallback_room_img = ($custom_rel !== '' && file_exists(ROOT_PATH . '/' . $custom_rel))
                        ? $custom_rel
                        : $default_fallback;

                    $carousel_id = "roomCarousel" . $room['id'];
                    $facilitiesList = !empty($room['facilities']) ? explode(',', $room['facilities']) : [];
                ?>
                <div class="col-lg-6 col-md-12 mb-5">
                    <div class="card h-100 border-0 shadow rounded-lg overflow-hidden" style="transition: all 0.3s ease;">
                        <div class="position-relative" style="height: 280px; overflow: hidden;">
                            <?php if (count($room_images_list) > 1): ?>
                                <!-- Image Slider for <?php echo htmlspecialchars($room['name']); ?> -->
                                <div id="<?php echo $carousel_id; ?>" class="carousel slide h-100 w-100" data-ride="carousel" data-interval="4000">
                                    <ol class="carousel-indicators" style="margin-bottom: 35px; z-index: 3;">
                                        <?php foreach ($room_images_list as $i => $img): ?>
                                            <li data-target="#<?php echo $carousel_id; ?>" data-slide-to="<?php echo $i; ?>" class="<?php echo $i === 0 ? 'active' : ''; ?>"></li>
                                        <?php endforeach; ?>
                                    </ol>
                                    <div class="carousel-inner h-100">
                                        <?php foreach ($room_images_list as $i => $img): ?>
                                            <div class="carousel-item <?php echo $i === 0 ? 'active' : ''; ?> h-100">
                                                <img src="<?php echo base_url(htmlspecialchars($img['image_path'])); ?>" alt="<?php echo htmlspecialchars($img['alt_text'] ?? $room['name']); ?>" class="w-100 h-100" style="object-fit: cover;">
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <a class="carousel-control-prev" href="#<?php echo $carousel_id; ?>" role="button" data-slide="prev" style="width: 15%; z-index: 4;">
                                        <span class="carousel-control-prev-icon" aria-hidden="true" style="background-color: rgba(0,0,0,0.5); border-radius: 50%; padding: 14px;"></span>
                                        <span class="sr-only">Previous</span>
                                    </a>
                                    <a class="carousel-control-next" href="#<?php echo $carousel_id; ?>" role="button" data-slide="next" style="width: 15%; z-index: 4;">
                                        <span class="carousel-control-next-icon" aria-hidden="true" style="background-color: rgba(0,0,0,0.5); border-radius: 50%; padding: 14px;"></span>
                                        <span class="sr-only">Next</span>
                                    </a>
                                </div>
                            <?php elseif (count($room_images_list) == 1): ?>
                                <img src="<?php echo base_url(htmlspecialchars($room_images_list[0]['image_path'])); ?>" alt="<?php echo htmlspecialchars($room_images_list[0]['alt_text'] ?? $room['name']); ?>" class="w-100 h-100" style="object-fit: cover;">
                            <?php else: ?>
                                <img src="<?php echo base_url(htmlspecialchars($fallback_room_img)); ?>" alt="<?php echo htmlspecialchars($room['name']); ?>" class="w-100 h-100" style="object-fit: cover;">
                            <?php endif; ?>
                        
                            <div class="position-absolute" style="top: 15px; left: 15px; display: flex; flex-direction: column; z-index: 5;">
                                <div class="mb-2">
                                    <span class="badge badge-dark px-3 py-2 shadow font-weight-bold" style="font-size: 12px;">
                                        <i class="fa fa-key mr-1"></i> <?php echo (int)$room['total_rooms']; ?> Rooms Available
                                    </span>
                                </div>

                                <?php if (!empty($room['has_balcony'])): ?>
                                <div>
                                    <span class="badge badge-success px-3 py-2 shadow font-weight-bold" style="font-size: 12px;">
                                        <i class="fa fa-sun-o mr-1"></i> Private Balcony
                                    </span>
                                </div>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($room['is_convertible_ac'])): ?>
                            <div class="position-absolute" style="bottom: 12px; left: 15px; z-index: 5;">
                                <span class="badge badge-warning text-dark px-3 py-2 shadow font-weight-bold" style="font-size: 12px;">
                                    <i class="fa fa-snowflake-o mr-1"></i> Convertible
                                </span>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div>
                                <h3 class="font-weight-bold text-dark mb-2" style="font-size: 1.35rem;">
                                    <?php echo htmlspecialchars($room['name']); ?>
                                </h3>
                                
                                <p class="text-muted mb-4" style="line-height: 1.6;">
                                    <?php echo htmlspecialchars($room['description']); ?>
                                </p>

                                <!-- Specifications Grid -->
                                <div class="bg-light p-3 rounded mb-4">
                                    <div class="row">
                                        <div class="col-sm-6 mb-2">
                                            <div class="d-flex align-items-center">
                                                <i class="fa fa-users text-warning mr-2" style="font-size: 18px;"></i>
                                                <div>
                                                    <small class="text-muted d-block">Occupancy</small>
                                                    <strong><?php echo (int)($room['adult_capacity'] ?? 2); ?> Adults, <?php echo (int)($room['kids_capacity'] ?? 0); ?> Kids (Max <?php echo (int)($room['max_occupancy'] ?? 2); ?>)</strong>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-sm-6 mb-2">
                                            <div class="d-flex align-items-center">
                                                <i class="fa fa-bed text-warning mr-2" style="font-size: 18px;"></i>
                                                <div>
                                                    <small class="text-muted d-block">Extra Person</small>
                                                    <strong>Available on Request, Chargeable.</strong>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-sm-6 mb-2">
                                            <div class="d-flex align-items-center">
                                                <i class="fa fa-sun-o text-warning mr-2" style="font-size: 18px;"></i>
                                                <div>
                                                    <small class="text-muted d-block">Balcony</small>
                                                    <strong><?php echo !empty($room['has_balcony']) ? 'Attached Private Balcony' : 'Garden / Resort View'; ?></strong>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-sm-6 mb-2">
                                            <div class="d-flex align-items-center">
                                                <i class="fa fa-sliders text-warning mr-2" style="font-size: 18px;"></i>
                                                <div>
                                                    <small class="text-muted d-block">Flexibility</small>
                                                    <strong>Convertible</strong>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Room Facilities -->
                                <?php 
                                $cleanFacilities = [];
                                foreach ($facilitiesList as $fac) {
                                    $facTrim = trim($fac);
                                    if (empty($facTrim)) continue;
                                    // Don't show Balcony badge if category has no balcony
                                    if (empty($room['has_balcony']) && stripos($facTrim, 'balcony') !== false) {
                                        continue;
                                    }
                                    // Don't show AC badge if category has no AC fitted
                                    if (empty($room['ac']) && (stripos($facTrim, 'air conditioning') !== false || strcasecmp($facTrim, 'ac') === 0)) {
                                        continue;
                                    }
                                    $cleanFacilities[] = $facTrim;
                                }
                                ?>
                                <?php if (!empty($cleanFacilities)): ?>
                                <div class="mb-4">
                                    <h6 class="font-weight-bold text-dark mb-2">Room Amenities &amp; Facilities:</h6>
                                    <div class="d-flex flex-wrap" style="gap: 6px;">
                                        <?php foreach ($cleanFacilities as $fac): ?>
                                            <span class="badge badge-light border text-dark py-2 px-3" style="font-size: 12px; font-weight: 500;">
                                                <i class="fa fa-check text-success mr-1"></i> <?php echo htmlspecialchars($fac); ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Price Box & Action Buttons -->
                            <div class="pt-3 border-top mt-auto">
                                <div class="mb-3">
                                    <?php if (!empty($room['rate_ac']) && $room['rate_ac'] > 0): ?>
                                        <div class="text-warning font-weight-bold" style="font-size: 1.25rem;">
                                            &#8377;<?php echo number_format($room['rate_ac'], 0); ?>
                                            <small class="text-muted" style="font-size: 0.8rem;">/ night (AC)</small>
                                        </div>
                                        <?php if (!empty($room['rate_non_ac']) && $room['rate_non_ac'] > 0): ?>
                                            <small class="text-muted d-block">&#8377;<?php echo number_format($room['rate_non_ac'], 0); ?> / night (Non-AC)</small>
                                        <?php endif; ?>
                                    <?php elseif (!empty($room['rate_non_ac']) && $room['rate_non_ac'] > 0): ?>
                                        <div class="text-warning font-weight-bold" style="font-size: 1.25rem;">
                                            &#8377;<?php echo number_format($room['rate_non_ac'], 0); ?>
                                            <small class="text-muted" style="font-size: 0.8rem;">/ night (Non-AC)</small>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-warning font-weight-bold" style="font-size: 1.1rem;">
                                            <i class="fa fa-tag mr-1"></i> Tariff on Request
                                        </div>
                                        <small class="text-muted d-block">Contact us for best rates</small>
                                    <?php endif; ?>
                                </div>

                                <div class="row m-0 w-100">
                                    <div class="col-6 pl-0 pr-1">
                                        <a href="<?php echo base_url('booking?category=' . $room['id']); ?>" class="btn btn-sm btn-dark w-100 text-white py-2 rounded-pill font-weight-bold shadow-sm text-center">
                                            Book Online
                                        </a>
                                    </div>
                                    <div class="col-6 pr-0 pl-1">
                                        <a href="https://wa.me/919830909875?text=Hello,%20I%20am%20enquiring%20about%20<?php echo urlencode($room['name']); ?>%20at%20Parijat%20Resort." target="_blank" class="btn btn-sm btn-success w-100 text-white py-2 rounded-pill font-weight-bold shadow-sm text-center" title="Enquire on WhatsApp">
                                            <i class="fa fa-whatsapp"></i> WhatsApp
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <div class="card p-5 border-0 shadow-sm rounded-lg bg-white">
                        <i class="fa fa-bed fa-3x text-muted mb-3"></i>
                        <h4 class="font-weight-bold text-dark">No Room Categories Available</h4>
                        <p class="text-muted mb-0">Rooms and tariffs are currently being updated by resort management. Please contact us directly for reservations.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Tariff & Booking Policy Note -->
        <div class="card bg-transparent border-light shadow-sm rounded-lg p-4 mt-4 mb-5" style="background: rgba(0, 0, 0, 0.6) !important; backdrop-filter: blur(10px);">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h5 class="font-weight-bold text-white mb-2"><i class="fa fa-info-circle text-warning mr-2"></i>Flexible Tariff Policy</h5>
                    <p class="text-white mb-0" style="font-size: 0.95rem; line-height: 1.6;">
                        Prices vary according to high season (Durga Puja, Winter holidays, Shantiniketan festivals) and long weekends. All 19 rooms are convertible and can be booked with AC or Non-AC based on your preference and budget. To check real-time availability and custom group discounts, please submit an enquiry or contact our reservations desk.
                    </p>
                </div>
                <div class="col-lg-4 mt-4 mt-lg-0">
                    <a href="<?php echo base_url('booking'); ?>" class="btn btn-dark font-weight-bold btn-block rounded-pill py-2 mb-2 shadow-sm">Online Reservation</a>
                    <a href="<?php echo base_url('contact'); ?>" class="btn btn-outline-light font-weight-bold btn-block rounded-pill py-2 shadow-sm">Contact Front Desk</a>
                </div>
            </div>
        </div>
    </div>
</section>
<!--================ Detailed Accomodation Area =================-->

<?php
require_once ROOT_PATH . '/views/layouts/footer.php';
?>
