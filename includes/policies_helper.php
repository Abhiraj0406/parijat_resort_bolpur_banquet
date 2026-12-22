<?php
/**
 * Policies & Guidelines Helper
 * Handles dynamic policies and categories management, creation, deletion, and auto-seeding.
 */

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

/**
 * Initialize policy_categories table and modify policies.type if needed
 */
function init_policy_categories_table(PDO $pdo): void {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `policy_categories` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `slug` VARCHAR(64) NOT NULL UNIQUE,
            `name` VARCHAR(100) NOT NULL,
            `title` VARCHAR(150) NULL,
            `icon` VARCHAR(50) NOT NULL DEFAULT 'fa-shield',
            `sort_order` INT NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_policy_cat_sort` (`sort_order`, `name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Ensure policies.type column is VARCHAR(64) to support dynamic categories
        try {
            $pdo->exec("ALTER TABLE `policies` MODIFY COLUMN `type` VARCHAR(64) NOT NULL DEFAULT 'other'");
        } catch (Exception $e) {}

        // Check if categories table is empty, seed defaults; otherwise ensure any type used in policies exists
        $defaultCategories = [
            'checkin'      => ['slug' => 'checkin', 'name' => 'Check-In / Out', 'title' => 'Check-In & Check-Out Schedule', 'icon' => 'fa-clock-o', 'sort_order' => 1],
            'dining'       => ['slug' => 'dining', 'name' => 'Dining & Food', 'title' => 'Dining, Restaurant Timings & Food Policies', 'icon' => 'fa-cutlery', 'sort_order' => 2],
            'cancellation' => ['slug' => 'cancellation', 'name' => 'Cancellation', 'title' => 'Booking Deposit, Cancellation & Rescheduling', 'icon' => 'fa-credit-card', 'sort_order' => 3],
            'stay'         => ['slug' => 'stay', 'name' => 'Occupancy & Stay', 'title' => 'Guest Occupancy, Extra Person & Visitors', 'icon' => 'fa-users', 'sort_order' => 4],
            'pool'         => ['slug' => 'pool', 'name' => 'Swimming Pool', 'title' => 'Swimming Pool Guidelines', 'icon' => 'fa-tint', 'sort_order' => 5],
            'other'        => ['slug' => 'other', 'name' => 'Housekeeping & General', 'title' => 'Housekeeping & General Regulations', 'icon' => 'fa-bed', 'sort_order' => 6]
        ];
        $catCount = (int)$pdo->query("SELECT COUNT(*) FROM policy_categories")->fetchColumn();
        if ($catCount === 0) {
            $stmt = $pdo->prepare("INSERT INTO policy_categories (slug, name, title, icon, sort_order) VALUES (:slug, :name, :title, :icon, :sort_order)");
            foreach ($defaultCategories as $c) {
                $stmt->execute($c);
            }
        } else {
            // Ensure any policy type already present in `policies` has a matching category row
            $existingSlugs = array_map('strtolower', $pdo->query("SELECT slug FROM policy_categories")->fetchAll(PDO::FETCH_COLUMN));
            $usedTypes = $pdo->query("SELECT DISTINCT type FROM policies WHERE type IS NOT NULL AND type != ''")->fetchAll(PDO::FETCH_COLUMN);
            $insStmt = $pdo->prepare("INSERT IGNORE INTO policy_categories (slug, name, title, icon, sort_order) VALUES (:slug, :name, :title, :icon, :sort_order)");
            foreach ($usedTypes as $ut) {
                $slugLower = strtolower(trim((string)$ut));
                if ($slugLower !== '' && !in_array($slugLower, $existingSlugs, true)) {
                    $row = $defaultCategories[$slugLower] ?? [
                        'slug'       => $slugLower,
                        'name'       => ucfirst($slugLower),
                        'title'      => ucfirst($slugLower),
                        'icon'       => 'fa-shield',
                        'sort_order' => 99
                    ];
                    $insStmt->execute($row);
                    $existingSlugs[] = $slugLower;
                }
            }
        }
    } catch (Exception $e) {}
}

