<?php
$page_title = "AC Banquet & Conference Hall | Parijat Resort Bolpur";
$current_page = "banquet";
$meta_description = "Spacious AC banquet hall and lawn for weddings and corporate gatherings in Shantiniketan Bolpur.";
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 3));
if (!isset($pdo)) {
    require_once ROOT_PATH . '/includes/config.php';
}
require_once ROOT_PATH . '/views/layouts/header.php';

// Fetch Banquet Details dynamically from database
$allBanquetsStmt = $pdo->query("SELECT * FROM banquet_details WHERE status = 'active' ORDER BY id ASC");
$allBanquets = $allBanquetsStmt ? $allBanquetsStmt->fetchAll() : [];
$banquet = $allBanquets[0] ?? null;

// Fetch dynamic event types from database configured via Admin
$eventOptions = [];
try {
    $etStmt = $pdo->query("SELECT name FROM banquet_event_types WHERE status = 'active' ORDER BY name ASC");
    if ($etStmt) {
        $eventOptions = $etStmt->fetchAll(PDO::FETCH_COLUMN);
    }
} catch (Exception $e) {
}

if (empty($eventOptions)) {
    foreach ($allBanquets as $b) {
        if (!empty($b['event_types'])) {
            foreach (explode(',', $b['event_types']) as $ev) {
                $evClean = trim($ev);
                if (!empty($evClean) && !in_array($evClean, $eventOptions)) {
                    $eventOptions[] = $evClean;
                }
            }
        }
    }
}

if (empty($eventOptions)) {
    $eventOptions = [
        'Destination Weddings',
        'Birthday Gatherings',
        'Anniversary Parties',
        'Institutional Seminars',
        'Corporate Offsites',
        'Reception Parties',
        'Cultural Meets'
    ];
}

$banquet_id = $banquet ? (int)($banquet['id'] ?? 0) : 0;
$banquet_images = [];

