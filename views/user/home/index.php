<?php
// views/user/home/index.php
$current_page = "home";
require_once ROOT_PATH . '/views/layouts/header.php';

// Fetch Active Room Categories with primary image and rates
$stmt = $pdo->query("SELECT c.*, 
        (SELECT image_path FROM room_images WHERE category_id = c.id AND status = 'active' ORDER BY sort_order ASC, id ASC LIMIT 1) as custom_image
        FROM room_categories c 
        WHERE c.status = 'active' 
        ORDER BY c.id ASC");
$rooms = $stmt->fetchAll();

// Fetch Amenities
$stmt = $pdo->query("SELECT * FROM amenities ORDER BY name ASC LIMIT 6");
$amenities = $stmt->fetchAll();

// Fetch Restaurant Items (Bengali, Chinese, Mughlai)
$stmt = $pdo->query("SELECT * FROM restaurant_items WHERE status = 'active' ORDER BY FIELD(category, 'Bengali', 'Chinese', 'Mughlai'), id ASC LIMIT 9");
$food_items = $stmt->fetchAll();

// Fetch Banquet Details
$stmt = $pdo->query("SELECT * FROM banquet_details LIMIT 1");
$banquet = ($stmt && ($bRow = $stmt->fetch())) ? $bRow : null;
$banquet_name = !empty($banquet['name']) ? $banquet['name'] : 'Parijat AC Banquet & Conference Hall';
$banquet_desc = !empty($banquet['description']) ? $banquet['description'] : 'Ideal for destination weddings, birthday gatherings, anniversary parties, institutional seminars, and corporate offsites in Shantiniketan.';

// Fetch Gallery Preview (Admin-managed, keeping only files that exist on disk)
$homeGallery = [];
try {
    $stmt = $pdo->query("SELECT * FROM gallery WHERE status = 'active' ORDER BY sort_order ASC, id DESC");
    if ($stmt) {
        while ($gRow = $stmt->fetch()) {
            $gClean = ltrim($gRow['image_path'] ?? '', '/\\');
            if ($gClean !== '' && file_exists(ROOT_PATH . '/' . $gClean)) {
                $homeGallery[] = $gRow;
                if (count($homeGallery) >= 4) break;
            }
        }
    }
} catch (Exception $e) {}
if (count($homeGallery) < 4) {
    $existingGalleryPaths = array_column($homeGallery, 'image_path');
    foreach ([
        ['image_path' => 'image/about/cottage_exterior_lawn_1.webp', 'caption' => 'Luxury Cottages & Lush Green Lawn'],
        ['image_path' => 'image/about/premium_building_1.webp', 'caption' => 'Premium Accommodation Building'],
        ['image_path' => 'image/hall1.jpg', 'caption' => 'Parijat AC Banquet & Conference Hall'],
        ['image_path' => 'image/about/pool_slide_1.webp', 'caption' => 'Crystal Clear Swimming Pool'],
        ['image_path' => 'image/gallery/07.jpg', 'caption' => 'Resort Cottages'],
        ['image_path' => 'image/gallery/08.jpg', 'caption' => 'Beautiful Resort Courtyard'],
    ] as $fallbackItem) {
        if (count($homeGallery) >= 4) break;
        if (!in_array($fallbackItem['image_path'], $existingGalleryPaths, true) && file_exists(ROOT_PATH . '/' . $fallbackItem['image_path'])) {
            $homeGallery[] = $fallbackItem;
            $existingGalleryPaths[] = $fallbackItem['image_path'];
        }
    }
}

// Permanent About Us Carousel Slides (Hardcoded as permanent assets in the website)
$aboutSlides = [
    [
        'image_path' => 'image/about/about_slide_1.webp',
        'caption' => 'Resort Ambience & Scenic Evening View'
    ],
    [
        'image_path' => 'image/about/cottage_exterior_lawn_1.webp',
        'caption' => 'Luxury Cottages with Lush Green Lawn'
    ],
    [
        'image_path' => 'image/about/cottage_veranda_1.webp',
        'caption' => 'Serene Private Cottage Veranda'
    ],
    [
        'image_path' => 'image/about/cottage_veranda_2.webp',
        'caption' => 'Peaceful Cottage Sit-out Area'
    ],
    [
        'image_path' => 'image/about/reception_lobby_1.webp',
        'caption' => 'Grand Guest Reception Lobby'
    ],
    [
        'image_path' => 'image/about/reception_desk_1.webp',
        'caption' => 'Welcome Reception Desk & Helpdesk'
    ],
    [
        'image_path' => 'image/about/premium_building_1.webp',
        'caption' => 'Grand Premium Resort Building'
    ],
    [
        'image_path' => 'image/about/premium_building_5.webp',
        'caption' => 'Architecture & Natural Greenery'
    ],
    [
        'image_path' => 'image/about/pool_slide_1.webp',
        'caption' => 'Crystal Swimming Pool & Sun Deck'
    ]
];



// Dynamic Experience Cover Images (Purely database-driven from admin records)
$banquet_cover = 'image/hall1.jpg';
if (!empty($banquet['id'])) {
    try {
        $bImgStmt = $pdo->prepare("SELECT image_path FROM banquet_images WHERE banquet_id = ? ORDER BY is_featured DESC, id ASC");
        $bImgStmt->execute([$banquet['id']]);
        while ($bRow = $bImgStmt->fetch()) {
            $bPath = ltrim($bRow['image_path'], '/\\');
            if (!empty($bPath) && file_exists(ROOT_PATH . '/' . $bPath)) {
                $banquet_cover = $bRow['image_path'];
                break;
            }
        }
    } catch (Exception $e) {}
}

$pool_cover = 'image/pool1.jpg';
try {
    $pImgStmt = $pdo->query("SELECT image_path FROM gallery WHERE (category LIKE '%pool%' OR title LIKE '%pool%') AND status = 'active' ORDER BY sort_order ASC, id ASC");
    if ($pImgStmt) {
        while ($pRow = $pImgStmt->fetch()) {
            $pPath = ltrim($pRow['image_path'], '/\\');
            if (!empty($pPath) && file_exists(ROOT_PATH . '/' . $pPath)) {
                $pool_cover = $pRow['image_path'];
                break;
            }
        }
    }
} catch (Exception $e) {}

$dining_cover = 'image/food2.jpg';
try {
    $dImgStmt = $pdo->query("SELECT image_path FROM restaurant_items WHERE status = 'active' AND image_path IS NOT NULL AND image_path != ''");
    if ($dImgStmt) {
        while ($dRow = $dImgStmt->fetch()) {
            $dPath = ltrim($dRow['image_path'], '/\\');
            if (!empty($dPath) && file_exists(ROOT_PATH . '/' . $dPath)) {
                $dining_cover = $dRow['image_path'];
                break;
            }
        }
    }
} catch (Exception $e) {}

// Query Gallery images for the 3 Signature Experiences (Dining & Food, Banquet & Events, Swimming Pool)
$diningGallerySlides = [];
$banquetGallerySlides = [];
$poolGallerySlides = [];

try {
    // 1. Dining & Food
    $dStmt = $pdo->prepare("SELECT id, image_path, caption FROM gallery 
                            WHERE (category = 'Dining & Food' 
                               OR LOWER(TRIM(category)) IN ('dining & food', 'dining and food', 'dining', 'food', 'restaurant')
                               OR LOWER(TRIM(category)) LIKE '%dining%'
                               OR LOWER(TRIM(category)) LIKE '%food%'
                               OR LOWER(TRIM(category)) LIKE '%restaurant%') 
                            AND status = 'active' 
                            ORDER BY sort_order ASC, id DESC LIMIT 15");
    $dStmt->execute();
    while ($row = $dStmt->fetch()) {
        $cleanPath = ltrim($row['image_path'], '/\\');
        $fullPath1 = ROOT_PATH . '/' . $cleanPath;
        if (!empty($cleanPath) && file_exists($fullPath1)) {
            $diningGallerySlides[] = $row;
        }
    }

    // 2. Banquet & Events
    $bStmt = $pdo->prepare("SELECT id, image_path, caption FROM gallery 
                            WHERE (category = 'Banquet & Events' 
                               OR LOWER(TRIM(category)) IN ('banquet & events', 'banquet and events', 'banquet', 'events')
                               OR LOWER(TRIM(category)) LIKE '%banquet%'
                               OR LOWER(TRIM(category)) LIKE '%event%') 
                            AND status = 'active' 
                            ORDER BY sort_order ASC, id DESC LIMIT 15");
    $bStmt->execute();
    while ($row = $bStmt->fetch()) {
        $cleanPath = ltrim($row['image_path'], '/\\');
        $fullPath1 = ROOT_PATH . '/' . $cleanPath;
        if (!empty($cleanPath) && file_exists($fullPath1)) {
            $banquetGallerySlides[] = $row;
        }
    }

    // 3. Swimming Pool
    $pStmt = $pdo->prepare("SELECT id, image_path, caption FROM gallery 
                            WHERE (category = 'Swimming Pool' 
                               OR LOWER(TRIM(category)) IN ('swimming pool', 'pool', 'swimming')
                               OR LOWER(TRIM(category)) LIKE '%pool%'
                               OR LOWER(TRIM(category)) LIKE '%swim%') 
                            AND status = 'active' 
                            ORDER BY sort_order ASC, id DESC LIMIT 15");
    $pStmt->execute();
    while ($row = $pStmt->fetch()) {
        $cleanPath = ltrim($row['image_path'], '/\\');
        $fullPath1 = ROOT_PATH . '/' . $cleanPath;
        if (!empty($cleanPath) && file_exists($fullPath1)) {
            $poolGallerySlides[] = $row;
        }
    }
} catch (Exception $e) {}

$totalRoomCount = 0;
foreach ($rooms as $r) {
    $totalRoomCount += (int)($r['total_rooms'] ?? 1);
}
if ($totalRoomCount === 0) { $totalRoomCount = 19; }
$categoryCount = count($rooms) ?: 4;
?>

<section class="banner_area">
    <div class="booking_table d_flex align-items-center">
        <div class="overlay bg-parallax" data-stellar-ratio="0.9" data-stellar-vertical-offset="0" data-background=""></div>
        <div class="container">
            <div class="banner_content text-center" data-aos="zoom-in" data-aos-duration="1000">
                <h6 data-aos="fade-down" data-aos-delay="300">Experience Luxury & Nature</h6>
                <h2 data-aos="fade-up" data-aos-delay="500"><?php echo htmlspecialchars($site_settings['hero_title'] ?? (!empty($resort_name) ? (strpos($resort_name, 'Banquet') !== false ? "Welcome to $resort_name" : "Welcome to $resort_name & Banquet") : 'Welcome to Parijat Resort Bolpur & Banquet')); ?></h2>
                <p data-aos="fade-up" data-aos-delay="700"><?php echo nl2br(htmlspecialchars($site_settings['hero_desc'] ?? "A serene getaway in the heart of Bolpur.\nPerfectly blending modern luxury with natural tranquility.")); ?></p>
                <a href="#rooms" class="btn theme_btn button_hover" data-aos="fade-up" data-aos-delay="900">Explore Rooms</a>
            </div>
        </div>
    </div>

    <div class="hotel_booking_area position">
        <div class="container">
            <div class="hotel_booking_table">
                <div class="row align-items-center">
                    <div class="col-md-3">
                        <h2>Quick<br> Booking</h2>
                    </div>
                    <div class="col-md-9">
                        <div class="boking_table">
                            <?php
                            $qb_raw_wa = $site_settings['whatsapp_number'] ?? (defined('WHATSAPP_NUMBER') ? WHATSAPP_NUMBER : '+91 98309 09875');
                            $qb_wa_digits = preg_replace('/[^0-9]/', '', $qb_raw_wa);
                            if (strlen($qb_wa_digits) === 10) {
                                $qb_wa_digits = '91' . $qb_wa_digits;
                            }
                            ?>
                            <form id="quickBookingForm" action="<?php echo base_url('contact_process'); ?>" method="POST" data-wa="<?php echo $qb_wa_digits; ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="type" value="quick_booking">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="book_tabel_item">
                                            <div class="form-group">
                                                <div class='input-group date flatpickr-group' id='checkInGroup'>
                                                    <input type='text' id="quick_check_in" name="check_in" class="form-control flatpickr-input-custom" placeholder="Arrival Date" readonly="readonly" required/>
                                                    <span class="input-group-addon"><i class="fa fa-calendar"></i></span>
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <div class='input-group date flatpickr-group' id='checkOutGroup'>
                                                    <input type='text' id="quick_check_out" name="check_out" class="form-control flatpickr-input-custom" placeholder="Departure Date" readonly="readonly" required/>
                                                    <span class="input-group-addon"><i class="fa fa-calendar"></i></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="book_tabel_item">
                                            <div class="form-group" style="margin-bottom: 20px;">
                                                <input type="text" id="quick_name" name="name" class="form-control" placeholder="Your Name" required>
                                            </div>
                                            <div class="form-group">
                                                <input type="tel" id="quick_phone" name="phone" class="form-control" placeholder="Phone Number" required maxlength="15">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="book_tabel_item">
                                            <button type="submit" id="quickBookingBtn" class="book_now_btn button_hover w-100" style="border:none; border-radius: 5px; margin-top: 10px; padding: 10px 20px;">Request Call</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* High-Contrast Luxury Styling for Quick Booking Modal */
#quickBookingModal .modal-content {
    background: #ffffff !important;
    color: #1e293b !important;
    border-radius: 20px !important;
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.45) !important;
    border: none !important;
    overflow: hidden !important;
    font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
}
#quickBookingModal .modal-header {
    background: linear-gradient(135deg, #14532d 0%, #166534 100%) !important;
    padding: 22px 24px !important;
    border: none !important;
    position: relative !important;
}
#quickBookingModal .modal-title {
    color: #ffffff !important;
    font-size: 20px !important;
    font-weight: 700 !important;
    letter-spacing: -0.3px;
    margin: 0 !important;
}
#quickBookingModal .modal-subtitle {
    color: #dcfce7 !important;
    font-size: 13px !important;
    margin-top: 3px;
}
#quickBookingModal .modal-body {
    background: #ffffff !important;
    padding: 24px !important;
}
#quickBookingModal .qb-alert-box {
    background: #f0fdf4 !important;
    border: 1.5px solid #86efac !important;
    border-radius: 14px !important;
    padding: 16px 18px !important;
    margin-bottom: 20px !important;
}
#quickBookingModal .qb-alert-title {
    color: #14532d !important;
    font-size: 16px !important;
    font-weight: 700 !important;
    display: block !important;
    margin-bottom: 4px !important;
    text-transform: capitalize;
}
#quickBookingModal .qb-alert-text {
    color: #166534 !important;
    font-size: 13.5px !important;
    line-height: 1.5 !important;
    margin: 0 !important;
}
#quickBookingModal .qb-summary-box {
    background: #f8fafc !important;
    border: 1px solid #e2e8f0 !important;
    border-radius: 14px !important;
    padding: 16px 20px !important;
    margin-bottom: 20px !important;
}
#quickBookingModal .qb-summary-row {
    display: flex !important;
    justify-content: space-between !important;
    align-items: center !important;
}
#quickBookingModal .qb-summary-row:not(:last-child) {
    padding-bottom: 12px !important;
    margin-bottom: 12px !important;
    border-bottom: 1px solid #e2e8f0 !important;
}
#quickBookingModal .qb-label {
    color: #475569 !important;
    font-size: 14px !important;
    font-weight: 600 !important;
    display: flex !important;
    align-items: center !important;
}
#quickBookingModal .qb-value {
    color: #0f172a !important;
    font-size: 15px !important;
    font-weight: 700 !important;
}
#quickBookingModal .qb-wa-box {
    background: #f0fdf4 !important;
    border: 1.5px dashed #22c55e !important;
    border-radius: 14px !important;
    padding: 18px !important;
    text-align: center !important;
}
#quickBookingModal .qb-wa-heading {
    color: #15803d !important;
    font-size: 14.5px !important;
    font-weight: 700 !important;
    margin-bottom: 12px !important;
}
#quickBookingModal .qb-wa-btn {
    background: #25d366 !important;
    border: none !important;
    color: #ffffff !important;
    font-size: 16px !important;
    font-weight: 700 !important;
    padding: 13px 28px !important;
    border-radius: 50px !important;
    box-shadow: 0 6px 18px rgba(37, 211, 102, 0.4) !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    text-decoration: none !important;
    width: 100% !important;
    transition: all 0.25s ease !important;
}
#quickBookingModal .qb-wa-btn:hover {
    background: #1ebc59 !important;
    color: #ffffff !important;
    transform: translateY(-2px) !important;
    box-shadow: 0 8px 22px rgba(37, 211, 102, 0.5) !important;
}
#quickBookingModal .qb-wa-hint {
    color: #64748b !important;
    font-size: 12px !important;
    margin-top: 10px !important;
    margin-bottom: 0 !important;
}
#quickBookingModal .modal-footer {
    background: #f8fafc !important;
    border-top: 1px solid #e2e8f0 !important;
    padding: 12px 24px !important;
}
#quickBookingModal .qb-close-btn {
    background: #ffffff !important;
    border: 1.5px solid #cbd5e1 !important;
    color: #334155 !important;
    font-weight: 600 !important;
    font-size: 14px !important;
    border-radius: 30px !important;
    padding: 7px 24px !important;
    transition: all 0.2s ease !important;
}
#quickBookingModal .qb-close-btn:hover {
    background: #f1f5f9 !important;
    color: #0f172a !important;
    border-color: #94a3b8 !important;
}
</style>

