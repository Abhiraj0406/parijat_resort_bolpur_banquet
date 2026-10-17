<?php
// admin/gallery.php
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 3));
if (!isset($pdo)) { require_once ROOT_PATH . '/includes/config.php'; }
require_once ROOT_PATH . '/views/admin/layouts/header.php';

$successMsg = '';
$errorMsg = '';
$uploadDir = ROOT_PATH . '/public_html/uploads/gallery/';

// Ensure upload directory exists
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// System Protected Categories (Permanent - cannot be deleted)
$protectedCategories = ['Dining & Food', 'Banquet & Events', 'Swimming Pool'];

// Ensure category management table exists and seed permanent system categories
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS gallery_categories (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
        sort_order INT DEFAULT 0,
        is_system TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Add is_system column if it doesn't exist
    try {
        $pdo->exec("ALTER TABLE gallery_categories ADD COLUMN is_system TINYINT(1) DEFAULT 0");
    } catch (Exception $e) {}

    // Seed the 3 required permanent categories with exact names and lowest sort orders
    $catInit = [
        ['name' => 'Dining & Food', 'sort' => 1],
        ['name' => 'Banquet & Events', 'sort' => 2],
        ['name' => 'Swimming Pool', 'sort' => 3]
    ];
    foreach ($catInit as $ci) {
        $stmtC = $pdo->prepare("INSERT INTO gallery_categories (name, sort_order, is_system) 
                                VALUES (:name, :sort, 1) 
                                ON DUPLICATE KEY UPDATE is_system = 1, sort_order = :sort");
        $stmtC->execute([':name' => $ci['name'], ':sort' => $ci['sort']]);
    }
} catch (Exception $e) {
    // Suppress silently if restricted
}

// Handle Add / Create Category (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_category') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Invalid CSRF token.';
    } else {
        $catName = trim($_POST['category_name'] ?? '');
        $catSort = (int)($_POST['category_sort'] ?? 0);
        if ($catName === '') {
            $errorMsg = 'Please enter a category name.';
        } else {
            try {
                $checkStmt = $pdo->prepare("SELECT id FROM gallery_categories WHERE LOWER(name) = LOWER(:name)");
                $checkStmt->execute([':name' => $catName]);
                if ($checkStmt->fetch()) {
                    $errorMsg = 'Category "' . htmlspecialchars($catName) . '" already exists.';
                } else {
                    $insStmt = $pdo->prepare("INSERT INTO gallery_categories (name, sort_order) VALUES (:name, :sort)");
                    $insStmt->execute([':name' => $catName, ':sort' => $catSort]);
                    $successMsg = 'Category "' . htmlspecialchars($catName) . '" created successfully!';
                }
            } catch (PDOException $e) {
                $errorMsg = 'Failed to create category: ' . $e->getMessage();
            }
        }
    }
}

// Handle Delete Category (GET)
if (isset($_GET['action']) && $_GET['action'] === 'delete_category' && isset($_GET['cat_id'])) {
    $catId = (int)$_GET['cat_id'];
    try {
        $catFetch = $pdo->prepare("SELECT id, name, is_system FROM gallery_categories WHERE id = :id");
        $catFetch->execute([':id' => $catId]);
        $targetCat = $catFetch->fetch();

        if ($targetCat) {
            $targetName = $targetCat['name'];
            if (!empty($targetCat['is_system']) || in_array($targetName, $protectedCategories)) {
                $errorMsg = 'Cannot delete "' . htmlspecialchars($targetName) . '" as it is a permanent core system category for Signature Experiences.';
            } else {
                // Check photos count under this category
                $countStmt = $pdo->prepare("SELECT COUNT(*) FROM gallery WHERE category = :cat");
                $countStmt->execute([':cat' => $targetName]);
                $photoCount = (int)$countStmt->fetchColumn();

                if ($photoCount > 0) {
                    // User requirement: Cannot delete category if images exist inside it.
                    $errorMsg = 'Cannot delete category "' . htmlspecialchars($targetName) . '" because it still contains ' . $photoCount . ' image(s). Please delete the images first before deleting this category.';
                } else {
                    $delCatStmt = $pdo->prepare("DELETE FROM gallery_categories WHERE id = :id");
                    $delCatStmt->execute([':id' => $catId]);
                    $successMsg = 'Category "' . htmlspecialchars($targetName) . '" deleted successfully.';
                }
            }
        } else {
            $errorMsg = 'Category not found.';
        }
    } catch (PDOException $e) {
        $errorMsg = 'Database error: ' . $e->getMessage();
    }
}

