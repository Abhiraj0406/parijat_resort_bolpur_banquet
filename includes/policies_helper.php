<?php
/**
 * Policies & Guidelines Helper
 * Handles dynamic policies retrieval and auto-seeding the 18 live website guidelines.
 */

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

/**
 * Returns metadata for policy categories
 */
function get_policy_category_metadata(): array {
    return [
        'checkin' => [
            'label' => 'Check-In / Out',
            'title' => 'Check-In & Check-Out Schedule',
            'icon' => 'fa-clock-o',
            'admin_badge' => 'bg-primary text-white',
            'color' => '#007bff',
            'order' => 1
        ],
        'dining' => [
            'label' => 'Dining & Food',
            'title' => 'Dining, Restaurant Timings & Food Policies',
            'icon' => 'fa-cutlery',
            'admin_badge' => 'bg-warning text-dark',
            'color' => '#f39c12',
            'order' => 2
        ],
        'cancellation' => [
            'label' => 'Cancellation',
            'title' => 'Booking Deposit, Cancellation & Rescheduling',
            'icon' => 'fa-credit-card',
            'admin_badge' => 'bg-danger text-white',
            'color' => '#dc3545',
            'order' => 3
        ],
        'stay' => [
            'label' => 'Occupancy & Stay',
            'title' => 'Guest Occupancy, Extra Person & Visitors',
            'icon' => 'fa-users',
            'admin_badge' => 'bg-info text-dark',
            'color' => '#17a2b8',
            'order' => 4
        ],
        'pool' => [
            'label' => 'Swimming Pool',
            'title' => 'Swimming Pool Guidelines',
            'icon' => 'fa-tint',
            'admin_badge' => 'bg-primary text-white',
            'color' => '#0284c7',
            'order' => 5
        ],
        'other' => [
            'label' => 'Housekeeping & General',
            'title' => 'Housekeeping & General Regulations',
            'icon' => 'fa-bed',
            'admin_badge' => 'bg-secondary text-white',
            'color' => '#6c757d',
            'order' => 6
        ]
    ];
}

/**
 * Seed 18 live guidelines if the policies table is empty
 */
function seed_policies_if_empty(PDO $pdo): void {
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
    } catch (Exception $e) {
        // Silently log or ignore
    }
}

/**
 * Fetch all active policies grouped by type
 */
function get_policies_grouped(PDO $pdo, bool $activeOnly = true): array {
    seed_policies_if_empty($pdo);

    $sql = "SELECT * FROM policies ";
    if ($activeOnly) {
        $sql .= "WHERE status = 'active' ";
    }
    $sql .= "ORDER BY FIELD(type, 'checkin', 'dining', 'cancellation', 'stay', 'pool', 'other'), id ASC";

    $stmt = $pdo->query($sql);
    $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

    $grouped = [
        'checkin' => [],
        'dining' => [],
        'cancellation' => [],
        'stay' => [],
        'pool' => [],
        'other' => []
    ];

    foreach ($rows as $row) {
        $t = $row['type'] ?? 'other';
        if (!isset($grouped[$t])) {
            $grouped[$t] = [];
        }
        $grouped[$t][] = $row;
    }

    return $grouped;
}
