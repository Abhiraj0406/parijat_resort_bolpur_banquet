<?php
// views/admin/dashboard/index.php
// config loaded via ROOT_PATH below
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 3));
if (!isset($pdo)) { require_once ROOT_PATH . '/includes/config.php'; }
require_once ROOT_PATH . '/views/admin/layouts/header.php';

// Quick stats queries from database
try {
    $totalRoomsStmt = $pdo->query('SELECT SUM(total_rooms) FROM room_categories WHERE status = "active"');
    $totalRooms = (int)$totalRoomsStmt->fetchColumn();
} catch (Exception $e) {
    $totalRooms = 0;
}

try {
    $catCountStmt = $pdo->query('SELECT COUNT(*) FROM room_categories WHERE status = "active"');
    $categoryCount = (int)$catCountStmt->fetchColumn();
} catch (Exception $e) {
    $categoryCount = 0;
}

try {
    $newBookingsStmt = $pdo->query("SELECT COUNT(*) FROM booking_inquiries WHERE status = 'new'");
    $newBookings = (int)$newBookingsStmt->fetchColumn();
} catch (Exception $e) {
    $newBookings = 0;
}

try {
    $newContactsStmt = $pdo->query("SELECT COUNT(*) FROM contact_inquiries WHERE status IN ('new', 'unread')");
    $newContacts = (int)$newContactsStmt->fetchColumn();
} catch (Exception $e) {
    $newContacts = 0;
}

// DYNAMIC DASHBOARD METRICS
$today = date('Y-m-d');

// 1. Occupied Rooms (Confirmed bookings whose check-in and check-out overlap with today)
try {
    $occupiedStmt = $pdo->prepare("SELECT SUM(number_of_rooms) FROM booking_inquiries WHERE status IN ('confirmed') AND check_in <= :today AND check_out >= :today");
    $occupiedStmt->execute([':today' => $today]);
    $occupiedRooms = (int)$occupiedStmt->fetchColumn();
} catch (Exception $e) {
    $occupiedRooms = 0;
}

// 2. Available Rooms
$availableRooms = max(0, $totalRooms - $occupiedRooms);

// 3. Today's Check-ins
try {
    $checkinStmt = $pdo->prepare("SELECT b.*, c.name as category_name FROM booking_inquiries b LEFT JOIN room_categories c ON b.category_id = c.id WHERE b.status != 'cancelled' AND b.check_in = :today ORDER BY b.id DESC");
    $checkinStmt->execute([':today' => $today]);
    $todayArrivalsList = $checkinStmt->fetchAll();
    $todayCheckins = count($todayArrivalsList);
} catch (Exception $e) {
    $todayArrivalsList = [];
    $todayCheckins = 0;
}

// 4. Today's Check-outs
try {
    $checkoutStmt = $pdo->prepare("SELECT b.*, c.name as category_name FROM booking_inquiries b LEFT JOIN room_categories c ON b.category_id = c.id WHERE b.status != 'cancelled' AND b.check_out = :today ORDER BY b.id DESC");
    $checkoutStmt->execute([':today' => $today]);
    $todayDeparturesList = $checkoutStmt->fetchAll();
    $todayCheckouts = count($todayDeparturesList);
} catch (Exception $e) {
    $todayDeparturesList = [];
    $todayCheckouts = 0;
}

// 5. Occupancy Rate
$occupancyRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100) : 0;

// 6. Total Revenue (Confirmed bookings)
try {
    $revStmt = $pdo->query("SELECT COALESCE(SUM(estimated_total), 0) FROM booking_inquiries WHERE status = 'confirmed'");
    $totalRevenue = (float)$revStmt->fetchColumn();
} catch (Exception $e) {
    $totalRevenue = 0.00;
}

// 7. Dynamic Chart Data (Last 7 Days)
$chartDates = [];
$chartBookings = [];
$chartRevenue = [];
$chartOccupancy = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chartDates[] = date('D, j M', strtotime("-$i days"));
    
    try {
        $dayStmt = $pdo->prepare("SELECT COUNT(*) FROM booking_inquiries WHERE DATE(created_at) = :date");
        $dayStmt->execute([':date' => $date]);
        $chartBookings[] = (int)$dayStmt->fetchColumn();
        
        $dayRevStmt = $pdo->prepare("SELECT COALESCE(SUM(estimated_total), 0) FROM booking_inquiries WHERE status = 'confirmed' AND DATE(created_at) = :date");
        $dayRevStmt->execute([':date' => $date]);
        $chartRevenue[] = (float)$dayRevStmt->fetchColumn();
        
        if ($totalRooms > 0) {
            $dayOccStmt = $pdo->prepare("SELECT COALESCE(SUM(number_of_rooms), 0) FROM booking_inquiries WHERE status = 'confirmed' AND check_in <= :date AND check_out >= :date");
            $dayOccStmt->execute([':date' => $date]);
            $occCount = (int)$dayOccStmt->fetchColumn();
            $chartOccupancy[] = round(($occCount / $totalRooms) * 100);
        } else {
            $chartOccupancy[] = 0;
        }
    } catch (Exception $e) {
        $chartBookings[] = 0;
        $chartRevenue[] = 0;
        $chartOccupancy[] = 0;
    }
}
$chartDatesJson = json_encode($chartDates);
$chartBookingsJson = json_encode($chartBookings);
$chartRevenueJson = json_encode($chartRevenue);
$chartOccupancyJson = json_encode($chartOccupancy);