// Dynamic Banquet & Events Images from Gallery Category
try {
    $galStmt = $pdo->prepare("SELECT id, image_path, caption FROM gallery 
                             WHERE (category = 'Banquet & Events' 
                                OR LOWER(TRIM(category)) IN ('banquet & events', 'banquet and events', 'banquet', 'events') 
                                OR LOWER(TRIM(category)) LIKE '%banquet%' 
                                OR LOWER(TRIM(category)) LIKE '%event%') 
                             AND status = 'active' 
                             ORDER BY sort_order ASC, id DESC");
    $galStmt->execute();
    while ($row = $galStmt->fetch()) {
        $cleanPath = ltrim($row['image_path'], '/\\');
        $fullPath1 = ROOT_PATH . '/' . $cleanPath;
        if (!empty($cleanPath) && file_exists($fullPath1)) {
            $banquet_images[] = [
                'id' => $row['id'],
                'image_path' => $row['image_path'],
                'alt_text' => !empty($row['caption']) ? $row['caption'] : 'Parijat AC Banquet & Conference Hall'
            ];
        }
    }
} catch (Exception $e) {
}

// Fallback to banquet_images table if gallery category has none yet
if (empty($banquet_images) && $banquet_id > 0) {
    try {
        $imgStmt = $pdo->prepare("SELECT * FROM banquet_images WHERE banquet_id = ? ORDER BY is_featured DESC, id ASC");
        $imgStmt->execute([$banquet_id]);
        $banquet_images = $imgStmt->fetchAll();
    } catch (PDOException $e) {
    }
}

$waNumber = preg_replace('/[^0-9]/', '', $site_settings['whatsapp_number'] ?? '919830909875');
if (empty($waNumber)) {
    $waNumber = '919830909875';
}
?>

<!--================Breadcrumb Area =================-->
<section class="breadcrumb_area">
    <div class="overlay bg-parallax" data-stellar-ratio="0.8" data-stellar-vertical-offset="0" data-background=""></div>
    <div class="container">
        <div class="page-cover text-center">
            <h2 class="page-cover-tittle"><?php echo htmlspecialchars($banquet['name'] ?? 'Parijat AC Banquet & Conference Hall'); ?></h2>
            <ol class="breadcrumb">
                <li><a href="<?php echo base_url(); ?>">Home</a></li>
                <li class="active">Banquet &amp; Conference</li>
            </ol>
        </div>
    </div>
</section>
<!--================Breadcrumb Area =================-->

<!-- Banquet / Conference Hall Section (Exact Match to parijatresort.com/banquet) -->
<?php if ($banquet): ?>
    <style>
        #banquet {
            position: relative;
            padding: 85px 0;
            background: linear-gradient(rgba(10, 16, 12, 0.88), rgba(10, 16, 12, 0.92)), url('<?php echo base_url("image/hall1.jpg"); ?>') center/cover no-repeat fixed;
            overflow: hidden;
        }

        .banquet-hero-card {
            background: rgba(25, 34, 28, 0.78);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 20px;
            padding: 42px 38px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5);
        }

        .banquet-stat-box {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 16px 18px;
            transition: transform 0.2s ease, background 0.2s ease;
        }

        .banquet-stat-box:hover {
            background: rgba(255, 255, 255, 0.09);
            transform: translateY(-2px);
        }

        .banquet-carousel-box {
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.55);
        }

        .banquet-carousel-box .carousel-control-prev,
        .banquet-carousel-box .carousel-control-next {
            width: 46px;
            height: 46px;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(0, 0, 0, 0.55);
            border-radius: 50%;
            opacity: 0.9;
            z-index: 6;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .banquet-carousel-box .carousel-control-prev:hover,
        .banquet-carousel-box .carousel-control-next:hover {
            background: rgba(0, 0, 0, 0.85);
            transform: translateY(-50%) scale(1.08);
        }

        .banquet-carousel-box .carousel-control-prev {
            left: 16px;
        }

        .banquet-carousel-box .carousel-control-next {
            right: 16px;
        }

        .banquet-catering-overlay {
            position: absolute;
            bottom: 24px;
            left: 24px;
            max-width: 320px;
            background: rgba(14, 22, 17, 0.82);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 12px;
            padding: 14px 18px;
            z-index: 5;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.4);
        }

        .btn-whatsapp-pill {
            background-color: #198754 !important;
            border-color: #198754 !important;
            color: #ffffff !important;
            border-radius: 50px !important;
            padding: 12px 26px !important;
            font-size: 15px !important;
            font-weight: 700 !important;
            letter-spacing: 0.3px !important;
            box-shadow: 0 4px 15px rgba(25, 135, 84, 0.4) !important;
            transition: all 0.25s ease !important;
            text-decoration: none !important;
            display: inline-flex !important;
            align-items: center !important;
        }

        .btn-whatsapp-pill:hover {
            background-color: #157347 !important;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(25, 135, 84, 0.5) !important;
            color: #ffffff !important;
        }

        .btn-book-banquet-pill {
            background: rgba(0, 0, 0, 0.45) !important;
            border: 1px solid rgba(255, 255, 255, 0.35) !important;
            color: #ffffff !important;
            border-radius: 50px !important;
            padding: 12px 26px !important;
            font-size: 14px !important;
            font-weight: 700 !important;
            letter-spacing: 0.5px !important;
            text-transform: uppercase !important;
            transition: all 0.25s ease !important;
            text-decoration: none !important;
            display: inline-flex !important;
            align-items: center !important;
        }

        .btn-book-banquet-pill:hover {
            background: rgba(255, 255, 255, 0.12) !important;
            border-color: #ffffff !important;
            transform: translateY(-2px);
            color: #ffffff !important;
        }

        .banquet-carousel-indicators {
            bottom: 8px !important;
            margin-bottom: 0 !important;
            z-index: 5 !important;
        }

        .banquet-carousel-indicators li {
            width: 28px !important;
            height: 3px !important;
            border-radius: 2px !important;
            background-color: rgba(255, 255, 255, 0.45) !important;
            border: none !important;
            margin: 0 3px !important;
            transition: all 0.3s ease !important;
        }

        .banquet-carousel-indicators li.active {
            background-color: #ffffff !important;
            width: 36px !important;
        }
    </style>

    <section id="banquet">
        <div class="container">
            <div class="row align-items-center">
                <!-- Left Card -->
                <div class="col-lg-6 mb-4 mb-lg-0">
                    <div class="banquet-hero-card">
                        <!-- Green Badge -->
                        <div class="mb-3">
                            <span class="badge px-3 py-2 text-uppercase font-weight-bold" style="background-color: #198754; color: #ffffff; font-size: 12.5px; letter-spacing: 1px; border-radius: 8px;">
                                <?php echo htmlspecialchars($banquet['badge_title'] ?: 'CORPORATE & CELEBRATIONS'); ?>
                            </span>
                        </div>

                        <!-- Heading -->
                        <h2 class="text-white font-weight-bold mb-3" style="font-size: 2.2rem; line-height: 1.25;">
                            <?php echo htmlspecialchars($banquet['name'] ?: 'Parijat AC Banquet & Conference Hall'); ?>
                        </h2>

                        <!-- Description -->
                        <p class="mb-4" style="color: rgba(255, 255, 255, 0.75); font-size: 15px; line-height: 1.6;">
                            <?php echo nl2br(htmlspecialchars($banquet['description'])); ?>
                        </p>

                        <!-- Capacity & Pricing Cards -->
                        <div class="row mb-4">
                            <div class="col-sm-6 mb-3 mb-sm-0">
                                <div class="banquet-stat-box">
                                    <div class="text-uppercase font-weight-bold" style="color: rgba(255, 255, 255, 0.65); font-size: 11.5px; letter-spacing: 0.5px;">SEATING CAPACITY</div>
                                    <div class="h5 font-weight-bold text-white mb-0 mt-2 d-flex align-items-center" style="font-size: 1.25rem;">
                                        <i class="fa fa-users mr-2" style="color: #28a745; font-size: 18px;"></i>
                                        <span>
                                            <?php
                                            if (!empty($banquet['capacity']) && $banquet['capacity'] > 0) {
                                                echo htmlspecialchars($banquet['capacity']) . ' Guests';
                                            } else {
                                                echo '250 Guests';
                                            }
                                            ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="banquet-stat-box">
                                    <div class="text-uppercase font-weight-bold" style="color: rgba(255, 255, 255, 0.65); font-size: 11.5px; letter-spacing: 0.5px;">PRICING / TARIFF</div>
                                    <div class="h5 font-weight-bold text-white mb-0 mt-2 d-flex align-items-center" style="font-size: 1.15rem;">
                                        <i class="fa fa-tag mr-2" style="color: #28a745; font-size: 18px;"></i>
                                        <span>
                                            <?php
                                            if (!empty($banquet['pricing_info'])) {
                                                echo htmlspecialchars($banquet['pricing_info']);
                                            } elseif (!empty($banquet['price']) && $banquet['price'] > 0) {
                                                echo '&#8377;' . number_format($banquet['price'], 0);
                                            } else {
                                                echo 'Packages on Enquiry';
                                            }
                                            ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Hall Facilities & Amenities -->
                        <div class="mb-4">
                            <h6 class="font-weight-bold text-white mb-3 d-flex align-items-center" style="font-size: 15px;">
                                <i class="fa fa-check mr-2" style="color: #28a745; font-size: 14px;"></i> Hall Facilities &amp; Amenities:
                            </h6>
                            <div class="row">
                                <?php
                                $fac_raw = !empty($banquet['facilities']) ? $banquet['facilities'] : 'AC, Sound System, Projector Screen, Stage Lighting, Dedicated Catering by Labanya Heshel Ghar, Sprawling Lawn';
                                $fac_arr = explode(',', $fac_raw);
                                foreach ($fac_arr as $fac):
                                    $fac_trim = trim($fac);
                                    if (!empty($fac_trim)):
                                ?>
                                        <div class="col-sm-6 mb-2">
                                            <div class="d-flex align-items-center" style="color: rgba(255, 255, 255, 0.88); font-size: 14px;">
                                                <i class="fa fa-dot-circle-o mr-2" style="color: #28a745; font-size: 13px;"></i>
                                                <div class="d-flex align-items-start" style="color: rgba(255, 255, 255, 0.88); font-size: 14px;">
                                                    <i class="fa fa-dot-circle-o mr-2 mt-1" style="color: #4ade80; font-size: 13px; flex-shrink: 0;"></i>
                                                    <span><?php echo htmlspecialchars($fac_trim); ?></span>
                                                </div>
                                            </div>
                                    <?php
                                    endif;
                                endforeach;
                                    ?>
                                        </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="d-flex flex-wrap align-items-center mt-4">
                                <a href="https://wa.me/<?php echo $waNumber; ?>?text=Hello,%20I%20would%20like%20to%20enquire%20about%20booking%20the%20Banquet/Conference%20Hall%20at%20Parijat%20Resort." target="_blank" class="btn-whatsapp-pill mr-3 mb-2">
                                    <i class="fa fa-whatsapp mr-2" style="font-size: 18px;"></i> WhatsApp Enquiry
                                </a>
                                <a href="#banquet-booking" class="btn-book-banquet-pill mb-2">
                                    <i class="fa fa-calendar-check-o mr-2"></i> BOOK BANQUET
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Right Carousel & Catering Badge -->
                    <div class="col-lg-6">
                        <div class="banquet-carousel-box mt-4 mt-lg-0">
                            <?php if (!empty($banquet_images)): ?>
                                <div id="banquetCarousel" class="carousel slide" data-ride="carousel" data-interval="3000" data-pause="false">
                                    <?php if (count($banquet_images) > 1): ?>
                                        <ol class="carousel-indicators banquet-carousel-indicators">
                                            <?php foreach ($banquet_images as $index => $img): ?>
                                                <li data-target="#banquetCarousel" data-slide-to="<?php echo $index; ?>" class="<?php echo $index === 0 ? 'active' : ''; ?>"></li>
                                            <?php endforeach; ?>
                                        </ol>
                                    <?php endif; ?>

                                    <div class="carousel-inner">
                                        <?php foreach ($banquet_images as $index => $img): ?>
                                            <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                                                <img class="d-block w-100" src="<?php echo base_url(htmlspecialchars(ltrim($img['image_path'], '/\\'))); ?>" alt="<?php echo htmlspecialchars($img['alt_text'] ?? 'Banquet Image'); ?>" style="height: 520px; object-fit: cover;">
                                            </div>
                                        <?php endforeach; ?>
                                    </div>

                                    <?php if (count($banquet_images) > 1): ?>
                                        <a class="carousel-control-prev" href="#banquetCarousel" role="button" data-slide="prev" aria-label="Previous">
                                            <i class="fa fa-chevron-left text-white" style="font-size: 16px;"></i>
                                        </a>
                                        <a class="carousel-control-next" href="#banquetCarousel" role="button" data-slide="next" aria-label="Next">
                                            <i class="fa fa-chevron-right text-white" style="font-size: 16px;"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php elseif (!empty($banquet['image_path']) && file_exists(ROOT_PATH . '/' . ltrim($banquet['image_path'], '/\\'))): ?>
                                <img class="img-fluid w-100" src="<?php echo base_url(htmlspecialchars(ltrim($banquet['image_path'], '/\\'))); ?>" alt="<?php echo htmlspecialchars($banquet['name']); ?>" style="height: 520px; object-fit: cover;">
                            <?php else: ?>
                                <img class="img-fluid w-100" src="<?php echo base_url('image/hall1.jpg'); ?>" alt="Parijat Banquet Hall" style="height: 520px; object-fit: cover;">
                            <?php endif; ?>

                            <!-- Floating Tailored Event Catering Badge -->
                            <div class="banquet-catering-overlay">
                                <h6 class="font-weight-bold text-white mb-1 d-flex align-items-center" style="font-size: 14px;">
                                    <i class="fa fa-glass mr-2" style="color: #28a745;"></i> Tailored Event Catering
                                </h6>
                                <p class="mb-0" style="color: rgba(255, 255, 255, 0.8); font-size: 12.5px; line-height: 1.4;">
                                    Direct catering support from Labanya's Heshel Ghar available for all events.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
    </section>

    <!-- Banquet Booking Enquiry Form Section -->
    <style>
        /* Banquet Booking Form Styling & Select Fix */
        #banquet-booking .nice-select {
            display: none !important;
        }

        #banquetForm .form-control {
            height: 48px;
            border-radius: 8px;
            font-size: 15px;
            padding: 10px 14px;
            background-color: #2b302d !important;
            color: #ffffff !important;
            border: 1px solid rgba(255, 255, 255, 0.25) !important;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        #banquetForm .form-control::placeholder {
            color: rgba(255, 255, 255, 0.5) !important;
        }

        #banquetForm .form-control:focus {
            border-color: #2b7a3e !important;
            box-shadow: 0 0 0 0.2rem rgba(43, 122, 62, 0.3) !important;
            background-color: #323835 !important;
            color: #ffffff !important;
        }

        #banquetForm select.form-control {
            display: block !important;
            width: 100% !important;
            height: 48px !important;
            padding: 10px 38px 10px 14px !important;
            font-size: 15px !important;
            border-radius: 8px !important;
            cursor: pointer !important;
            background-color: #2b302d !important;
            color: #ffffff !important;
            border: 1px solid rgba(255, 255, 255, 0.25) !important;
            appearance: none !important;
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' fill='%23ffffff' viewBox='0 0 16 16'%3E%3Cpath fill-rule='evenodd' d='M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z'/%3E%3C/svg%3E") !important;
            background-repeat: no-repeat !important;
            background-position: right 14px center !important;
        }

        #banquetForm select.form-control option {
            background-color: #1a1e1c !important;
            color: #ffffff !important;
            padding: 12px 14px !important;
            font-size: 14px !important;
        }

        #banquetForm textarea.form-control {
            height: auto !important;
            min-height: 110px;
            padding: 12px 14px;
        }

        #banquetForm label {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 7px;
            color: #ffffff !important;
        }

        .btn-submit-banquet {
            background-color: #2b7a3e !important;
            border-color: #2b7a3e !important;
            color: #ffffff !important;
            font-size: 16px !important;
            font-weight: 700 !important;
            letter-spacing: 0.5px !important;
            border-radius: 8px !important;
            padding: 14px 20px !important;
            transition: all 0.3s ease !important;
            box-shadow: 0 4px 15px rgba(43, 122, 62, 0.3) !important;
        }

        .btn-submit-banquet:hover {
            background-color: #226231 !important;
            border-color: #226231 !important;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(43, 122, 62, 0.4) !important;
        }
    </style>

    <section id="banquet-booking" class="section_gap" style="background-color: #121614;">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="card shadow-lg border-0 rounded-lg overflow-hidden" style="background: #1e2320; border: 1px solid rgba(255, 255, 255, 0.1) !important;">
                        <div class="card-header p-4 text-center" style="background: #151a17; border-bottom: 1px solid rgba(255, 255, 255, 0.1);">
                            <span class="badge badge-warning text-dark px-3 py-1 font-weight-bold text-uppercase mb-2" style="letter-spacing:1px;">
                                <i class="fa fa-calendar-check-o mr-1"></i> Reservations Desk
                            </span>
                            <h3 class="text-white font-weight-bold mb-1">Book <?php echo htmlspecialchars($banquet['name'] ?? 'Our Banquet / Event Hall'); ?></h3>
                            <p class="mb-0 text-white-50 small">
                                Please fill out the details below. Our events manager will review your date and contact you directly with customized packages.
                            </p>
                        </div>

                        <div class="card-body p-4 p-md-5" style="background: #1e2320;">
                            <form action="<?php echo base_url('contact_process'); ?>" method="POST" id="banquetForm" class="needs-validation" novalidate>
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="subject" value="Banquet Booking Enquiry - <?php echo htmlspecialchars($banquet['name'] ?? 'Parijat Banquet Hall'); ?>">
                                <input type="hidden" name="venue_name" value="<?php echo htmlspecialchars($banquet['name'] ?? 'Parijat AC Banquet & Conference Hall'); ?>">

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label>Your Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="name" required placeholder="Enter full name">
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Mobile Number <span class="text-danger">*</span></label>
                                        <input type="tel" class="form-control" name="phone" required placeholder="10-digit mobile number" pattern="[0-9]{10}">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label>Event Date <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" name="event_date" required min="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Event Type <span class="text-danger">*</span></label>
                                        <select class="form-control no-nice-select" name="event_type" required>
                                            <option value="">Select Event Type</option>
                                            <?php foreach ($eventOptions as $evOpt): ?>
                                                <option value="<?php echo htmlspecialchars($evOpt); ?>"><?php echo htmlspecialchars($evOpt); ?></option>
                                            <?php endforeach; ?>
                                            <?php if (!in_array('Other', $eventOptions)): ?>
                                                <option value="Other">Other</option>
                                            <?php endif; ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label>Expected Guests <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" name="guests" required min="10" placeholder="Number of guests<?php echo !empty($banquet['capacity']) ? ' (Capacity: ' . htmlspecialchars($banquet['capacity']) . ')' : ''; ?>">
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Catering Required? <span class="text-danger">*</span></label>
                                        <select class="form-control no-nice-select" name="catering" required>
                                            <option value="">Select (Yes / No)</option>
                                            <option value="Yes">Yes, require food &amp; catering</option>
                                            <option value="No">No, only hall required</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Additional Requirements</label>
                                    <textarea class="form-control" name="message" rows="4" placeholder="Any special requests, decoration needs, room bookings, etc..."></textarea>
                                </div>

                                <button type="submit" class="btn btn-submit-banquet w-100 py-3 font-weight-bold text-uppercase mt-3">
                                    <i class="fa fa-paper-plane mr-2"></i> Submit Booking Request
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Destroy niceSelect on banquet form to allow native select dropdowns
            if (typeof jQuery !== 'undefined') {
                jQuery('#banquetForm select').each(function() {
                    if (jQuery(this).next('.nice-select').length) {
                        jQuery(this).next('.nice-select').remove();
                    }
                    jQuery(this).show();
                });
            }

            // Bootstrap validation
            var form = document.getElementById('banquetForm');
            if (form) {
                form.addEventListener('submit', function(event) {
                    if (form.checkValidity() === false) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    form.classList.add('was-validated');
                }, false);
            }
        });
    </script>
<?php else: ?>
    <section class="section_gap text-center py-5">
        <div class="container py-5">
            <h3 class="font-weight-bold text-dark mb-2">Banquet &amp; Conference Hall</h3>
            <p class="text-muted mb-0">Venue information is currently being updated. Please contact the front desk directly for booking enquiries.</p>
        </div>
    </section>
<?php endif; ?>

<?php require_once ROOT_PATH . '/views/layouts/footer.php'; ?>