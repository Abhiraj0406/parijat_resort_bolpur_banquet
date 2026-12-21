<?php
$page_title = "Labanya's Heshel Ghar - Multi-Cuisine Dining at Parijat Resort";
$current_page = "restaurant";
$meta_description = "Experience authentic Bengali, aromatic Mughlai, and wok-fresh Chinese delicacies at Labanya's Heshel Ghar, Parijat Resort Bolpur.";
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 3));
if (!isset($pdo)) { require_once ROOT_PATH . '/includes/config.php'; }
require_once ROOT_PATH . '/views/layouts/header.php';

// Fetch signature food items dynamically from database (Bengali, Chinese, Mughlai)
$food_items = [];
try {
    $stmt = $pdo->query("SELECT * FROM restaurant_items WHERE status = 'active' ORDER BY FIELD(category, 'Bengali', 'Chinese', 'Mughlai'), id ASC");
    if ($stmt) {
        $food_items = $stmt->fetchAll();
    }
} catch (Exception $e) {}

// Fetch restaurant timings dynamically from database
$restaurant_timings = [];
try {
    $t_stmt = $pdo->query("SELECT * FROM restaurant_timings WHERE status = 'active' ORDER BY id ASC");
    if ($t_stmt) {
        $restaurant_timings = $t_stmt->fetchAll();
    }
} catch (Exception $e) {}

// Fetch dining policies dynamically from database
$dining_policies = [];
try {
    $p_stmt = $pdo->query("SELECT * FROM policies WHERE type = 'dining' AND status = 'active' ORDER BY id ASC");
    if ($p_stmt) {
        $dining_policies = $p_stmt->fetchAll();
    }
} catch (Exception $e) {}