<!-- Quick Booking Confirmation Modal for Client -->
<div class="modal fade" id="quickBookingModal" tabindex="-1" role="dialog" aria-labelledby="quickBookingModalLabel" aria-hidden="true" style="z-index: 99999;">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 500px;">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center w-100">
                    <div style="width: 46px; height: 46px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 14px; flex-shrink: 0;">
                        <i class="fa fa-whatsapp text-white" style="font-size: 26px;"></i>
                    </div>
                    <div>
                        <h4 class="modal-title" id="quickBookingModalLabel">Booking Request Prepared!</h4>
                        <div class="modal-subtitle">Parijat Resort Bolpur &bull; Front Desk</div>
                    </div>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="position: absolute; top: 18px; right: 20px; font-size: 26px; opacity: 0.9; text-shadow: none;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="qb-alert-box d-flex align-items-start">
                    <i class="fa fa-check-circle mr-3 mt-1" style="font-size: 24px; color: #16a34a; flex-shrink: 0;"></i>
                    <div>
                        <span class="qb-alert-title">Thank you, <span id="qbGuestName">Guest</span>!</span>
                        <p class="qb-alert-text">Your room booking request is ready. Click below to send your details directly to our WhatsApp reservations desk.</p>
                    </div>
                </div>

                <div class="qb-summary-box">
                    <div class="qb-summary-row">
                        <span class="qb-label"><i class="fa fa-calendar-check-o mr-2 text-success"></i>Stay Dates:</span>
                        <span class="qb-value" id="qbDates">--</span>
                    </div>
                    <div class="qb-summary-row">
                        <span class="qb-label"><i class="fa fa-phone mr-2 text-success"></i>Contact Mobile:</span>
                        <span class="qb-value" id="qbPhone">--</span>
                    </div>
                </div>

                <div class="qb-wa-box">
                    <div class="qb-wa-heading"><i class="fa fa-whatsapp text-success mr-1"></i> Send this enquiry directly on WhatsApp:</div>
                    <a href="#" target="_blank" id="qbWaBtn" class="qb-wa-btn">
                        <i class="fa fa-whatsapp mr-2 fa-lg"></i> Open WhatsApp Now
                    </a>
                    <p class="qb-wa-hint">WhatsApp connects directly to +91 98309 09875</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn qb-close-btn" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<section class="about_history_area section_gap">
    <div class="container">
        <div class="row align-items-stretch">
            <div class="col-lg-6 col-md-12 mb-4 mb-lg-0 d-flex" data-aos="fade-right">
                <div class="about_content p-5 glass-card d-flex flex-column justify-content-center h-100 w-100">
                    <h2 class="title text-white font-weight-bold mb-4" style="line-height: 1.3;">About Us <br>A Heaven of Peace</h2>
                    <p class="text-white mb-4" style="font-size: 1.05rem; line-height: 1.7;">Escape the hustle and bustle of city life. Parijat Resort offers an eco-friendly environment filled with lush greenery, providing you the ultimate comfort and relaxation. Whether it's a family vacation or a corporate retreat, we have everything you need.</p>
                    <div>
                        <a href="<?php echo base_url('contact'); ?>" class="btn theme_btn button_hover font-weight-bold px-4 py-2 rounded-pill shadow">Contact Us</a>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 col-md-12 d-flex" data-aos="fade-left" data-aos-delay="200">
                <div class="glass-card p-3 w-100 h-100 d-flex align-items-center justify-content-center">
                    <?php if (!empty($aboutSlides)): ?>
                    <div id="aboutResortCarousel" class="carousel slide carousel-fade w-100 h-100" data-ride="carousel" data-interval="3500" data-pause="false" style="border-radius: 12px; overflow: hidden; min-height: 380px;">
                        <?php if (count($aboutSlides) > 1): ?>
                        <ol class="carousel-indicators" style="margin-bottom: 15px;">
                            <?php foreach ($aboutSlides as $sIdx => $slide): ?>
                                <li data-target="#aboutResortCarousel" data-slide-to="<?php echo $sIdx; ?>" class="<?php echo $sIdx === 0 ? 'active' : ''; ?>"></li>
                            <?php endforeach; ?>
                        </ol>
                        <?php endif; ?>
                        <div class="carousel-inner h-100" style="border-radius: 12px; min-height: 380px;">
                            <?php foreach ($aboutSlides as $sIdx => $slide): ?>
                                <div class="carousel-item <?php echo $sIdx === 0 ? 'active' : ''; ?> h-100">
                                    <img class="d-block w-100 h-100" src="<?php echo base_url(htmlspecialchars($slide['image_path'])); ?>" alt="<?php echo htmlspecialchars($slide['caption'] ?? 'Parijat Resort Bolpur'); ?>" style="object-fit: cover; min-height: 380px; max-height: 440px;">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if (count($aboutSlides) > 1): ?>
                        <a class="carousel-control-prev" href="#aboutResortCarousel" role="button" data-slide="prev" style="width: 12%; opacity: 0.85;">
                            <span class="carousel-control-prev-icon" aria-hidden="true" style="background-color: rgba(0,0,0,0.5); border-radius: 50%; padding: 18px;"></span>
                            <span class="sr-only">Previous</span>
                        </a>
                        <a class="carousel-control-next" href="#aboutResortCarousel" role="button" data-slide="next" style="width: 12%; opacity: 0.85;">
                            <span class="carousel-control-next-icon" aria-hidden="true" style="background-color: rgba(0,0,0,0.5); border-radius: 50%; padding: 18px;"></span>
                            <span class="sr-only">Next</span>
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <div class="w-100 h-100 d-flex flex-column align-items-center justify-content-center text-center p-4" style="min-height: 380px; border-radius: 12px; background: rgba(0,0,0,0.25);">
                        <i class="fa fa-picture-o fa-3x text-warning mb-3"></i>
                        <h5 class="text-white font-weight-bold">Moments at Parijat Resort</h5>
                        <p class="text-white-50 small mb-3" style="max-width: 320px;">Photos added through the admin gallery panel will appear here automatically.</p>
                        <a href="<?php echo base_url('gallery'); ?>" class="btn btn-sm btn-outline-warning rounded-pill px-3 font-weight-bold">View Gallery</a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="rooms" class="accomodation_area section_gap bg-light">
    <div class="container">
        <div class="section_title text-center mb-5" data-aos="fade-up">
            <span class="text-uppercase text-warning font-weight-bold letter-spacing-1">Stay with Luxury & Serenity</span>
            <h2 class="title_color mt-2">Resort Rooms & Cottages</h2>
            <p><?php echo $totalRoomCount; ?> thoughtfully crafted units across <?php echo $categoryCount; ?> distinct categories. All rooms feature private balconies and convertible AC / Non-AC comfort.</p>
        </div>
        
        <div class="row">
            <?php if (!empty($rooms)): ?>
                <?php 
                $roomIndex = 0;
                $delay = 100;
                foreach (array_slice($rooms, 0, 2) as $room): 
                    $facilitiesList = !empty($room['facilities']) ? explode(',', $room['facilities']) : [];
                ?>
                <div class="col-lg-6 col-md-12 mb-5" data-aos="fade-up" data-aos-delay="<?php echo $delay; ?>">
                    <div class="card h-100 border-0 shadow rounded-lg overflow-hidden" style="transition: all 0.3s ease;">
                        <div class="position-relative" style="height: 280px; overflow: hidden; border-radius: 12px 12px 0 0;">
                            <?php 
                                // Fetch dynamic images for this room, keeping only files that exist on disk
                                $stmt_imgs = $pdo->prepare("SELECT image_path, alt_text FROM room_images WHERE category_id = ? AND status = 'active' ORDER BY sort_order ASC, id ASC");
                                $stmt_imgs->execute([$room['id']]);
                                $room_images_list = array_values(array_filter($stmt_imgs->fetchAll(), function ($img) {
                                    $rel = ltrim($img['image_path'] ?? '', '/\\');
                                    return $rel !== '' && file_exists(ROOT_PATH . '/' . $rel);
                                }));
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

                                $carousel_id = "homeRoomCarousel" . $room['id'];
                                
                                if (count($room_images_list) > 1):
                            ?>
                                <!-- Dynamic Image Slider -->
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
                                        <i class="fa fa-key mr-1"></i> <?php echo $room['total_rooms']; ?> Rooms Available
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
                                    if (empty($room['has_balcony']) && stripos($facTrim, 'balcony') !== false) {
                                        continue;
                                    }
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

                            <!-- Pricing & Action -->
                            <div class="pt-3 border-top d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="d-block text-muted small">Standard Plan:</span>
                                    <?php if (!empty($room['rate_ac']) && $room['rate_ac'] > 0): ?>
                                        <span class="text-warning font-weight-bold" style="font-size: 1.15rem;">
                                            &#8377;<?php echo number_format($room['rate_ac'], 0); ?>
                                            <small class="text-muted" style="font-size: 0.75rem;">/ night (AC)</small>
                                        </span>
                                        <?php if (!empty($room['rate_non_ac']) && $room['rate_non_ac'] > 0): ?>
                                            <small class="text-muted d-block">&#8377;<?php echo number_format($room['rate_non_ac'], 0); ?> / night (Non-AC)</small>
                                        <?php endif; ?>
                                    <?php elseif (!empty($room['rate_non_ac']) && $room['rate_non_ac'] > 0): ?>
                                        <span class="text-warning font-weight-bold" style="font-size: 1.15rem;">
                                            &#8377;<?php echo number_format($room['rate_non_ac'], 0); ?>
                                            <small class="text-muted" style="font-size: 0.75rem;">/ night (Non-AC)</small>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-warning font-weight-bold" style="font-size: 1.15rem;">
                                            <i class="fa fa-tag mr-1"></i> Tariff on Request
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <a href="<?php echo base_url('booking?category=' . $room['id']); ?>" class="btn theme_btn button_hover font-weight-bold px-4 py-2 rounded-pill shadow-sm">
                                        Book This Room
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php 
                    $delay += 200;
                endforeach; 
                ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <div class="card p-5 border-0 shadow-sm rounded-lg bg-white">
                        <i class="fa fa-bed fa-3x text-muted mb-3"></i>
                        <h4 class="font-weight-bold text-dark">Rooms Updating Soon</h4>
                        <p class="text-muted mb-0">Our room categories and cottages are being updated by resort management. Please contact us directly for bookings.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="text-center mt-4" data-aos="fade-up" data-aos-delay="200">
            <a href="<?php echo base_url('accommodation'); ?>" class="btn theme_btn button_hover font-weight-bold px-4 py-2 rounded-pill shadow">
                View All Categories
            </a>
        </div>
    </div>