// Handle Bulk Delete Images (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'bulk_delete_images') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Invalid CSRF token.';
    } else {
        $selectedIds = $_POST['selected_images'] ?? [];
        if (!is_array($selectedIds) || empty($selectedIds)) {
            $errorMsg = 'No images selected for deletion.';
        } else {
            $sanitizedIds = array_map('intval', $selectedIds);
            $sanitizedIds = array_filter($sanitizedIds, function($v) { return $v > 0; });

            if (empty($sanitizedIds)) {
                $errorMsg = 'Invalid image selection.';
            } else {
                try {
                    $inPlaceholders = implode(',', array_fill(0, count($sanitizedIds), '?'));
                    $fetchStmt = $pdo->prepare("SELECT id, image_path FROM gallery WHERE id IN ($inPlaceholders)");
                    $fetchStmt->execute($sanitizedIds);
                    $imgsToDelete = $fetchStmt->fetchAll();

                    $delStmt = $pdo->prepare("DELETE FROM gallery WHERE id IN ($inPlaceholders)");
                    if ($delStmt->execute($sanitizedIds)) {
                        $deletedCount = 0;
                        foreach ($imgsToDelete as $img) {
                            deleteUploadedImageFile($img['image_path']);
                            $deletedCount++;
                        }
                        $successMsg = "Successfully deleted {$deletedCount} selected image(s) from gallery and server disk.";
                    } else {
                        $errorMsg = 'Failed to delete selected images.';
                    }
                } catch (PDOException $e) {
                    $errorMsg = 'Database error: ' . $e->getMessage();
                }
            }
        }
    }
}

// Handle Delete Single Image (Safely delete from DB AND from physical uploads folder)
if (isset($_GET['action']) && isset($_GET['id'])) {
    if ($_GET['action'] === 'delete') {
        $id = (int)$_GET['id'];
        try {
            $stmt = $pdo->prepare("SELECT image_path FROM gallery WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $img = $stmt->fetch();
            
            if ($img) {
                $delStmt = $pdo->prepare("DELETE FROM gallery WHERE id = :id");
                if ($delStmt->execute([':id' => $id])) {
                    // Safe delete from folder using global helper
                    deleteUploadedImageFile($img['image_path']);
                    $successMsg = "Image deleted from gallery and removed from server disk.";
                }
            } else {
                $errorMsg = "Image record not found.";
            }
        } catch (PDOException $e) {
            $errorMsg = "Database error: " . $e->getMessage();
        }
    }
}

// Handle Image Upload (Single or Multiple with auto-optimization <= 100KB)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!isset($_POST['action']) || $_POST['action'] === 'upload_images')) {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Invalid CSRF token.';
    } else {
        $category = trim($_POST['category'] ?? '');
        if ($category === '') {
            $category = 'General';
        }
        // Auto-save category in gallery_categories if not present
        try {
            $pdo->prepare("INSERT IGNORE INTO gallery_categories (name, sort_order) VALUES (:cat, 0)")->execute([':cat' => $category]);
        } catch (Exception $e) {}

        $caption = trim($_POST['caption'] ?? '');
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        
        // Handle files array (supports both single file and multiple selection)
        $filesToProcess = [];
        if (isset($_FILES['gallery_images']) && is_array($_FILES['gallery_images']['name'])) {
            $count = count($_FILES['gallery_images']['name']);
            for ($i = 0; $i < $count; $i++) {
                if ($_FILES['gallery_images']['error'][$i] === UPLOAD_ERR_OK) {
                    $filesToProcess[] = [
                        'name'     => $_FILES['gallery_images']['name'][$i],
                        'tmp_name' => $_FILES['gallery_images']['tmp_name'][$i],
                        'size'     => $_FILES['gallery_images']['size'][$i]
                    ];
                }
            }
        } elseif (isset($_FILES['gallery_image']) && $_FILES['gallery_image']['error'] === UPLOAD_ERR_OK) {
            $filesToProcess[] = [
                'name'     => $_FILES['gallery_image']['name'],
                'tmp_name' => $_FILES['gallery_image']['tmp_name'],
                'size'     => $_FILES['gallery_image']['size']
            ];
        }

        if (empty($filesToProcess)) {
            $errorMsg = 'Please select at least one valid image to upload.';
        } else {
            $uploadedCount = 0;
            $failReasons = [];
            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg', 'image/pjpeg', 'image/x-png', 'image/avif', 'image/heic'];
            $allowedExts  = ['jpg', 'jpeg', 'png', 'webp', 'avif'];

            foreach ($filesToProcess as $file) {
                $fileTmp = $file['tmp_name'];
                $fileName = $file['name'];

                if (!file_exists($fileTmp) || !is_uploaded_file($fileTmp)) {
                    $failReasons[] = htmlspecialchars($fileName) . ' could not be read from temporary upload storage.';
                    continue;
                }

                // Detect MIME type with fallback to extension
                $mimeType = '';
                if (function_exists('finfo_open')) {
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mimeType = finfo_file($finfo, $fileTmp);
                    finfo_close($finfo);
                }
                if (empty($mimeType) && function_exists('mime_content_type')) {
                    $mimeType = mime_content_type($fileTmp);
                }

                $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                $isMimeValid = !empty($mimeType) && in_array(strtolower($mimeType), $allowedMimes);
                $isExtValid  = in_array($fileExt, $allowedExts);

                if (!$isMimeValid && !$isExtValid) {
                    $failReasons[] = htmlspecialchars($fileName) . ' is not a recognized image format (MIME: ' . htmlspecialchars($mimeType ?: 'unknown') . ').';
                    continue;
                }

                if (empty($mimeType) || !in_array($mimeType, $allowedMimes)) {
                    if ($fileExt === 'png') $mimeType = 'image/png';
                    elseif ($fileExt === 'webp') $mimeType = 'image/webp';
                    else $mimeType = 'image/jpeg';
                }

                $ext = function_exists('imagewebp') ? 'webp' : ($fileExt ?: 'jpg');
                $newFileName = 'gal_' . bin2hex(random_bytes(6)) . '_' . time() . '.' . $ext;
                $destination = $uploadDir . $newFileName;
                $dbPath = 'uploads/gallery/' . $newFileName;

                // High quality auto compression to <= 100 KB
                if (compressImageToMax100KB($fileTmp, $destination, $mimeType, 100)) {
                    try {
                        $capText = !empty($caption) ? $caption : pathinfo($fileName, PATHINFO_FILENAME);
                        $sql = "INSERT INTO gallery (image_path, caption, category, sort_order) VALUES (:path, :cap, :cat, :sort)";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([
                            ':path' => $dbPath,
                            ':cap'  => $capText,
                            ':cat'  => $category,
                            ':sort' => $sort_order
                        ]);
                        $uploadedCount++;
                    } catch (PDOException $e) {
                        deleteUploadedImageFile($dbPath);
                        $failReasons[] = 'Database save error for ' . htmlspecialchars($fileName) . ': ' . $e->getMessage();
                    }
                } else {
                    $failReasons[] = 'Failed to compress and save ' . htmlspecialchars($fileName) . ' to ' . htmlspecialchars($destination);
                }
            }

            if ($uploadedCount > 0) {
                $successMsg = "Successfully uploaded and optimized {$uploadedCount} image(s) to <= 100KB.";
                if (!empty($failReasons)) {
                    $errorMsg = implode('<br>', $failReasons);
                }
            } else {
                $errorMsg = !empty($failReasons) ? implode('<br>', $failReasons) : "Failed to upload images. Ensure images are JPG, PNG, or WebP.";
            }
        }
    }
}

