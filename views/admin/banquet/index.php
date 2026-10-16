<?php
// admin/banquet.php – Banquet & Conference Hall Management
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 3));
if (!isset($pdo)) { require_once ROOT_PATH . '/includes/config.php'; }

// Ensure banquet_details and banquet_images tables and columns exist
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `banquet_details` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(150) NOT NULL,
        `badge_title` VARCHAR(100) NULL DEFAULT 'Corporate & Celebrations',
        `capacity` INT UNSIGNED NOT NULL DEFAULT 250,
        `description` TEXT NULL,
        `price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `pricing_info` VARCHAR(255) NULL DEFAULT 'Packages on Enquiry',
        `facilities` TEXT NULL,
        `event_types` TEXT NULL,
        `image_path` VARCHAR(255) NULL,
        `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Check columns
    $cols = $pdo->query("SHOW COLUMNS FROM banquet_details")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('badge_title', $cols)) {
        $pdo->exec("ALTER TABLE banquet_details ADD COLUMN badge_title VARCHAR(100) NULL DEFAULT 'Corporate & Celebrations' AFTER name");
    }
    if (!in_array('pricing_info', $cols)) {
        $pdo->exec("ALTER TABLE banquet_details ADD COLUMN pricing_info VARCHAR(255) NULL DEFAULT 'Packages on Enquiry' AFTER price");
    }
    if (!in_array('event_types', $cols)) {
        $pdo->exec("ALTER TABLE banquet_details ADD COLUMN event_types TEXT NULL AFTER facilities");
    }
    if (!in_array('image_path', $cols)) {
        $pdo->exec("ALTER TABLE banquet_details ADD COLUMN image_path VARCHAR(255) NULL AFTER event_types");
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS `banquet_images` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `banquet_id` INT UNSIGNED NOT NULL,
        `image_path` VARCHAR(255) NOT NULL,
        `alt_text` VARCHAR(150) NULL,
        `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_banquet_img_hall` (`banquet_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Ensure banquet_event_types table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS `banquet_event_types` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(150) NOT NULL UNIQUE,
        `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Seed default event types if table is empty
    $typeCount = (int)$pdo->query("SELECT COUNT(*) FROM banquet_event_types")->fetchColumn();
    if ($typeCount === 0) {
        $defaultTypes = [
            'Destination Weddings',
            'Birthday Gatherings',
            'Anniversary Parties',
            'Institutional Seminars',
            'Corporate Offsites',
            'Reception Parties',
            'Family Get-togethers',
            'Cultural Meets'
        ];
        $typeStmt = $pdo->prepare("INSERT IGNORE INTO banquet_event_types (name, status) VALUES (?, 'active')");
        foreach ($defaultTypes as $dt) {
            $typeStmt->execute([$dt]);
        }
    }

    // Auto-seed initial venue if empty matching exact text from parijatresort.com
    $venueCount = (int)$pdo->query("SELECT COUNT(*) FROM banquet_details")->fetchColumn();
    if ($venueCount === 0) {
        $stmtSeed = $pdo->prepare("INSERT INTO banquet_details 
            (name, badge_title, description, capacity, price, pricing_info, facilities, event_types, image_path, status) 
            VALUES (:name, :badge, :desc, :cap, :price, :pinfo, :fac, :events, :img, 'active')");
        $stmtSeed->execute([
            ':name'      => 'Parijat AC Banquet & Conference Hall',
            ':badge'     => 'Corporate & Celebrations',
            ':desc'      => 'Ideal for destination weddings, birthday gatherings, anniversary parties, institutional seminars, and corporate offsites in Shantiniketan.',
            ':cap'       => 250,
            ':price'     => 0.00,
            ':pinfo'     => 'Packages on Enquiry',
            ':fac'       => 'AC, Sound System, Projector Screen, Stage Lighting, Dedicated Catering by Labanya Heshel Ghar, Sprawling Lawn',
            ':events'    => 'Destination Weddings, Birthday Gatherings, Anniversary Parties, Institutional Seminars, Corporate Offsites',
            ':img'       => 'image/hall1.jpg'
        ]);
        $initialId = (int)$pdo->lastInsertId();

        // Seed initial gallery slides
        $slides = [
            ['image/hall1.jpg', 'Grand Banquet Hall Front View'],
            ['image/hall2.jpg', 'AC Conference & Banquet Setup'],
            ['image/hall3.jpg', 'Banquet Seating Arrangement'],
            ['image/gallery/02.jpg', 'Spacious Event Stage & Hall'],
            ['image/gallery/04.jpg', 'Banquet Lighting & Decor']
        ];
        $insSlide = $pdo->prepare("INSERT INTO banquet_images (banquet_id, image_path, alt_text, is_featured) VALUES (?, ?, ?, ?)");
        foreach ($slides as $idx => $s) {
            if (file_exists(ROOT_PATH . '/public_html/' . $s[0])) {
                $insSlide->execute([$initialId, $s[0], $s[1], $idx === 0 ? 1 : 0]);
            }
        }
    }
} catch (Exception $e) {}

$successMsg = '';
$errorMsg = '';
$uploadDir = ROOT_PATH . '/public_html/uploads/banquet/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Helper: Auto-compress Image to Max 100 KB using GD
function compressBanquetImageToMax100KB($sourcePath, $destinationPath, $mimeType) {
    $maxBytes = 100 * 1024; // 100 KB max

    $rawContent = file_get_contents($sourcePath);
    if ($rawContent === false) return false;

    if (!extension_loaded('gd') || !function_exists('imagecreatefromstring')) {
        return file_put_contents($destinationPath, $rawContent) !== false;
    }

    $srcImg = @imagecreatefromstring($rawContent);
    if (!$srcImg) {
        return file_put_contents($destinationPath, $rawContent) !== false;
    }

    // Fix EXIF orientation
    if (function_exists('exif_read_data')) {
        $exif = @exif_read_data($sourcePath);
        if (!empty($exif['Orientation'])) {
            switch ($exif['Orientation']) {
                case 3: $srcImg = imagerotate($srcImg, 180, 0); break;
                case 6: $srcImg = imagerotate($srcImg, -90, 0); break;
                case 8: $srcImg = imagerotate($srcImg, 90, 0); break;
            }
        }
    }

    $origW = imagesx($srcImg);
    $origH = imagesy($srcImg);
    $maxDimW = 1200;
    $maxDimH = 900;
    $newW = $origW;
    $newH = $origH;

    if ($newW > $maxDimW || $newH > $maxDimH) {
        $ratio = min($maxDimW / $newW, $maxDimH / $newH);
        $newW = (int)round($newW * $ratio);
        $newH = (int)round($newH * $ratio);
    }

    $dstImg = imagecreatetruecolor($newW, $newH);
    imagealphablending($dstImg, false);
    imagesavealpha($dstImg, true);
    $transparent = imagecolorallocatealpha($dstImg, 255, 255, 255, 127);
    imagefilledrectangle($dstImg, 0, 0, $newW, $newH, $transparent);
    imagealphablending($dstImg, true);
    imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

    $useWebP = function_exists('imagewebp');
    $quality = 85;
    $saved = false;

    while ($quality >= 20) {
        ob_start();
        if ($useWebP) {
            imagewebp($dstImg, null, $quality);
        } else {
            imagejpeg($dstImg, null, $quality);
        }
        $buffer = ob_get_clean();

        if (strlen($buffer) <= $maxBytes || $quality <= 25) {
            file_put_contents($destinationPath, $buffer);
            $saved = true;
            break;
        }
        $quality -= 8;
    }

    if (!$saved || filesize($destinationPath) > $maxBytes) {
        $scaledW = (int)round($newW * 0.75);
        $scaledH = (int)round($newH * 0.75);
        $scaledImg = imagecreatetruecolor($scaledW, $scaledH);
        imagealphablending($scaledImg, false);
        imagesavealpha($scaledImg, true);
        imagecopyresampled($scaledImg, $dstImg, 0, 0, 0, 0, $scaledW, $scaledH, $newW, $newH);

        ob_start();
        if ($useWebP) {
            imagewebp($scaledImg, null, 70);
        } else {
            imagejpeg($scaledImg, null, 70);
        }
        $buffer = ob_get_clean();
        file_put_contents($destinationPath, $buffer);
        imagedestroy($scaledImg);
    }

    imagedestroy($srcImg);
    imagedestroy($dstImg);
    return true;
}

// Handle Delete Venue / Status Toggle / Delete Slide Image
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    if ($action === 'delete' && $id > 0) {
        try {
            $fStmt = $pdo->prepare("SELECT image_path FROM banquet_details WHERE id = :id");
            $fStmt->execute([':id' => $id]);
            $del = $fStmt->fetch();
            if ($del && !empty($del['image_path']) && strpos($del['image_path'], 'uploads/banquet/') === 0 && file_exists(ROOT_PATH . '/public_html/' . $del['image_path'])) {
                @unlink(ROOT_PATH . '/public_html/' . $del['image_path']);
            }

            $stmt = $pdo->prepare("DELETE FROM banquet_details WHERE id = :id");
            if ($stmt->execute([':id' => $id])) {
                $successMsg = "Banquet venue deleted successfully.";
            }
        } catch (PDOException $e) {
            $errorMsg = "Database error: " . $e->getMessage();
        }
    } elseif ($action === 'toggle_status' && $id > 0) {
        try {
            $stmt = $pdo->prepare("UPDATE banquet_details SET status = IF(status='active', 'inactive', 'active') WHERE id = :id");
            if ($stmt->execute([':id' => $id])) {
                $successMsg = "Status updated successfully.";
            }
        } catch (PDOException $e) {
            $errorMsg = "Database error: " . $e->getMessage();
        }
    } elseif ($action === 'delete_slide' && isset($_GET['slide_id'])) {
        $slideId = (int)$_GET['slide_id'];
        try {
            $sStmt = $pdo->prepare("SELECT image_path FROM banquet_images WHERE id = :id");
            $sStmt->execute([':id' => $slideId]);
            $slide = $sStmt->fetch();
            if ($slide && !empty($slide['image_path']) && strpos($slide['image_path'], 'uploads/banquet/') === 0 && file_exists(ROOT_PATH . '/public_html/' . $slide['image_path'])) {
                @unlink(ROOT_PATH . '/public_html/' . $slide['image_path']);
            }
            $pdo->prepare("DELETE FROM banquet_images WHERE id = :id")->execute([':id' => $slideId]);
            header('Location: banquet.php?flash_msg=slide_deleted');
            exit;
        } catch (Exception $e) {
            header('Location: banquet.php?flash_error=' . urlencode($e->getMessage()));
            exit;
        }
    } elseif ($action === 'delete_event_type' && isset($_GET['type_id'])) {
        $typeId = (int)$_GET['type_id'];
        try {
            $pdo->prepare("DELETE FROM banquet_event_types WHERE id = :id")->execute([':id' => $typeId]);
            header('Location: banquet.php?flash_msg=event_type_deleted&open_event_modal=1');
            exit;
        } catch (Exception $e) {
            header('Location: banquet.php?flash_error=' . urlencode($e->getMessage()) . '&open_event_modal=1');
            exit;
        }
    }
}

// Handle Add New Event Type Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_event_type'])) {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Invalid CSRF token.';
    } else {
        $typeName = trim($_POST['event_type_name'] ?? '');
        if (!empty($typeName)) {
            try {
                $insType = $pdo->prepare("INSERT IGNORE INTO banquet_event_types (name, status) VALUES (?, 'active')");
                $insType->execute([$typeName]);
                header('Location: banquet.php?flash_msg=' . urlencode("Event Type '" . $typeName . "' added successfully.") . '&open_event_modal=1');
                exit;
            } catch (Exception $e) {
                header('Location: banquet.php?flash_error=' . urlencode($e->getMessage()) . '&open_event_modal=1');
                exit;
            }
        } else {
            $errorMsg = 'Please enter an event type name.';
        }
    }
}