</section>

<section class="facilities_area section_gap" style="position: relative; overflow: hidden;">
    <div class="overlay bg-parallax" data-stellar-ratio="0.8" data-stellar-vertical-offset="0" data-background="" style="background: linear-gradient(rgba(4, 9, 30, 0.55), rgba(4, 9, 30, 0.55)), url('image/pool_bg.jpg?v=<?php echo time(); ?>') no-repeat scroll center center / cover !important; opacity: 1;"></div>
    <div class="container">
        <div class="section_title text-center" data-aos="fade-up">
            <h2 class="title_w">Resort Facilities</h2>
            <p>Everything you need for a perfect stay</p>
        </div>
        <div class="row mb_30">
            <?php if (!empty($amenities)): ?>
                <?php 
                $f_delay = 100;
                foreach ($amenities as $amenity): 
                ?>
                <div class="col-lg-4 col-md-6 mb-4" data-aos="zoom-in" data-aos-delay="<?php echo $f_delay; ?>">
                    <div class="facilities_item glass-card text-center p-4 h-100">
                        <?php 
                        $rawIcon = trim($amenity['icon_class'] ?? '');
                        if (!empty($rawIcon)) {
                            // Strip any duplicate "bi " or "fa " prefix
                            $clean = preg_replace('/^(bi\s+|fa\s+|fas\s+|far\s+)+/i', '', $rawIcon);
                            $clean = trim($clean);

                            if (stripos($clean, 'fa-') === 0) {
                                echo '<i class="fa ' . htmlspecialchars($clean) . ' text-info mb-3 d-inline-block" style="font-size: 2.8rem; line-height: 1;"></i>';
                            } else {
                                if (stripos($clean, 'bi-') !== 0) {
                                    $clean = 'bi-' . $clean;
                                }
                                echo '<i class="bi ' . htmlspecialchars($clean) . ' text-info mb-3 d-inline-block" style="font-size: 2.8rem; line-height: 1;"></i>';
                            }
                        } else {
                            echo '<i class="bi bi-star text-info mb-3 d-inline-block" style="font-size: 2.8rem; line-height: 1;"></i>';
                        }
                        ?>
                        <h5 class="text-white font-weight-bold mb-2">
                            <?php echo htmlspecialchars($amenity['name']); ?>
                        </h5>
                        <p class="text-white small mb-0"><?php echo htmlspecialchars($amenity['description']); ?></p>
                    </div>
                </div>
                <?php 
                    $f_delay += 100;
                endforeach; 
                ?>
            <?php else: ?>
                <div class="col-12 text-center py-4">
                    <div class="facilities_item glass-card text-center p-4">
                        <i class="fa fa-star-o fa-3x text-warning mb-3"></i>
                        <h5 class="text-white font-weight-bold mb-2">Amenities &amp; Facilities</h5>
                        <p class="text-white small mb-0">Swimming Pool &bull; Multi-Cuisine Restaurant &bull; Banquet Hall &bull; AC Cottages &bull; Lush Green Lawns &bull; Free Wi-Fi</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section id="experiences" class="section_gap bg-light">
    <style>
        .experience-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .experience-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(0,0,0,0.12) !important;
        }
        .experience-img-container {
            position: relative;
            height: 220px;
            width: 100%;
            overflow: hidden;
            background-color: #1e1e1e;
        }
        .experience-img-container .carousel,
        .experience-img-container .carousel-inner,
        .experience-img-container .carousel-item {
            height: 100%;
            width: 100%;
        }
        .experience-img-container .carousel-item img,
        .experience-img-container > img {
            width: 100%;
            height: 220px;
            object-fit: cover;
            display: block;
        }
        .experience-img-container .carousel-indicators {
            bottom: 8px;
            margin-bottom: 0;
            z-index: 10;
        }
        .experience-img-container .carousel-indicators li {
            width: 18px;
            height: 3px;
            border-radius: 2px;
            background-color: rgba(255, 255, 255, 0.55);
            margin: 0 2px;
            border: none;
            transition: all 0.3s ease;
        }
        .experience-img-container .carousel-indicators li.active {
            background-color: #ffffff;
            width: 26px;
        }
        .experience-img-container .carousel-control-prev,
        .experience-img-container .carousel-control-next {
            width: 38px;
            height: 38px;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(0, 0, 0, 0.45);
            border-radius: 50%;
            opacity: 0.75;
            z-index: 12;
            transition: all 0.25s ease;
        }
        .experience-img-container .carousel-control-prev {
            left: 10px;
        }
        .experience-img-container .carousel-control-next {
            right: 10px;
        }
        .experience-img-container:hover .carousel-control-prev,
        .experience-img-container:hover .carousel-control-next {
            opacity: 1;
            background: rgba(0, 0, 0, 0.75);
        }
        .experience-img-container .carousel-control-prev-icon,
        .experience-img-container .carousel-control-next-icon {
            width: 16px;
            height: 16px;
        }
    </style>
    <div class="container">
        <div class="section_title text-center mb-5" data-aos="fade-up">
            <span class="badge badge-pill badge-warning text-dark font-weight-bold px-3 py-1 text-uppercase mb-2" style="font-size: 0.8rem; letter-spacing: 1px;">
                <i class="fa fa-star mr-1"></i> Signature Experiences
            </span>
            <h2 class="title_color font-weight-bold mt-2">Dine, Celebrate & Unwind</h2>
        </div>
        
        <div class="row align-items-stretch">
            <!-- Dining: Labanya's Heshel Ghar (Dining & Food Gallery Category) -->
            <div class="col-lg-4 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="100">
                <div class="card h-100 border-0 shadow-sm rounded-lg overflow-hidden experience-card">
                    <div class="experience-img-container">
                        <?php if (count($diningGallerySlides) > 1): ?>
                            <div id="diningExpCarousel" class="carousel slide h-100" data-ride="carousel" data-interval="3000" data-pause="false">
                                <ol class="carousel-indicators">
                                    <?php foreach ($diningGallerySlides as $idx => $slide): ?>
                                        <li data-target="#diningExpCarousel" data-slide-to="<?php echo $idx; ?>" class="<?php echo $idx === 0 ? 'active' : ''; ?>"></li>
                                    <?php endforeach; ?>
                                </ol>
                                <div class="carousel-inner">
                                    <?php foreach ($diningGallerySlides as $idx => $slide): ?>
                                        <div class="carousel-item <?php echo $idx === 0 ? 'active' : ''; ?>">
                                            <img src="<?php echo base_url(htmlspecialchars($slide['image_path'])); ?>" alt="<?php echo htmlspecialchars($slide['caption'] ?: 'Labanya\'s Heshel Ghar'); ?>" loading="lazy">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <a class="carousel-control-prev" href="#diningExpCarousel" role="button" data-slide="prev">
                                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                    <span class="sr-only">Previous</span>
                                </a>
                                <a class="carousel-control-next" href="#diningExpCarousel" role="button" data-slide="next">
                                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                    <span class="sr-only">Next</span>
                                </a>
                            </div>
                        <?php elseif (count($diningGallerySlides) === 1): ?>
                            <img src="<?php echo base_url(htmlspecialchars($diningGallerySlides[0]['image_path'])); ?>" alt="<?php echo htmlspecialchars($diningGallerySlides[0]['caption'] ?: 'Labanya\'s Heshel Ghar'); ?>" loading="lazy">
                        <?php else: ?>
                            <img src="<?php echo base_url(htmlspecialchars($dining_cover)); ?>" alt="Labanya's Heshel Ghar" loading="lazy">
                        <?php endif; ?>
                    </div>
                    <div class="card-body text-center p-4 d-flex flex-column justify-content-between">
                        <div>
                            <h4 class="font-weight-bold mb-3">Labanya's Heshel Ghar</h4>
                            <p class="text-muted small">Experience authentic Bengali thalis, sizzling Chinese woks, and mouth-watering Roll, Kebab selections crafted by expert chefs.</p>
                        </div>
                        <a href="<?php echo base_url('dining'); ?>" class="btn btn-outline-warning rounded-pill mt-3 font-weight-bold">Explore Menu</a>
                    </div>
                </div>
            </div>

            <!-- Banquet: Parijat AC Banquet & Conference Hall (Banquet & Events Gallery Category) -->
            <div class="col-lg-4 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="250">
                <div class="card h-100 border-0 shadow-sm rounded-lg overflow-hidden experience-card">
                    <div class="experience-img-container">
                        <?php if (count($banquetGallerySlides) > 1): ?>
                            <div id="banquetExpCarousel" class="carousel slide h-100" data-ride="carousel" data-interval="3000" data-pause="false">
                                <ol class="carousel-indicators">
                                    <?php foreach ($banquetGallerySlides as $idx => $slide): ?>
                                        <li data-target="#banquetExpCarousel" data-slide-to="<?php echo $idx; ?>" class="<?php echo $idx === 0 ? 'active' : ''; ?>"></li>
                                    <?php endforeach; ?>
                                </ol>
                                <div class="carousel-inner">
                                    <?php foreach ($banquetGallerySlides as $idx => $slide): ?>
                                        <div class="carousel-item <?php echo $idx === 0 ? 'active' : ''; ?>">
                                            <img src="<?php echo base_url(htmlspecialchars($slide['image_path'])); ?>" alt="<?php echo htmlspecialchars($slide['caption'] ?: 'Parijat AC Banquet'); ?>" loading="lazy">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <a class="carousel-control-prev" href="#banquetExpCarousel" role="button" data-slide="prev">
                                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                    <span class="sr-only">Previous</span>
                                </a>
                                <a class="carousel-control-next" href="#banquetExpCarousel" role="button" data-slide="next">
                                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                    <span class="sr-only">Next</span>
                                </a>
                            </div>
                        <?php elseif (count($banquetGallerySlides) === 1): ?>
                            <img src="<?php echo base_url(htmlspecialchars($banquetGallerySlides[0]['image_path'])); ?>" alt="<?php echo htmlspecialchars($banquetGallerySlides[0]['caption'] ?: 'Banquet Hall'); ?>" loading="lazy">
                        <?php else: ?>
                            <img src="<?php echo base_url(htmlspecialchars($banquet_cover)); ?>" alt="Banquet Hall" loading="lazy">
                        <?php endif; ?>
                    </div>
                    <div class="card-body text-center p-4 d-flex flex-column justify-content-between">
                        <div>
                            <h4 class="font-weight-bold mb-3">Parijat AC Banquet &amp; Conference Hall</h4>
                            <p class="text-muted small">Host your dream wedding, corporate event, or family gathering in our spacious fully AC banquet hall and open lawns.</p>
                        </div>
                        <a href="<?php echo base_url('banquet'); ?>" class="btn btn-outline-warning rounded-pill mt-3 font-weight-bold">Plan Event</a>
                    </div>
                </div>
            </div>

            <!-- Swimming Pool & Gardens (Swimming Pool Gallery Category) -->
            <div class="col-lg-4 col-md-6 mb-4 mx-auto" data-aos="fade-up" data-aos-delay="400">
                <div class="card h-100 border-0 shadow-sm rounded-lg overflow-hidden experience-card">
                    <div class="experience-img-container">
                        <?php if (count($poolGallerySlides) > 1): ?>
                            <div id="poolExpCarousel" class="carousel slide h-100" data-ride="carousel" data-interval="3000" data-pause="false">
                                <ol class="carousel-indicators">
                                    <?php foreach ($poolGallerySlides as $idx => $slide): ?>
                                        <li data-target="#poolExpCarousel" data-slide-to="<?php echo $idx; ?>" class="<?php echo $idx === 0 ? 'active' : ''; ?>"></li>
                                    <?php endforeach; ?>
                                </ol>
                                <div class="carousel-inner">
                                    <?php foreach ($poolGallerySlides as $idx => $slide): ?>
                                        <div class="carousel-item <?php echo $idx === 0 ? 'active' : ''; ?>">
                                            <img src="<?php echo base_url(htmlspecialchars($slide['image_path'])); ?>" alt="<?php echo htmlspecialchars($slide['caption'] ?: 'Swimming Pool & Gardens'); ?>" loading="lazy">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <a class="carousel-control-prev" href="#poolExpCarousel" role="button" data-slide="prev">
                                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                    <span class="sr-only">Previous</span>
                                </a>
                                <a class="carousel-control-next" href="#poolExpCarousel" role="button" data-slide="next">
                                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                    <span class="sr-only">Next</span>
                                </a>
                            </div>
                        <?php elseif (count($poolGallerySlides) === 1): ?>
                            <img src="<?php echo base_url(htmlspecialchars($poolGallerySlides[0]['image_path'])); ?>" alt="<?php echo htmlspecialchars($poolGallerySlides[0]['caption'] ?: 'Swimming Pool'); ?>" loading="lazy">
                        <?php else: ?>
                            <img src="<?php echo base_url(htmlspecialchars($pool_cover)); ?>" alt="Swimming Pool" loading="lazy">
                        <?php endif; ?>
                    </div>
                    <div class="card-body text-center p-4 d-flex flex-column justify-content-between">
                        <div>
                            <h4 class="font-weight-bold mb-3">Swimming Pool &amp; Gardens</h4>
                            <p class="text-muted small">Take a refreshing dip in our crystal clear pool or stroll through our manicured gardens to reconnect with nature.</p>
                        </div>
                        <a href="<?php echo base_url('gallery'); ?>" class="btn btn-outline-warning rounded-pill mt-3 font-weight-bold">View Gallery</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="gallery" class="gallery_area section_gap">
    <div class="container">
        <div class="section_title text-center mb-5">
            <span class="badge badge-pill badge-warning text-dark font-weight-bold px-3 py-1 text-uppercase mb-2" style="font-size: 0.8rem; letter-spacing: 1px;">
                <i class="fa fa-camera mr-1"></i> Visual Tour
            </span>
            <h2 class="title_color font-weight-bold mt-2">Glimpses of Paradise</h2>
        </div>
        <div class="row imageGallery1" id="gallery">
            <?php if (!empty($homeGallery)): ?>
                <?php foreach ($homeGallery as $img): ?>
                <div class="col-lg-3 col-md-6 mb-4 gallery_item">
                    <div class="gallery_img rounded shadow-sm overflow-hidden" style="height: 200px;">
                        <img src="<?php echo base_url(htmlspecialchars($img['image_path'])); ?>" alt="<?php echo htmlspecialchars($img['caption'] ?? 'Parijat Resort Gallery'); ?>" loading="lazy" decoding="async" class="w-100 h-100" style="object-fit:cover; transition: transform 0.4s;">
                        <div class="hover">
                            <a class="light" href="<?php echo base_url(htmlspecialchars($img['image_path'])); ?>"><i class="fa fa-expand"></i></a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-4">
                    <p class="text-white-50 small mb-0">Gallery photos will appear here as they are uploaded in the admin panel.</p>
                </div>
            <?php endif; ?>
        </div>
        <div class="text-center mt-4">
            <a href="<?php echo base_url('gallery'); ?>" class="btn theme_btn button_hover font-weight-bold px-4 py-2">
                <i class="fa fa-picture-o mr-2"></i> View Full Gallery
            </a>
        </div>
    </div>