// Fetch categories STRICTLY from database (NO HARDCODING)
$catRecords = [];
try {
    $catQuery = $pdo->query("SELECT id, name, sort_order, is_system FROM gallery_categories ORDER BY sort_order ASC, name ASC");
    $catRecords = $catQuery ? $catQuery->fetchAll() : [];
} catch (Exception $e) {}

// Count photos per category for UI badges
$categoryCounts = [];
try {
    $countQuery = $pdo->query("SELECT category, COUNT(*) as cnt FROM gallery GROUP BY category");
    if ($countQuery) {
        while ($row = $countQuery->fetch()) {
            $categoryCounts[$row['category']] = (int)$row['cnt'];
        }
    }
} catch (Exception $e) {}

// Filter by category in admin view if selected
$filterCategory = trim($_GET['cat'] ?? '');
if (!empty($filterCategory)) {
    $stmt = $pdo->prepare("SELECT * FROM gallery WHERE category = :cat ORDER BY sort_order ASC, id DESC");
    $stmt->execute([':cat' => $filterCategory]);
} else {
    $stmt = $pdo->query("SELECT * FROM gallery ORDER BY category ASC, sort_order ASC, id DESC");
}
$images = $stmt->fetchAll();

$csrfToken = generate_csrf_token();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1 fw-bold text-dark"><i class="bi bi-images text-primary me-2"></i>Photo Gallery Manager</h2>
        <p class="text-muted mb-0">Upload, organize, create categories, and manage visual moments. All uploads auto-compressed &le; 100KB.</p>
    </div>
    <div class="mt-2 mt-md-0 d-flex gap-2">
        <button type="button" class="btn btn-primary fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#createCategoryModal">
            <i class="bi bi-folder-plus me-1"></i> + New Category
        </button>
        <a href="<?php echo base_url('gallery'); ?>" target="_blank" class="btn btn-outline-success fw-semibold shadow-sm">
            <i class="bi bi-eye me-1"></i> View Live Gallery &rarr;
        </a>
    </div>
</div>

<?php if ($errorMsg): ?>
    <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $errorMsg; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
