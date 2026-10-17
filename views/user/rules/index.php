<?php
$current_page = "rules";
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 3));
if (!isset($pdo)) { require_once ROOT_PATH . '/includes/config.php'; }
require_once ROOT_PATH . '/includes/policies_helper.php';
require_once ROOT_PATH . '/views/layouts/header.php';

// Fetch dynamic site settings
$phone = $site_settings['phone_primary'] ?? '+91 98302 76364';
$whatsapp = $site_settings['whatsapp_number'] ?? '+91 98309 09875';
$clean_wa = preg_replace('/[^0-9]/', '', $whatsapp);

$check_in_time  = !empty($site_settings['check_in_time']) ? $site_settings['check_in_time'] : '12:30 PM';
$check_out_time = !empty($site_settings['check_out_time']) ? $site_settings['check_out_time'] : '11:00 AM';
$pool_timings   = !empty($site_settings['swimming_pool_timings']) ? $site_settings['swimming_pool_timings'] : '10:00 AM – 9:30 PM';

// Fetch policies dynamically grouped by type
$policies_by_type = get_policies_grouped($pdo, true);
$category_meta    = get_policy_category_metadata();

// Calculate total active policies
$total_active_policies = 0;
foreach ($policies_by_type as $cat_items) {
    $total_active_policies += count($cat_items);
}