</section>

<style>
.glass-card {
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 16px;
    box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease, background 0.3s ease;
    text-shadow: 1px 1px 3px rgba(0,0,0,0.4);
}
.glass-card:hover {
    transform: translateY(-5px);
    background: rgba(255, 255, 255, 0.2);
}
</style>
<section class="glass_section section_gap" style="position: relative;">
    <div style="position: absolute; top:0; left:0; width:100%; height:100%; background: url('image/pool_bg.jpg?v=<?php echo time(); ?>') no-repeat center center/cover; z-index: 1;"></div>
    <div style="position: absolute; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.55); z-index: 2;"></div>
    
    <div class="container" style="position: relative; z-index: 3;">
        <div class="text-center mb-5" data-aos="zoom-in">
            <h2 class="text-white font-weight-bold mb-3" style="font-size: 2.5rem; text-shadow: 2px 2px 5px rgba(0,0,0,0.5);">Why Choose Parijat Resort?</h2>
            <p class="text-white" style="font-size: 1.1rem; text-shadow: 1px 1px 3px rgba(0,0,0,0.5);">Discover the perfect blend of modern luxury and serene nature.</p>
        </div>
        
        <div class="row justify-content-center">
            <!-- Feature 1 -->
            <div class="col-lg-3 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="100">
                <div class="glass-card text-center p-4 h-100">
                    <i class="fa fa-leaf fa-3x text-success mb-3"></i>
                    <h5 class="text-white font-weight-bold mb-2">Nature's Lap</h5>
                    <p class="text-white small mb-0">Surrounded by lush green gardens and a peaceful environment.</p>
                </div>
            </div>
            
            <!-- Feature 2 -->
            <div class="col-lg-3 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="200">
                <div class="glass-card text-center p-4 h-100">
                    <i class="fa fa-bed fa-3x text-info mb-3"></i>
                    <h5 class="text-white font-weight-bold mb-2">Luxury Rooms</h5>
                    <p class="text-white small mb-0"><?php echo $totalRoomCount; ?> Premium AC &amp; Non-AC convertible spacious rooms.</p>
                </div>
            </div>
            
            <!-- Feature 3 -->
            <div class="col-lg-3 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="300">
                <div class="glass-card text-center p-4 h-100">
                    <i class="fa fa-glass fa-3x text-warning mb-3"></i>
                    <h5 class="text-white font-weight-bold mb-2">Event Spaces</h5>
                    <p class="text-white small mb-0">Grand Banquet Hall &amp; open lawns for your celebrations.</p>
                </div>
            </div>
            
            <!-- Feature 4 -->
            <div class="col-lg-3 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="400">
                <div class="glass-card text-center p-4 h-100">
                    <i class="fa fa-cutlery fa-3x text-danger mb-3"></i>
                    <h5 class="text-white font-weight-bold mb-2">Fine Dining</h5>
                    <p class="text-white small mb-0">Authentic Bengali, Chinese &amp; Roll, Kebab.</p>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-4" data-aos="zoom-in" data-aos-delay="900">
            <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $site_settings['whatsapp_number'] ?? ''); ?>" target="_blank" class="btn btn-success font-weight-bold px-4 py-2 rounded-pill shadow-lg">
                <i class="fa fa-whatsapp mr-2"></i> Chat with Us
            </a>
        </div>
    </div>
