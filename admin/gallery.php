<?php
// admin/gallery.php
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/image_compress/ImageCompressor.php';
require_once __DIR__.'/includes/header.php';

$successMsg = '';
$errorMsg = '';
$uploadDir = __DIR__.'/../assets/uploads/gallery/';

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
            $stmt = $pdo->prepare("SELECT image_path FROM gallery WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $img = $stmt->fetch();
            
            if ($img) {
                // Delete from DB
                $delStmt = $pdo->prepare("DELETE FROM gallery WHERE id = :id");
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
        $category = trim($_POST['category'] ?? '');
        $caption = trim($_POST['caption'] ?? '');
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        
        if (!isset($_FILES['gallery_image']) || $_FILES['gallery_image']['error'] !== UPLOAD_ERR_OK) {
            $errorMsg = 'Please select a valid image to upload.';
        } else {
            $baseName = bin2hex(random_bytes(10)) . '_' . time();
            $result = ImageCompressor::compressAndSave($_FILES['gallery_image']['tmp_name'], $uploadDir, $baseName);
            if ($result['success']) {
                $destination = $result['path'];
                $dbPath = 'assets/uploads/gallery/' . $result['filename'];
                try {
                    $sql = "INSERT INTO gallery (image_path, caption, category, sort_order) VALUES (:path, :cap, :cat, :sort)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([':path' => $dbPath, ':cap' => $caption, ':cat' => $category, ':sort' => $sort_order]);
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

// Fetch all images
$sql = "SELECT * FROM gallery ORDER BY category, sort_order ASC, id DESC";
$stmt = $pdo->query($sql);
$images = $stmt->fetchAll();

// Count images per category
$countsByCat = [];
foreach ($images as $img) {
    $cat = trim($img['category'] ?? '') ?: 'Uncategorized';
    $countsByCat[$cat] = ($countsByCat[$cat] ?? 0) + 1;
}
ksort($countsByCat);

$selectedCategory = trim($_GET['category'] ?? '');
$csrfToken = generate_csrf_token();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h2 class="mb-0">Photo Gallery</h2>
    <div class="d-flex align-items-center gap-2">
        <label for="galleryFilterSelect" class="form-label mb-0 small fw-semibold text-muted">Filter Category:</label>
        <select id="galleryFilterSelect" class="form-select form-select-sm" style="min-width: 240px;">
            <option value="" <?php echo ($selectedCategory === '') ? 'selected' : ''; ?>>All Categories (<?php echo count($images); ?>)</option>
            <?php foreach ($countsByCat as $catName => $cnt): ?>
                <option value="<?php echo htmlspecialchars($catName); ?>" <?php echo ($selectedCategory === $catName) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($catName); ?> (<?php echo $cnt; ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
</div>

<?php if ($errorMsg): ?>
    <div class="alert alert-danger alert-dismissible fade show py-2" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo htmlspecialchars($errorMsg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
<?php if ($successMsg): ?>
    <div class="alert alert-success alert-dismissible fade show py-2" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i> <?php echo htmlspecialchars($successMsg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Compact Upload Form -->
<div class="card shadow-sm mb-3">
    <div class="card-body py-3">
        <form method="POST" action="gallery.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
            <div class="row g-2 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-semibold mb-1">Category</label>
                    <input type="text" class="form-control form-control-sm" name="category" id="uploadGalleryCategory" value="<?php echo htmlspecialchars($selectedCategory); ?>" placeholder="e.g. Resort, Rooms, Dining" list="categoryList">
                    <datalist id="categoryList">
                        <option value="Resort">
                        <option value="Premium Building">
                        <option value="Rooms">
                        <option value="Pool">
                        <option value="Dining">
                        <option value="Banquet">
                        <option value="Reception">
                    </datalist>
                </div>
                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-semibold mb-1">Image (JPG, PNG, WebP) <span class="text-danger">*</span></label>
                    <input type="file" class="form-control form-control-sm" name="gallery_image" accept=".jpg,.jpeg,.png,.webp" required>
                </div>
                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-semibold mb-1">Caption</label>
                    <input type="text" class="form-control form-control-sm" name="caption" placeholder="Short description">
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
        <div class="row g-3" id="galleryImagesGrid">
            <?php if (count($images) > 0): ?>
                <?php foreach ($images as $img): ?>
                <?php
                    $imgCat = trim($img['category'] ?? '') ?: 'Uncategorized';
                    $hideCard = ($selectedCategory !== '' && $selectedCategory !== $imgCat);
                    $relImgPath = ltrim($img['image_path'], '/');
                    $imgExists = file_exists(__DIR__ . '/../' . $relImgPath);
                ?>
                <div class="col-xl-3 col-lg-4 col-md-6 gallery-image-item <?php echo $hideCard ? 'd-none' : ''; ?>" data-category="<?php echo htmlspecialchars($imgCat); ?>">
                    <div class="card h-100 border">
                        <?php if ($imgExists): ?>
                            <img src="../<?php echo htmlspecialchars($relImgPath); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($img['caption']); ?>" style="height: 150px; object-fit: cover;">
                        <?php else: ?>
                            <div class="card-img-top bg-light d-flex align-items-center justify-content-center text-muted" style="height: 150px;">
                                <span><i class="bi bi-image me-1"></i> Missing file</span>
                            </div>
                        <?php endif; ?>
                        <div class="card-body p-2 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle px-2 py-1"><?php echo htmlspecialchars($imgCat); ?></span>
                                <span class="text-muted" style="font-size: 0.72rem;">Order: <?php echo (int)$img['sort_order']; ?></span>
                            </div>
                            <p class="card-text small text-muted mb-2 flex-grow-1"><?php echo htmlspecialchars($img['caption'] ?: 'No caption'); ?></p>
                            <a href="gallery.php?action=delete&id=<?php echo (int)$img['id']; ?>" class="btn btn-sm btn-outline-danger w-100 mt-auto py-1" onclick="return confirm('Delete this image permanently?');"><i class="bi bi-trash me-1"></i> Delete</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div id="emptyGalleryMsg" class="text-center text-muted py-4 <?php echo count($images) > 0 ? 'd-none' : ''; ?>">
            <i class="bi bi-images fs-3 d-block mb-1"></i>
            No images found in this category.
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const filterSelect = document.getElementById('galleryFilterSelect');
    const uploadCategory = document.getElementById('uploadGalleryCategory');
    const items = document.querySelectorAll('.gallery-image-item');
    const emptyMsg = document.getElementById('emptyGalleryMsg');

    function applyGalleryFilter(cat) {
        let visibleCount = 0;
        items.forEach(function(item) {
            const match = (cat === '' || item.getAttribute('data-category') === cat);
            item.classList.toggle('d-none', !match);
            if (match) visibleCount++;
        });
        if (emptyMsg) {
            emptyMsg.classList.toggle('d-none', visibleCount > 0);
        }
        if (uploadCategory && cat !== '') {
            uploadCategory.value = cat;
        }
    }

    if (filterSelect) {
        filterSelect.addEventListener('change', function() {
            applyGalleryFilter(this.value);
        });
    }
});
</script>

<?php require_once __DIR__.'/includes/footer.php'; ?>