/**
 * Returns all policy categories keyed by slug
 */
function get_policy_categories(PDO $pdo): array {
    init_policy_categories_table($pdo);

    $stmt = $pdo->query("SELECT * FROM policy_categories ORDER BY sort_order ASC, name ASC");
    $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

    $badgeStyles = [
        'checkin'      => 'bg-primary text-white',
        'dining'       => 'bg-warning text-dark',
        'cancellation' => 'bg-danger text-white',
        'stay'         => 'bg-info text-dark',
        'pool'         => 'bg-primary text-white',
        'other'        => 'bg-secondary text-white'
    ];

    $palette = [
        'bg-primary text-white',
        'bg-success text-white',
        'bg-info text-dark',
        'bg-warning text-dark',
        'bg-danger text-white',
        'bg-dark text-white',
        'bg-secondary text-white'
    ];

    $categories = [];
    $i = 0;
    foreach ($rows as $row) {
        $slug = $row['slug'];
        $badge = $badgeStyles[$slug] ?? $palette[$i % count($palette)];
        $i++;

        $categories[$slug] = [
            'id'          => (int)$row['id'],
            'slug'        => $slug,
            'name'        => $row['name'],
            'label'       => $row['name'],
            'title'       => !empty($row['title']) ? $row['title'] : $row['name'],
            'icon'        => !empty($row['icon']) ? $row['icon'] : 'fa-shield',
            'sort_order'  => (int)$row['sort_order'],
            'admin_badge' => $badge
        ];
    }

    return $categories;
}

/**
 * Create a new policy category
 */
