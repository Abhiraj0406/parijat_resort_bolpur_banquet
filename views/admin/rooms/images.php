<?php
// admin/room_images.php
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 3));
if (!isset($pdo)) { require_once ROOT_PATH . '/includes/config.php'; }

// -----------------------------------------------------------------------------
// AJAX Endpoints (Delete & Drag-and-drop Re-order)
// Must be handled before any HTML output / header.php
// -----------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'delete_image') {
        header('Content-Type: application/json');
        if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare("SELECT image_path, category_id FROM room_images WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $img = $stmt->fetch();

            if ($img) {
                $delStmt = $pdo->prepare("DELETE FROM room_images WHERE id = :id");
                if ($delStmt->execute([':id' => $id])) {
                    $relative = ltrim(str_replace('\\', '/', $img['image_path']), '/');
                    $filePath = ROOT_PATH . '/public_html/' . $relative;
                    if (file_exists($filePath)) {
                        @unlink($filePath);
                    }
                    echo json_encode([
                        'success' => true,
                        'message' => 'Image deleted successfully.',
                        'category_id' => $img['category_id']
                    ]);
                    exit;
                }
            }
            echo json_encode(['success' => false, 'message' => 'Image not found or already deleted.']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }

    if ($_POST['action'] === 'update_order') {
        header('Content-Type: application/json');
        if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
            exit;
        }

        $imageIds = $_POST['image_ids'] ?? [];
        if (is_array($imageIds) && !empty($imageIds)) {
            try {
                $updateStmt = $pdo->prepare("UPDATE room_images SET sort_order = :sort WHERE id = :id");
                foreach ($imageIds as $order => $id) {
                    $updateStmt->execute([
                        ':sort' => (int)$order,
                        ':id'   => (int)$id
                    ]);
                }
                echo json_encode(['success' => true, 'message' => 'Display order saved successfully.']);
            } catch (PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'No image IDs provided.']);
        }
        exit;
    }
}

// -----------------------------------------------------------------------------
// Traditional GET Delete with Clean URL Redirect (Fallback)
// -----------------------------------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("SELECT image_path FROM room_images WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $img = $stmt->fetch();
        if ($img) {
            $delStmt = $pdo->prepare("DELETE FROM room_images WHERE id = :id");
            if ($delStmt->execute([':id' => $id])) {
                $relative = ltrim(str_replace('\\', '/', $img['image_path']), '/');
                $filePath = ROOT_PATH . '/public_html/' . $relative;
                if (file_exists($filePath)) {
                    @unlink($filePath);
                }
                $_SESSION['flash_success'] = "Image deleted successfully.";
            }
        }
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Database error: " . $e->getMessage();
    }
    header('Location: room_images.php');
    exit;
}

require_once ROOT_PATH . '/views/admin/layouts/header.php';

$successMsg = $_SESSION['flash_success'] ?? '';
$errorMsg = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$uploadDir = ROOT_PATH . '/public_html/uploads/rooms/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// -----------------------------------------------------------------------------
// Helper: Auto-compress Image to Max 100 KB with High Quality (PHP GD)
// -----------------------------------------------------------------------------
function compressImageToMax100KB($sourcePath, $destinationPath, $mimeType) {
    $maxBytes = 100 * 1024; // 100 KB (102,400 bytes)

    $rawContent = file_get_contents($sourcePath);
    if ($rawContent === false) {
        return false;
    }

    if (!extension_loaded('gd') || !function_exists('imagecreatefromstring')) {
        return file_put_contents($destinationPath, $rawContent) !== false;
    }

    if (strlen($rawContent) <= $maxBytes) {
        return file_put_contents($destinationPath, $rawContent) !== false;
    }

    $srcImg = @imagecreatefromstring($rawContent);
    if (!$srcImg) {
        return file_put_contents($destinationPath, $rawContent) !== false;
    }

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
    $maxDimW = 1600;
    $maxDimH = 1200;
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
    $quality = 88;
    $saved = false;

    while ($quality >= 25) {
        ob_start();
        if ($useWebP) {
            imagewebp($dstImg, null, $quality);
        } else {
            imagejpeg($dstImg, null, $quality);
        }
        $buffer = ob_get_clean();

        if (strlen($buffer) <= $maxBytes || $quality <= 30) {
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
            imagewebp($scaledImg, null, 75);
        } else {
            imagejpeg($scaledImg, null, 75);
        }
        $buffer = ob_get_clean();
        file_put_contents($destinationPath, $buffer);
        imagedestroy($scaledImg);
    }

    imagedestroy($srcImg);
    imagedestroy($dstImg);
    return true;
}

