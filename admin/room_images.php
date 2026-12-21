<?php
// admin/room_images.php
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/image_compress/ImageCompressor.php';
require_once __DIR__.'/includes/header.php';

$successMsg = '';
$errorMsg = '';
$uploadDir = __DIR__.'/../assets/uploads/rooms/';

// Ensure upload directory exists
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Handle Delete Image
if (isset($_GET['action']) && isset($_GET['id'])) {
    if ($_GET['action'] === 'delete') {
        $id = (int)$_GET['id'];
        try {
            // First get the image path so we can delete the file
            $stmt = $pdo->prepare("SELECT image_path FROM room_images WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $img = $stmt->fetch();
            
            if ($img) {
                // Delete from DB
                $delStmt = $pdo->prepare("DELETE FROM room_images WHERE id = :id");
                if ($delStmt->execute([':id' => $id])) {
                    // Delete actual file only if it lives in uploads directories
                    $relPath = ltrim($img['image_path'], '/');
                    if (strpos($relPath, 'assets/uploads/') === 0 || strpos($relPath, 'uploads/') === 0) {
                        $filePath = __DIR__ . '/../' . $relPath;
                        if (file_exists($filePath)) {
                            unlink($filePath);
                        }
                    }
                    $successMsg = "Image deleted successfully.";
                }
            }
        } catch (PDOException $e) {
            $errorMsg = "Database error: " . $e->getMessage();
        }
    }
}

// Handle Image Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Invalid CSRF token.';
    } else {
        $category_id = (int)($_POST['category_id'] ?? 0);
        $alt_text = trim($_POST['alt_text'] ?? '');
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        
        if ($category_id === 0) {
            $errorMsg = 'Room category is required.';
        } elseif (!isset($_FILES['room_image']) || $_FILES['room_image']['error'] !== UPLOAD_ERR_OK) {
            $errorMsg = 'Please select a valid image to upload.';
        } else {
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM room_images WHERE category_id = :cat");
            $countStmt->execute([':cat' => $category_id]);
            if ((int)$countStmt->fetchColumn() >= 8) {
                $errorMsg = 'Maximum limit reached: each room category can have up to 8 images only.';
            } else {
                $baseName = bin2hex(random_bytes(10)) . '_' . time();
                $result = ImageCompressor::compressAndSave($_FILES['room_image']['tmp_name'], $uploadDir, $baseName);
                if ($result['success']) {
                    $destination = $result['path'];
                    $dbPath = 'assets/uploads/rooms/' . $result['filename'];
                    try {
                        $sql = "INSERT INTO room_images (category_id, image_path, alt_text, sort_order) VALUES (:cat, :path, :alt, :sort)";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([':cat' => $category_id, ':path' => $dbPath, ':alt' => $alt_text, ':sort' => $sort_order]);
                        $successMsg = 'Image uploaded successfully.';
                    } catch (PDOException $e) {
                        if (is_file($destination)) {
                            unlink($destination);
                        }
                        $errorMsg = "Database error: " . $e->getMessage();
                    }
                } else {
                    $errorMsg = $result['error'];
                }
            }
        }
    }
}

// Fetch all categories for dropdown & filter
$stmt = $pdo->query("SELECT id, name FROM room_categories ORDER BY id ASC");
$categories = $stmt->fetchAll();

// Selected room filter (0 = all)
$selectedCategoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

// Fetch all images
$sql = "SELECT i.*, c.name as category_name 
        FROM room_images i 
        JOIN room_categories c ON i.category_id = c.id 
        ORDER BY c.id ASC, i.sort_order ASC, i.id DESC";
$stmt = $pdo->query($sql);
$images = $stmt->fetchAll();

// Count images per category
$countsByCat = [];
foreach ($images as $img) {
    $cid = (int)$img['category_id'];
    $countsByCat[$cid] = ($countsByCat[$cid] ?? 0) + 1;
}