// Handle Form Submission (Add / Edit Banquet Venue)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_banquet'])) {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Invalid CSRF token.';
    } else {
        $id           = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $name         = trim($_POST['name'] ?? '');
        $badge_title  = trim($_POST['badge_title'] ?? 'Corporate & Celebrations');
        $description  = trim($_POST['description'] ?? '');
        $capacity     = (int)($_POST['capacity'] ?? 250);
        $price        = (float)($_POST['price'] ?? 0);
        $pricing_info = trim($_POST['pricing_info'] ?? 'Packages on Enquiry');
        $facilities   = trim($_POST['facilities'] ?? '');
        $event_types  = trim($_POST['event_types'] ?? '');
        $image_path   = trim($_POST['existing_image'] ?? '');

        // Handle Main Cover Photo with Auto-compress <= 100 KB
        if (isset($_FILES['hall_image']) && $_FILES['hall_image']['error'] === UPLOAD_ERR_OK) {
            $fileTmp = $_FILES['hall_image']['tmp_name'];
            $fileSize = $_FILES['hall_image']['size'];

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $fileTmp);
            finfo_close($finfo);

            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
            if (in_array($mimeType, $allowedMimes) && $fileSize <= 15 * 1024 * 1024) {
                $ext = function_exists('imagewebp') ? 'webp' : (($mimeType === 'image/png') ? 'png' : 'jpg');
                $newFileName = 'banquet_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $destPath = $uploadDir . $newFileName;

                if (compressBanquetImageToMax100KB($fileTmp, $destPath, $mimeType)) {
                    if (!empty($image_path) && strpos($image_path, 'uploads/banquet/') === 0 && file_exists(ROOT_PATH . '/public_html/' . $image_path)) {
                        @unlink(ROOT_PATH . '/public_html/' . $image_path);
                    }
                    $image_path = 'uploads/banquet/' . $newFileName;
                } else {
                    $errorMsg = 'Failed to compress and save image.';
                }
            } else {
                $errorMsg = 'Invalid image format or size exceeds 15MB. Only JPG, PNG, WEBP allowed.';
            }
        }

        if (empty($name)) {
            $errorMsg = 'Hall name is required.';
        } elseif (empty($errorMsg)) {
            try {
                if ($id > 0) {
                    $sql = "UPDATE banquet_details SET 
                            name=:name, badge_title=:badge, description=:desc, capacity=:cap, price=:price, 
                            pricing_info=:pinfo, facilities=:fac, event_types=:events, image_path=:img 
                            WHERE id=:id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':name'   => $name,
                        ':badge'  => $badge_title,
                        ':desc'   => $description,
                        ':cap'    => $capacity,
                        ':price'  => $price,
                        ':pinfo'  => $pricing_info,
                        ':fac'    => $facilities,
                        ':events' => $event_types,
                        ':img'    => $image_path,
                        ':id'     => $id
                    ]);
                    $successMsg = "Banquet venue details updated successfully.";
                } else {
                    $sql = "INSERT INTO banquet_details 
                            (name, badge_title, description, capacity, price, pricing_info, facilities, event_types, image_path, status) 
                            VALUES (:name, :badge, :desc, :cap, :price, :pinfo, :fac, :events, :img, 'active')";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':name'   => $name,
                        ':badge'  => $badge_title,
                        ':desc'   => $description,
                        ':cap'    => $capacity,
                        ':price'  => $price,
                        ':pinfo'  => $pricing_info,
                        ':fac'    => $facilities,
                        ':events' => $event_types,
                        ':img'    => $image_path
                    ]);
                    $successMsg = "New banquet venue added successfully.";
                }
            } catch (PDOException $e) {
                $errorMsg = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Handle Uploading Carousel Slide Image
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_slide'])) {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Invalid CSRF token.';
    } else {
        $banquetId = (int)($_POST['banquet_id'] ?? 0);
        $altText = trim($_POST['alt_text'] ?? 'Banquet Slide');
        if ($banquetId > 0 && isset($_FILES['slide_file']) && $_FILES['slide_file']['error'] === UPLOAD_ERR_OK) {
            $fileTmp = $_FILES['slide_file']['tmp_name'];
            $fileSize = $_FILES['slide_file']['size'];

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $fileTmp);
            finfo_close($finfo);

            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
            if (in_array($mimeType, $allowedMimes) && $fileSize <= 15 * 1024 * 1024) {
                $ext = function_exists('imagewebp') ? 'webp' : (($mimeType === 'image/png') ? 'png' : 'jpg');
                $newFileName = 'slide_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $destPath = $uploadDir . $newFileName;

                if (compressBanquetImageToMax100KB($fileTmp, $destPath, $mimeType)) {
                    $slidePath = 'uploads/banquet/' . $newFileName;
                    $pdo->prepare("INSERT INTO banquet_images (banquet_id, image_path, alt_text, is_featured) VALUES (?, ?, ?, 0)")
                        ->execute([$banquetId, $slidePath, $altText]);
                    $successMsg = "Carousel slide uploaded and auto-compressed (&le; 100 KB) successfully.";
                } else {
                    $errorMsg = "Failed to compress slide image.";
                }
            } else {
                $errorMsg = "Invalid slide image format or size exceeds 15MB.";
            }
        } else {
            $errorMsg = "Please choose an image file to upload as a carousel slide.";
        }
    }
}