// -----------------------------------------------------------------------------
// Handle Image Upload (Multiple + Max 6 Per Room + Auto ≤ 100 KB)
// -----------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!isset($_POST['action']) || !in_array($_POST['action'], ['update_order', 'delete_image']))) {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Invalid CSRF token.';
    } else {
        $category_id = (int)($_POST['category_id'] ?? 0);
        $alt_text = trim($_POST['alt_text'] ?? '');
        
        if ($category_id === 0) {
            $errorMsg = 'Please select a Room Category.';
        } else {
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM room_images WHERE category_id = :cat");
            $countStmt->execute([':cat' => $category_id]);
            $currentCount = (int)$countStmt->fetchColumn();
            $availableSlots = 6 - $currentCount;

            if ($availableSlots <= 0) {
                $errorMsg = 'This room category already has the maximum limit of 6 images. Please delete an image below to upload a new one.';
            } else {
                $maxOrderStmt = $pdo->prepare("SELECT COALESCE(MAX(sort_order), -1) FROM room_images WHERE category_id = :cat");
                $maxOrderStmt->execute([':cat' => $category_id]);
                $nextSortOrder = (int)$maxOrderStmt->fetchColumn() + 1;

                $uploadedFiles = [];
                if (isset($_FILES['room_images']) && is_array($_FILES['room_images']['name'])) {
                    $fileCount = count($_FILES['room_images']['name']);
                    for ($i = 0; $i < $fileCount; $i++) {
                        if ($_FILES['room_images']['error'][$i] === UPLOAD_ERR_OK) {
                            $uploadedFiles[] = [
                                'name'     => $_FILES['room_images']['name'][$i],
                                'type'     => $_FILES['room_images']['type'][$i],
                                'tmp_name' => $_FILES['room_images']['tmp_name'][$i],
                                'error'    => $_FILES['room_images']['error'][$i],
                                'size'     => $_FILES['room_images']['size'][$i],
                            ];
                        }
                    }
                } elseif (isset($_FILES['room_image']) && $_FILES['room_image']['error'] === UPLOAD_ERR_OK) {
                    $uploadedFiles[] = $_FILES['room_image'];
                }

                if (empty($uploadedFiles)) {
                    $errorMsg = 'Please select at least one valid image to upload.';
                } else {
                    $filesToProcess = array_slice($uploadedFiles, 0, $availableSlots);
                    $skippedCount = count($uploadedFiles) - count($filesToProcess);
                    $successCount = 0;
                    $uploadErrors = [];

                    foreach ($filesToProcess as $index => $file) {
                        $fileTmp = $file['tmp_name'];
                        
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $mimeType = finfo_file($finfo, $fileTmp);
                        finfo_close($finfo);

                        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
                        if (!in_array($mimeType, $allowedMimes)) {
                            $uploadErrors[] = htmlspecialchars($file['name']) . ': Invalid format (only JPG, PNG, WebP allowed).';
                            continue;
                        }

                        $ext = function_exists('imagewebp') ? 'webp' : 'jpg';
                        $newFileName = bin2hex(random_bytes(10)) . '_' . time() . '_' . $index . '.' . $ext;
                        $destination = $uploadDir . $newFileName;
                        $dbPath = 'uploads/rooms/' . $newFileName;

                        if (compressImageToMax100KB($fileTmp, $destination, $mimeType)) {
                            try {
                                $sql = "INSERT INTO room_images (category_id, image_path, alt_text, sort_order) VALUES (:cat, :path, :alt, :sort)";
                                $stmt = $pdo->prepare($sql);
                                $imgAlt = !empty($alt_text) ? $alt_text : ('Room image ' . ($currentCount + $successCount + 1));
                                $stmt->execute([
                                    ':cat'   => $category_id,
                                    ':path'  => $dbPath,
                                    ':alt'   => $imgAlt,
                                    ':sort'  => ($nextSortOrder + $successCount)
                                ]);
                                $successCount++;
                            } catch (PDOException $e) {
                                @unlink($destination);
                                $uploadErrors[] = "Database error for " . htmlspecialchars($file['name']);
                            }
                        } else {
                            $uploadErrors[] = "Failed to optimize and save " . htmlspecialchars($file['name']);
                        }
                    }

                    if ($successCount > 0) {
                        $successMsg = "Successfully uploaded {$successCount} image(s).";
                        if ($skippedCount > 0) {
                            $successMsg .= " Note: {$skippedCount} image(s) were skipped because the room limit is 6 images.";
                        }
                    }
                    if (!empty($uploadErrors)) {
                        $errorMsg = implode('<br>', $uploadErrors);
                    }
                }
            }
        }
    }
}

// Fetch categories and existing image counts
$stmt = $pdo->query("SELECT id, name FROM room_categories ORDER BY name");
$categories = $stmt->fetchAll();

$countMapStmt = $pdo->query("SELECT category_id, COUNT(*) as cnt FROM room_images GROUP BY category_id");
$categoryImageCounts = [];
if ($countMapStmt) {
    while ($r = $countMapStmt->fetch()) {
        $categoryImageCounts[$r['category_id']] = (int)$r['cnt'];
    }
}

// Fetch all images for gallery
$sql = "SELECT i.*, c.name as category_name 
        FROM room_images i 
        JOIN room_categories c ON i.category_id = c.id 
        ORDER BY c.name, i.sort_order ASC, i.id ASC";
$stmt = $pdo->query($sql);
$images = $stmt->fetchAll();