<?php if ($successMsg): ?>
    <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i> <?php echo htmlspecialchars($successMsg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Category Management Bar -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3 bg-white rounded-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <span class="fw-bold text-secondary small text-uppercase letter-spacing-1">
                <i class="bi bi-tags-fill text-primary me-1"></i> Dynamic Categories (<?php echo count($catRecords); ?>)
            </span>
            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#createCategoryModal">
                <i class="bi bi-plus-lg me-1"></i> Add Category
            </button>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <a href="gallery.php" class="btn btn-sm <?php echo empty($filterCategory) ? 'btn-primary' : 'btn-light border'; ?> rounded-pill px-3">
                All (<?php echo array_sum($categoryCounts); ?>)
            </a>
            <?php if (count($catRecords) > 0): ?>
                <?php foreach ($catRecords as $cat): 
                    $photoCnt = $categoryCounts[$cat['name']] ?? 0;
                    $isActive = ($filterCategory === $cat['name']);
                    $isProtected = (!empty($cat['is_system']) || in_array($cat['name'], $protectedCategories));
                ?>
                    <div class="btn-group btn-group-sm" role="group">
                        <a href="gallery.php?cat=<?php echo urlencode($cat['name']); ?>" 
                           class="btn <?php echo $isActive ? 'btn-primary' : 'btn-light border'; ?> px-3">
                            <?php if ($isProtected): ?><i class="bi bi-shield-lock-fill text-warning me-1" title="Permanent Core Category"></i><?php endif; ?>
                            <?php echo htmlspecialchars($cat['name']); ?> 
                            <span class="badge <?php echo $isActive ? 'bg-white text-primary' : 'bg-secondary text-white'; ?> ms-1">
                                <?php echo $photoCnt; ?>
                            </span>
                        </a>
                        <?php if ($isProtected): ?>
                            <span class="btn <?php echo $isActive ? 'btn-primary' : 'btn-light border'; ?> text-muted" style="cursor: not-allowed; opacity: 0.6;" title="Permanent Core Category (Cannot be deleted)">
                                <i class="bi bi-lock-fill"></i>
                            </span>
                        <?php else: ?>
                            <button type="button" 
                                    class="btn <?php echo $isActive ? 'btn-primary' : 'btn-light border'; ?> text-danger btn-delete-category" 
                                    data-cat-id="<?php echo $cat['id']; ?>" 
                                    data-cat-name="<?php echo htmlspecialchars($cat['name']); ?>" 
                                    data-photo-count="<?php echo $photoCnt; ?>" 
                                    title="Delete Category '<?php echo htmlspecialchars($cat['name']); ?>'">
                                <i class="bi bi-x-circle-fill"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <span class="text-muted small">No categories created yet. Click "+ New Category" to create one.</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row">
    <!-- Form Col -->
    <div class="col-lg-4 col-md-5 mb-4">
        <div class="card shadow-sm border-0 sticky-top" style="top: 20px; z-index: 10;">
            <div class="card-header bg-primary text-white py-3">
                <h5 class="mb-0 fw-bold"><i class="bi bi-cloud-arrow-up me-2"></i>Upload Photos</h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="gallery.php" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold text-dark mb-0">Category <span class="text-danger">*</span></label>
                            <a href="javascript:void(0)" class="small fw-semibold text-primary" data-bs-toggle="modal" data-bs-target="#createCategoryModal">
                                <i class="bi bi-plus-circle me-1"></i>New Category
                            </a>
                        </div>
                        <input type="text" class="form-control" id="categoryInput" name="category" placeholder="Type or choose category..." list="categoryList" value="<?php echo htmlspecialchars($filterCategory); ?>" required>
                        <datalist id="categoryList">
                            <?php foreach ($catRecords as $c): ?>
                                <option value="<?php echo htmlspecialchars($c['name']); ?>">
                            <?php endforeach; ?>
                        </datalist>
                        
                        <!-- Quick Pick for Signature Experience Core Categories -->
                        <div class="mt-2 p-2 bg-light rounded border border-dashed">
                            <div class="small fw-bold text-secondary mb-1">
                                <i class="bi bi-stars text-warning me-1"></i>Signature Experience Categories:
                            </div>
                            <div class="d-flex flex-wrap gap-1">
                                <?php foreach ($protectedCategories as $pCat): ?>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 font-monospace" style="font-size: 0.75rem;" onclick="document.getElementById('categoryInput').value = '<?php echo addslashes($pCat); ?>';">
                                        + <?php echo htmlspecialchars($pCat); ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                            <div class="text-muted" style="font-size: 0.72rem; margin-top: 4px;">
                                Photos uploaded here automatically appear in Homepage Signature Experiences sliders.
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">Select Image(s) <span class="text-danger">*</span></label>
                        <input type="file" class="form-control image-reducer" name="gallery_images[]" accept=".jpg,.jpeg,.png,.webp" multiple data-max-kb="100" required>
                        <small class="text-muted d-block mt-1">
                            <i class="bi bi-shield-check text-success"></i> Auto-compressed to &le; 100KB with high crisp visual quality.
                        </small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">Caption / Title</label>
                        <input type="text" class="form-control" name="caption" placeholder="e.g. Deluxe Room, Pool View">
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label fw-bold text-dark">Sort Order</label>
                        <input type="number" class="form-control" name="sort_order" value="0">
                        <small class="text-muted">Lower numbers appear first (0, 1, 2...)</small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm">
                        <i class="bi bi-upload me-2"></i> Upload to Gallery
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Table/Grid Col -->
    <div class="col-lg-8 col-md-7">
        <form id="bulkDeleteForm" method="POST" action="gallery.php<?php echo !empty($filterCategory) ? '?cat=' . urlencode($filterCategory) : ''; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
            <input type="hidden" name="action" value="bulk_delete_images">

            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-white py-3 border-bottom">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h5 class="mb-0 fw-bold"><i class="bi bi-collection me-2 text-primary"></i>Resort Photos (<?php echo count($images); ?>)</h5>
                        <div class="btn-group btn-group-sm">
                            <a href="gallery.php" class="btn <?php echo empty($filterCategory) ? 'btn-primary' : 'btn-outline-secondary'; ?>">All</a>
                            <?php foreach (array_slice($catRecords, 0, 5) as $cat): ?>
                                <a href="gallery.php?cat=<?php echo urlencode($cat['name']); ?>" class="btn <?php echo ($filterCategory === $cat['name']) ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Bulk Selection Action Bar -->
                <?php if (count($images) > 0): ?>
                <div class="card-body bg-light border-bottom py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="form-check d-flex align-items-center mb-0">
                        <input class="form-check-input me-2" type="checkbox" id="selectAllImages" style="cursor: pointer; width: 1.25em; height: 1.25em;">
                        <label class="form-check-label fw-bold text-dark user-select-none" for="selectAllImages" style="cursor: pointer;">
                            Select All Images
                        </label>
                        <span id="selectedCountBadge" class="badge bg-secondary ms-2">0 selected</span>
                    </div>
                    <div>
                        <button type="button" id="btnTriggerBulkDelete" class="btn btn-sm btn-danger fw-semibold shadow-sm" disabled>
                            <i class="bi bi-trash3-fill me-1"></i> Delete Selected Images (<span id="bulkDeleteCountText">0</span>)
                        </button>
                    </div>
                </div>
                <?php endif; ?>

                <div class="card-body bg-light p-3">
                    <div class="row g-3">
                        <?php if (count($images) > 0): ?>
                            <?php foreach ($images as $img): 
                                $fullImgUrl = base_url(htmlspecialchars($img['image_path']));
                                $realDiskPath = ROOT_PATH . '/public_html/' . ltrim($img['image_path'], '/');
                                $fileSizeDisplay = file_exists($realDiskPath) ? round(filesize($realDiskPath) / 1024, 1) . ' KB' : 'Static';
                            ?>
                            <div class="col-xl-4 col-md-6 col-sm-12">
                                <div class="card h-100 border-0 shadow-sm rounded-3 overflow-hidden position-relative photo-card">
                                    <div class="position-relative" style="height: 190px; background: #111;">
                                        <!-- Multi-Select Checkbox Overlay -->
                                        <div class="position-absolute top-0 start-0 m-2" style="z-index: 5;">
                                            <input type="checkbox" name="selected_images[]" value="<?php echo $img['id']; ?>" class="form-check-input img-select-checkbox shadow" style="cursor: pointer; width: 1.35em; height: 1.35em;">
                                        </div>

                                        <img src="<?php echo $fullImgUrl; ?>" class="w-100 h-100" alt="<?php echo htmlspecialchars($img['caption']); ?>" style="object-fit: cover;">
                                        <span class="position-absolute bottom-0 start-0 m-2 badge bg-dark bg-opacity-75">
                                            <i class="bi bi-hdd-fill me-1"></i><?php echo $fileSizeDisplay; ?>
                                        </span>
                                        <span class="position-absolute top-0 end-0 m-2 badge bg-success">
                                            <?php echo htmlspecialchars($img['category'] ?: 'Resort'); ?>
                                        </span>
                                    </div>
                                    <div class="card-body p-3 d-flex flex-column">
                                        <h6 class="card-title fw-bold text-dark text-truncate mb-1" title="<?php echo htmlspecialchars($img['caption']); ?>">
                                            <?php echo htmlspecialchars($img['caption'] ?: 'Resort Photo'); ?>
                                        </h6>
                                        <div class="d-flex justify-content-between align-items-center text-muted small mb-3">
                                            <span>Order: <?php echo (int)$img['sort_order']; ?></span>
                                            <span>ID: #<?php echo $img['id']; ?></span>
                                        </div>
                                        <div class="mt-auto pt-2 border-top d-flex gap-2">
                                            <a href="<?php echo $fullImgUrl; ?>" target="_blank" class="btn btn-sm btn-outline-secondary flex-grow-1" title="View Full">
                                                <i class="bi bi-arrows-fullscreen"></i> Preview
                                            </a>
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline-danger btn-delete-gallery" 
                                                    data-id="<?php echo $img['id']; ?>"
                                                    data-caption="<?php echo htmlspecialchars($img['caption'] ?: 'Resort Photo'); ?>"
                                                    data-category="<?php echo htmlspecialchars($img['category'] ?: 'Resort'); ?>"
                                                    data-thumb="<?php echo $fullImgUrl; ?>"
                                                    data-cat-param="<?php echo !empty($filterCategory) ? '&cat=' . urlencode($filterCategory) : ''; ?>"
                                                    title="Delete Photo">
                                                <i class="bi bi-trash3"></i> Delete
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12 text-center py-5 text-muted">
                                <i class="bi bi-images fs-1 d-block mb-3 text-secondary"></i>
                                <h5 class="fw-bold">No images found in this category</h5>
                                <p class="small mb-0">Use the form on the left to upload photos to this category.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================== -->
<!-- CREATE NEW CATEGORY MODAL -->
<!-- ========================================================================== -->
<div class="modal fade" id="createCategoryModal" tabindex="-1" aria-labelledby="createCategoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-primary text-white py-3 px-4 border-0">
                <h5 class="modal-title fw-bold" id="createCategoryModalLabel">
                    <i class="bi bi-folder-plus me-2"></i> Create New Category
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="gallery.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                <input type="hidden" name="action" value="create_category">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="category_name" placeholder="e.g. Spa, Events, Luxury Villas" required autofocus>
                        <small class="text-muted">This category will appear dynamically on the frontend and photo filters.</small>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold text-dark">Display Order (Sort)</label>
                        <input type="number" class="form-control" name="category_sort" value="0">
                        <small class="text-muted">Lower numbers appear first (0, 1, 2...)</small>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 justify-content-end gap-2 py-3 px-4">
                    <button type="button" class="btn btn-secondary px-3 fw-semibold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm">
                        <i class="bi bi-check-lg me-1"></i> Save Category
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================================================== -->
<!-- CONFIRMATION / ALERT MODAL BEFORE DELETE CATEGORY -->
<!-- ========================================================================== -->
<div class="modal fade" id="deleteCategoryModal" tabindex="-1" aria-labelledby="deleteCategoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header text-white py-3 px-4 border-0" id="delCatModalHeader" style="background-color: #dc3545;">
                <h5 class="modal-title fw-bold" id="deleteCategoryModalLabel">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> Category Notice
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <!-- Shown when images still exist -->
                <div id="catHasImagesBox" style="display: none;">
                    <div class="mb-3">
                        <span class="d-inline-flex align-items-center justify-content-center bg-warning bg-opacity-10 text-warning rounded-circle" style="width: 70px; height: 70px; font-size: 32px;">
                            <i class="bi bi-shield-lock-fill"></i>
                        </span>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">First Delete Images!</h5>
                    <div class="alert alert-danger text-start py-3 px-3 mb-3 small">
                        <i class="bi bi-exclamation-octagon-fill me-1 fw-bold"></i>
                        Category <strong id="blockedCategoryName"></strong> currently contains <strong id="blockedPhotoCount"></strong> image(s).
                        <div class="mt-2 text-danger fw-semibold">
                            You cannot delete this category until all its images are deleted. Please delete or select and delete the images first.
                        </div>
                    </div>
                    <a href="#" id="filterToCatBtn" class="btn btn-outline-primary px-3 fw-semibold">
                        <i class="bi bi-images me-1"></i> View & Delete Images in This Category
                    </a>
                </div>

                <!-- Shown when 0 images exist (allowed to delete) -->
                <div id="catNoImagesBox" style="display: none;">
                    <div class="mb-3">
                        <span class="d-inline-flex align-items-center justify-content-center bg-danger bg-opacity-10 text-danger rounded-circle" style="width: 70px; height: 70px; font-size: 32px;">
                            <i class="bi bi-trash3"></i>
                        </span>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Delete Category: <span id="delCategoryName" class="text-danger"></span>?</h5>
                    <p class="text-muted small mb-3">
                        This category has <strong>0 images</strong>. It is safe to delete and will be permanently removed.
                    </p>
                </div>
            </div>
            <div class="modal-footer bg-light border-0 justify-content-center gap-2 py-3 px-4">
                <button type="button" class="btn btn-secondary px-4 fw-semibold" data-bs-dismiss="modal">
                    Close
                </button>
                <a href="#" id="confirmDeleteCategoryBtn" class="btn btn-danger px-4 fw-bold shadow-sm" style="display: none;">
                    <i class="bi bi-trash3-fill me-1"></i> Yes, Delete Category
                </a>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================== -->
<!-- BULK DELETE IMAGES CONFIRMATION MODAL -->
<!-- ========================================================================== -->
<div class="modal fade" id="bulkDeleteConfirmModal" tabindex="-1" aria-labelledby="bulkDeleteConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-danger text-white py-3 px-4 border-0">
                <h5 class="modal-title fw-bold" id="bulkDeleteConfirmModalLabel">
                    <i class="bi bi-trash3-fill me-2"></i> Confirm Bulk Deletion
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="mb-3">
                    <span class="d-inline-flex align-items-center justify-content-center bg-danger bg-opacity-10 text-danger rounded-circle" style="width: 70px; height: 70px; font-size: 32px;">
                        <i class="bi bi-images"></i>
                    </span>
                </div>
                <h5 class="fw-bold text-dark mb-2">Delete <span id="bulkModalCount" class="text-danger">0</span> Selected Photos?</h5>
                <p class="text-danger fw-semibold small mb-2">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> All selected photos will be permanently deleted from the database and physically erased from server storage.
                </p>
                <p class="text-muted small mb-0">This operation cannot be reversed. Are you sure you want to proceed?</p>
            </div>
            <div class="modal-footer bg-light border-0 justify-content-center gap-2 py-3 px-4">
                <button type="button" class="btn btn-secondary px-4 fw-semibold" data-bs-dismiss="modal">
                    Cancel
                </button>
                <button type="button" id="confirmBulkDeleteSubmitBtn" class="btn btn-danger px-4 fw-bold shadow-sm">
                    <i class="bi bi-trash3-fill me-1"></i> Yes, Delete Selected
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================== -->
<!-- CONFIRMATION MODAL BEFORE DELETE SINGLE PHOTO (LUXURY ALERT WITH PREVIEW) -->
<!-- ========================================================================== -->
<div class="modal fade" id="deleteGalleryModal" tabindex="-1" aria-labelledby="deleteGalleryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-danger text-white py-3 px-4 border-0">
                <h5 class="modal-title fw-bold" id="deleteGalleryModalLabel">
                    <i class="bi bi-exclamation-octagon-fill me-2"></i> Confirm Photo Deletion
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="mb-3">
                    <img id="modalDeleteThumb" src="" alt="Thumbnail" class="rounded shadow-sm border" style="max-height: 150px; max-width: 240px; object-fit: cover;">
                </div>
                <div class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle px-3 py-1 mb-2 font-monospace" id="modalDeleteCatBadge">
                    Category
                </div>
                <h5 class="fw-bold text-dark mb-2" id="modalDeleteCaption">Photo Caption</h5>
                <p class="text-danger fw-semibold small mb-2">
                    <i class="bi bi-shield-exclamation me-1"></i> This photo will be permanently deleted from the database and physically erased from the server folder.
                </p>
                <p class="text-muted small mb-0">This action cannot be undone. Are you sure you want to proceed?</p>
            </div>
            <div class="modal-footer bg-light border-0 justify-content-center gap-2 py-3 px-4">
                <button type="button" class="btn btn-secondary px-4 fw-semibold" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i> Cancel
                </button>
                <a href="#" id="modalConfirmDeleteBtn" class="btn btn-danger px-4 fw-semibold shadow-sm">
                    <i class="bi bi-trash3-fill me-1"></i> Yes, Delete Permanently
                </a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Single Photo Delete Modal
    const photoModalEl = document.getElementById('deleteGalleryModal');
    let photoModalInstance = null;
    if (photoModalEl && window.bootstrap && window.bootstrap.Modal) {
        photoModalInstance = new bootstrap.Modal(photoModalEl);
    }

    document.querySelectorAll('.btn-delete-gallery').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const id = this.getAttribute('data-id');
            const caption = this.getAttribute('data-caption');
            const category = this.getAttribute('data-category');
            const thumb = this.getAttribute('data-thumb');
            const catParam = this.getAttribute('data-cat-param') || '';

            document.getElementById('modalDeleteThumb').src = thumb;
            document.getElementById('modalDeleteCaption').textContent = caption;
            document.getElementById('modalDeleteCatBadge').textContent = category;
            document.getElementById('modalConfirmDeleteBtn').href = 'gallery.php?action=delete&id=' + id + catParam;

            if (photoModalInstance) {
                photoModalInstance.show();
            } else if (confirm('Are you sure you want to delete "' + caption + '"? This will permanently delete the file from the server.')) {
                window.location.href = 'gallery.php?action=delete&id=' + id + catParam;
            }
        });
    });

    // Category Delete / Alert Modal (Give alert first delete images)
    const catModalEl = document.getElementById('deleteCategoryModal');
    let catModalInstance = null;
    if (catModalEl && window.bootstrap && window.bootstrap.Modal) {
        catModalInstance = new bootstrap.Modal(catModalEl);
    }

    document.querySelectorAll('.btn-delete-category').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const catId = this.getAttribute('data-cat-id');
            const catName = this.getAttribute('data-cat-name');
            const photoCount = parseInt(this.getAttribute('data-photo-count') || '0', 10);

            const hasImagesBox = document.getElementById('catHasImagesBox');
            const noImagesBox = document.getElementById('catNoImagesBox');
            const confirmBtn = document.getElementById('confirmDeleteCategoryBtn');
            const headerEl = document.getElementById('delCatModalHeader');

            if (photoCount > 0) {
                // Must alert: First delete images!
                headerEl.style.backgroundColor = '#fd7e14';
                hasImagesBox.style.display = 'block';
                noImagesBox.style.display = 'none';
                confirmBtn.style.display = 'none';

                document.getElementById('blockedCategoryName').textContent = '"' + catName + '"';
                document.getElementById('blockedPhotoCount').textContent = photoCount;
                document.getElementById('filterToCatBtn').href = 'gallery.php?cat=' + encodeURIComponent(catName);
            } else {
                // Safe to delete
                headerEl.style.backgroundColor = '#dc3545';
                hasImagesBox.style.display = 'none';
                noImagesBox.style.display = 'block';
                confirmBtn.style.display = 'inline-block';

                document.getElementById('delCategoryName').textContent = '"' + catName + '"';
                confirmBtn.href = 'gallery.php?action=delete_category&cat_id=' + catId;
            }

            if (catModalInstance) {
                catModalInstance.show();
            } else {
                if (photoCount > 0) {
                    alert('Cannot delete category "' + catName + '" because it contains ' + photoCount + ' image(s).\n\nPlease first delete images in this category before deleting the category.');
                    window.location.href = 'gallery.php?cat=' + encodeURIComponent(catName);
                } else if (confirm('Are you sure you want to delete category "' + catName + '"?')) {
                    window.location.href = 'gallery.php?action=delete_category&cat_id=' + catId;
                }
            }
        });
    });

    // Multi-Select and Bulk Delete Logic
    const selectAllCheckbox = document.getElementById('selectAllImages');
    const imageCheckboxes = document.querySelectorAll('.img-select-checkbox');
    const btnTriggerBulkDelete = document.getElementById('btnTriggerBulkDelete');
    const selectedCountBadge = document.getElementById('selectedCountBadge');
    const bulkDeleteCountText = document.getElementById('bulkDeleteCountText');
    const bulkModalCount = document.getElementById('bulkModalCount');
    const confirmBulkDeleteSubmitBtn = document.getElementById('confirmBulkDeleteSubmitBtn');
    const bulkDeleteForm = document.getElementById('bulkDeleteForm');

    const bulkModalEl = document.getElementById('bulkDeleteConfirmModal');
    let bulkModalInstance = null;
    if (bulkModalEl && window.bootstrap && window.bootstrap.Modal) {
        bulkModalInstance = new bootstrap.Modal(bulkModalEl);
    }

    function updateBulkSelectionState() {
        const checkedList = document.querySelectorAll('.img-select-checkbox:checked');
        const count = checkedList.length;

        if (selectedCountBadge) {
            selectedCountBadge.textContent = count + ' selected';
            if (count > 0) {
                selectedCountBadge.className = 'badge bg-primary ms-2';
            } else {
                selectedCountBadge.className = 'badge bg-secondary ms-2';
            }
        }

        if (bulkDeleteCountText) {
            bulkDeleteCountText.textContent = count;
        }

        if (btnTriggerBulkDelete) {
            btnTriggerBulkDelete.disabled = (count === 0);
        }

        if (selectAllCheckbox && imageCheckboxes.length > 0) {
            selectAllCheckbox.checked = (count === imageCheckboxes.length);
            selectAllCheckbox.indeterminate = (count > 0 && count < imageCheckboxes.length);
        }

        // Highlight card borders on select
        document.querySelectorAll('.photo-card').forEach(function(card) {
            const cb = card.querySelector('.img-select-checkbox');
            if (cb && cb.checked) {
                card.classList.add('border-primary');
                card.style.borderWidth = '2px';
            } else {
                card.classList.remove('border-primary');
                card.style.borderWidth = '';
            }
        });
    }

    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            const isChecked = this.checked;
            imageCheckboxes.forEach(function(cb) {
                cb.checked = isChecked;
            });
            updateBulkSelectionState();
        });
    }

    imageCheckboxes.forEach(function(cb) {
        cb.addEventListener('change', function() {
            updateBulkSelectionState();
        });
    });

    if (btnTriggerBulkDelete) {
        btnTriggerBulkDelete.addEventListener('click', function(e) {
            e.preventDefault();
            const checkedCount = document.querySelectorAll('.img-select-checkbox:checked').length;
            if (checkedCount === 0) {
                alert('Please select at least one image to delete.');
                return;
            }

            if (bulkModalCount) {
                bulkModalCount.textContent = checkedCount;
            }

            if (bulkModalInstance) {
                bulkModalInstance.show();
            } else if (confirm('Are you sure you want to delete ' + checkedCount + ' selected image(s)?')) {
                if (bulkDeleteForm) bulkDeleteForm.submit();
            }
        });
    }

    if (confirmBulkDeleteSubmitBtn) {
        confirmBulkDeleteSubmitBtn.addEventListener('click', function() {
            if (bulkDeleteForm) {
                bulkDeleteForm.submit();
            }
        });
    }
});
</script>

<?php require_once ROOT_PATH . '/views/admin/layouts/footer.php'; ?>