// Fetch all venues
$stmt = $pdo->query("SELECT * FROM banquet_details ORDER BY id ASC");
$items = $stmt->fetchAll();

// Active Banquet Venue setup - auto-loads the resort banquet hall
$editMode = true;
$editData = [];
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM banquet_details WHERE id = :id");
    $stmt->execute([':id' => $editId]);
    $editData = $stmt->fetch();
}
if (empty($editData) && !empty($items)) {
    $editData = $items[0];
}

// Fetch carousel images for active venue
$activeBanquetId = !empty($editData['id']) ? (int)$editData['id'] : ($items[0]['id'] ?? 0);
$slides = [];
if ($activeBanquetId > 0) {
    try {
        $sStmt = $pdo->prepare("SELECT * FROM banquet_images WHERE banquet_id = ? ORDER BY id ASC");
        $sStmt->execute([$activeBanquetId]);
        $slides = $sStmt->fetchAll();
    } catch (Exception $e) {}
}

// Fetch all registered event types
$allEventTypes = [];
try {
    $allEventTypes = $pdo->query("SELECT * FROM banquet_event_types ORDER BY name ASC")->fetchAll();
} catch (Exception $e) {}

$csrfToken = generate_csrf_token();

// Read flash messages from GET (set after redirect)
if (empty($successMsg) && !empty($_GET['flash_msg'])) {
    $flashMap = [
        'event_type_deleted' => 'Event Type deleted successfully.',
        'slide_deleted'      => 'Carousel slide deleted successfully.',
        'venue_deleted'      => 'Banquet venue deleted successfully.',
        'status_updated'     => 'Status updated successfully.',
    ];
    $successMsg = $flashMap[$_GET['flash_msg']] ?? htmlspecialchars($_GET['flash_msg']);
}
if (empty($errorMsg) && !empty($_GET['flash_error'])) {
    $errorMsg = htmlspecialchars($_GET['flash_error']);
}