</section>

<section class="testimonial_area section_gap bg-light">
    <div class="container">
        <div class="section_title text-center mb-5">
            <span class="badge badge-pill badge-warning text-dark font-weight-bold px-3 py-1 text-uppercase mb-2" style="font-size: 0.8rem; letter-spacing: 1px;">
                <i class="fa fa-heart mr-1"></i> Guest Experiences
            </span>
            <h2 class="title_color font-weight-bold mt-2">What Our Guests Say</h2>
        </div>
        <div class="row">
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card border-0 shadow-sm rounded-lg p-4 h-100 bg-white" style="border-top: 4px solid #2e7d32 !important;">
                    <div class="d-flex mb-3 text-warning">
                        <i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i>
                    </div>
                    <p class="text-muted font-italic mb-4">"A perfect weekend getaway! The resort is beautifully maintained, and the pool area is so relaxing. The Bengali cuisine at the restaurant was absolutely delicious."</p>
                    <div class="d-flex align-items-center mt-auto">
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center font-weight-bold mr-3" style="width: 45px; height: 45px; font-size: 1.2rem;">S</div>
                        <div>
                            <h6 class="mb-0 font-weight-bold text-dark">Saurav Mukhopadhyay</h6>
                            <small class="text-muted">Kolkata</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card border-0 shadow-sm rounded-lg p-4 h-100 bg-white" style="border-top: 4px solid #2e7d32 !important;">
                    <div class="d-flex mb-3 text-warning">
                        <i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i>
                    </div>
                    <p class="text-muted font-italic mb-4">"We booked the banquet for a family function. The management was incredibly supportive, and the catering was top-notch. Highly recommended for events!"</p>
                    <div class="d-flex align-items-center mt-auto">
                        <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center font-weight-bold mr-3" style="width: 45px; height: 45px; font-size: 1.2rem;">P</div>
                        <div>
                            <h6 class="mb-0 font-weight-bold text-dark">Priya Banerjee</h6>
                            <small class="text-muted">Burdwan</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-12 mb-4">
                <div class="card border-0 shadow-sm rounded-lg p-4 h-100 bg-white" style="border-top: 4px solid #2e7d32 !important;">
                    <div class="d-flex mb-3 text-warning">
                        <i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star-half-o"></i>
                    </div>
                    <p class="text-muted font-italic mb-4">"Very peaceful environment near Shantiniketan. The rooms are spacious with nice balconies. Great place to unplug from city life."</p>
                    <div class="d-flex align-items-center mt-auto">
                        <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center font-weight-bold mr-3" style="width: 45px; height: 45px; font-size: 1.2rem;">A</div>
                        <div>
                            <h6 class="mb-0 font-weight-bold text-dark">Anirban Roy</h6>
                            <small class="text-muted">Durgapur</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section_gap bg-dark text-white text-center py-5">
    <div class="container">
        <h3 class="mb-2 text-white font-weight-bold">Resort Rules &amp; Regulations</h3>
        <p class="mb-4 text-white-50" style="max-width: 650px; margin: 0 auto;">
            Please review our resort guidelines regarding check-in (<?php echo htmlspecialchars($site_settings['check_in_time'] ?? '12:30 PM'); ?>), check-out (<?php echo htmlspecialchars($site_settings['check_out_time'] ?? '11:00 AM'); ?>), dining schedules, swimming pool etiquette, and cancellation terms.
        </p>
        <a href="<?php echo base_url('rules'); ?>" class="btn theme_btn button_hover font-weight-bold shadow px-4 py-2 text-wrap d-block d-md-inline-block" style="white-space: normal; line-height: 1.5;">
            <i class="fa fa-book mr-2"></i>View Dedicated Rules &amp; Regulations Page
        </a>
    </div>