// Fetch 5 recent bookings or inquiries
try {
    $recentStmt = $pdo->query("SELECT b.*, c.name as category_name 
                               FROM booking_inquiries b 
                               LEFT JOIN room_categories c ON b.category_id = c.id 
                               ORDER BY b.created_at DESC LIMIT 5");
    $recentBookings = $recentStmt->fetchAll();
} catch (Exception $e) {
    $recentBookings = [];
}

// Dynamic Greeting based on time and logged in user
$hour = (int)date('G');
if ($hour >= 5 && $hour < 12) {
    $greeting = 'Good Morning';
} elseif ($hour >= 12 && $hour < 17) {
    $greeting = 'Good Afternoon';
} else {
    $greeting = 'Good Evening';
}
$displayName = $_SESSION['admin_name'] ?? $_SESSION['admin_username'] ?? 'Administrator';
?>

<!-- 1. HERO GREETING & SCENIC BANNER -->
<div class="pr-hero-row">
    <div class="pr-greeting-col">
        <div class="pr-welcome-subtitle">WELCOME BACK,</div>
        <h1 class="pr-welcome-title"><?php echo $greeting; ?>, <?php echo htmlspecialchars($displayName); ?>!</h1>
        <p class="pr-welcome-desc">Here's what's happening at Parijat Resort today.</p>
        
        <div class="pr-date-weather">
            <div class="pr-date-chip">
                <i class="bi bi-calendar4 text-success"></i>
                <span><?php echo date('l, j F Y'); ?></span>
            </div>
            <span class="pr-divider-dot">|</span>
            <div class="pr-weather-chip">
                <span><i class="bi bi-clock me-1 text-primary"></i> Live Resort Overview</span>
            </div>
        </div>
    </div>

    <!-- Resort Panoramic Card Banner -->
    <div class="pr-banner-card d-none d-lg-flex">
        <div class="pr-banner-content">
            <div class="pr-banner-logo">
                <i class="bi bi-flower3"></i>
                <span>Parijat Resort</span>
            </div>
            <div class="pr-banner-tagline">Stay &middot; Relax &middot; Reconnect</div>
        </div>
    </div>
</div>

<!-- 2. STAT CARDS (6 CARDS GRID) -->
<div class="pr-stats-grid">
    <!-- Card 1: Total Rooms -->
    <div class="pr-stat-card">
        <div class="pr-stat-icon-wrap icon-bg-teal">
            <i class="bi bi-door-closed"></i>
        </div>
        <div class="pr-stat-label">Total Rooms</div>
        <div class="pr-stat-value"><?php echo $totalRooms; ?></div>
        <div class="pr-stat-desc"><?php echo $categoryCount; ?> categories configured</div>
        <div class="pr-stat-trend neutral">
            <i class="bi bi-dot"></i> Live Capacity
        </div>
    </div>

    <!-- Card 2: Available Rooms -->
    <div class="pr-stat-card">
        <div class="pr-stat-icon-wrap icon-bg-green">
            <i class="bi bi-shield-check"></i>
        </div>
        <div class="pr-stat-label">Available Rooms</div>
        <div class="pr-stat-value"><?php echo $availableRooms; ?></div>
        <div class="pr-stat-desc">Ready for new bookings</div>
        <div class="pr-stat-trend <?php echo $availableRooms > 0 ? 'up' : 'neutral'; ?>">
            <i class="bi <?php echo $availableRooms > 0 ? 'bi-check-circle' : 'bi-dash'; ?>"></i> <?php echo $availableRooms > 0 ? 'Ready' : '0 Available'; ?>
        </div>
    </div>

    <!-- Card 3: Today's Check-ins -->
    <div class="pr-stat-card">
        <div class="pr-stat-icon-wrap icon-bg-blue">
            <i class="bi bi-person-check"></i>
        </div>
        <div class="pr-stat-label">Today's Check-ins</div>
        <div class="pr-stat-value"><?php echo $todayCheckins; ?></div>
        <div class="pr-stat-desc">Guests arriving today</div>
        <div class="pr-stat-trend neutral">
            <i class="bi bi-calendar2-check"></i> Today
        </div>
    </div>

    <!-- Card 4: Today's Check-outs -->
    <div class="pr-stat-card">
        <div class="pr-stat-icon-wrap icon-bg-amber">
            <i class="bi bi-person-dash"></i>
        </div>
        <div class="pr-stat-label">Today's Check-outs</div>
        <div class="pr-stat-value"><?php echo $todayCheckouts; ?></div>
        <div class="pr-stat-desc">Guests leaving today</div>
        <div class="pr-stat-trend neutral">
            <i class="bi bi-box-arrow-right"></i> Today
        </div>
    </div>

    <!-- Card 5: Occupancy Rate -->
    <div class="pr-stat-card">
        <div class="pr-stat-icon-wrap icon-bg-purple">
            <i class="bi bi-pie-chart"></i>
        </div>
        <div class="pr-stat-label">Occupancy Rate</div>
        <div class="pr-stat-value"><?php echo $occupancyRate; ?>%</div>
        <div class="pr-stat-desc"><?php echo $occupiedRooms; ?> of <?php echo $totalRooms; ?> rooms occupied</div>
        <div class="pr-stat-trend neutral">
            <i class="bi bi-speedometer2"></i> Current Status
        </div>
    </div>

    <!-- Card 6: Total Revenue -->
    <div class="pr-stat-card">
        <div class="pr-stat-icon-wrap icon-bg-emerald">
            <i class="bi bi-currency-rupee"></i>
        </div>
        <div class="pr-stat-label">Total Revenue</div>
        <div class="pr-stat-value">&#8377; <?php echo number_format($totalRevenue, 0); ?></div>
        <div class="pr-stat-desc">Confirmed bookings total</div>
        <div class="pr-stat-trend neutral">
            <i class="bi bi-cash-stack"></i> Confirmed
        </div>
    </div>
</div>

<!-- 3. MIDDLE ROW (CHARTS & ARRIVALS/DEPARTURES) -->
<div class="pr-middle-grid">
    <!-- Weekly Bookings & Revenue Chart -->
    <div class="pr-card">
        <div class="pr-card-header">
            <div class="pr-card-title">
                <i class="bi bi-calendar2-range"></i>
                <span>Weekly Bookings & Revenue</span>
            </div>
            <div class="pr-pill-toggle">
                <button type="button" class="pr-pill-btn active" id="btnChartBookings">Bookings</button>
                <button type="button" class="pr-pill-btn" id="btnChartRevenue">Revenue</button>
            </div>
        </div>
        <div style="height: 220px; position: relative;">
            <canvas id="weeklyBookingsChart"></canvas>
        </div>
    </div>

    <!-- Occupancy Trend Line Chart -->
    <div class="pr-card">
        <div class="pr-card-header">
            <div class="pr-card-title">
                <i class="bi bi-graph-up-arrow"></i>
                <span>Occupancy Trend</span>
            </div>
        </div>
        <div style="height: 220px; position: relative;">
            <canvas id="occupancyTrendChart"></canvas>
        </div>
    </div>

    <!-- Today's Arrivals & Departures -->
    <div class="pr-card">
        <div class="pr-card-header">
            <div class="pr-card-title">
                <i class="bi bi-calendar-event"></i>
                <span>Today's Arrivals & Departures</span>
            </div>
        </div>

        <!-- Arrivals -->
        <div class="pr-activity-section">
            <div class="pr-activity-header">
                <div class="pr-activity-tag tag-arrival">
                    <i class="bi bi-box-arrow-in-right"></i> Arrivals <span><?php echo $todayCheckins; ?></span>
                </div>
                <a href="bookings.php" class="pr-view-all">View All &rarr;</a>
            </div>
            <?php if (!empty($todayArrivalsList)): ?>
                <?php foreach ($todayArrivalsList as $arr): ?>
                <div class="pr-activity-item">
                    <span class="pr-activity-time"><?php echo date('h:i A', strtotime($arr['created_at'])); ?></span>
                    <span class="pr-activity-guest"><?php echo htmlspecialchars($arr['guest_name']); ?></span>
                    <span class="pr-activity-room"><?php echo htmlspecialchars($arr['category_name'] ?? 'Room'); ?></span>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-muted text-center py-3" style="font-size: 0.82rem;">
                    <i class="bi bi-calendar-check d-block text-secondary fs-4 mb-1"></i>
                    No guest arrivals scheduled for today.
                </div>
            <?php endif; ?>
        </div>

        <!-- Departures -->
        <div class="pr-activity-section mt-3">
            <div class="pr-activity-header">
                <div class="pr-activity-tag tag-departure">
                    <i class="bi bi-box-arrow-right"></i> Departures <span><?php echo $todayCheckouts; ?></span>
                </div>
                <a href="bookings.php" class="pr-view-all">View All &rarr;</a>
            </div>
            <?php if (!empty($todayDeparturesList)): ?>
                <?php foreach ($todayDeparturesList as $dep): ?>
                <div class="pr-activity-item">
                    <span class="pr-activity-time"><?php echo date('h:i A', strtotime($dep['created_at'])); ?></span>
                    <span class="pr-activity-guest"><?php echo htmlspecialchars($dep['guest_name']); ?></span>
                    <span class="pr-activity-room"><?php echo htmlspecialchars($dep['category_name'] ?? 'Room'); ?></span>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-muted text-center py-3" style="font-size: 0.82rem;">
                    <i class="bi bi-box-arrow-right d-block text-secondary fs-4 mb-1"></i>
                    No guest departures scheduled for today.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- 4. BOTTOM ROW (RECENT BOOKINGS + ROOM STATUS + QUICK ACTIONS) -->
<div class="pr-bottom-grid">
    <!-- Recent Bookings Table -->
    <div class="pr-card">
        <div class="pr-card-header">
            <div class="pr-card-title">
                <i class="bi bi-calendar-check"></i>
                <span>Recent Bookings & Inquiries</span>
            </div>
            <a href="bookings.php" class="pr-view-all">View All &rarr;</a>
        </div>

        <div class="table-responsive">
            <table class="pr-table">
                <thead>
                    <tr>
                        <th>Guest Name</th>
                        <th>Room Category</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Status</th>
                        <th>Contact</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recentBookings)): ?>
                        <?php foreach ($recentBookings as $rb): ?>
                            <?php 
                                $status = strtolower($rb['status'] ?? 'new');
                                $statusClass = ($status == 'confirmed') ? 'status-checked-in' : (($status == 'contacted') ? 'status-arriving' : 'status-booked');
                                $statusLabel = ucfirst($status);
                            ?>
                            <tr>
                                <td class="fw-bold"><?php echo htmlspecialchars($rb['guest_name'] ?? 'Guest'); ?></td>
                                <td><?php echo htmlspecialchars($rb['category_name'] ?? 'Standard Room'); ?></td>
                                <td><?php echo !empty($rb['check_in']) ? date('d M Y', strtotime($rb['check_in'])) : '—'; ?></td>
                                <td><?php echo !empty($rb['check_out']) ? date('d M Y', strtotime($rb['check_out'])) : '—'; ?></td>
                                <td><span class="pr-status-badge <?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span></td>
                                <td class="small text-muted"><?php echo htmlspecialchars($rb['phone'] ?? ''); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary"></i>
                                    <div class="fw-semibold">No bookings or inquiries yet</div>
                                    <small class="d-block mb-2">New online inquiries and front desk reservations will appear here.</small>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Room Status (Live DB Metrics) -->
    <div class="pr-card">
        <div class="pr-card-header">
            <div class="pr-card-title">
                <i class="bi bi-building"></i>
                <span>Room Capacity & Status</span>
            </div>
            <a href="room_categories.php" class="pr-view-all">Manage &rarr;</a>
        </div>

        <div class="pr-room-status-grid">
            <div class="pr-mini-status-card status-card-avail">
                <div class="pr-mini-status-title">
                    <i class="bi bi-door-closed"></i> Available Rooms
                </div>
                <div class="pr-mini-status-val"><?php echo $availableRooms; ?></div>
                <div class="pr-mini-status-sub">Ready for new guest booking</div>
            </div>

            <div class="pr-mini-status-card status-card-occ">
                <div class="pr-mini-status-title">
                    <i class="bi bi-door-open"></i> Occupied Rooms
                </div>
                <div class="pr-mini-status-val"><?php echo $occupiedRooms; ?></div>
                <div class="pr-mini-status-sub">Currently booked guests</div>
            </div>

            <div class="pr-mini-status-card status-card-clean">
                <div class="pr-mini-status-title">
                    <i class="bi bi-grid"></i> Categories
                </div>
                <div class="pr-mini-status-val"><?php echo $categoryCount; ?></div>
                <div class="pr-mini-status-sub">Configured room categories</div>
            </div>

            <div class="pr-mini-status-card status-card-maint">
                <div class="pr-mini-status-title">
                    <i class="bi bi-bell"></i> New Inquiries
                </div>
                <div class="pr-mini-status-val"><?php echo $newBookings; ?></div>
                <div class="pr-mini-status-sub">Awaiting confirmation</div>
            </div>
        </div>
    </div>

    <!-- Quick Management Hub -->
    <div class="pr-card">
        <div class="pr-card-header">
            <div class="pr-card-title">
                <i class="bi bi-lightning-charge"></i>
                <span>Quick Setup & Operations</span>
            </div>
        </div>

        <div class="d-flex flex-column gap-2 p-1">
            <a href="room_categories.php" class="btn btn-outline-primary d-flex align-items-center justify-content-between p-2 text-decoration-none">
                <span><i class="bi bi-plus-circle me-2"></i> Add Room Category</span>
                <i class="bi bi-chevron-right small"></i>
            </a>
            <a href="room_images.php" class="btn btn-outline-secondary d-flex align-items-center justify-content-between p-2 text-decoration-none">
                <span><i class="bi bi-images me-2"></i> Manage Room Photos</span>
                <i class="bi bi-chevron-right small"></i>
            </a>
            <a href="restaurant.php" class="btn btn-outline-success d-flex align-items-center justify-content-between p-2 text-decoration-none">
                <span><i class="bi bi-cup-hot me-2"></i> Add Restaurant Menu Item</span>
                <i class="bi bi-chevron-right small"></i>
            </a>
            <a href="gallery.php" class="btn btn-outline-info d-flex align-items-center justify-content-between p-2 text-decoration-none">
                <span><i class="bi bi-images me-2"></i> Upload Photo to Gallery</span>
                <i class="bi bi-chevron-right small"></i>
            </a>
            <a href="site_settings.php" class="btn btn-outline-dark d-flex align-items-center justify-content-between p-2 text-decoration-none">
                <span><i class="bi bi-gear me-2"></i> Resort Settings & Contacts</span>
                <i class="bi bi-chevron-right small"></i>
            </a>
        </div>
    </div>