function create_policy_category(PDO $pdo, string $name, string $title = '', string $icon = 'fa-shield', int $sortOrder = 0): array {
    init_policy_categories_table($pdo);
    $name = trim($name);
    if ($name === '') {
        return ['success' => false, 'message' => 'Category name is required.'];
    }

    // Generate slug
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
    if ($slug === '') {
        $slug = 'category-' . time();
    }

    // Check duplicate name or slug
    $check = $pdo->prepare("SELECT id FROM policy_categories WHERE LOWER(name) = LOWER(:n) OR slug = :s");
    $check->execute([':n' => $name, ':s' => $slug]);
    if ($check->fetch()) {
        return ['success' => false, 'message' => 'Category "' . htmlspecialchars($name) . '" already exists.'];
    }

    if (empty($title)) {
        $title = $name;
    }
    if (empty($icon)) {
        $icon = 'fa-shield';
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO policy_categories (slug, name, title, icon, sort_order) VALUES (:slug, :name, :title, :icon, :sort)");
        $stmt->execute([
            ':slug'  => $slug,
            ':name'  => $name,
            ':title' => $title,
            ':icon'  => $icon,
            ':sort'  => $sortOrder
        ]);
        return ['success' => true, 'message' => 'Category "' . htmlspecialchars($name) . '" created successfully!', 'id' => $pdo->lastInsertId(), 'slug' => $slug];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

/**
 * Delete a policy category
 */
function delete_policy_category(PDO $pdo, int $id): array {
    init_policy_categories_table($pdo);
    try {
        $stmt = $pdo->prepare("SELECT * FROM policy_categories WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $cat = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$cat) {
            return ['success' => false, 'message' => 'Category not found.'];
        }

        $slug = $cat['slug'];
        $name = $cat['name'];

        // Count policies under this category
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM policies WHERE type = :slug");
        $countStmt->execute([':slug' => $slug]);
        $policyCount = (int)$countStmt->fetchColumn();

        // Delete associated policies
        if ($policyCount > 0) {
            $delPol = $pdo->prepare("DELETE FROM policies WHERE type = :slug");
            $delPol->execute([':slug' => $slug]);
        }

        // Delete the category
        $delCat = $pdo->prepare("DELETE FROM policy_categories WHERE id = :id");
        $delCat->execute([':id' => $id]);

        return [
            'success' => true,
            'message' => 'Category "' . htmlspecialchars($name) . '" and its ' . $policyCount . ' policy item(s) deleted successfully.'
        ];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

/**
 * Seed 19 live guidelines if policies table is empty
 */
function seed_policies_if_empty(PDO $pdo): void {
    init_policy_categories_table($pdo);
    try {
        $count = (int)$pdo->query("SELECT COUNT(*) FROM policies")->fetchColumn();
        if ($count > 0) {
            return;
        }

        $default_policies = [
            // 1. Check-In & Check-Out
            [
                'title' => 'Standard Check-In Schedule',
                'type' => 'checkin',
                'content' => 'Rooms are ready for occupancy from 12:30 PM onwards upon presentation of valid government photo ID. Kindly confirm with front office prior to arrival if late night check-in is required.',
                'status' => 'active'
            ],
            [
                'title' => 'Standard Check-Out Schedule',
                'type' => 'checkin',
                'content' => 'Check-out is strictly at 11:00 AM to allow our housekeeping team adequate sanitization time for arriving guests. Late checkout requests are subject to availability and nominal charges.',
                'status' => 'active'
            ],
            [
                'title' => 'Early Check-In & Late Check-Out Policy',
                'type' => 'checkin',
                'content' => 'Early check-in or late check-out is strictly subject to room availability on the date of request and may attract nominal charges. Prior intimation to the front desk is requested.',
                'status' => 'active'
            ],
            [
                'title' => 'Mandatory Guest Identification',
                'type' => 'checkin',
                'content' => 'As per local government regulations, all adult guests must present original government-issued photo ID (Aadhaar, Passport, Voter ID, or Driving License) at check-in. PAN cards are not accepted.',
                'status' => 'active'
            ],

            // 2. Dining, Restaurant Timings & Food Policies
            [
                'title' => 'Outside Food is NOT Allowed',
                'type' => 'dining',
                'content' => 'To ensure hygiene, kitchen quality standards, and pest prevention, outside cooked food or food deliveries from third-party vendors are strictly prohibited on the resort premises.',
                'status' => 'active'
            ],
            [
                'title' => 'Room Delivery Service Policy',
                'type' => 'dining',
                'content' => 'Room delivery is gladly provided for breakfast, evening snacks, and dinner. Special Note: Room delivery is NOT available during lunch hours because authentic Thali service is exclusively served in the dining hall.',
                'status' => 'active'
            ],
            [
                'title' => 'Restaurant Dining Timings',
                'type' => 'dining',
                'content' => 'Labanya\'s Heshel Ghar serves freshly prepared meals during designated hours: Breakfast: 9:00 AM – 10:00 AM | Lunch (Thali): 1:00 PM – 3:00 PM | Snacks: 6:00 PM – 8:30 PM (Last order: 8:00 PM) | Dinner: 9:00 PM – 10:30 PM (Last order: 9:00 PM | Closes: 10:30 PM).',
                'status' => 'active'
            ],

            // 3. Booking Deposit, Cancellation & Rescheduling
            [
                'title' => '50% Advance Booking Deposit',
                'type' => 'cancellation',
                'content' => 'All room bookings require a mandatory 50% advance payment to confirm the reservation. The remaining 50% must be cleared during check-in.',
                'status' => 'active'
            ],
            [
                'title' => 'Strict No-Refund Cancellation Policy',
                'type' => 'cancellation',
                'content' => 'In case of reservation cancellation, no monetary refund will be issued under any circumstances.',
                'status' => 'active'
            ],
            [
                'title' => '3-Month Date Carry Forward (Regular Season)',
                'type' => 'cancellation',
                'content' => 'During regular periods, cancelled bookings may be carried forward to an alternate date within 3 months from the original cancellation date (subject to room availability).',
                'status' => 'active'
            ],
            [
                'title' => 'Peak Season Special Rules',
                'type' => 'cancellation',
                'content' => 'During peak tourist seasons, festivals (e.g., Poush Mela, Basanta Utsav) and long weekends: • No refund • No date alteration. Date alteration is considered only if a replacement booking is received for the exact same dates.',
                'status' => 'active'
            ],

            // 4. Guest Occupancy, Extra Person & Visitors
            [
                'title' => 'Extra Person Policy (Ages 10+)',
                'type' => 'stay',
                'content' => 'An extra person aged 10 years and above is chargeable with additional mattress and linen provided upon request. Children under 10 years stay complimentary when sharing existing bedding.',
                'status' => 'active'
            ],
            [
                'title' => 'Visitors Policy (9:30 PM Cutoff)',
                'type' => 'stay',
                'content' => 'Relatives and external visitors are warmly welcome to visit guests in common areas. However, for guest safety and privacy, visitors are strictly not allowed after 9:30 PM in room premises.',
                'status' => 'active'
            ],
            [
                'title' => 'Tranquility & Quiet Hours Policy',
                'type' => 'stay',
                'content' => 'To ensure a peaceful and serene environment for all staying guests, loud music, shouting, or parties in open lawns and corridors are restricted after 10:00 PM.',
                'status' => 'active'
            ],

            // 5. Swimming Pool Guidelines
            [
                'title' => 'Pool Operational Hours',
                'type' => 'pool',
                'content' => 'The swimming pool is open daily from 10:00 AM to 9:30 PM. Night swimming after 9:30 PM is strictly prohibited for filtration, chlorination and safety purposes.',
                'status' => 'active'
            ],
            [
                'title' => 'Mandatory Swimwear',
                'type' => 'pool',
                'content' => 'Guests must wear proper synthetic/nylon swimming costumes. Cotton clothes, denims, or casual t-shirts are not permitted inside pool water.',
                'status' => 'active'
            ],
            [
                'title' => 'Holi & Colors Policy',
                'type' => 'pool',
                'content' => 'To protect filtration pumps and water hygiene, entering the pool with colors/gulal is strictly prohibited. Guests must shower thoroughly before entering the pool.',
                'status' => 'active'
            ],

            // 6. Housekeeping & Room Amenities
            [
                'title' => 'Housekeeping Timings: 10:00 AM – 11:00 AM',
                'type' => 'other',
                'content' => 'Daily room cleaning and bed making is performed between 10:00 AM and 11:00 AM only. Please note: After 11:00 AM, daily room cleaning service will not be available.',
                'status' => 'active'
            ],
            [
                'title' => 'Multiple-Night Room Kit Refill',
                'type' => 'other',
                'content' => 'For guests staying multiple consecutive nights, complimentary bathroom kits (soaps, shampoo sachets, dental kits) and tea/coffee supplies are refilled upon daily morning housekeeping requests.',
                'status' => 'active'
            ]
        ];

        $stmt = $pdo->prepare("INSERT INTO policies (title, type, content, status) VALUES (:title, :type, :content, :status)");
        foreach ($default_policies as $pol) {
            $stmt->execute([
                ':title' => $pol['title'],
                ':type' => $pol['type'],
                ':content' => $pol['content'],
                ':status' => $pol['status']
            ]);
        }
    } catch (Exception $e) {}
}

/**
 * Fetch all active policies grouped by dynamic category
 */
function get_policies_grouped(PDO $pdo, bool $activeOnly = true): array {
    seed_policies_if_empty($pdo);
    $categories = get_policy_categories($pdo);

    $sql = "SELECT * FROM policies ";
    if ($activeOnly) {
        $sql .= "WHERE status = 'active' ";
    }
    $sql .= "ORDER BY id ASC";

    $stmt = $pdo->query($sql);
    $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

    $grouped = [];
    foreach ($categories as $slug => $cat) {
        $grouped[$slug] = [];
    }

    foreach ($rows as $row) {
        $t = $row['type'] ?? 'other';
        if (!isset($grouped[$t])) {
            $grouped[$t] = [];
        }
        $grouped[$t][] = $row;
    }

    return $grouped;
}