// Dynamic Dining & Food Gallery Images (Strictly dynamic from Admin UI - No Hardcoding)
$dining_gallery_slides = [];
try {
    $dGalStmt = $pdo->prepare("SELECT id, image_path, caption FROM gallery 
                              WHERE (category = 'Dining & Food' 
                                 OR LOWER(TRIM(category)) IN ('dining & food', 'dining and food', 'dining', 'food', 'restaurant') 
                                 OR LOWER(TRIM(category)) LIKE '%dining%' 
                                 OR LOWER(TRIM(category)) LIKE '%food%' 
                                 OR LOWER(TRIM(category)) LIKE '%restaurant%') 
                              AND status = 'active' 
                              ORDER BY sort_order ASC, id ASC");
    $dGalStmt->execute();
    while ($row = $dGalStmt->fetch()) {
        $cleanPath = ltrim($row['image_path'], '/\\');
        $fullPath1 = ROOT_PATH . '/public_html/' . $cleanPath;
        if (!empty($cleanPath) && file_exists($fullPath1)) {
            $dining_gallery_slides[] = $row;
        }
    }
} catch (Exception $e) {}

// If less than 2 slides found in specific category, supplement with recent active gallery items
if (count($dining_gallery_slides) < 2) {
    try {
        $fallbackStmt = $pdo->query("SELECT id, image_path, caption FROM gallery WHERE status = 'active' ORDER BY sort_order ASC, id DESC LIMIT 10");
        if ($fallbackStmt) {
            while ($fRow = $fallbackStmt->fetch()) {
                $cleanFallback = ltrim($fRow['image_path'] ?? '', '/\\');
                if ($cleanFallback === '' || !file_exists(ROOT_PATH . '/public_html/' . $cleanFallback)) {
                    continue;
                }
                $alreadyAdded = false;
                foreach ($dining_gallery_slides as $existSlide) {
                    if ($existSlide['id'] == $fRow['id']) { $alreadyAdded = true; break; }
                }
                if (!$alreadyAdded) {
                    $dining_gallery_slides[] = $fRow;
                }
            }
        }
    } catch (Exception $e) {}
}

$diningBreadcrumbBg = !empty($dining_gallery_slides[0]['image_path']) ? $dining_gallery_slides[0]['image_path'] : 'image/banner_bg.jpg';
?>

<!--================Breadcrumb Area =================-->
<section class="breadcrumb_area" style="position: relative; overflow: hidden;">
    <div class="overlay bg-parallax" data-stellar-ratio="0.8" data-stellar-vertical-offset="0" data-background="" style="background: linear-gradient(rgba(0,0,0,0.55), rgba(0,0,0,0.55)), url('<?php echo base_url(htmlspecialchars($diningBreadcrumbBg)); ?>') no-repeat scroll center center / cover; opacity: 1;"></div>
    <div class="container">
        <div class="page-cover text-center">
            <h2 class="page-cover-tittle font-weight-bold text-white">Labanya's Heshel Ghar</h2>
            <ol class="breadcrumb">
                <li><a href="<?php echo base_url(); ?>/">Home</a></li>
                <li class="active">Dining</li>
            </ol>
        </div>
    </div>
</section>
<!--================Breadcrumb Area =================-->

<!-- Restaurant Section -->
<section id="restaurant" class="section_gap" style="background: linear-gradient(135deg, #fdfbfb 0%, #ebedee 100%); position: relative; overflow: hidden;">
    <!-- Decorative background elements for glassmorphism -->
    <div style="position: absolute; top: 5%; left: 5%; width: 300px; height: 300px; background: rgba(255, 193, 7, 0.2); filter: blur(60px); border-radius: 50%; z-index: 0;"></div>
    <div style="position: absolute; bottom: 10%; right: 5%; width: 250px; height: 250px; background: rgba(0, 123, 255, 0.15); filter: blur(50px); border-radius: 50%; z-index: 0;"></div>
    
    <div class="container" style="position: relative; z-index: 1;">
        <div class="section_title text-center mb-5 pt-5 mt-4">
            <span class="text-uppercase text-warning font-weight-bold text-wrap" style="letter-spacing:1px; white-space: normal; display: inline-block; max-width: 100%;">Multi-Cuisine Dining Experience</span>
            <h2 class="title_color mt-1">Labanya's Heshel Ghar</h2>
            <p class="mx-auto" style="max-width: 750px;">
                Specializing in authentic <strong>Bengali</strong>, delicious <strong>Roll, Kebab</strong>, and wok-fresh <strong>Chinese</strong> delicacies. 
                All meals are prepared fresh upon order with pure local ingredients.
            </p>
        </div>

        <!-- Dining & Food Carousel Slider (Dynamic from Admin UI Gallery Category) -->
        <?php if (!empty($dining_gallery_slides)): ?>
        <div class="row mb-5 justify-content-center">
            <div class="col-lg-11">
                <div class="card border-0 shadow-lg rounded-xl overflow-hidden" style="border-radius: 16px; padding: 0 !important;">
                    <div id="restaurantCarousel" class="carousel slide" data-ride="carousel" data-interval="3000" data-pause="false">
                        <?php if (count($dining_gallery_slides) > 1): ?>
                        <ol class="carousel-indicators" style="margin-bottom: 20px; z-index: 3;">
                            <?php foreach ($dining_gallery_slides as $dIdx => $dSlide): ?>
                                <li data-target="#restaurantCarousel" data-slide-to="<?php echo $dIdx; ?>" class="<?php echo $dIdx === 0 ? 'active' : ''; ?>"></li>
                            <?php endforeach; ?>
                        </ol>
                        <?php endif; ?>
                        <div class="carousel-inner" style="height: 440px; max-height: 55vh;">
                            <?php foreach ($dining_gallery_slides as $dIdx => $dSlide): ?>
                                <div class="carousel-item <?php echo $dIdx === 0 ? 'active' : ''; ?> h-100">
                                    <img src="<?php echo base_url(htmlspecialchars($dSlide['image_path'])); ?>" class="d-block w-100 h-100" alt="<?php echo htmlspecialchars($dSlide['caption'] ?: 'Labanya\'s Heshel Ghar Dining'); ?>" style="object-fit: cover;">
                                    <?php if (!empty($dSlide['caption'])): ?>
                                    <div class="carousel-caption d-none d-md-block" style="background: rgba(0,0,0,0.65); border-radius: 8px; padding: 8px 18px; bottom: 25px;">
                                        <h5 class="text-white font-weight-bold mb-0"><i class="fa fa-cutlery text-warning mr-2"></i><?php echo htmlspecialchars($dSlide['caption']); ?></h5>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if (count($dining_gallery_slides) > 1): ?>
                        <a class="carousel-control-prev" href="#restaurantCarousel" role="button" data-slide="prev" style="width: 12%; z-index: 4;">
                            <span class="carousel-control-prev-icon" aria-hidden="true" style="background-color: rgba(0,0,0,0.6); border-radius: 50%; padding: 16px;"></span>
                            <span class="sr-only">Previous</span>
                        </a>
                        <a class="carousel-control-next" href="#restaurantCarousel" role="button" data-slide="next" style="width: 12%; z-index: 4;">
                            <span class="carousel-control-next-icon" aria-hidden="true" style="background-color: rgba(0,0,0,0.6); border-radius: 50%; padding: 16px;"></span>
                            <span class="sr-only">Next</span>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Meal Schedule Cards -->
        <div class="row mb-5">
            <?php if (!empty($restaurant_timings)): ?>
                <?php 
                $timing_colors = ['warning', 'primary', 'success', 'danger', 'info', 'secondary'];
                $timing_icons  = ['fa-coffee', 'fa-cutlery', 'fa-glass', 'fa-moon-o', 'fa-clock-o'];
                $t_idx = 0;
                foreach ($restaurant_timings as $t): 
                    $col = $timing_colors[$t_idx % count($timing_colors)];
                    $ico = $timing_icons[$t_idx % count($timing_icons)];
                    $t_idx++;
                    $formatted_open = date("g:i A", strtotime($t['open_time']));
                    $formatted_close = date("g:i A", strtotime($t['close_time']));
                ?>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card h-100 shadow-sm rounded-lg p-3 text-center border-top border-<?php echo $col; ?>" style="border-top-width: 4px !important; background: rgba(255, 255, 255, 0.45); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.6); box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.05);">
                        <i class="fa <?php echo $ico; ?> fa-2x text-<?php echo $col; ?> mb-2"></i>
                        <h5 class="font-weight-bold text-dark mb-1"><?php echo htmlspecialchars($t['day_of_week']); ?></h5>
                        <div class="badge border text-dark font-weight-bold px-2 py-1 mb-2 font-monospace" style="background: rgba(255,255,255,0.6);">
                            <?php echo $formatted_open; ?> &ndash; <?php echo $formatted_close; ?>
                        </div>
                        <p class="small text-muted mb-0">Freshly prepared upon advance order at Labanya's Heshel Ghar.</p>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Default Meal Schedule Cards (Fallback if no DB entries) -->
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card h-100 shadow-sm rounded-lg p-3 text-center border-top border-warning" style="border-top-width: 4px !important; background: rgba(255, 255, 255, 0.45); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.6); box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.05);">
                        <i class="fa fa-coffee fa-2x text-warning mb-2"></i>
                        <h5 class="font-weight-bold text-dark mb-1">Breakfast</h5>
                        <div class="badge border text-dark font-weight-bold px-2 py-1 mb-2 font-monospace" style="background: rgba(255,255,255,0.6);">9:00 AM &ndash; 10:00 AM</div>
                        <p class="small text-muted mb-0">Luchi-Alur Dom, Puri-Sabji, Toast, Aalu paratha, Eggs &amp; tea &amp; coffee, etc.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card h-100 shadow-sm rounded-lg p-3 text-center border-top border-primary" style="border-top-width: 4px !important; background: rgba(255, 255, 255, 0.45); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.6); box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.05);">
                        <i class="fa fa-cutlery fa-2x text-primary mb-2"></i>
                        <h5 class="font-weight-bold text-dark mb-1">Lunch</h5>
                        <div class="badge border text-dark font-weight-bold px-2 py-1 mb-2 font-monospace" style="background: rgba(255,255,255,0.6);">1:00 PM &ndash; 3:00 PM</div>
                        <p class="small text-muted mb-0">Bengali Thali Service, Prestige Service in the dining hall.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card h-100 shadow-sm rounded-lg p-3 text-center border-top border-success" style="border-top-width: 4px !important; background: rgba(255, 255, 255, 0.45); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.6); box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.05);">
                        <i class="fa fa-glass fa-2x text-success mb-2"></i>
                        <h5 class="font-weight-bold text-dark mb-1">Evening Snacks</h5>
                        <div class="badge border text-dark font-weight-bold px-2 py-1 mb-2 font-monospace" style="background: rgba(255,255,255,0.6);">6:00 PM &ndash; 8:30 PM</div>
                        <p class="small text-muted mb-0">Chilli Chicken, Pakoras, Crispy Baby Corn, Kabab, etc. <br><strong class="text-danger">Last Order: 8:00 PM</strong></p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card h-100 shadow-sm rounded-lg p-3 text-center border-top border-danger" style="border-top-width: 4px !important; background: rgba(255, 255, 255, 0.45); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.6); box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.05);">
                        <i class="fa fa-moon-o fa-2x text-danger mb-2"></i>
                        <h5 class="font-weight-bold text-dark mb-1">Dinner</h5>
                        <div class="badge border text-dark font-weight-bold px-2 py-1 mb-2 font-monospace" style="background: rgba(255,255,255,0.6);">9:00 PM &ndash; 10:30 PM</div>
                        <p class="small text-muted mb-0">Biryani, Roti, Curries, etc. <br><strong class="text-danger">Last Order: 9:00 PM</strong> | Kitchen Closes: 10:30 PM</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Crucial Dining Guidelines & Policies Box -->
        <div class="card border-0 shadow-sm rounded-lg p-4 mb-5" style="background: #fff;">
            <?php if (!empty($dining_policies)): ?>
                <div class="row">
                    <?php 
                    $p_count = count($dining_policies);
                    $col_class = $p_count === 1 ? 'col-12' : ($p_count === 2 ? 'col-md-6' : 'col-lg-4 col-md-6');
                    foreach ($dining_policies as $idx => $pol): 
                    ?>
                    <div class="<?php echo $col_class; ?> mb-3">
                        <div class="d-flex align-items-center mb-2">
                            <i class="fa fa-shield text-warning fa-2x mr-3"></i>
                            <div>
                                <h6 class="font-weight-bold text-dark mb-0"><?php echo htmlspecialchars($pol['title']); ?></h6>
                            </div>
                        </div>
                        <div class="small text-muted mb-0">
                            <?php echo $pol['content']; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="row align-items-center">
                    <div class="col-lg-4 border-right mb-3 mb-lg-0 pr-lg-4">
                        <div class="d-flex align-items-center mb-2">
                            <i class="fa fa-fire text-danger fa-2x mr-3"></i>
                            <div>
                                <h6 class="font-weight-bold text-dark mb-0">100% Freshly Cooked Food</h6>
                                <small class="text-muted">No pre-cooked or frozen meals</small>
                            </div>
                        </div>
                        <p class="small text-muted mb-0">
                            Because we prepare every dish fresh to order, <strong>advance meal orders are requested</strong> during check-in or 1-2 hours prior.
                        </p>
                    </div>

                    <div class="col-lg-4 border-right mb-3 mb-lg-0 px-lg-4">
                        <div class="d-flex align-items-center mb-2">
                            <i class="fa fa-bell text-warning fa-2x mr-3"></i>
                            <div>
                                <h6 class="font-weight-bold text-dark mb-0">Room Delivery Policy</h6>
                                <small class="text-muted">Breakfast, Snacks &amp; Dinner</small>
                            </div>
                        </div>
                        <p class="small text-muted mb-0">
                            Room delivery is available for breakfast, evening snacks, and dinner. 
                            <strong class="text-dark d-block mt-1">Note: During lunch time, room delivery is NOT available because authentic Thali service is exclusively served in the dining hall.</strong>
                        </p>
                    </div>

                    <div class="col-lg-4 pl-lg-4">
                        <div class="d-flex align-items-center mb-2">
                            <i class="fa fa-ban text-danger fa-2x mr-3"></i>
                            <div>
                                <h6 class="font-weight-bold text-dark mb-0">Outside Food Policy</h6>
                                <small class="text-danger font-weight-bold">Strictly Prohibited</small>
                            </div>
                        </div>
                        <p class="small text-muted mb-0">
                            To maintain kitchen quality, hygiene standards, and pest control, <strong>outside food is strictly NOT allowed</strong> inside resort rooms or dining premises.
                        </p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Featured Menu Items (Bengali, Chinese & Mughlai) -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="font-weight-bold text-dark mb-0">
                <i class="fa fa-star text-warning mr-2"></i>Signature Culinary Offerings
            </h4>
            <div class="small">
                <span class="badge badge-success px-2 py-1 mr-2"><i class="fa fa-circle mr-1"></i>Veg</span>
                <span class="badge badge-danger px-2 py-1"><i class="fa fa-circle mr-1"></i>Non-Veg</span>
            </div>
        </div>

        <div class="row">
            <?php if (!empty($food_items)): ?>
                <?php foreach ($food_items as $item): ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card h-100 shadow-sm border-0 rounded-lg overflow-hidden bg-white" style="transition: transform 0.2s ease;">
                        <?php 
                        $hasImage = (!empty($item['image_path']) && file_exists(ROOT_PATH . '/public_html/' . ltrim($item['image_path'], '/\\')));
                        if ($hasImage): 
                        ?>
                            <img src="<?php echo base_url(htmlspecialchars(ltrim($item['image_path'], '/\\'))); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($item['name']); ?>" style="height: 220px; object-fit: cover;">
                        <?php endif; ?>
                        
                        <div class="p-3 d-flex flex-column h-100">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge badge-light border text-muted text-uppercase" style="font-size: 11px;">
                                    <?php echo htmlspecialchars($item['category']); ?>
                                </span>
                                <?php if(!empty($item['is_veg'])): ?>
                                    <span class="badge badge-success" style="font-size: 11px;"><i class="fa fa-leaf mr-1"></i>Veg</span>
                                <?php else: ?>
                                    <span class="badge badge-danger" style="font-size: 11px;">Non-Veg</span>
                                <?php endif; ?>
                            </div>
                            
                            <h5 class="card-title font-weight-bold text-dark mb-1" style="font-size: 1.05rem;">
                                <?php echo htmlspecialchars($item['name']); ?>
                            </h5>
                            <p class="card-text text-muted small mb-3 flex-grow-1" style="line-height: 1.5;">
                                <?php echo htmlspecialchars($item['description']); ?>
                            </p>
                            

                            
                            <div class="pt-3 border-top mt-auto text-center">
                                <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $site_settings['whatsapp_number'] ?? ''); ?>?text=Hello,%20I%20would%20like%20to%20enquire%20about%20<?php echo urlencode($item['name']); ?>%20at%20Labanya's%20Heshel%20Ghar." target="_blank" class="btn btn-outline-warning btn-sm btn-block font-weight-bold" style="border-radius: 20px; font-size: 13px; padding: 6px 16px;">
                                    <i class="fa fa-whatsapp mr-1 text-success font-weight-bold"></i> Enquire / Order
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <div class="card p-5 border-0 shadow-sm rounded-lg bg-white">
                        <i class="fa fa-cutlery fa-3x text-muted mb-3"></i>
                        <h4 class="font-weight-bold text-dark">Menu Currently Being Updated</h4>
                        <p class="text-muted mb-0">Our seasonal multi-cuisine menu is being updated by our chefs. Please contact the front desk or dining hall directly for today's specials.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="text-center mt-3">
            <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $site_settings['whatsapp_number'] ?? ''); ?>?text=Hello,%20I%20would%20like%20to%20enquire%20about%20dining%20at%20Labanya's%20Heshel%20Ghar." target="_blank" class="btn btn-success px-4 py-2 font-weight-bold shadow-sm rounded-pill">
                <i class="fa fa-whatsapp mr-2"></i> Enquire / Order Meals on WhatsApp
            </a>
        </div>
    </div>
</section>

<?php require_once ROOT_PATH . '/views/layouts/footer.php'; ?>


