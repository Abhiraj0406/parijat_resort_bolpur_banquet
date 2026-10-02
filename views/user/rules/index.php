<?php
$current_page = "rules";
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 3));
if (!isset($pdo)) { require_once ROOT_PATH . '/includes/config.php'; }
require_once ROOT_PATH . '/views/layouts/header.php';

// Fetch dynamic site settings
$phone = $site_settings['phone_primary'] ?? '+91 98309 09875';
$whatsapp = $site_settings['whatsapp_number'] ?? '+91 98309 09875';
$clean_wa = preg_replace('/[^0-9]/', '', $whatsapp);

$check_in_time  = !empty($site_settings['check_in_time']) ? $site_settings['check_in_time'] : '12:30 PM';
$check_out_time = !empty($site_settings['check_out_time']) ? $site_settings['check_out_time'] : '11:00 AM';
$pool_timings   = !empty($site_settings['swimming_pool_timings']) ? $site_settings['swimming_pool_timings'] : '10:00 AM – 9:30 PM';

// Fetch policies dynamically grouped by type
$policies_by_type = [
    'checkin'      => [],
    'dining'       => [],
    'pool'         => [],
    'cancellation' => [],
    'stay'         => [],
    'other'        => []
];

try {
    $p_stmt = $pdo->query("SELECT * FROM policies WHERE status = 'active' ORDER BY id ASC");
    if ($p_stmt) {
        $all_policies = $p_stmt->fetchAll();
        foreach ($all_policies as $p) {
            $t = $p['type'] ?? 'other';
            if (isset($policies_by_type[$t])) {
                $policies_by_type[$t][] = $p;
            } else {
                $policies_by_type['other'][] = $p;
            }
        }
    }
} catch (Exception $e) {}