</div>

<!-- Chart Initialization Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Weekly Bookings & Revenue Chart (Bar + Line)
    const ctxBookings = document.getElementById('weeklyBookingsChart');
    if (ctxBookings) {
        new Chart(ctxBookings, {
            type: 'bar',
            data: {
                labels: <?php echo $chartDatesJson; ?>,
                datasets: [
                    {
                        type: 'line',
                        label: 'Revenue (₹)',
                        data: <?php echo $chartRevenueJson; ?>,
                        borderColor: '#6366f1',
                        backgroundColor: '#6366f1',
                        borderWidth: 2,
                        tension: 0.3,
                        yAxisID: 'y1'
                    },
                    {
                        type: 'bar',
                        label: 'Bookings',
                        data: <?php echo $chartBookingsJson; ?>,
                        backgroundColor: '#a7f3d0',
                        borderRadius: 6,
                        barThickness: 24,
                        yAxisID: 'y'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        align: 'end',
                        labels: {
                            boxWidth: 10,
                            font: { size: 10, family: 'Plus Jakarta Sans' },
                            usePointStyle: true
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 10 } }
                    },
                    y: {
                        position: 'left',
                        min: 0,
                        suggestedMax: 10,
                        ticks: { stepSize: 2, font: { size: 10 } },
                        grid: { color: '#f1f5f3' }
                    },
                    y1: {
                        position: 'right',
                        min: 0,
                        suggestedMax: 5000,
                        ticks: {
                            callback: function(val) { return '₹' + val.toLocaleString(); },
                            font: { size: 10 }
                        },
                        grid: { display: false }
                    }
                }
            }
        });
    }

    // 2. Occupancy Trend Line Chart
    const ctxOccupancy = document.getElementById('occupancyTrendChart');
    if (ctxOccupancy) {
        new Chart(ctxOccupancy, {
            type: 'line',
            data: {
                labels: <?php echo $chartDatesJson; ?>,
                datasets: [{
                    label: 'Occupancy %',
                    data: <?php echo $chartOccupancyJson; ?>,
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.08)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2.5,
                    pointBackgroundColor: '#10b981',
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 10 } }
                    },
                    y: {
                        min: 0,
                        max: 100,
                        ticks: {
                            callback: function(val) { return val + '%'; },
                            stepSize: 25,
                            font: { size: 10 }
                        },
                        grid: { color: '#f1f5f3' }
                    }
                }
            }
        });
    }
});
</script>

<?php require_once ROOT_PATH . '/views/admin/layouts/footer.php'; ?>
