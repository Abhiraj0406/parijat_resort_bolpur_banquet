<?php
// admin/index.php
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/includes/header.php';

// 1. Total Rooms
try {
    $totalRoomsStmt = $pdo->query("SELECT COALESCE(SUM(total_rooms), 0) FROM room_categories WHERE status = 'active'");
    $totalRooms = (int)$totalRoomsStmt->fetchColumn();
} catch (Exception $e) {
    $totalRooms = 0;
}

// 2. New Booking Enquiries
try {
    $newBookingsStmt = $pdo->query("SELECT COUNT(*) FROM booking_inquiries WHERE status = 'new'");
    $newBookings = (int)$newBookingsStmt->fetchColumn();
} catch (Exception $e) {
    $newBookings = 0;
}

// 3. Unread Contact Messages
try {
    $newContactsStmt = $pdo->query("SELECT COUNT(*) FROM contact_inquiries WHERE status IN ('new', 'unread')");
    $newContacts = (int)$newContactsStmt->fetchColumn();
} catch (Exception $e) {
    $newContacts = 0;
}

$today = date('Y-m-d');

// 4. Occupied & Available Rooms today
try {
    $occupiedStmt = $pdo->prepare("SELECT COALESCE(SUM(number_of_rooms), 0) FROM booking_inquiries WHERE status = 'confirmed' AND check_in <= :today AND check_out >= :today");
    $occupiedStmt->execute([':today' => $today]);
    $occupiedRooms = (int)$occupiedStmt->fetchColumn();
} catch (Exception $e) {
    $occupiedRooms = 0;
}
$availableRooms = max(0, $totalRooms - $occupiedRooms);

// 5. Today's Check-ins & Check-outs
try {
    $checkinStmt = $pdo->prepare("SELECT b.*, c.name AS category_name FROM booking_inquiries b LEFT JOIN room_categories c ON b.category_id = c.id WHERE b.status != 'cancelled' AND b.check_in = :today ORDER BY b.id DESC LIMIT 5");
    $checkinStmt->execute([':today' => $today]);
    $todayArrivalList = $checkinStmt->fetchAll();
    $todayCheckins = count($todayArrivalList);
} catch (Exception $e) {
    $todayArrivalList = [];
    $todayCheckins = 0;
}

try {
    $checkoutStmt = $pdo->prepare("SELECT b.*, c.name AS category_name FROM booking_inquiries b LEFT JOIN room_categories c ON b.category_id = c.id WHERE b.status != 'cancelled' AND b.check_out = :today ORDER BY b.id DESC LIMIT 5");
    $checkoutStmt->execute([':today' => $today]);
    $todayDepartureList = $checkoutStmt->fetchAll();
    $todayCheckouts = count($todayDepartureList);
} catch (Exception $e) {
    $todayDepartureList = [];
    $todayCheckouts = 0;
}

// 6. Last 7 Days Booking Enquiries Chart Data
$chartDates = [];
$chartBookings = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chartDates[] = date('d M', strtotime("-$i days"));
    try {
        $dayStmt = $pdo->prepare("SELECT COUNT(*) FROM booking_inquiries WHERE DATE(created_at) = :date");
        $dayStmt->execute([':date' => $date]);
        $chartBookings[] = (int)$dayStmt->fetchColumn();
    } catch (Exception $e) {
        $chartBookings[] = 0;
    }
}
$chartDatesJson = json_encode($chartDates);
$chartBookingsJson = json_encode($chartBookings);

