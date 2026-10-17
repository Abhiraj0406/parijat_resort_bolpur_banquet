<?php
// admin/site_settings.php
// config loaded via ROOT_PATH below
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 3));
if (!isset($pdo)) { require_once ROOT_PATH . '/includes/config.php'; }
require_once ROOT_PATH . '/views/admin/layouts/header.php';

$successMsg = '';
$errorMsg = '';

// Default values from environment / constants (dynamic fallback only)
$default_settings = [
    'resort_name'               => defined('RESORT_NAME') && RESORT_NAME ? RESORT_NAME : 'Parijat Resort Bolpur',
    'restaurant_name'           => "Labanya's Heshel Ghar",
    'address'                   => defined('RESORT_ADDRESS') && RESORT_ADDRESS ? RESORT_ADDRESS : 'Sriniketan Rd, Bolpur, West Bengal 731236, India',
    'phone_primary'             => defined('PRIMARY_PHONE') && PRIMARY_PHONE ? PRIMARY_PHONE : '+91 98302 76364',
    'phone_secondary'           => defined('SECONDARY_PHONE') && SECONDARY_PHONE ? SECONDARY_PHONE : '+91 98309 09875',
    'whatsapp_number'           => defined('WHATSAPP_NUMBER') && WHATSAPP_NUMBER ? WHATSAPP_NUMBER : '+91 98309 09875',
    'manager_phone'             => defined('MANAGER_PHONE') && MANAGER_PHONE ? MANAGER_PHONE : '+91 87775 13554',
    'email_address'             => defined('RECEPTION_EMAIL') && RECEPTION_EMAIL ? RECEPTION_EMAIL : 'reservations@parijatresortbolpur.com',
    'front_office_note'         => 'Open 24/7 for assisted check-in & guest support.',
    
    // Management Team (Dynamic - No Hardcoding)
    'proprietor_name'           => 'Mr. Ananda Kumar Saha',
    'proprietor_title'          => 'Proprietor',
    'proprietor_bio'            => 'Guiding vision and stewardship of Parijat Resort, fostering genuine cultural warmth and serene leisure near Shantiniketan.',
    
    'finance_head_name'         => 'Mr. Arindam Saha',
    'finance_head_title'        => 'Finance & Administrative Head',
    'finance_head_bio'          => 'Overseeing institutional administration, guest services excellence, and corporate accounts.',
    
    'manager_name'              => 'Mr. Tonmay Guha',
    'manager_title'             => 'Resort Manager',
    'manager_bio'               => 'Direct operations manager overseeing on-site guest check-ins, banquet coordination, and room services.',
    
    // Operational Timings & Policies (Dynamic - No Hardcoding)
    'swimming_pool_timings'     => '10:00 AM - 9:30 PM',
    'swimming_pool_timing_note' => 'Operating timings are subject to change during seasonal maintenance or private events.',
    'check_in_time'             => defined('CHECK_IN_TIME') && CHECK_IN_TIME ? CHECK_IN_TIME : '12:30 PM',
    'check_out_time'            => defined('CHECK_OUT_TIME') && CHECK_OUT_TIME ? CHECK_OUT_TIME : '11:00 AM',
    'advance_deposit_note'      => '50% deposit required for confirmed reservations',
    'outside_food_note'         => 'Strictly not allowed',
    
    // Social & Maps
    'facebook_link'             => defined('FACEBOOK_URL') && FACEBOOK_URL ? FACEBOOK_URL : 'https://facebook.com/parijatresortbolpur',
    'instagram_link'            => defined('INSTAGRAM_URL') && INSTAGRAM_URL ? INSTAGRAM_URL : 'https://instagram.com/parijatresortbolpur',
    'twitter_link'              => defined('TWITTER_URL') && TWITTER_URL ? TWITTER_URL : 'https://twitter.com/parijatresort',
    'google_maps_embed'         => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3656.762956799013!2d87.69747537593257!3d23.666992691992015!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x39f993d0f41ab1e9%3A0x8cf1a4b49eb3bb6!2sParijat%20Resort!5e0!3m2!1sen!2sin!4v1700000000000',
    
    // Website Credits & Agency (Dynamic - No Hardcoding)
    'developer_name'            => 'AI Digital Innovation',
    'developer_url'             => 'https://aidigitalinnovation.com/'
];

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Invalid CSRF token.';
    } else {
        $settings = $_POST['settings'] ?? [];
        
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (:key, :val) 
                                  ON DUPLICATE KEY UPDATE setting_value = :val2");
            
            foreach ($settings as $key => $val) {
                $trimmedVal = trim($val);
                $stmt->execute([':key' => $key, ':val' => $trimmedVal, ':val2' => $trimmedVal]);
            }
            
            $pdo->commit();
            $successMsg = "Site settings and operational timings updated successfully.";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errorMsg = "Database error: " . $e->getMessage();
        }
    }
}