</section>

<div class="whatsapp-cta" style="position:fixed; bottom:20px; right:20px; z-index:9999;">
    <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $site_settings['whatsapp_number'] ?? ''); ?>" target="_blank" class="d-flex align-items-center bg-success text-white px-3 py-2 rounded-pill shadow text-decoration-none">
        <i class="fa fa-whatsapp fa-2x mr-2"></i>
        <strong>Chat with Us</strong>
    </a>
</div>

<style>
.whatsapp-cta a:hover {
    background-color: #218838 !important;
    transform: scale(1.05);
    transition: all 0.3s;
}
</style>

<script>
document.addEventListener("DOMContentLoaded", function() {
    if (typeof flatpickr !== 'undefined') {
        var checkOutPicker = flatpickr("#quick_check_out", {
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "d M Y",
            minDate: new Date().fp_incr(1),
            defaultDate: new Date().fp_incr(1),
            disableMobile: "true"
        });

        var checkInPicker = flatpickr("#quick_check_in", {
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "d M Y",
            minDate: "today",
            defaultDate: "today",
            disableMobile: "true",
            onChange: function(selectedDates, dateStr, instance) {
                if (selectedDates.length > 0) {
                    var nextDay = new Date(selectedDates[0]);
                    nextDay.setDate(nextDay.getDate() + 1);
                    checkOutPicker.set("minDate", nextDay);
                    if (!checkOutPicker.selectedDates[0] || checkOutPicker.selectedDates[0] <= selectedDates[0]) {
                        checkOutPicker.setDate(nextDay);
                    }
                }
            }
        });

        // Make addon icons trigger calendar opening
        var checkInAddon = document.querySelector("#checkInGroup .input-group-addon");
        if (checkInAddon) {
            checkInAddon.addEventListener("click", function() {
                checkInPicker.open();
            });
        }
        var checkOutAddon = document.querySelector("#checkOutGroup .input-group-addon");
        if (checkOutAddon) {
            checkOutAddon.addEventListener("click", function() {
                checkOutPicker.open();
            });
        }
    }

    // Quick Booking Form - Send WhatsApp directly without database storage
    var qbForm = document.getElementById("quickBookingForm");
    if (qbForm) {
        qbForm.addEventListener("submit", function(e) {
            e.preventDefault();

            var nameInput = document.getElementById("quick_name");
            var phoneInput = document.getElementById("quick_phone");
            var checkInInput = document.getElementById("quick_check_in");
            var checkOutInput = document.getElementById("quick_check_out");

            var name = nameInput ? nameInput.value.trim() : "";
            var phone = phoneInput ? phoneInput.value.trim() : "";
            var checkIn = checkInInput ? checkInInput.value.trim() : "";
            var checkOut = checkOutInput ? checkOutInput.value.trim() : "";

            if (!name || !phone) {
                alert("Please fill in your name and phone number.");
                if (!name && nameInput) nameInput.focus();
                else if (phoneInput) phoneInput.focus();
                return;
            }

            var cleanPhone = phone.replace(/[^0-9]/g, "");
            if (cleanPhone.length < 10) {
                alert("Please provide a valid 10-digit mobile number.");
                if (phoneInput) phoneInput.focus();
                return;
            }

            // Get formatted date strings from Flatpickr altInput or default
            var inDateStr = (typeof checkInPicker !== 'undefined' && checkInPicker && checkInPicker.altInput) 
                            ? checkInPicker.altInput.value 
                            : (checkIn || "Upcoming Stay");
            var outDateStr = (typeof checkOutPicker !== 'undefined' && checkOutPicker && checkOutPicker.altInput) 
                            ? checkOutPicker.altInput.value 
                            : (checkOut || "");

            var displayDates = outDateStr ? (inDateStr + " → " + outDateStr) : inDateStr;

            // Target Resort WhatsApp Number (Default: 919830909875)
            var resortWa = qbForm.getAttribute("data-wa") || "919830909875";

            // Build Formatted WhatsApp Message
            var waMessage = "*New Quick Booking Enquiry*\n\n"
                          + "*Name:* " + name + "\n"
                          + "*Mobile:* " + phone + "\n"
                          + "*Check-in:* " + inDateStr + "\n"
                          + "*Check-out:* " + (outDateStr || inDateStr) + "\n"
                          + "*Source:* Homepage Quick Booking";

            var waUrl = "https://api.whatsapp.com/send?phone=" + resortWa + "&text=" + encodeURIComponent(waMessage);

            // 1. Immediately open WhatsApp in new tab (synchronous in click event prevents popup blockers)
            window.open(waUrl, "_blank");

            // 2. Show confirmation message to client on screen
            var guestNameEl = document.getElementById("qbGuestName");
            if (guestNameEl) guestNameEl.textContent = name;

            var datesEl = document.getElementById("qbDates");
            if (datesEl) datesEl.textContent = displayDates;

            var phoneEl = document.getElementById("qbPhone");
            if (phoneEl) phoneEl.textContent = phone;

            var waBtn = document.getElementById("qbWaBtn");
            if (waBtn) waBtn.href = waUrl;

            if (typeof $ !== 'undefined' && typeof $('#quickBookingModal').modal === 'function') {
                $('#quickBookingModal').modal('show');
            } else {
                var modalEl = document.getElementById('quickBookingModal');
                if (modalEl) {
                    modalEl.style.display = 'block';
                    modalEl.classList.add('show');
                }
            }

            // Reset inputs
            if (nameInput) nameInput.value = "";
            if (phoneInput) phoneInput.value = "";
        });
    }

    // Modal dismiss fallback handler
    document.querySelectorAll('#quickBookingModal [data-dismiss="modal"]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (typeof $ !== 'undefined' && typeof $('#quickBookingModal').modal === 'function') {
                $('#quickBookingModal').modal('hide');
            } else {
                var modalEl = document.getElementById('quickBookingModal');
                if (modalEl) {
                    modalEl.style.display = 'none';
                    modalEl.classList.remove('show');
                }
            }
        });
    });
});
</script>

<?php require_once ROOT_PATH . '/views/layouts/footer.php'; ?>