require_once ROOT_PATH . '/views/admin/layouts/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1">Banquet &amp; Conference Hall Management</h2>
        <p class="text-muted mb-0">Manage hall details, seating capacity, facilities, event types, and carousel slides dynamically</p>
    </div>
    <div>
        <button type="button" class="btn btn-success shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#eventTypeModal">
            <i class="bi bi-tag-fill me-1"></i> Add / Manage Event Types
        </button>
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

<div class="row">
    <!-- Form Col -->
    <div class="col-lg-7 mb-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold"><i class="bi bi-building me-2 text-primary"></i><?php echo $editMode ? 'Edit Banquet Hall Details' : 'Add Banquet / Conference Venue'; ?></h5>
            </div>
            <div class="card-body">
                <form method="POST" action="banquet.php" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <input type="hidden" name="save_banquet" value="1">
                    <?php if ($editMode): ?>
                        <input type="hidden" name="id" value="<?php echo $editData['id']; ?>">
                        <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($editData['image_path'] ?? ''); ?>">
                    <?php endif; ?>
                    
                    <div class="row g-2 mb-3">
                        <div class="col-md-7">
                            <label class="form-label fw-semibold">Hall Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" value="<?php echo $editMode ? htmlspecialchars($editData['name']) : 'Parijat AC Banquet & Conference Hall'; ?>" placeholder="e.g. Parijat AC Banquet & Conference Hall" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-semibold">Badge / Sub-header</label>
                            <input type="text" class="form-control" name="badge_title" value="<?php echo $editMode ? htmlspecialchars($editData['badge_title'] ?? '') : 'Corporate & Celebrations'; ?>" placeholder="e.g. Corporate & Celebrations">
                        </div>
                    </div>
                    
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Seating Capacity (Guests)</label>
                            <input type="number" class="form-control" name="capacity" value="<?php echo $editMode ? $editData['capacity'] : '250'; ?>" placeholder="e.g. 250">
                            <small class="text-muted">Enter guest count (e.g. 250 Guests).</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Pricing / Tariff Note</label>
                            <input type="text" class="form-control" name="pricing_info" value="<?php echo $editMode ? htmlspecialchars($editData['pricing_info'] ?? '') : 'Packages on Enquiry'; ?>" placeholder="e.g. Packages on Enquiry">
                            <input type="hidden" name="price" value="<?php echo $editMode ? $editData['price'] : '0.00'; ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="Overview of venue suitability, occasions, and location..."><?php echo $editMode ? htmlspecialchars($editData['description']) : 'Ideal for destination weddings, birthday gatherings, anniversary parties, institutional seminars, and corporate offsites in Shantiniketan.'; ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Hall Facilities &amp; Amenities (Comma Separated)</label>
                        <textarea class="form-control" name="facilities" rows="2" placeholder="e.g. AC, Sound System, Projector Screen, Stage Lighting, Dedicated Catering by Labanya Heshel Ghar, Sprawling Lawn"><?php echo $editMode ? htmlspecialchars($editData['facilities'] ?? '') : 'AC, Sound System, Projector Screen, Stage Lighting, Dedicated Catering by Labanya Heshel Ghar, Sprawling Lawn'; ?></textarea>
                        <small class="text-muted">Displayed as checklist icons on user-end banquet page.</small>
                    </div>

                    <?php
                    // Always use all DB event types as the value saved to this venue
                    $allEventNames = array_column($allEventTypes, 'name');
                    ?>
                    <div class="mb-3">
                        <!-- Hidden input: auto-submits all DB event types for this venue -->
                        <input type="hidden" name="event_types" value="<?php echo htmlspecialchars(implode(', ', $allEventNames)); ?>">

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fw-semibold mb-0">
                                <i class="bi bi-tags text-primary me-1"></i> Event Types
                                <span class="badge bg-secondary ms-1" style="font-size:0.72rem;"><?php echo count($allEventTypes); ?></span>
                            </label>
                            <button type="button" class="btn btn-sm btn-success fw-semibold px-3" data-bs-toggle="modal" data-bs-target="#eventTypeModal">
                                <i class="bi bi-plus-lg me-1"></i> Add Event Type
                            </button>
                        </div>

                        <div class="p-2 bg-light rounded-3 border" style="min-height: 44px;">
                            <?php if (!empty($allEventTypes)): ?>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach ($allEventTypes as $et): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size: 0.82rem;">
                                            <i class="bi bi-check-circle-fill me-1" style="font-size:10px;"></i><?php echo htmlspecialchars($et['name']); ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <span class="text-muted small"><em>No event types added yet. Click "Add Event Type" to create one.</em></span>
                            <?php endif; ?>
                        </div>
                        <small class="text-muted d-block mt-1">Displayed as event badge tags on the public banquet page.</small>
                    </div>


                    <div class="mb-3">
                        <label class="form-label fw-semibold">Primary Cover Photo</label>
                        <input type="file" class="form-control" name="hall_image" accept="image/jpeg,image/png,image/webp">
                        <small class="text-muted"><i class="bi bi-magic me-1 text-success"></i>Auto-compressed to &le; 100 KB on upload. Formats: JPG, PNG, WEBP.</small>
                        <?php 
                        $curImg = $editMode ? ($editData['image_path'] ?? '') : '';
                        if (!empty($curImg)): 
                            $cleanCur = ltrim($curImg, '/\\');
                            $fullCur = ROOT_PATH . '/public_html/' . $cleanCur;
                            $hasCur = file_exists($fullCur);
                            $curKB = $hasCur ? round(filesize($fullCur) / 1024, 1) : 0;
                        ?>
                            <div class="mt-2 d-flex align-items-center gap-2">
                                <?php if ($hasCur): ?>
                                    <img src="../<?php echo htmlspecialchars($cleanCur); ?>" alt="Cover" style="width: 70px; height: 50px; object-fit: cover; border-radius: 6px; border: 1px solid #ddd;">
                                    <span class="badge bg-light text-muted border"><?php echo $curKB; ?> KB</span>
                                <?php endif; ?>
                                <span class="small text-muted">Current file: <code><?php echo htmlspecialchars($cleanCur); ?></code></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> <?php echo $editMode ? 'Update Banquet Hall' : 'Save Banquet Venue'; ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Carousel Slides Column -->
    <div class="col-lg-5 mb-4">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold"><i class="bi bi-images me-2 text-primary"></i>Carousel Slides Gallery</h5>
                <span class="badge bg-primary"><?php echo count($slides); ?> Slides</span>
            </div>
            <div class="card-body">
                <!-- Upload New Slide Form -->
                <form method="POST" action="banquet.php" enctype="multipart/form-data" class="mb-3 pb-3 border-bottom">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <input type="hidden" name="upload_slide" value="1">
                    <input type="hidden" name="banquet_id" value="<?php echo $activeBanquetId; ?>">

                    <label class="form-label fw-semibold small">Upload New Carousel Slide (Auto-compressed to &le; 100 KB)</label>
                    <div class="input-group mb-2">
                        <input type="file" class="form-control form-control-sm" name="slide_file" accept="image/jpeg,image/png,image/webp" required>
                    </div>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control" name="alt_text" placeholder="Caption / Alt text (e.g. Stage & Hall View)">
                        <button type="submit" class="btn btn-success"><i class="bi bi-upload me-1"></i> Add Slide</button>
                    </div>
                </form>

                <!-- Current Slides Grid -->
                <div class="row g-2">
                    <?php if (count($slides) > 0): ?>
                        <?php foreach ($slides as $sl): 
                            $slClean = ltrim($sl['image_path'], '/\\');
                            $slFull = ROOT_PATH . '/public_html/' . $slClean;
                            $slExists = file_exists($slFull);
                            $slKB = $slExists ? round(filesize($slFull) / 1024, 1) : 0;
                        ?>
                        <div class="col-6 col-sm-4 col-md-6 mb-2">
                            <div class="card h-100 border p-1 text-center position-relative shadow-sm rounded">
                                <?php if ($slExists): ?>
                                    <img src="../<?php echo htmlspecialchars($slClean); ?>" alt="<?php echo htmlspecialchars($sl['alt_text'] ?? 'Slide'); ?>" style="height: 80px; width: 100%; object-fit: cover; border-radius: 4px;">
                                <?php else: ?>
                                    <div style="height: 80px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #94a3b8; font-size: 11px;">No image</div>
                                <?php endif; ?>
                                <div class="p-1">
                                    <div class="small text-truncate text-dark fw-semibold" style="font-size: 10px;" title="<?php echo htmlspecialchars($sl['alt_text']); ?>">
                                        <?php echo htmlspecialchars($sl['alt_text'] ?: 'Banquet Slide'); ?>
                                    </div>
                                    <?php if ($slKB > 0): ?>
                                        <span class="badge bg-light text-muted border" style="font-size: 8px;"><?php echo $slKB; ?> KB</span>
                                    <?php endif; ?>
                                </div>
                                <button type="button" 
                                        class="btn btn-danger btn-sm py-0 px-1 position-absolute top-0 end-0 m-1 btn-delete-slide"
                                        data-slide-id="<?php echo $sl['id']; ?>"
                                        data-slide-name="<?php echo htmlspecialchars($sl['alt_text'] ?: 'Slide Image'); ?>"
                                        data-slide-thumb="<?php echo $slExists ? ('../' . htmlspecialchars($slClean)) : ''; ?>"
                                        title="Delete Slide">
                                    <i class="bi bi-trash" style="font-size: 11px;"></i>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12 text-center text-muted py-3 small">No carousel slides uploaded yet.</div>
                    <?php endif; ?>
                </div> <!-- /row g-2 -->
            </div> <!-- /card-body -->
        </div> <!-- /card -->
    </div> <!-- /col-lg-5 -->