// Fetch restaurant timings dynamically
$restaurant_timings = [];
try {
    $t_stmt = $pdo->query("SELECT * FROM restaurant_timings WHERE status = 'active' ORDER BY id ASC");
    if ($t_stmt) {
        $restaurant_timings = $t_stmt->fetchAll();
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
            <h2 class="title_color font-weight-bold">Resort Guidelines &amp; Policies</h2>
            <p class="text-muted mx-auto" style="max-width: 720px; font-size: 1.05rem;">
                To ensure a peaceful, hygienic, and memorable stay for all guests at Parijat Resort, please familiarize yourself with our resort regulations.
            </p>
        </div>

        <!-- 1. Check-in & Check-out -->
        <div class="card border-0 shadow-sm rounded-lg mb-4 overflow-hidden">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center">
                <i class="fa fa-clock-o text-primary fa-lg mr-2"></i>
                <h5 class="font-weight-bold text-dark mb-0">1. Check-In &amp; Check-Out Schedule</h5>
            </div>
            <div class="card-body p-4">
                <div class="row">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <div class="p-3 bg-light rounded border-left border-primary" style="border-left-width: 4px !important;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-muted font-weight-bold text-uppercase small">Standard Check-In</span>
                                <span class="badge badge-primary px-2 py-1 font-monospace" style="font-size: 0.95rem;"><?php echo htmlspecialchars($check_in_time); ?></span>
                            </div>
                            <p class="small text-muted mb-2">
                                Rooms are ready for occupancy from <?php echo htmlspecialchars($check_in_time); ?> onwards upon presentation of valid government photo ID.
                            </p>
                            <div class="alert alert-warning py-1 px-2 small mb-0 rounded" style="font-size: 0.82rem;">
                                <i class="fa fa-info-circle mr-1 text-warning"></i>
                                <strong>Advisory Note:</strong> Standard hospitality check-in is <strong><?php echo htmlspecialchars($check_in_time); ?></strong>. Kindly confirm with front office prior to arrival if late night check-in is required.
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded border-left border-dark" style="border-left-width: 4px !important;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-muted font-weight-bold text-uppercase small">Standard Check-Out</span>
                                <span class="badge badge-dark px-2 py-1 font-monospace" style="font-size: 0.95rem;"><?php echo htmlspecialchars($check_out_time); ?></span>
                            </div>
                            <p class="small text-muted mb-0">
                                Check-out is strictly at <?php echo htmlspecialchars($check_out_time); ?> to allow our housekeeping team adequate sanitization time for arriving guests. Late checkout requests are subject to availability and nominal charges.
                            </p>
                        </div>
                    </div>
                </div>

                <?php if (!empty($policies_by_type['checkin'])): ?>
                <div class="row mt-3 pt-3 border-top">
                    <?php foreach ($policies_by_type['checkin'] as $cp): ?>
                    <div class="col-md-6 mb-2">
                        <strong class="text-dark small d-block font-weight-bold"><?php echo htmlspecialchars($cp['title']); ?>:</strong>
                        <div class="small text-muted"><?php echo $cp['content']; ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 2. Restaurant, Meals & Food Policy -->
        <div class="card border-0 shadow-sm rounded-lg mb-4 overflow-hidden">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center">
                <i class="fa fa-cutlery text-warning fa-lg mr-2"></i>
                <h5 class="font-weight-bold text-dark mb-0">2. Dining, Restaurant Timings &amp; Food Policies</h5>
            </div>
            <div class="card-body p-4">
                <div class="row mb-4">
                    <?php if (!empty($restaurant_timings)): ?>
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
                            <div class="border rounded p-3 h-100 bg-white">
                                <strong class="text-dark d-block mb-1"><i class="fa <?php echo $ic; ?> text-warning mr-1"></i> <?php echo htmlspecialchars($t['day_of_week']); ?></strong>
                                <div class="badge badge-light border text-dark font-monospace mb-2"><?php echo $open; ?> &ndash; <?php echo $close; ?></div>
                                <div class="small text-muted">Freshly prepared multi-cuisine meal service.</div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-lg-3 col-md-6 mb-3">
                            <div class="border rounded p-3 h-100 bg-white">
                                <strong class="text-dark d-block mb-1"><i class="fa fa-coffee text-warning mr-1"></i> Breakfast</strong>
                                <div class="badge badge-light border text-dark font-monospace mb-2">9:00 AM &ndash; 10:00 AM</div>
                                <div class="small text-muted">Freshly prepared morning breakfast served hot.</div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-3">
                            <div class="border rounded p-3 h-100 bg-white">
                                <strong class="text-dark d-block mb-1"><i class="fa fa-cutlery text-primary mr-1"></i> Lunch (Thali)</strong>
                                <div class="badge badge-light border text-dark font-monospace mb-2">1:00 PM &ndash; 3:00 PM</div>
                                <div class="small text-muted">Authentic Bengali &amp; multi-cuisine Thali service.</div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-3">
                            <div class="border rounded p-3 h-100 bg-white">
                                <strong class="text-dark d-block mb-1"><i class="fa fa-glass text-success mr-1"></i> Snacks</strong>
                                <div class="badge badge-light border text-dark font-monospace mb-2">6:00 PM &ndash; 8:30 PM</div>
                                <div class="small text-danger font-weight-bold">Last order: 8:00 PM</div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-3">
                            <div class="border rounded p-3 h-100 bg-white">
                                <strong class="text-dark d-block mb-1"><i class="fa fa-moon-o text-danger mr-1"></i> Dinner</strong>
                                <div class="badge badge-light border text-dark font-monospace mb-2">9:00 PM &ndash; 10:30 PM</div>
                                <div class="small text-danger font-weight-bold">Last order: 9:00 PM | Closes: 10:30 PM</div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($policies_by_type['dining'])): ?>
                <div class="row">
                    <?php foreach ($policies_by_type['dining'] as $dp): ?>
                    <div class="col-md-6 mb-3">
                        <div class="p-3 bg-light rounded border-left border-warning" style="border-left-width: 4px !important;">
                            <h6 class="font-weight-bold text-dark mb-1"><?php echo htmlspecialchars($dp['title']); ?></h6>
                            <div class="small text-muted mb-0"><?php echo $dp['content']; ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="row">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <div class="p-3 bg-light rounded border-left border-danger" style="border-left-width: 4px !important;">
                            <h6 class="font-weight-bold text-danger mb-1"><i class="fa fa-ban mr-1"></i> Outside Food is NOT Allowed</h6>
                            <p class="small text-muted mb-0">
                                To ensure hygiene, kitchen quality standards, and pest prevention, outside cooked food or food deliveries from third-party vendors are strictly prohibited on the resort premises.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded border-left border-warning" style="border-left-width: 4px !important;">
                            <h6 class="font-weight-bold text-dark mb-1"><i class="fa fa-bell mr-1"></i> Room Delivery Service Policy</h6>
                            <p class="small text-muted mb-0">
                                Room delivery is gladly provided for breakfast, evening snacks, and dinner. 
                                <strong class="text-dark d-block mt-1">Special Note: Room delivery is NOT available during lunch hours because authentic Thali service is exclusively served in the dining hall.</strong>
                            </p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 3. Booking, Advance & Cancellation Policies -->
        <div class="card border-0 shadow-sm rounded-lg mb-4 overflow-hidden">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center">
                <i class="fa fa-credit-card text-success fa-lg mr-2"></i>
                <h5 class="font-weight-bold text-dark mb-0">3. Booking Deposit, Cancellation &amp; Rescheduling</h5>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($policies_by_type['cancellation'])): ?>
                <div class="row">
                    <?php foreach ($policies_by_type['cancellation'] as $cp): ?>
                    <div class="col-md-6 mb-3">
                        <div class="d-flex align-items-start">
                            <div class="badge badge-success p-2 mr-3 rounded-circle"><i class="fa fa-check"></i></div>
                            <div>
                                <h6 class="font-weight-bold text-dark mb-1"><?php echo htmlspecialchars($cp['title']); ?></h6>
                                <div class="small text-muted mb-0"><?php echo $cp['content']; ?></div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="d-flex align-items-start">
                            <div class="badge badge-success p-2 mr-3 rounded-circle"><i class="fa fa-check"></i></div>
                            <div>
                                <h6 class="font-weight-bold text-dark mb-1">50% Advance Booking Deposit</h6>
                                <p class="small text-muted mb-0">
                                    All room bookings require a mandatory <strong>50% advance payment</strong> to confirm the reservation. The remaining 50% must be cleared during check-in.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <div class="d-flex align-items-start">
                            <div class="badge badge-danger p-2 mr-3 rounded-circle"><i class="fa fa-times"></i></div>
                            <div>
                                <h6 class="font-weight-bold text-dark mb-1">Strict No-Refund Cancellation Policy</h6>
                                <p class="small text-muted mb-0">
                                    In case of reservation cancellation, <strong>no monetary refund</strong> will be issued under any circumstances.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 mb-3 mb-md-0">
                        <div class="d-flex align-items-start">
                            <div class="badge badge-primary p-2 mr-3 rounded-circle"><i class="fa fa-calendar"></i></div>
                            <div>
                                <h6 class="font-weight-bold text-dark mb-1">3-Month Date Carry Forward (Regular Season)</h6>
                                <p class="small text-muted mb-0">
                                    During regular periods, cancelled bookings may be carried forward to an alternate date within <strong>3 months</strong> from the original cancellation date (subject to room availability).
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="d-flex align-items-start">
                            <div class="badge badge-warning p-2 mr-3 rounded-circle text-dark"><i class="fa fa-exclamation"></i></div>
                            <div>
                                <h6 class="font-weight-bold text-dark mb-1">Peak Season Special Rules</h6>
                                <p class="small text-muted mb-0">
                                    During peak tourist seasons, festivals (e.g., Poush Mela, Basanta Utsav) and long weekends:
                                    <span class="d-block mt-1 font-weight-bold text-danger">&bull; No refund &bull; No date alteration</span>
                                    <span class="small text-muted">Date alteration is considered <em>only if</em> a replacement booking is received for the exact same dates.</span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 4. Occupancy, Extra Person & Visitors -->
        <div class="card border-0 shadow-sm rounded-lg mb-4 overflow-hidden">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center">
                <i class="fa fa-users text-info fa-lg mr-2"></i>
                <h5 class="font-weight-bold text-dark mb-0">4. Guest Occupancy, Extra Person &amp; Visitors</h5>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($policies_by_type['stay'])): ?>
                <div class="row">
                    <?php foreach ($policies_by_type['stay'] as $sp): ?>
                    <div class="col-md-6 mb-3">
                        <div class="p-3 bg-light rounded border-left border-info" style="border-left-width: 4px !important;">
                            <h6 class="font-weight-bold text-dark mb-1"><?php echo htmlspecialchars($sp['title']); ?></h6>
                            <div class="small text-muted mb-0"><?php echo $sp['content']; ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="row">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <div class="p-3 bg-light rounded border-left border-info" style="border-left-width: 4px !important;">
                            <h6 class="font-weight-bold text-dark mb-1"><i class="fa fa-user-plus text-info mr-1"></i> Extra Person Policy (Ages 10+)</h6>
                            <p class="small text-muted mb-0">
                                An extra person aged <strong>10 years and above is chargeable</strong> with additional mattress and linen provided upon request. Children under 10 years stay complimentary when sharing existing bedding.
                            </p>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded border-left border-secondary" style="border-left-width: 4px !important;">
                            <h6 class="font-weight-bold text-dark mb-1"><i class="fa fa-user-times text-secondary mr-1"></i> Visitors Policy (9:30 PM Cutoff)</h6>
                            <p class="small text-muted mb-0">
                                Relatives and external visitors are warmly welcome to visit guests in common areas. However, for guest safety and privacy, <strong>visitors are strictly not allowed after 9:30 PM</strong> in room premises.
                            </p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 5. Swimming Pool Guidelines -->
        <div class="card border-0 shadow-sm rounded-lg mb-4 overflow-hidden">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center">
                <i class="fa fa-tint text-primary fa-lg mr-2"></i>
                <h5 class="font-weight-bold text-dark mb-0">5. Swimming Pool Guidelines</h5>
            </div>
            <div class="card-body p-4">
                <div class="row">
                    <div class="col-lg-4 mb-3 mb-lg-0">
                        <div class="p-3 bg-light rounded h-100 border-top border-primary" style="border-top-width: 3px !important;">
                            <strong class="text-dark d-block mb-1"><i class="fa fa-clock-o text-primary mr-1"></i> Pool Operational Hours</strong>
                            <div class="badge badge-primary font-monospace px-2 py-1 mb-2"><?php echo htmlspecialchars($pool_timings); ?></div>
                            <p class="small text-muted mb-0">
                                The swimming pool is open daily. Night swimming after pool closing time is strictly prohibited for filtration, chlorination and safety purposes.
                            </p>
                        </div>
                    </div>

                    <div class="col-lg-4 mb-3 mb-lg-0">
                        <div class="p-3 bg-light rounded h-100 border-top border-info" style="border-top-width: 3px !important;">
                            <strong class="text-dark d-block mb-1"><i class="fa fa-life-ring text-info mr-1"></i> Mandatory Swimwear</strong>
                            <p class="small text-muted mb-0">
                                Guests must wear proper synthetic/nylon swimming costumes. Cotton clothes, denims, or casual t-shirts are not permitted inside pool water.
                            </p>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="p-3 bg-light rounded h-100 border-top border-danger" style="border-top-width: 3px !important;">
                            <strong class="text-dark d-block mb-1"><i class="fa fa-paint-brush text-danger mr-1"></i> Holi &amp; Colors Policy</strong>
                            <p class="small text-muted mb-0">
                                To protect filtration pumps and water hygiene, entering the pool with colors/gulal is strictly prohibited. Guests must shower thoroughly before entering the pool.
                            </p>
                        </div>
                    </div>
                </div>

                <?php if (!empty($policies_by_type['pool'])): ?>
                <div class="row mt-3 pt-3 border-top">
                    <?php foreach ($policies_by_type['pool'] as $pp): ?>
                    <div class="col-md-6 mb-2">
                        <strong class="text-dark small d-block font-weight-bold"><?php echo htmlspecialchars($pp['title']); ?>:</strong>
                        <div class="small text-muted"><?php echo $pp['content']; ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 6. Housekeeping, Room Kits & Sanitization -->
        <div class="card border-0 shadow-sm rounded-lg mb-5 overflow-hidden">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center">
                <i class="fa fa-bed text-success fa-lg mr-2"></i>
                <h5 class="font-weight-bold text-dark mb-0">6. Housekeeping &amp; General Regulations</h5>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($policies_by_type['other'])): ?>
                <div class="row">
                    <?php foreach ($policies_by_type['other'] as $op): ?>
                    <div class="col-md-6 mb-3">
                        <div class="p-3 bg-light rounded border-left border-success" style="border-left-width: 4px !important;">
                            <h6 class="font-weight-bold text-dark mb-1"><?php echo htmlspecialchars($op['title']); ?></h6>
                            <div class="small text-muted mb-0"><?php echo $op['content']; ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="row">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <div class="p-3 bg-light rounded border-left border-success" style="border-left-width: 4px !important;">
                            <h6 class="font-weight-bold text-dark mb-1"><i class="fa fa-calendar-check-o text-success mr-1"></i> Housekeeping Timings: 10:00 AM &ndash; 11:00 AM</h6>
                            <p class="small text-muted mb-0">
                                Daily room cleaning and bed making is performed between <strong>10:00 AM and 11:00 AM</strong> only. 
                                <strong class="text-danger d-block mt-1">Please note: After 11:00 AM, daily room cleaning service will not be available.</strong>
                            </p>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded border-left border-primary" style="border-left-width: 4px !important;">
                            <h6 class="font-weight-bold text-dark mb-1"><i class="fa fa-gift text-primary mr-1"></i> Multiple-Night Room Kit Refill</h6>
                            <p class="small text-muted mb-0">
                                For guests staying multiple consecutive nights, complimentary bathroom kits (soaps, shampoo sachets, dental kits) and tea/coffee supplies are refilled upon daily morning housekeeping requests.
                            </p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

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