$imagesByCategory = [];
foreach ($images as $img) {
    $imagesByCategory[$img['category_id']][] = $img;
}

$csrfToken = generate_csrf_token();
?>

<style>
.gallery-item {
    transition: transform 0.2s cubic-bezier(0.2, 0, 0, 1), opacity 0.25s ease;
    user-select: none;
}
.drag-handle {
    cursor: grab !important;
}
.drag-handle:active {
    cursor: grabbing !important;
}
.gallery-item.is-dragging {
    opacity: 0.35;
    transform: scale(0.95);
}
.preview-item {
    user-select: none;
    transition: transform 0.2s ease, opacity 0.2s ease;
}
.preview-item.is-dragging {
    opacity: 0.35;
    transform: scale(0.95);
}
.delete-btn {
    position: relative;
    z-index: 5;
    cursor: pointer !important;
}
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1">Room Images</h2>
        <p class="text-muted mb-0">Upload up to <strong class="text-primary">6 images per room</strong>. Drag to arrange the display order for the website UI.</p>
    </div>
</div>

<?php if (!empty($errorMsg)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $errorMsg; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
<?php if (!empty($successMsg)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i> <?php echo $successMsg; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Upload Form Col -->
    <div class="col-12 mb-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold"><i class="bi bi-images me-2 text-primary"></i>Upload Room Images (Max 6 Per Room)</h5>
                <span class="text-muted small"><i class="bi bi-info-circle me-1"></i> Max 6 images per room</span>
            </div>
            <div class="card-body">
                <form id="uploadForm" method="POST" action="room_images.php" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    
                    <div class="row">
                        <!-- Category Selector -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Room Category <span class="text-danger">*</span></label>
                            <select class="form-select" id="categorySelect" name="category_id" required>
                                <option value="">-- Select Room Category --</option>
                                <?php foreach ($categories as $cat): 
                                    $cnt = $categoryImageCounts[$cat['id']] ?? 0;
                                    $rem = max(0, 6 - $cnt);
                                ?>
                                    <option value="<?php echo $cat['id']; ?>" data-count="<?php echo $cnt; ?>" data-remaining="<?php echo $rem; ?>">
                                        <?php echo htmlspecialchars($cat['name']); ?> (<?php echo $cnt; ?>/6 images uploaded)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            
                            <!-- Dynamic Quota Notice -->
                            <div id="quotaNotice" class="mt-2 small" style="display: none;"></div>
                        </div>

                        <!-- Alt Text (SEO & Title) -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Alt Text <span class="text-muted">(Optional - Description)</span></label>
                            <input type="text" class="form-control" name="alt_text" placeholder="e.g. Deluxe Room Balcony View">
                            <div class="form-text text-muted">A short title or description for the photo.</div>
                        </div>
                    </div>

                    <!-- Multiple Image File Selector -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold d-flex justify-content-between align-items-center">
                            <span>Select Images (Hold Ctrl / Shift to pick multiple) <span class="text-danger">*</span></span>
                            <span class="badge bg-light text-muted border">Allowed: JPG, PNG, WebP</span>
                        </label>
                        <input type="file" class="form-control" id="room_images_input" name="room_images[]" accept="image/jpeg,image/png,image/webp" multiple required>
                        <div class="form-text text-muted">
                            <i class="bi bi-info-circle me-1"></i> You can select up to 6 images total for this room. Images are automatically optimized for web performance.
                        </div>
                    </div>

                    <!-- Live Compression Progress Area -->
                    <div id="compressionStatus" class="alert alert-info py-2" style="display: none;">
                        <div class="d-flex align-items-center">
                            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                            <span id="compressionStatusText">Optimizing selected images...</span>
                        </div>
                    </div>

                    <!-- Pre-upload Preview Area (With Drag to Arrange) -->
                    <div id="previewArea" class="mb-3" style="display: none;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fw-semibold small text-muted mb-0">
                                Image Previews (Drag cards to arrange order before uploading):
                            </label>
                            <span class="badge bg-light text-dark border">
                                <i class="bi bi-arrows-move me-1"></i> Drag to arrange
                            </span>
                        </div>
                        <div id="previewCards" class="row g-3"></div>
                    </div>

                    <button type="submit" id="submitBtn" class="btn btn-primary w-100 py-2 fw-semibold">
                        <i class="bi bi-cloud-arrow-up-fill me-1"></i> <span id="submitBtnText">Upload Images</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Uploaded Gallery Col (With Drag to Arrange & Instant Delete) -->
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-0 fw-bold"><i class="bi bi-grid-3x3-gap-fill me-2 text-primary"></i>Room Images Gallery (<?php echo count($images); ?> Total)</h5>
                    <small class="text-muted"><i class="bi bi-arrows-move me-1 text-primary"></i> Drag and drop images to arrange display order for the website (1st image is Cover Photo)</small>
                </div>
                
                <!-- Filter Dropdown -->
                <div class="d-flex align-items-center gap-2">
                    <label class="small text-muted mb-0 fw-semibold">Filter Room:</label>
                    <select id="galleryFilter" class="form-select form-select-sm" style="width: auto;">
                        <option value="all">All Rooms (<?php echo count($images); ?>)</option>
                        <?php foreach ($categories as $cat): 
                            $cnt = $categoryImageCounts[$cat['id']] ?? 0;
                        ?>
                            <option value="<?php echo $cat['id']; ?>">
                                <?php echo htmlspecialchars($cat['name']); ?> (<?php echo $cnt; ?>/6)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="card-body">
                <?php if (count($images) > 0): ?>
                    <?php foreach ($categories as $cat): 
                        $catImgs = $imagesByCategory[$cat['id']] ?? [];
                        if (empty($catImgs)) continue;
                    ?>
                    <div class="room-category-section mb-4" data-cat="<?php echo $cat['id']; ?>">
                        <div class="d-flex justify-content-between align-items-center bg-light px-3 py-2 rounded mb-3 border">
                            <span class="fw-bold text-dark">
                                <i class="bi bi-door-open-fill text-primary me-2"></i><?php echo htmlspecialchars($cat['name']); ?>
                            </span>
                            <span class="badge bg-secondary-subtle text-secondary border room-cnt-badge">
                                <?php echo count($catImgs); ?> / 6 images
                            </span>
                        </div>

                        <div class="row g-3 sortable-gallery" data-category-id="<?php echo $cat['id']; ?>">
                            <?php foreach ($catImgs as $idx => $img): 
                                $realPath = ROOT_PATH . '/public_html/' . ltrim($img['image_path'], '/');
                                $kbSize = file_exists($realPath) ? round(filesize($realPath) / 1024, 1) : 0;
                            ?>
                            <div class="col-xl-3 col-lg-4 col-md-6 gallery-item" draggable="true" data-id="<?php echo $img['id']; ?>" data-cat="<?php echo $img['category_id']; ?>">
                                <div class="card h-100 border shadow-sm position-relative overflow-hidden">
                                    <div class="position-relative image-box" style="height: 180px; background: #f8f9fa;">
                                        <img src="<?php echo base_url(htmlspecialchars($img['image_path'])); ?>" class="w-100 h-100" alt="<?php echo htmlspecialchars($img['alt_text']); ?>" style="object-fit: cover; pointer-events: none;">
                                        
                                        <!-- Drag Handle Badge -->
                                        <span class="badge bg-dark bg-opacity-75 position-absolute top-0 start-0 m-2 drag-handle shadow-sm" style="font-size: 11px;">
                                            <i class="bi bi-grip-vertical"></i> Drag
                                        </span>

                                        <!-- Cover Photo Badge on 1st image -->
                                        <?php if ($idx === 0): ?>
                                        <span class="badge bg-warning text-dark position-absolute top-0 end-0 m-2 cover-badge fw-bold shadow-sm" style="font-size: 11px; z-index: 2;">
                                            <i class="bi bi-star-fill me-1"></i> Cover Photo
                                        </span>
                                        <?php endif; ?>

                                        <!-- File Size Badge -->
                                        <span class="badge bg-dark bg-opacity-60 position-absolute bottom-0 start-0 m-2 font-monospace" style="font-size: 10px;">
                                            <?php echo $kbSize > 0 ? ($kbSize . ' KB') : 'Optimized'; ?>
                                        </span>
                                    </div>
                                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                                        <div>
                                            <p class="card-text small text-muted mb-2 text-truncate" title="<?php echo htmlspecialchars($img['alt_text']); ?>">
                                                <i class="bi bi-tag me-1"></i> <?php echo htmlspecialchars($img['alt_text'] ?: 'Room photo'); ?>
                                            </p>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-danger w-100 delete-btn" data-id="<?php echo $img['id']; ?>" data-thumb="<?php echo base_url(htmlspecialchars($img['image_path'])); ?>" draggable="false">
                                            <i class="bi bi-trash3-fill me-1"></i> Delete Image
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-images fs-1 d-block mb-2 text-secondary"></i>
                        <h5>No images uploaded yet</h5>
                        <p class="small">Select a room category above and choose up to 6 images to upload.</p>
                    </div>
                <?php endif; ?>

                <div id="noFilterResults" class="text-center py-4 text-muted" style="display: none;">
                    <i class="bi bi-image fs-1 d-block mb-2 text-secondary"></i>
                    <p class="mb-0">No images uploaded for this room category yet (0/6).</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Alert Modal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-danger text-white border-0 py-3 px-4">
                <h5 class="modal-title fw-bold" id="deleteModalLabel">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> Confirm Delete Image
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="mb-3">
                    <img id="deleteModalThumb" src="" alt="Thumbnail" class="rounded shadow-sm border" style="max-height: 150px; max-width: 240px; object-fit: cover;">
                </div>
                <h5 class="fw-bold text-dark mb-2">Are you sure you want to delete this image?</h5>
                <p class="text-muted small mb-0">This image will be permanently removed from this room category. This action cannot be undone.</p>
            </div>
            <div class="modal-footer bg-light border-0 justify-content-center gap-2 py-3 px-4">
                <button type="button" class="btn btn-secondary px-4 fw-semibold" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i> Cancel
                </button>
                <button type="button" id="confirmDeleteBtn" class="btn btn-danger px-4 fw-semibold shadow-sm">
                    <i class="bi bi-trash3-fill me-1"></i> Yes, Delete Image
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Toast for Feedback Notification -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;">
    <div id="orderToast" class="toast align-items-center text-white bg-dark border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body d-flex align-items-center gap-2">
                <i id="toastIcon" class="bi bi-check-circle-fill text-success fs-5"></i>
                <div>
                    <strong id="toastTitle" class="d-block">Notification</strong>
                    <span id="toastMsg" class="small text-white-50">Operation completed successfully.</span>
                </div>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>

<!-- ===========================================================================
     Client-Side Scripts: Auto-Compressor, Drag-to-Arrange & Instant Delete
     =========================================================================== -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const csrfToken = "<?php echo htmlspecialchars($csrfToken); ?>";
    const categorySelect = document.getElementById('categorySelect');
    const quotaNotice = document.getElementById('quotaNotice');
    const fileInput = document.getElementById('room_images_input');
    const previewArea = document.getElementById('previewArea');
    const previewCards = document.getElementById('previewCards');
    const compressionStatus = document.getElementById('compressionStatus');
    const compressionStatusText = document.getElementById('compressionStatusText');
    const submitBtn = document.getElementById('submitBtn');
    const submitBtnText = document.getElementById('submitBtnText');
    const galleryFilter = document.getElementById('galleryFilter');
    const roomSections = document.querySelectorAll('.room-category-section');
    const noFilterResults = document.getElementById('noFilterResults');

    let processedFiles = [];

    // -------------------------------------------------------------------------
    // 1. Quota Check on Category Change
    // -------------------------------------------------------------------------
    function updateCategoryQuota() {
        const selectedOpt = categorySelect.options[categorySelect.selectedIndex];
        if (!selectedOpt || !selectedOpt.value) {
            quotaNotice.style.display = 'none';
            fileInput.disabled = false;
            submitBtn.disabled = false;
            return;
        }

        const count = parseInt(selectedOpt.getAttribute('data-count') || '0', 10);
        const remaining = parseInt(selectedOpt.getAttribute('data-remaining') || '6', 10);

        quotaNotice.style.display = 'block';

        if (remaining <= 0) {
            quotaNotice.className = 'mt-2 alert alert-danger py-2 mb-0';
            quotaNotice.innerHTML = '<i class="bi bi-exclamation-octagon-fill me-1"></i> <strong>Limit Reached (6/6):</strong> This room category already has the maximum of 6 images. Delete an existing image below to upload a new one.';
            fileInput.disabled = true;
            submitBtn.disabled = true;
        } else {
            quotaNotice.className = 'mt-2 alert alert-info py-2 mb-0';
            quotaNotice.innerHTML = `<i class="bi bi-info-circle-fill me-1"></i> Current images: <strong>${count} / 6</strong>. You can upload up to <strong>${remaining}</strong> more image(s) for this room.`;
            fileInput.disabled = false;
            submitBtn.disabled = false;
        }

        if (processedFiles.length > 0 && processedFiles.length > remaining) {
            alert(`Selected category can only accept ${remaining} more image(s). Truncating selection.`);
            processedFiles = processedFiles.slice(0, remaining);
            renderPreviews();
        }
    }

    categorySelect.addEventListener('change', updateCategoryQuota);
    updateCategoryQuota();

    // -------------------------------------------------------------------------
    // 2. High-Quality Auto-Compressor to Max 100 KB using Canvas (Silent in background)
    // -------------------------------------------------------------------------
    async function compressImage(file, maxKB = 100) {
        const maxBytes = maxKB * 1024;
        if (file.size <= maxBytes) {
            return file;
        }

        return new Promise((resolve) => {
            const reader = new FileReader();
            reader.readAsDataURL(file);
            reader.onload = function(e) {
                const img = new Image();
                img.src = e.target.result;
                img.onload = async function() {
                    let w = img.width;
                    let h = img.height;
                    const maxDimW = 1600;
                    const maxDimH = 1200;

                    if (w > maxDimW || h > maxDimH) {
                        const ratio = Math.min(maxDimW / w, maxDimH / h);
                        w = Math.round(w * ratio);
                        h = Math.round(h * ratio);
                    }

                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    ctx.imageSmoothingEnabled = true;
                    ctx.imageSmoothingQuality = 'high';
                    ctx.drawImage(img, 0, 0, w, h);

                    const format = 'image/webp';
                    let quality = 0.88;
                    let blob = null;

                    while (quality >= 0.30) {
                        blob = await new Promise(res => canvas.toBlob(res, format, quality));
                        if (blob && blob.size <= maxBytes) {
                            break;
                        }
                        quality -= 0.08;
                    }

                    if (blob && blob.size > maxBytes) {
                        const scaledCanvas = document.createElement('canvas');
                        scaledCanvas.width = Math.round(w * 0.75);
                        scaledCanvas.height = Math.round(h * 0.75);
                        const scaledCtx = scaledCanvas.getContext('2d');
                        scaledCtx.imageSmoothingEnabled = true;
                        scaledCtx.imageSmoothingQuality = 'high';
                        scaledCtx.drawImage(canvas, 0, 0, scaledCanvas.width, scaledCanvas.height);
                        blob = await new Promise(res => scaledCanvas.toBlob(res, format, 0.75));
                    }

                    if (blob) {
                        const newName = file.name.replace(/\.[^/.]+$/, "") + ".webp";
                        const compressedFile = new File([blob], newName, {
                            type: format,
                            lastModified: Date.now()
                        });
                        resolve(compressedFile);
                    } else {
                        resolve(file);
                    }
                };
                img.onerror = () => resolve(file);
            };
            reader.onerror = () => resolve(file);
        });
    }

    // -------------------------------------------------------------------------
    // 3. Handle File Selection
    // -------------------------------------------------------------------------
    fileInput.addEventListener('change', async function() {
        const rawFiles = Array.from(fileInput.files);
        if (rawFiles.length === 0) {
            previewArea.style.display = 'none';
            return;
        }

        const selectedOpt = categorySelect.options[categorySelect.selectedIndex];
        const remaining = selectedOpt && selectedOpt.value ? parseInt(selectedOpt.getAttribute('data-remaining') || '6', 10) : 6;

        if (rawFiles.length > remaining) {
            alert(`You selected ${rawFiles.length} images, but only ${remaining} slots are available for this room (Max 6 total per room). Only the first ${remaining} images will be kept.`);
            rawFiles.splice(remaining);
        }

        compressionStatus.style.display = 'block';
        compressionStatusText.innerText = `Optimizing ${rawFiles.length} image(s)...`;
        submitBtn.disabled = true;

        processedFiles = [];
        for (let i = 0; i < rawFiles.length; i++) {
            compressionStatusText.innerText = `Optimizing image ${i + 1} of ${rawFiles.length}...`;
            const optimized = await compressImage(rawFiles[i], 100);
            processedFiles.push({
                file: optimized,
                originalSize: rawFiles[i].size,
                optimizedSize: optimized.size,
                url: URL.createObjectURL(optimized),
                name: rawFiles[i].name
            });
        }

        compressionStatus.style.display = 'none';
        submitBtn.disabled = false;
        renderPreviews();
    });

    // -------------------------------------------------------------------------
    // 4. Render Pre-Upload Previews with Drag to Arrange
    // -------------------------------------------------------------------------
    function renderPreviews() {
        if (processedFiles.length === 0) {
            previewArea.style.display = 'none';
            fileInput.value = '';
            submitBtnText.innerText = 'Upload Images';
            return;
        }

        previewArea.style.display = 'block';
        previewCards.innerHTML = '';

        const dt = new DataTransfer();
        processedFiles.forEach((item, index) => {
            dt.items.add(item.file);
            const optKB = (item.optimizedSize / 1024).toFixed(1);

            const col = document.createElement('div');
            col.className = 'col-md-3 col-sm-6 preview-item';
            col.draggable = true;
            col.dataset.index = index;
            col.innerHTML = `
                <div class="card h-100 border shadow-sm p-2 text-center position-relative">
                    <span class="badge bg-dark bg-opacity-75 position-absolute top-0 start-0 m-2 drag-handle" style="font-size: 10px; cursor: grab;">
                        <i class="bi bi-grip-vertical"></i> Drag
                    </span>
                    ${index === 0 ? '<span class="badge bg-warning text-dark position-absolute top-0 end-0 m-2 fw-bold" style="font-size: 10px;"><i class="bi bi-star-fill me-1"></i> Cover</span>' : ''}
                    <img src="${item.url}" class="rounded w-100 mb-2" style="height: 120px; object-fit: cover; pointer-events: none;">
                    <div class="small fw-semibold text-truncate mb-1" title="${item.name}">${item.name}</div>
                    <div class="d-flex justify-content-center align-items-center gap-1 mb-2">
                        <span class="badge bg-light text-muted border font-monospace" style="font-size: 10px;">${optKB} KB</span>
                    </div>
                    <button type="button" class="btn btn-outline-danger btn-sm py-1 remove-btn" data-index="${index}">
                        <i class="bi bi-x-circle me-1"></i> Remove
                    </button>
                </div>
            `;
            previewCards.appendChild(col);
        });

        fileInput.files = dt.files;
        submitBtnText.innerText = `Upload ${processedFiles.length} Image(s)`;

        previewCards.querySelectorAll('.remove-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                const idx = parseInt(this.getAttribute('data-index'), 10);
                processedFiles.splice(idx, 1);
                renderPreviews();
            });
        });
    }

    let draggedPreview = null;
    previewCards.addEventListener('dragstart', function(e) {
        if (e.target.closest('.remove-btn')) {
            e.preventDefault();
            return false;
        }
        const item = e.target.closest('.preview-item');
        if (!item) return;
        draggedPreview = item;
        item.classList.add('is-dragging');
        e.dataTransfer.effectAllowed = 'move';
    });

    previewCards.addEventListener('dragend', function() {
        if (draggedPreview) {
            draggedPreview.classList.remove('is-dragging');
            draggedPreview = null;
        }

        const newOrder = [];
        const cardElements = previewCards.querySelectorAll('.preview-item');
        cardElements.forEach(card => {
            const idx = parseInt(card.dataset.index, 10);
            if (processedFiles[idx]) {
                newOrder.push(processedFiles[idx]);
            }
        });
        processedFiles = newOrder;
        renderPreviews();
    });

    previewCards.addEventListener('dragover', function(e) {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
        if (!draggedPreview) return;

        const target = e.target.closest('.preview-item');
        if (!target || target === draggedPreview || target.parentElement !== previewCards) return;

        const rect = target.getBoundingClientRect();
        const isAfter = (e.clientX - rect.left) / rect.width > 0.5;
        if (isAfter) {
            target.after(draggedPreview);
        } else {
            target.before(draggedPreview);
        }
    });

    // -------------------------------------------------------------------------
    // 5. Drag-to-Arrange for Uploaded Gallery Images
    // -------------------------------------------------------------------------
    function initSortableGalleries() {
        const galleries = document.querySelectorAll('.sortable-gallery');

        galleries.forEach(gallery => {
            let draggedItem = null;

            gallery.addEventListener('dragstart', function(e) {
                // Prevent drag if clicking on delete button
                if (e.target.closest('.delete-btn') || e.target.closest('button')) {
                    e.preventDefault();
                    return false;
                }
                const item = e.target.closest('.gallery-item');
                if (!item) return;
                draggedItem = item;
                item.classList.add('is-dragging');
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', item.dataset.id);
            });

            gallery.addEventListener('dragend', function() {
                if (draggedItem) {
                    draggedItem.classList.remove('is-dragging');
                }
                updateCoverBadges(gallery);
                saveGalleryOrder(gallery);
                draggedItem = null;
            });

            gallery.addEventListener('dragover', function(e) {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                if (!draggedItem) return;

                const targetItem = e.target.closest('.gallery-item');
                if (!targetItem || targetItem === draggedItem || targetItem.parentElement !== gallery) return;

                const rect = targetItem.getBoundingClientRect();
                const isAfter = (e.clientX - rect.left) / rect.width > 0.5 || (e.clientY - rect.top) / rect.height > 0.5;

                if (isAfter) {
                    targetItem.after(draggedItem);
                } else {
                    targetItem.before(draggedItem);
                }
            });
        });
    }

    function updateCoverBadges(gallery) {
        if (!gallery) return;
        const items = gallery.querySelectorAll('.gallery-item');
        items.forEach((item, idx) => {
            const coverBadge = item.querySelector('.cover-badge');
            if (idx === 0) {
                if (!coverBadge) {
                    const imgBox = item.querySelector('.image-box');
                    const badge = document.createElement('span');
                    badge.className = 'badge bg-warning text-dark position-absolute top-0 end-0 m-2 cover-badge fw-bold shadow-sm';
                    badge.style.fontSize = '11px';
                    badge.style.zIndex = '2';
                    badge.innerHTML = '<i class="bi bi-star-fill me-1"></i> Cover Photo';
                    imgBox.appendChild(badge);
                }
            } else {
                if (coverBadge) {
                    coverBadge.remove();
                }
            }
        });
    }

    function saveGalleryOrder(gallery) {
        const items = Array.from(gallery.querySelectorAll('.gallery-item'));
        const imageIds = items.map(el => el.dataset.id).filter(Boolean);
        if (imageIds.length === 0) return;

        const formData = new FormData();
        formData.append('action', 'update_order');
        formData.append('csrf_token', csrfToken);
        imageIds.forEach(id => formData.append('image_ids[]', id));

        fetch('room_images.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast('Order Saved', 'Images re-arranged! The 1st image is now the cover photo on the website.');
            } else {
                showToast('Error', data.message || 'Could not update order.', true);
            }
        })
        .catch(err => {
            console.error(err);
            showToast('Error', 'Network error while saving image order.', true);
        });
    }

    initSortableGalleries();

    // -------------------------------------------------------------------------
    // 6. Delete Confirmation Alert Modal & Instant Delete Handler
    // -------------------------------------------------------------------------
    let pendingDeleteId = null;
    let pendingDeleteCard = null;
    let deleteModalInstance = null;

    const deleteModalEl = document.getElementById('deleteConfirmModal');
    if (deleteModalEl && window.bootstrap && window.bootstrap.Modal) {
        deleteModalInstance = new bootstrap.Modal(deleteModalEl);
    }

    function initDeleteButtons() {
        document.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('mousedown', function(e) {
                e.stopPropagation();
            });

            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();

                const imgId = this.dataset.id;
                const thumbSrc = this.dataset.thumb || '';
                if (!imgId) return;

                pendingDeleteId = imgId;
                pendingDeleteCard = this.closest('.gallery-item');

                const thumbEl = document.getElementById('deleteModalThumb');
                if (thumbEl) {
                    if (thumbSrc) {
                        thumbEl.src = thumbSrc;
                        thumbEl.style.display = 'inline-block';
                    } else {
                        thumbEl.style.display = 'none';
                    }
                }

                if (deleteModalInstance) {
                    deleteModalInstance.show();
                } else {
                    if (confirm('Are you sure you want to delete this room image permanently?')) {
                        executeDelete(pendingDeleteId, pendingDeleteCard);
                    }
                }
            });
        });

        const confirmBtn = document.getElementById('confirmDeleteBtn');
        if (confirmBtn) {
            confirmBtn.addEventListener('click', function() {
                if (!pendingDeleteId) return;
                const idToDelete = pendingDeleteId;
                const cardToDelete = pendingDeleteCard;

                if (deleteModalInstance) {
                    deleteModalInstance.hide();
                }

                executeDelete(idToDelete, cardToDelete);
            });
        }
    }

    async function executeDelete(imgId, cardItem) {
        const originalBtn = cardItem ? cardItem.querySelector('.delete-btn') : null;
        if (originalBtn) {
            originalBtn.disabled = true;
            originalBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Deleting...';
        }

        const categoryId = cardItem ? cardItem.dataset.cat : null;
        const galleryContainer = cardItem ? cardItem.parentElement : null;

        const formData = new FormData();
        formData.append('action', 'delete_image');
        formData.append('id', imgId);
        formData.append('csrf_token', csrfToken);

        try {
            const response = await fetch('room_images.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();

            if (result.success) {
                showToast('Image Deleted', 'The room image was removed successfully.');

                if (cardItem) {
                    cardItem.style.transition = 'all 0.3s ease';
                    cardItem.style.opacity = '0';
                    cardItem.style.transform = 'scale(0.8)';

                    setTimeout(() => {
                        cardItem.remove();
                        if (galleryContainer) {
                            updateCoverBadges(galleryContainer);

                            const section = galleryContainer.closest('.room-category-section');
                            if (section) {
                                const remainingItems = galleryContainer.querySelectorAll('.gallery-item').length;
                                const cntBadge = section.querySelector('.room-cnt-badge');
                                if (cntBadge) {
                                    cntBadge.innerText = `${remainingItems} / 6 images`;
                                }
                                if (remainingItems === 0) {
                                    section.style.display = 'none';
                                }
                            }
                        }

                        if (categoryId) {
                            const opt = categorySelect.querySelector(`option[value="${categoryId}"]`);
                            if (opt) {
                                const curCount = parseInt(opt.getAttribute('data-count') || '1', 10);
                                const newCount = Math.max(0, curCount - 1);
                                const newRem = Math.min(6, 6 - newCount);
                                opt.setAttribute('data-count', newCount);
                                opt.setAttribute('data-remaining', newRem);
                                opt.text = opt.text.replace(/\(\d+\/6 images uploaded\)/, `(${newCount}/6 images uploaded)`);
                            }
                            updateCategoryQuota();
                        }
                    }, 300);
                }
            } else {
                alert(result.message || 'Error deleting image.');
                if (originalBtn) {
                    originalBtn.disabled = false;
                    originalBtn.innerHTML = '<i class="bi bi-trash3-fill me-1"></i> Delete Image';
                }
            }
        } catch (error) {
            console.error('AJAX delete failed, falling back to standard delete:', error);
            window.location.href = 'room_images.php?action=delete&id=' + imgId;
        }
    }

    initDeleteButtons();

    // -------------------------------------------------------------------------
    // 7. Toast Notification Helper
    // -------------------------------------------------------------------------
    function showToast(title, msg, isError = false) {
        const toastEl = document.getElementById('orderToast');
        if (!toastEl) return;
        const toastTitle = document.getElementById('toastTitle');
        const toastMsg = document.getElementById('toastMsg');
        const toastIcon = document.getElementById('toastIcon');

        toastTitle.innerText = title;
        toastMsg.innerText = msg;
        if (isError) {
            toastIcon.className = 'bi bi-exclamation-triangle-fill text-danger fs-5';
        } else {
            toastIcon.className = 'bi bi-check-circle-fill text-success fs-5';
        }

        const toast = new bootstrap.Toast(toastEl, { delay: 3500 });
        toast.show();
    }

    // -------------------------------------------------------------------------
    // 8. Gallery Filter by Room Category
    // -------------------------------------------------------------------------
    if (galleryFilter) {
        galleryFilter.addEventListener('change', function() {
            const filterVal = this.value;
            let visibleCount = 0;

            roomSections.forEach(section => {
                if (filterVal === 'all' || section.getAttribute('data-cat') === filterVal) {
                    section.style.display = '';
                    visibleCount++;
                } else {
                    section.style.display = 'none';
                }
            });

            if (noFilterResults) {
                noFilterResults.style.display = (visibleCount === 0 && filterVal !== 'all') ? 'block' : 'none';
            }
        });
    }
});
</script>

<?php require_once ROOT_PATH . '/views/admin/layouts/footer.php'; ?>