</div> <!-- /main row -->

<!-- Delete Confirmation Alert Modal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true" style="z-index: 1065;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-danger text-white border-0 py-3 px-4">
                <h5 class="modal-title fw-bold" id="deleteModalLabel">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> Confirm Permanent Delete
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="mb-3" id="deleteModalThumbContainer" style="display: none;">
                    <img id="deleteModalThumb" src="" alt="Thumbnail" class="rounded shadow-sm border" style="max-height: 140px; max-width: 220px; object-fit: cover;">
                </div>
                <div class="rounded-circle bg-danger-subtle text-danger mx-auto mb-3 d-inline-flex align-items-center justify-content-center" id="deleteModalIcon" style="width: 60px; height: 60px;">
                    <i class="bi bi-trash3-fill fs-2"></i>
                </div>
                <h5 class="fw-bold text-dark mb-2" id="deleteModalTitleText">Are you sure you want to delete this item?</h5>
                <p class="text-danger fw-bold mb-2" id="deleteItemName" style="font-size: 1.15rem;"></p>
                <p class="text-muted small mb-0" id="deleteModalDesc">This record will be permanently deleted. This action cannot be undone.</p>
            </div>
            <div class="modal-footer bg-light border-0 justify-content-center gap-2 py-3 px-4">
                <button type="button" class="btn btn-secondary px-4 fw-semibold" id="cancelDeleteBtn" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i> Cancel
                </button>
                <a href="#" id="confirmDeleteLink" class="btn btn-danger px-4 fw-semibold shadow-sm">
                    <i class="bi bi-trash3-fill me-1"></i> Yes, Delete
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Event Types Management Modal -->
<div class="modal fade" id="eventTypeModal" tabindex="-1" aria-labelledby="eventTypeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-success text-white border-0 py-3 px-4">
                <h5 class="modal-title fw-bold" id="eventTypeModalLabel">
                    <i class="bi bi-tag-fill me-2"></i> Manage Banquet Event Types
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Add Event Type Form -->
                <div class="card bg-light border-0 p-3 mb-4 rounded-3">
                    <h6 class="fw-bold text-dark mb-2"><i class="bi bi-plus-circle-fill text-success me-1"></i> Add New Event Type</h6>
                    <form method="POST" action="banquet.php" class="row g-2 align-items-center">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                        <input type="hidden" name="add_event_type" value="1">
                        <div class="col-md-8">
                            <input type="text" class="form-control" name="event_type_name" placeholder="e.g. Engagement Ceremony, Musical Concert..." required>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-success w-100 fw-semibold">
                                <i class="bi bi-plus-lg me-1"></i> Add Event Type
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Existing Event Types List -->
                <h6 class="fw-bold text-dark mb-2"><i class="bi bi-list-check text-primary me-1"></i> Current Event Types (<?php echo count($allEventTypes); ?>)</h6>
                <div class="table-responsive border rounded" style="max-height: 280px; overflow-y: auto;">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Event Type Name</th>
                                <th>Status</th>
                                <th class="text-end" style="width: 100px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($allEventTypes)): ?>
                                <?php foreach ($allEventTypes as $idx => $ev): ?>
                                <tr>
                                    <td class="text-muted"><?php echo $idx + 1; ?></td>
                                    <td>
                                        <span class="fw-semibold text-dark"><?php echo htmlspecialchars($ev['name']); ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Active</span>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" 
                                                class="btn btn-sm btn-outline-danger btn-delete-event-type" 
                                                data-id="<?php echo $ev['id']; ?>" 
                                                data-name="<?php echo htmlspecialchars($ev['name'], ENT_QUOTES); ?>" 
                                                title="Delete Event Type">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-3 text-muted">No event types added yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light border-0 py-2 px-4">
                <button type="button" class="btn btn-secondary px-4 fw-semibold" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Delete confirm modal setup
    const deleteModalEl = document.getElementById('deleteConfirmModal');
    const eventTypeModalEl = document.getElementById('eventTypeModal');
    let deleteModalInstance = null;
    let eventTypeModalInstance = null;

    if (deleteModalEl && window.bootstrap && window.bootstrap.Modal) {
        deleteModalInstance = new bootstrap.Modal(deleteModalEl);
    }
    if (eventTypeModalEl && window.bootstrap && window.bootstrap.Modal) {
        eventTypeModalInstance = bootstrap.Modal.getInstance(eventTypeModalEl) || new bootstrap.Modal(eventTypeModalEl);
    }

    let returnToEventTypeModal = false;

    function triggerModal(name, thumb, url) {
        document.getElementById('deleteItemName').textContent = name;
        const thumbContainer = document.getElementById('deleteModalThumbContainer');
        const thumbImg = document.getElementById('deleteModalThumb');
        const iconEl = document.getElementById('deleteModalIcon');

        if (thumb && thumb.trim() !== '') {
            thumbImg.src = thumb;
            thumbContainer.style.display = 'block';
            iconEl.style.display = 'none';
        } else {
            thumbContainer.style.display = 'none';
            iconEl.style.display = 'inline-flex';
        }

        document.getElementById('confirmDeleteLink').href = url;

        if (deleteModalInstance) {
            deleteModalInstance.show();
        } else {
            if (confirm('Are you sure you want to permanently delete "' + name + '"?')) {
                window.location.href = url;
            }
        }
    }

    // Delete Event Type click with alert modal
    document.querySelectorAll('.btn-delete-event-type').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');
            returnToEventTypeModal = true;

            const titleEl = document.getElementById('deleteModalTitleText');
            if (titleEl) titleEl.textContent = 'Are you sure you want to delete this event type?';
            const descEl = document.getElementById('deleteModalDesc');
            if (descEl) descEl.textContent = 'This event type will be removed from available options for booking and banquet details.';

            // Temporarily hide event type modal so delete alert is front & center
            if (eventTypeModalEl && window.bootstrap && window.bootstrap.Modal) {
                const currentModal = bootstrap.Modal.getInstance(eventTypeModalEl);
                if (currentModal) currentModal.hide();
            }

            triggerModal(name, '', 'banquet.php?action=delete_event_type&type_id=' + encodeURIComponent(id));
        });
    });

    // If cancel delete clicked and was deleting event type, restore event type modal
    if (deleteModalEl) {
        deleteModalEl.addEventListener('hidden.bs.modal', function() {
            if (returnToEventTypeModal && eventTypeModalEl && window.bootstrap && window.bootstrap.Modal) {
                returnToEventTypeModal = false;
                setTimeout(function() {
                    const evModal = bootstrap.Modal.getInstance(eventTypeModalEl) || new bootstrap.Modal(eventTypeModalEl);
                    evModal.show();
                }, 200);
            }
        });
    }

    // Delete slide click
    document.querySelectorAll('.btn-delete-slide').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            returnToEventTypeModal = false;

            const titleEl = document.getElementById('deleteModalTitleText');
            if (titleEl) titleEl.textContent = 'Are you sure you want to delete this carousel slide?';
            const descEl = document.getElementById('deleteModalDesc');
            if (descEl) descEl.textContent = 'This image file will be permanently removed. This action cannot be undone.';

            const slideId = this.getAttribute('data-slide-id');
            const name = this.getAttribute('data-slide-name');
            const thumb = this.getAttribute('data-slide-thumb');
            triggerModal(name, thumb, 'banquet.php?action=delete_slide&slide_id=' + encodeURIComponent(slideId));
        });
    });

    <?php if (isset($_GET['open_event_modal']) || isset($_POST['add_event_type'])): ?>
    // Auto-reopen event types modal after adding or deleting an event type
    setTimeout(function() {
        if (eventTypeModalEl && window.bootstrap && window.bootstrap.Modal) {
            const evModal = bootstrap.Modal.getInstance(eventTypeModalEl) || new bootstrap.Modal(eventTypeModalEl);
            evModal.show();
        }
    }, 150);
    <?php endif; ?>
});
</script>

<?php require_once ROOT_PATH . '/views/admin/layouts/footer.php'; ?>