$csrfToken = generate_csrf_token();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h2 class="mb-0">Room Images</h2>
    <div class="d-flex align-items-center gap-2">
        <label for="roomFilterSelect" class="form-label mb-0 small fw-semibold text-muted">Filter Room:</label>
        <select id="roomFilterSelect" class="form-select form-select-sm" style="min-width: 260px;">
            <option value="0" <?php echo ($selectedCategoryId === 0) ? 'selected' : ''; ?>>All Rooms (<?php echo count($images); ?>)</option>
            <?php foreach ($categories as $cat): ?>
                <?php $cid = (int)$cat['id']; ?>
                <option value="<?php echo $cid; ?>" <?php echo ($selectedCategoryId === $cid) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($cat['name']); ?> (<?php echo $countsByCat[$cid] ?? 0; ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
</div>

<?php if ($errorMsg): ?>
    <div class="alert alert-danger py-2"><?php echo htmlspecialchars($errorMsg); ?></div>
<?php endif; ?>
<?php if ($successMsg): ?>
    <div class="alert alert-success py-2"><?php echo htmlspecialchars($successMsg); ?></div>
<?php endif; ?>

<!-- Compact Upload Form -->
<div class="card shadow-sm mb-3">
    <div class="card-body py-3">
        <form method="POST" action="room_images.php<?php echo $selectedCategoryId > 0 ? '?category_id=' . $selectedCategoryId : ''; ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
            <div class="row g-2 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-semibold mb-1">Room Category</label>
                    <select class="form-select form-select-sm" name="category_id" id="uploadCategorySelect" required>
                        <option value="">-- Select Room --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo ($selectedCategoryId === (int)$cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-semibold mb-1">Image (JPG, PNG, WebP)</label>
                    <input type="file" class="form-control form-control-sm" name="room_image" accept=".jpg,.jpeg,.png,.webp" required>
                </div>
                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-semibold mb-1">Alt Text</label>
                    <input type="text" class="form-control form-control-sm" name="alt_text" placeholder="e.g. Balcony room view">
                </div>
                <div class="col-lg-1 col-md-2 col-4">
                    <label class="form-label small fw-semibold mb-1">Order</label>
                    <input type="number" class="form-control form-control-sm" name="sort_order" value="0">
                </div>
                <div class="col-lg-2 col-md-4 col-8">
                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                        <i class="bi bi-upload me-1"></i> Upload
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Images Grid -->
<div class="card shadow-sm">
    <div class="card-body py-3">
        <div class="row g-3" id="roomImagesGrid">
            <?php if (count($images) > 0): ?>
                <?php foreach ($images as $img): ?>
                <?php
                    $imgCatId = (int)$img['category_id'];
                    $hideCard = ($selectedCategoryId > 0 && $selectedCategoryId !== $imgCatId);
                    $relImgPath = ltrim($img['image_path'], '/');
                    $imgExists = file_exists(__DIR__ . '/../' . $relImgPath);
                ?>
                <div class="col-xl-3 col-lg-4 col-md-6 room-image-item <?php echo $hideCard ? 'd-none' : ''; ?>" data-category="<?php echo $imgCatId; ?>">
                    <div class="card h-100 border">
                        <?php if ($imgExists): ?>
                            <img src="../<?php echo htmlspecialchars($relImgPath); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($img['alt_text']); ?>" style="height: 145px; object-fit: cover;">
                        <?php else: ?>
                            <div class="card-img-top bg-light d-flex align-items-center justify-content-center text-muted" style="height: 145px;">
                                <span><i class="bi bi-image me-1"></i> Missing file</span>
                            </div>
                        <?php endif; ?>
                        <div class="card-body p-2 d-flex flex-column">
                            <div class="fw-semibold small text-dark text-truncate" title="<?php echo htmlspecialchars($img['category_name']); ?>">
                                <?php echo htmlspecialchars($img['category_name']); ?>
                            </div>
                            <div class="text-muted mb-2" style="font-size: 0.75rem;">
                                Order: <?php echo (int)$img['sort_order']; ?>
                                <?php if (!empty($img['alt_text'])): ?>
                                    &bull; <?php echo htmlspecialchars($img['alt_text']); ?>
                                <?php endif; ?>
                            </div>
                            <a href="room_images.php?action=delete&id=<?php echo (int)$img['id']; ?><?php echo $selectedCategoryId > 0 ? '&category_id=' . $selectedCategoryId : ''; ?>"
                               class="btn btn-sm btn-outline-danger w-100 mt-auto py-1"
                               onclick="return confirm('Delete this image permanently?');">
                                <i class="bi bi-trash me-1"></i> Delete
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div id="emptyRoomImagesMsg" class="text-center text-muted py-4 <?php echo (count($images) > 0 && ($selectedCategoryId === 0 || ($countsByCat[$selectedCategoryId] ?? 0) > 0)) ? 'd-none' : ''; ?>">
            <i class="bi bi-images fs-3 d-block mb-1"></i>
            No images found for this room category.
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectFilter = document.getElementById('roomFilterSelect');
    const uploadSelect = document.getElementById('uploadCategorySelect');
    const items = document.querySelectorAll('.room-image-item');
    const emptyMsg = document.getElementById('emptyRoomImagesMsg');

    function applyRoomFilter(categoryId) {
        const target = String(categoryId);
        let visibleCount = 0;

        items.forEach(function(item) {
            const match = (target === '0' || item.getAttribute('data-category') === target);
            item.classList.toggle('d-none', !match);
            if (match) visibleCount++;
        });

        if (emptyMsg) {
            emptyMsg.classList.toggle('d-none', visibleCount > 0);
        }

        if (uploadSelect && target !== '0') {
            uploadSelect.value = target;
        }
    }

    if (selectFilter) {
        selectFilter.addEventListener('change', function() {
            applyRoomFilter(this.value);
        });
    }
});
</script>

<?php require_once __DIR__.'/includes/footer.php'; ?>