// Fetch restaurant timings dynamically
$restaurant_timings = [];
try {
    $t_stmt = $pdo->query("SELECT * FROM restaurant_timings WHERE status = 'active' ORDER BY id ASC");
    if ($t_stmt) {
        $restaurant_timings = $t_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {}
?>

<!-- Breadcrumb Area -->
<section class="breadcrumb_area">
    <div class="overlay bg-parallax" data-stellar-ratio="0.8" data-stellar-vertical-offset="0" data-background=""></div>
    <div class="container">
        <div class="page-cover text-center">
            <h2 class="page-cover-tittle font-weight-bold">Rules &amp; Regulations</h2>
            <ol class="breadcrumb">
                <li><a href="<?php echo base_url(); ?>">Home</a></li>
                <li class="active">Resort Policies &amp; Guest Guidelines</li>
            </ol>
        </div>
    </div>
</section>

<!-- Content Section -->
<section class="section_gap bg-light">
    <div class="container">

        <!-- Introduction Banner -->
        <div class="text-center mb-5 pt-5 mt-4">
            <div class="badge badge-pill badge-warning text-dark font-weight-bold px-3 py-2 text-uppercase mb-2 text-wrap" style="font-size: 0.85rem; letter-spacing: 1px; white-space: normal; max-width: 100%; display: inline-block;">
                <i class="fa fa-shield mr-1"></i> Guest Information &amp; Code of Conduct
            </div>
            <h2 class="title_color font-weight-bold"><?php echo $total_active_policies > 0 ? $total_active_policies . ' Resort Guidelines &amp; Regulations' : 'Resort Guidelines &amp; Regulations'; ?></h2>
            <p class="text-muted mx-auto" style="max-width: 720px; font-size: 1.05rem;">
                To ensure a peaceful, hygienic, and memorable stay for all guests at Parijat Resort, please familiarize yourself with our resort regulations. All policies can be managed via the administration panel.
            </p>
        </div>

        <!-- 1. Check-In & Check-Out Schedule -->
        <?php if (!empty($policies_by_type['checkin'])): ?>
        <div class="card border-0 shadow-sm rounded-lg mb-4 overflow-hidden">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <i class="fa fa-clock-o text-primary fa-lg mr-2"></i>
                    <h5 class="font-weight-bold text-dark mb-0">1. Check-In &amp; Check-Out Schedule</h5>
                </div>
                <span class="badge badge-primary px-3 py-1"><?php echo count($policies_by_type['checkin']); ?> Guidelines</span>
            </div>
            <div class="card-body p-4">
                <!-- Standard Timing Highlights -->
                <div class="row mb-4">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <div class="p-3 bg-light rounded border-left border-primary" style="border-left-width: 4px !important;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-muted font-weight-bold text-uppercase small">Standard Check-In</span>
                                <span class="badge badge-primary px-2 py-1 font-monospace" style="font-size: 0.95rem;"><?php echo htmlspecialchars($check_in_time); ?></span>
                            </div>
                            <p class="small text-muted mb-0">
                                Rooms are ready for occupancy from <strong><?php echo htmlspecialchars($check_in_time); ?></strong> onwards upon presentation of valid government photo ID.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded border-left border-dark" style="border-left-width: 4px !important;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-muted font-weight-bold text-uppercase small">Standard Check-Out</span>
                                <span class="badge badge-dark px-2 py-1 font-monospace" style="font-size: 0.95rem;"><?php echo htmlspecialchars($check_out_time); ?></span>
                            </div>
                            <p class="small text-muted mb-0">
                                Check-out is strictly at <strong><?php echo htmlspecialchars($check_out_time); ?></strong> to allow our housekeeping team adequate sanitization time for arriving guests.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Dynamic Policies From Database -->
                <div class="row">
                    <?php foreach ($policies_by_type['checkin'] as $cp): ?>
                    <div class="col-md-6 mb-3">
                        <div class="p-3 bg-white border rounded h-100 shadow-sm" style="border-left: 4px solid #007bff !important;">
                            <h6 class="font-weight-bold text-dark mb-2"><i class="fa fa-info-circle text-primary mr-1"></i> <?php echo htmlspecialchars($cp['title']); ?></h6>
                            <div class="small text-muted mb-0"><?php echo nl2br(htmlspecialchars($cp['content'])); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- 2. Dining, Restaurant Timings & Food Policies -->
        <?php if (!empty($policies_by_type['dining']) || !empty($restaurant_timings)): ?>
        <div class="card border-0 shadow-sm rounded-lg mb-4 overflow-hidden">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <i class="fa fa-cutlery text-warning fa-lg mr-2"></i>
                    <h5 class="font-weight-bold text-dark mb-0">2. Dining, Restaurant Timings &amp; Food Policies</h5>
                </div>
                <span class="badge badge-warning text-dark px-3 py-1"><?php echo count($policies_by_type['dining']); ?> Guidelines</span>
            </div>
            <div class="card-body p-4">
                <!-- Dynamic Restaurant Meal Timings -->
                <?php if (!empty($restaurant_timings)): ?>
                <div class="row mb-4">
                    <?php 
                    $t_icons = ['fa-coffee', 'fa-cutlery', 'fa-glass', 'fa-moon-o', 'fa-clock-o'];
                    $idx = 0;
                    foreach ($restaurant_timings as $t): 
                        $ic = $t_icons[$idx % count($t_icons)];
                        $idx++;
                        $open = date("g:i A", strtotime($t['open_time']));
                        $close = date("g:i A", strtotime($t['close_time']));
                    ?>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="border rounded p-3 h-100 bg-white shadow-sm">
                            <strong class="text-dark d-block mb-1"><i class="fa <?php echo $ic; ?> text-warning mr-1"></i> <?php echo htmlspecialchars($t['day_of_week']); ?></strong>
                            <div class="badge badge-light border text-dark font-monospace mb-2"><?php echo $open; ?> &ndash; <?php echo $close; ?></div>
                            <div class="small text-muted">Freshly prepared multi-cuisine meal service.</div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Dynamic Policies From Database -->
                <div class="row">
                    <?php foreach ($policies_by_type['dining'] as $dp): ?>
                    <div class="col-md-6 mb-3">
                        <div class="p-3 bg-white border rounded h-100 shadow-sm" style="border-left: 4px solid #f39c12 !important;">
                            <h6 class="font-weight-bold text-dark mb-2"><i class="fa fa-cutlery text-warning mr-1"></i> <?php echo htmlspecialchars($dp['title']); ?></h6>
                            <div class="small text-muted mb-0"><?php echo nl2br(htmlspecialchars($dp['content'])); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- 3. Booking Deposit, Cancellation & Rescheduling -->
        <?php if (!empty($policies_by_type['cancellation'])): ?>
        <div class="card border-0 shadow-sm rounded-lg mb-4 overflow-hidden">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <i class="fa fa-credit-card text-danger fa-lg mr-2"></i>
                    <h5 class="font-weight-bold text-dark mb-0">3. Booking Deposit, Cancellation &amp; Rescheduling</h5>
                </div>
                <span class="badge badge-danger px-3 py-1"><?php echo count($policies_by_type['cancellation']); ?> Guidelines</span>
            </div>
            <div class="card-body p-4">
                <!-- Dynamic Policies From Database -->
                <div class="row">
                    <?php foreach ($policies_by_type['cancellation'] as $cp): ?>
                    <div class="col-md-6 mb-3">
                        <div class="p-3 bg-white border rounded h-100 shadow-sm" style="border-left: 4px solid #dc3545 !important;">
                            <div class="d-flex align-items-start">
                                <div class="badge badge-danger p-2 mr-3 rounded-circle mt-1"><i class="fa fa-shield"></i></div>
                                <div>
                                    <h6 class="font-weight-bold text-dark mb-1"><?php echo htmlspecialchars($cp['title']); ?></h6>
                                    <div class="small text-muted mb-0"><?php echo nl2br(htmlspecialchars($cp['content'])); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- 4. Guest Occupancy, Extra Person & Visitors -->
        <?php if (!empty($policies_by_type['stay'])): ?>
        <div class="card border-0 shadow-sm rounded-lg mb-4 overflow-hidden">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <i class="fa fa-users text-info fa-lg mr-2"></i>
                    <h5 class="font-weight-bold text-dark mb-0">4. Guest Occupancy, Extra Person &amp; Visitors</h5>
                </div>
                <span class="badge badge-info px-3 py-1"><?php echo count($policies_by_type['stay']); ?> Guidelines</span>
            </div>
            <div class="card-body p-4">
                <!-- Dynamic Policies From Database -->
                <div class="row">
                    <?php foreach ($policies_by_type['stay'] as $sp): ?>
                    <div class="col-md-6 mb-3">
                        <div class="p-3 bg-white border rounded h-100 shadow-sm" style="border-left: 4px solid #17a2b8 !important;">
                            <h6 class="font-weight-bold text-dark mb-2"><i class="fa fa-user-circle text-info mr-1"></i> <?php echo htmlspecialchars($sp['title']); ?></h6>
                            <div class="small text-muted mb-0"><?php echo nl2br(htmlspecialchars($sp['content'])); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- 5. Swimming Pool Guidelines -->
        <?php if (!empty($policies_by_type['pool'])): ?>
        <div class="card border-0 shadow-sm rounded-lg mb-4 overflow-hidden">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <i class="fa fa-tint text-primary fa-lg mr-2"></i>
                    <h5 class="font-weight-bold text-dark mb-0">5. Swimming Pool Guidelines</h5>
                </div>
                <span class="badge badge-primary px-3 py-1"><?php echo count($policies_by_type['pool']); ?> Guidelines</span>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($pool_timings)): ?>
                <div class="mb-4">
                    <div class="p-3 bg-light rounded border-left border-primary" style="border-left-width: 4px !important;">
                        <strong class="text-dark d-block mb-1"><i class="fa fa-clock-o text-primary mr-1"></i> Pool Operational Hours</strong>
                        <div class="badge badge-primary font-monospace px-2 py-1 mb-1"><?php echo htmlspecialchars($pool_timings); ?></div>
                        <p class="small text-muted mb-0">
                            The swimming pool is open daily during scheduled timings. Night swimming after hours is strictly prohibited for filtration, chlorination and guest safety.
                        </p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Dynamic Policies From Database -->
                <div class="row">
                    <?php foreach ($policies_by_type['pool'] as $pp): ?>
                    <div class="col-md-6 mb-3">
                        <div class="p-3 bg-white border rounded h-100 shadow-sm" style="border-left: 4px solid #0284c7 !important;">
                            <h6 class="font-weight-bold text-dark mb-2"><i class="fa fa-life-ring text-primary mr-1"></i> <?php echo htmlspecialchars($pp['title']); ?></h6>
                            <div class="small text-muted mb-0"><?php echo nl2br(htmlspecialchars($pp['content'])); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- 6. Housekeeping & Room Amenities -->
        <?php if (!empty($policies_by_type['other'])): ?>
        <div class="card border-0 shadow-sm rounded-lg mb-5 overflow-hidden">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <i class="fa fa-bed text-success fa-lg mr-2"></i>
                    <h5 class="font-weight-bold text-dark mb-0">6. Housekeeping &amp; General Regulations</h5>
                </div>
                <span class="badge badge-secondary px-3 py-1"><?php echo count($policies_by_type['other']); ?> Guidelines</span>
            </div>
            <div class="card-body p-4">
                <!-- Dynamic Policies From Database -->
                <div class="row">
                    <?php foreach ($policies_by_type['other'] as $op): ?>
                    <div class="col-md-6 mb-3">
                        <div class="p-3 bg-white border rounded h-100 shadow-sm" style="border-left: 4px solid #28a745 !important;">
                            <h6 class="font-weight-bold text-dark mb-2"><i class="fa fa-check-circle text-success mr-1"></i> <?php echo htmlspecialchars($op['title']); ?></h6>
                            <div class="small text-muted mb-0"><?php echo nl2br(htmlspecialchars($op['content'])); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Contact & Assistance Helpdesk Card -->
        <div class="card border-0 shadow-sm rounded-lg text-center p-4 bg-white">
            <h5 class="font-weight-bold text-dark mb-2">Have Questions or Need Special Assistance?</h5>
            <p class="text-muted mb-3">Our front desk team is available 24/7 to assist with your inquiries, special requests, and bookings.</p>
            <div>
                <a href="tel:<?php echo htmlspecialchars($phone); ?>" class="btn theme_btn mr-2 mb-2">
                    <i class="fa fa-phone mr-2"></i>Call <?php echo htmlspecialchars($phone); ?>
                </a>
                <a href="https://wa.me/<?php echo $clean_wa; ?>?text=Hello,%20I%20have%20a%20query%20regarding%20Parijat%20Resort%20rules%20and%20booking%20policies." target="_blank" class="btn btn-success px-4 py-2 font-weight-bold mb-2 shadow-sm rounded-pill">
                    <i class="fa fa-whatsapp mr-2"></i>Chat on WhatsApp
                </a>
            </div>
        </div>

    </div>
</section>

<?php require_once ROOT_PATH . '/views/layouts/footer.php'; ?>