// 7. Recent 5 Booking Enquiries
try {
    $recentStmt = $pdo->query("SELECT b.*, c.name AS category_name
                               FROM booking_inquiries b
                               LEFT JOIN room_categories c ON b.category_id = c.id
                               ORDER BY b.created_at DESC LIMIT 5");
    $recentBookings = $recentStmt->fetchAll();
} catch (Exception $e) {
    $recentBookings = [];
}

// 8. Active Room Categories Overview
try {
    $catStmt = $pdo->query("SELECT id, name, total_rooms, status FROM room_categories ORDER BY id ASC");
    $roomCategories = $catStmt->fetchAll();
} catch (Exception $e) {
    $roomCategories = [];
}

$hour = (int)date('G');
$greeting = ($hour < 12) ? 'Good Morning' : (($hour < 17) ? 'Good Afternoon' : 'Good Evening');
$adminName = htmlspecialchars($_SESSION['admin_username'] ?? 'Admin');
?>

<!-- 1. HERO GREETING & SCENIC BANNER -->
<div class="pr-hero-row">
    <div class="pr-greeting-col">
        <div class="pr-welcome-subtitle">WELCOME BACK,</div>
        <h1 class="pr-welcome-title"><?php echo $greeting; ?>, <?php echo ucfirst($adminName); ?>!</h1>
        <p class="pr-welcome-desc">Here's an overview of Parijat Resort &amp; Banquet today.</p>

        <div class="pr-date-weather">
            <div class="pr-date-chip">
                <i class="bi bi-calendar4 text-success"></i>
                <span><?php echo date('l, j F Y'); ?></span>
            </div>
        </div>
    </div>

    <div class="pr-banner-card d-none d-lg-flex">
        <div class="pr-banner-content">
            <div class="pr-banner-logo">
                <i class="bi bi-flower3"></i>
                <span>Parijat Resort &amp; Banquet</span>
            </div>
            <div class="pr-banner-tagline">A perfect stay, every time</div>
        </div>
    </div>
</div>

<!-- 2. STAT CARDS (REAL DB METRICS) -->
<div class="pr-stats-grid">
    <div class="pr-stat-card">
        <div class="pr-stat-icon-wrap icon-bg-teal">
            <i class="bi bi-door-closed"></i>
        </div>
        <div class="pr-stat-label">Total Rooms</div>
        <div class="pr-stat-value"><?php echo $totalRooms; ?></div>
        <div class="pr-stat-desc">Active rooms in resort</div>
    </div>

    <div class="pr-stat-card">
        <div class="pr-stat-icon-wrap icon-bg-green">
            <i class="bi bi-shield-check"></i>
        </div>
        <div class="pr-stat-label">Available Rooms</div>
        <div class="pr-stat-value"><?php echo $availableRooms; ?></div>
        <div class="pr-stat-desc"><?php echo $occupiedRooms; ?> occupied today</div>
    </div>

    <div class="pr-stat-card">
        <div class="pr-stat-icon-wrap icon-bg-blue">
            <i class="bi bi-person-check"></i>
        </div>
        <div class="pr-stat-label">Today's Check-ins</div>
        <div class="pr-stat-value"><?php echo $todayCheckins; ?></div>
        <div class="pr-stat-desc">Scheduled arrivals today</div>
    </div>

    <div class="pr-stat-card">
        <div class="pr-stat-icon-wrap icon-bg-amber">
            <i class="bi bi-person-dash"></i>
        </div>
        <div class="pr-stat-label">Today's Check-outs</div>
        <div class="pr-stat-value"><?php echo $todayCheckouts; ?></div>
        <div class="pr-stat-desc">Scheduled departures today</div>
    </div>

    <div class="pr-stat-card">
        <div class="pr-stat-icon-wrap icon-bg-purple">
            <i class="bi bi-calendar-plus"></i>
        </div>
        <div class="pr-stat-label">New Enquiries</div>
        <div class="pr-stat-value"><?php echo $newBookings; ?></div>
        <div class="pr-stat-desc">Pending booking enquiries</div>
    </div>

    <div class="pr-stat-card">
        <div class="pr-stat-icon-wrap icon-bg-emerald">
            <i class="bi bi-envelope-open"></i>
        </div>
        <div class="pr-stat-label">Unread Messages</div>
        <div class="pr-stat-value"><?php echo $newContacts; ?></div>
        <div class="pr-stat-desc">Contact form messages</div>
    </div>
</div>

<!-- 3. MIDDLE ROW (7-DAY ENQUIRIES CHART & TODAY'S ARRIVALS/DEPARTURES) -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="pr-card h-100">
            <div class="pr-card-header">
                <div class="pr-card-title">
                    <i class="bi bi-bar-chart-line"></i>
                    <span>Booking Enquiries (Last 7 Days)</span>
                </div>
                <a href="bookings.php" class="pr-view-all">View All &rarr;</a>
            </div>
            <div style="height: 240px; position: relative;">
                <canvas id="weeklyBookingsChart"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="pr-card h-100">
            <div class="pr-card-header">
                <div class="pr-card-title">
                    <i class="bi bi-calendar-event"></i>
                    <span>Today's Arrivals &amp; Departures</span>
                </div>
                <a href="bookings.php" class="pr-view-all">View All &rarr;</a>
            </div>

            <div class="pr-activity-section">
                <div class="pr-activity-header">
                    <div class="pr-activity-tag tag-arrival">
                        <i class="bi bi-box-arrow-in-right"></i> Arrivals <span><?php echo $todayCheckins; ?></span>
                    </div>
                </div>
                <?php if (!empty($todayArrivalList)): ?>
                    <?php foreach ($todayArrivalList as $arr): ?>
                        <div class="pr-activity-item">
                            <span class="pr-activity-time"><?php echo htmlspecialchars($arr['guest_name'] ?? 'Guest'); ?></span>
                            <span class="pr-activity-guest"><?php echo (int)($arr['adults'] ?? 1); ?> Adults</span>
                            <span class="pr-activity-room"><?php echo htmlspecialchars($arr['category_name'] ?? 'Room'); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted small mb-0 py-2">No arrivals scheduled for today.</p>
                <?php endif; ?>
            </div>

            <div class="pr-activity-section mt-3">
                <div class="pr-activity-header">
                    <div class="pr-activity-tag tag-departure">
                        <i class="bi bi-box-arrow-right"></i> Departures <span><?php echo $todayCheckouts; ?></span>
                    </div>
                </div>
                <?php if (!empty($todayDepartureList)): ?>
                    <?php foreach ($todayDepartureList as $dep): ?>
                        <div class="pr-activity-item">
                            <span class="pr-activity-time"><?php echo htmlspecialchars($dep['guest_name'] ?? 'Guest'); ?></span>
                            <span class="pr-activity-guest"><?php echo (int)($dep['adults'] ?? 1); ?> Adults</span>
                            <span class="pr-activity-room"><?php echo htmlspecialchars($dep['category_name'] ?? 'Room'); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted small mb-0 py-2">No departures scheduled for today.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- 4. BOTTOM ROW (RECENT BOOKING ENQUIRIES & ROOM CATEGORIES) -->
<div class="row g-4">
    <div class="col-lg-8">
        <div class="pr-card h-100">
            <div class="pr-card-header">
                <div class="pr-card-title">
                    <i class="bi bi-calendar-check"></i>
                    <span>Recent Booking Enquiries</span>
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
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recentBookings)): ?>
                            <?php foreach ($recentBookings as $rb): ?>
                                <?php
                                    $status = strtolower($rb['status'] ?? 'new');
                                    $statusClass = ($status === 'confirmed') ? 'status-checked-in' : (($status === 'contacted') ? 'status-arriving' : 'status-booked');
                                ?>
                                <tr>
                                    <td class="fw-bold"><?php echo htmlspecialchars($rb['guest_name'] ?? 'Guest'); ?></td>
                                    <td><?php echo htmlspecialchars($rb['category_name'] ?? 'General Enquiry'); ?></td>
                                    <td><?php echo !empty($rb['check_in']) ? date('d M Y', strtotime($rb['check_in'])) : '-'; ?></td>
                                    <td><?php echo !empty($rb['check_out']) ? date('d M Y', strtotime($rb['check_out'])) : '-'; ?></td>
                                    <td><span class="pr-status-badge <?php echo $statusClass; ?>"><?php echo ucfirst($status); ?></span></td>
                                    <td>
                                        <a href="edit_booking.php?id=<?php echo (int)$rb['id']; ?>" class="btn btn-sm btn-outline-success py-0 px-2">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No booking enquiries found yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="pr-card h-100">
            <div class="pr-card-header">
                <div class="pr-card-title">
                    <i class="bi bi-door-open"></i>
                    <span>Room Categories</span>
                </div>
                <a href="room_categories.php" class="pr-view-all">Manage &rarr;</a>
            </div>

            <?php if (!empty($roomCategories)): ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($roomCategories as $cat): ?>
                        <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-semibold text-dark small"><?php echo htmlspecialchars($cat['name']); ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;"><?php echo (int)$cat['total_rooms']; ?> Rooms</div>
                            </div>
                            <span class="badge <?php echo ($cat['status'] === 'active') ? 'bg-success' : 'bg-secondary'; ?>">
                                <?php echo ucfirst($cat['status']); ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-muted small mb-0">No room categories configured.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Chart Initialization Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctxBookings = document.getElementById('weeklyBookingsChart');
    if (ctxBookings) {
        new Chart(ctxBookings, {
            type: 'bar',
            data: {
                labels: <?php echo $chartDatesJson; ?>,
                datasets: [{
                    label: 'Booking Enquiries',
                    data: <?php echo $chartBookingsJson; ?>,
                    backgroundColor: '#10b981',
                    borderRadius: 6,
                    barThickness: 28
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
                        ticks: { font: { size: 11 } }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, precision: 0, font: { size: 11 } },
                        grid: { color: '#f1f5f3' }
                    }
                }
            }
        });
    }
});
</script>

<?php require_once __DIR__.'/includes/footer.php'; ?>