// Fetch current settings from database
$stmt = $pdo->query("SELECT * FROM site_settings");
$rawSettings = $stmt ? $stmt->fetchAll() : [];
$s = [];
foreach ($rawSettings as $row) {
    $s[$row['setting_key']] = $row['setting_value'];
}

// Auto-seed missing or blank defaults in DB and in $s so inputs are never blank
foreach ($default_settings as $k => $defVal) {
    if (!isset($s[$k]) || trim($s[$k]) === '') {
        $s[$k] = $defVal;
        try {
            $insStmt = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (:key, :val) 
                                      ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $insStmt->execute([':key' => $k, ':val' => $defVal]);
        } catch (Exception $e) {}
    }
}

$csrfToken = generate_csrf_token();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1">Resort &amp; Operational Settings</h2>
        <p class="text-muted mb-0">Configure contact info, swimming pool timings, management team, and resort policies dynamically</p>
    </div>
</div>

<?php if ($errorMsg): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo htmlspecialchars($errorMsg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
<?php if ($successMsg): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i> <?php echo htmlspecialchars($successMsg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <form method="POST" action="site_settings.php">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
            
            <!-- SECTION 1: Operational Timings & Policies -->
            <div class="p-3 mb-4 rounded border bg-light">
                <div class="d-flex align-items-center mb-3">
                    <i class="bi bi-clock-history text-primary fs-3 me-2"></i>
                    <div>
                        <h5 class="mb-0 fw-bold text-dark">Operational Timings &amp; Core Policies</h5>
                        <small class="text-muted">Dynamic schedules and policies displayed on Rules &amp; Regulations, Contact page, and booking vouchers.</small>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Pool Display Timings <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="settings[swimming_pool_timings]" value="<?php echo htmlspecialchars($s['swimming_pool_timings']); ?>" placeholder="e.g. 10:00 AM - 9:30 PM">
                        <small class="text-muted">Active on website: <strong><?php echo htmlspecialchars($s['swimming_pool_timings']); ?></strong></small>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Pool Presets</label>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-primary btn-sm flex-fill" onclick="document.querySelector('[name=\'settings[swimming_pool_timings]\']').value = '10:00 AM - 9:30 PM';">
                                9:30 PM Close
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm flex-fill" onclick="document.querySelector('[name=\'settings[swimming_pool_timings]\']').value = '10:00 AM - 9:00 PM';">
                                9:00 PM Close
                            </button>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Status</label>
                        <span class="badge bg-success-subtle text-success border border-success-subtle d-block p-2 text-center">
                            <i class="bi bi-check-circle me-1"></i> Configurable &amp; Live
                        </span>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Pool Timing / Season Notice (Optional)</label>
                        <input type="text" class="form-control" name="settings[swimming_pool_timing_note]" value="<?php echo htmlspecialchars($s['swimming_pool_timing_note']); ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Standard Check-In Time <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="settings[check_in_time]" value="<?php echo htmlspecialchars($s['check_in_time']); ?>" placeholder="e.g. 12:30 PM">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Standard Check-Out Time <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="settings[check_out_time]" value="<?php echo htmlspecialchars($s['check_out_time']); ?>" placeholder="e.g. 11:00 AM">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Advance Deposit Policy Note</label>
                        <input type="text" class="form-control" name="settings[advance_deposit_note]" value="<?php echo htmlspecialchars($s['advance_deposit_note']); ?>" placeholder="e.g. 50% deposit required for confirmed reservations">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Outside Food Policy Note</label>
                        <input type="text" class="form-control" name="settings[outside_food_note]" value="<?php echo htmlspecialchars($s['outside_food_note']); ?>" placeholder="e.g. Strictly not allowed">
                    </div>
                </div>
            </div>

            <!-- SECTION 2: Resort Information & Contact Details -->
            <div class="row">
                <!-- Col 1: General & Location Info -->
                <div class="col-md-6 mb-4">
                    <h5 class="mb-3 border-bottom pb-2 fw-bold text-dark"><i class="bi bi-building me-2 text-primary"></i>Resort Information</h5>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Resort Name</label>
                        <input type="text" class="form-control" name="settings[resort_name]" value="<?php echo htmlspecialchars($s['resort_name']); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Restaurant Name (Phase 7)</label>
                        <input type="text" class="form-control" name="settings[restaurant_name]" value="<?php echo htmlspecialchars($s['restaurant_name']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Physical Address</label>
                        <textarea class="form-control" name="settings[address]" rows="3"><?php echo htmlspecialchars($s['address']); ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Front Office Support Note</label>
                        <input type="text" class="form-control" name="settings[front_office_note]" value="<?php echo htmlspecialchars($s['front_office_note']); ?>" placeholder="e.g. Open 24/7 for assisted check-in & guest support.">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Google Maps Embed Iframe URL</label>
                        <textarea class="form-control" name="settings[google_maps_embed]" rows="3" placeholder="Paste embed code or URL here"><?php echo htmlspecialchars($s['google_maps_embed']); ?></textarea>
                    </div>
                </div>
                
                <!-- Col 2: Contact & Social -->
                <div class="col-md-6 mb-4">
                    <h5 class="mb-3 border-bottom pb-2 fw-bold text-dark"><i class="bi bi-telephone me-2 text-primary"></i>Contact Details</h5>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Primary WhatsApp Number (Phase 6)</label>
                        <div class="input-group">
                            <span class="input-group-text text-success"><i class="bi bi-whatsapp"></i></span>
                            <input type="text" class="form-control" name="settings[whatsapp_number]" value="<?php echo htmlspecialchars($s['whatsapp_number']); ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Official Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="form-control" name="settings[email_address]" value="<?php echo htmlspecialchars($s['email_address']); ?>">
                        </div>
                    </div>
                    
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Primary Phone</label>
                            <input type="text" class="form-control" name="settings[phone_primary]" value="<?php echo htmlspecialchars($s['phone_primary']); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Secondary Phone</label>
                            <input type="text" class="form-control" name="settings[phone_secondary]" value="<?php echo htmlspecialchars($s['phone_secondary']); ?>">
                        </div>
                    </div>
                    
                    <h5 class="mb-3 mt-4 border-bottom pb-2 fw-bold text-dark"><i class="bi bi-share me-2 text-primary"></i>Social Links</h5>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Facebook URL</label>
                        <input type="url" class="form-control" name="settings[facebook_link]" value="<?php echo htmlspecialchars($s['facebook_link']); ?>">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Instagram URL</label>
                        <input type="url" class="form-control" name="settings[instagram_link]" value="<?php echo htmlspecialchars($s['instagram_link']); ?>">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Twitter/X URL</label>
                        <input type="url" class="form-control" name="settings[twitter_link]" value="<?php echo htmlspecialchars($s['twitter_link']); ?>">
                    </div>
                </div>
            </div>

            <!-- SECTION 3: Resort Management Team (All Dynamic) -->
            <div class="p-3 mb-4 rounded border bg-light">
                <h5 class="mb-3 fw-bold text-dark"><i class="bi bi-people me-2 text-primary"></i>Resort Management Team (Dynamic Website Display)</h5>
                <p class="text-muted small mb-3">All leadership cards, titles, bios, and direct contact numbers are managed here and displayed dynamically on the Contact page.</p>

                <div class="row g-3">
                    <!-- Proprietor -->
                    <div class="col-md-4">
                        <div class="p-3 bg-white rounded border h-100">
                            <span class="badge bg-warning text-dark mb-2">Leadership 1</span>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Full Name</label>
                                <input type="text" class="form-control form-control-sm" name="settings[proprietor_name]" value="<?php echo htmlspecialchars($s['proprietor_name']); ?>">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Role Title</label>
                                <input type="text" class="form-control form-control-sm" name="settings[proprietor_title]" value="<?php echo htmlspecialchars($s['proprietor_title']); ?>">
                            </div>
                            <div class="mb-0">
                                <label class="form-label small fw-semibold">Bio / Description</label>
                                <textarea class="form-control form-control-sm" name="settings[proprietor_bio]" rows="3"><?php echo htmlspecialchars($s['proprietor_bio']); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Finance Head -->
                    <div class="col-md-4">
                        <div class="p-3 bg-white rounded border h-100">
                            <span class="badge bg-primary mb-2">Leadership 2</span>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Full Name</label>
                                <input type="text" class="form-control form-control-sm" name="settings[finance_head_name]" value="<?php echo htmlspecialchars($s['finance_head_name']); ?>">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Role Title</label>
                                <input type="text" class="form-control form-control-sm" name="settings[finance_head_title]" value="<?php echo htmlspecialchars($s['finance_head_title']); ?>">
                            </div>
                            <div class="mb-0">
                                <label class="form-label small fw-semibold">Bio / Description</label>
                                <textarea class="form-control form-control-sm" name="settings[finance_head_bio]" rows="3"><?php echo htmlspecialchars($s['finance_head_bio']); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Resort Manager -->
                    <div class="col-md-4">
                        <div class="p-3 bg-white rounded border h-100">
                            <span class="badge bg-success mb-2">Leadership 3</span>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Full Name</label>
                                <input type="text" class="form-control form-control-sm" name="settings[manager_name]" value="<?php echo htmlspecialchars($s['manager_name']); ?>">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Role Title</label>
                                <input type="text" class="form-control form-control-sm" name="settings[manager_title]" value="<?php echo htmlspecialchars($s['manager_title']); ?>">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Direct Phone</label>
                                <input type="text" class="form-control form-control-sm" name="settings[manager_phone]" value="<?php echo htmlspecialchars($s['manager_phone']); ?>">
                            </div>
                            <div class="mb-0">
                                <label class="form-label small fw-semibold">Bio / Description</label>
                                <textarea class="form-control form-control-sm" name="settings[manager_bio]" rows="2"><?php echo htmlspecialchars($s['manager_bio']); ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION 4: Developer & Agency Credits (All Dynamic) -->
            <div class="p-3 mb-4 rounded border bg-light">
                <h5 class="mb-3 fw-bold text-dark"><i class="bi bi-code-slash me-2 text-primary"></i>Website Developer &amp; Agency Credits</h5>
                <p class="text-muted small mb-3">Dynamically powers the "Design &amp; Developed by" footer credits across all public web pages, the admin footer, and the admin login screen without hardcoding.</p>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Developer / Agency Name</label>
                        <input type="text" class="form-control" name="settings[developer_name]" value="<?php echo htmlspecialchars($s['developer_name'] ?? 'AI Digital Innovation'); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Developer Website URL</label>
                        <input type="url" class="form-control" name="settings[developer_url]" value="<?php echo htmlspecialchars($s['developer_url'] ?? 'https://aidigitalinnovation.com/'); ?>">
                    </div>
                </div>
            </div>
            
            <div class="mt-3 pt-3 border-top d-flex justify-content-end">
                <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                    <i class="bi bi-save me-1"></i> Save All Settings
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once ROOT_PATH . '/views/admin/layouts/footer.php'; ?>
