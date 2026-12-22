<?php
// views/admin/layouts/header.php â€“ Admin panel layout header
// Requires config to be loaded (done by admin/index.php or admin/login.php front controller)
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 3));
if (!isset($pdo)) {
    require_once ROOT_PATH . '/includes/config.php';
}
// Ensure user is logged in
require_once ROOT_PATH . '/admin/auth.php';
requireLogin();

// Prevent browser from caching admin pages or redirect responses
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parijat Resort Admin</title>
    
    <link rel="icon" type="image/png" href="assets/images/favicon.ico">
    
    <!-- Local Third-Party Libraries -->
    <link rel="stylesheet" href="assets/libs/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/libs/bootstrap-icons/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/font-awesome.min.css">
    
    <!-- Main Design System & Custom Stylesheet -->
    <link rel="stylesheet" href="assets/css/main.css">
    <!-- Parijat Custom Luxury Dashboard Theme -->
    <link rel="stylesheet" href="assets/css/parijat_dashboard.css">
    <!-- Chart.js for Dashboard Charts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

    <!-- Sidebar Component -->
    <?php include __DIR__ . '/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="main-wrapper">

        <!-- Top Navbar Component matching reference design -->
        <header class="pr-top-navbar">
            <div class="d-flex align-items-center">
                <!-- Mobile sidebar toggle -->
                <button class="sidebar-toggle-btn me-3 d-xl-none" id="sidebar-toggle" aria-label="Toggle Navigation">
                    <i class="bi bi-list fs-4"></i>
                </button>
            </div>

            <!-- Search Bar Pill -->
            <div class="pr-search-container">
                <i class="bi bi-search pr-search-icon"></i>
                <input type="text" class="pr-search-input" placeholder="Search bookings, rooms, menu...">
            </div>

            <!-- Right Navbar: Notification Bell & Admin Profile -->
            <div class="pr-nav-right">
                <?php
                // Fetch dynamic notification count
                $notifCount = 0;
                $recentNotifs = [];
                if (isset($pdo)) {
                    try {
                        $stmtNotif = $pdo->query("SELECT id, guest_name, phone, created_at FROM booking_inquiries WHERE status = 'new' ORDER BY id DESC LIMIT 5");
                        $recentNotifs = $stmtNotif->fetchAll();
                        $notifCount = count($recentNotifs);
                    } catch (Exception $e) {
                        $notifCount = 0;
                    }
                }
                $adminName = $_SESSION['admin_name'] ?? $_SESSION['admin_username'] ?? 'Admin';
                $adminRole = ($_SESSION['admin_role'] ?? 'super') === 'super' ? 'Super Admin' : 'Resort Staff';
                $adminEmail = $_SESSION['admin_email'] ?? 'admin@parijatresortbolpur.com';
                ?>
                <!-- Notifications Dropdown -->
                <div class="dropdown me-2 me-sm-3">
                    <button class="pr-notify-btn" type="button" id="notifDropdown" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications" style="border: none; background: transparent;">
                        <i class="bi bi-bell"></i>
                        <?php if ($notifCount > 0): ?>
                            <span class="pr-notify-badge"><?php echo $notifCount; ?></span>
                        <?php endif; ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2 p-0" aria-labelledby="notifDropdown" style="width: 320px; border-radius: 8px; overflow: hidden;">
                        <li class="dropdown-header bg-light py-2 fw-bold text-dark border-bottom d-flex justify-content-between align-items-center">
                            <span>Notifications</span>
                            <span class="badge <?php echo $notifCount > 0 ? 'bg-danger' : 'bg-secondary'; ?>"><?php echo $notifCount; ?> New</span>
                        </li>
                        <?php if ($notifCount > 0): ?>
                            <?php foreach ($recentNotifs as $n): ?>
                            <li>
                                <a class="dropdown-item py-2 border-bottom" href="bookings.php">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 35px; height: 35px; flex-shrink: 0;">
                                            <i class="bi bi-envelope"></i>
                                        </div>
                                        <div class="overflow-hidden">
                                            <div class="text-dark fw-bold text-truncate" style="font-size: 0.85rem;">New Enquiry: <?php echo htmlspecialchars($n['guest_name']); ?></div>
                                            <div class="text-muted" style="font-size: 0.8rem;"><?php echo htmlspecialchars($n['phone']); ?></div>
                                            <div class="text-muted mt-0" style="font-size: 0.7rem;"><i class="bi bi-clock me-1"></i><?php echo date('d M, h:i A', strtotime($n['created_at'])); ?></div>
                                        </div>
                                    </div>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li class="text-center py-4 text-muted">
                                <i class="bi bi-bell-slash fs-4 d-block mb-1 text-secondary"></i>
                                <span style="font-size: 0.85rem;">No new notifications</span>
                            </li>
                        <?php endif; ?>
                        <li class="text-center py-2 bg-light border-top">
                            <a href="bookings.php" class="text-decoration-none text-primary fw-semibold" style="font-size: 0.85rem;">View all inquiries &rarr;</a>
                        </li>
                    </ul>
                </div>

                <!-- User Profile Dropdown -->
                <div class="dropdown">
                    <button class="pr-user-profile dropdown-toggle" type="button" id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold me-2" style="width: 36px; height: 36px;">
                            <?php echo strtoupper(substr($adminName, 0, 1)); ?>
                        </div>
                        <div class="pr-user-info d-none d-sm-block text-start">
                            <div class="pr-user-name fw-bold"><?php echo htmlspecialchars($adminName); ?></div>
                            <div class="pr-user-role small text-muted"><?php echo htmlspecialchars($adminRole); ?></div>
                        </div>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2" aria-labelledby="profileDropdown">
                        <li class="dropdown-header">
                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($adminName); ?></div>
                            <small class="text-muted"><?php echo htmlspecialchars($adminEmail); ?></small>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person me-2"></i>My Profile</a></li>
                        <li><a class="dropdown-item" href="site_settings.php"><i class="bi bi-gear me-2"></i>Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</a></li>
                    </ul>
                </div>
            </div>
        </header>
        <!-- END: Top Navbar -->
        
        <!-- Main Body Wrapper -->
        <div class="dashboard-inner-content">


