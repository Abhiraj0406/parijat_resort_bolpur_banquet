<?php
// admin/restaurant.php
// config loaded via ROOT_PATH below
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 3));
if (!isset($pdo)) { require_once ROOT_PATH . '/includes/config.php'; }

// Ensure image_path column exists in restaurant_items
try {
    $colCheck = $pdo->query("SHOW COLUMNS FROM restaurant_items LIKE 'image_path'")->fetch();
    if (!$colCheck) {
        $pdo->exec("ALTER TABLE restaurant_items ADD COLUMN image_path VARCHAR(255) NULL AFTER is_veg");
    }
} catch (Exception $e) {}

require_once ROOT_PATH . '/views/admin/layouts/header.php';

$successMsg = '';
$errorMsg = '';

// Handle Delete/Status
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];
    
    if ($action === 'delete') {
        try {
            $fStmt = $pdo->prepare("SELECT image_path FROM restaurant_items WHERE id = :id");
            $fStmt->execute([':id' => $id]);
            $delItem = $fStmt->fetch();
            if ($delItem && !empty($delItem['image_path']) && strpos($delItem['image_path'], 'uploads/restaurant/') === 0 && file_exists(ROOT_PATH . '/' . $delItem['image_path'])) {
                @unlink(ROOT_PATH . '/' . $delItem['image_path']);
            }

            $stmt = $pdo->prepare("DELETE FROM restaurant_items WHERE id = :id");
            if ($stmt->execute([':id' => $id])) {
                $successMsg = "Item deleted successfully.";
            }
        } catch (PDOException $e) {
            $errorMsg = "Database error: " . $e->getMessage();
        }
    } elseif ($action === 'toggle_status') {
        try {
            $stmt = $pdo->prepare("UPDATE restaurant_items SET status = IF(status='active', 'inactive', 'active') WHERE id = :id");
            if ($stmt->execute([':id' => $id])) {
                $successMsg = "Status updated successfully.";
            }
        } catch (PDOException $e) {
            $errorMsg = "Database error: " . $e->getMessage();
        }
    }
}

// Helper: Auto-compress Food Dish Image to Max 100 KB (PHP GD)
function compressFoodImageToMax100KB($sourcePath, $destinationPath, $mimeType) {
    $maxBytes = 100 * 1024; // 100 KB

    $rawContent = file_get_contents($sourcePath);
    if ($rawContent === false) {
        return false;
    }

    if (!extension_loaded('gd') || !function_exists('imagecreatefromstring')) {
        return file_put_contents($destinationPath, $rawContent) !== false;
    }

    $srcImg = @imagecreatefromstring($rawContent);
    if (!$srcImg) {
        return file_put_contents($destinationPath, $rawContent) !== false;
    }

    // Auto-fix EXIF Orientation if available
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

// Handle Form Submission (Add/Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Invalid CSRF token.';
    } else {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $category = trim($_POST['category'] ?? 'Bengali');
        $is_veg = isset($_POST['is_veg']) ? 1 : 0;
        $image_path = trim($_POST['existing_image'] ?? '');

        // Handle Image Upload with Auto-compression to <= 100 KB
        if (isset($_FILES['food_image']) && $_FILES['food_image']['error'] === UPLOAD_ERR_OK) {
            $fileTmp = $_FILES['food_image']['tmp_name'];
            $fileSize = $_FILES['food_image']['size'];

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $fileTmp);
            finfo_close($finfo);

            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
            if (in_array($mimeType, $allowedMimes) && $fileSize <= 15 * 1024 * 1024) {
                $ext = function_exists('imagewebp') ? 'webp' : (($mimeType === 'image/png') ? 'png' : 'jpg');
                $uploadDir = ROOT_PATH . '/uploads/restaurant/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $newFileName = 'dish_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $destPath = $uploadDir . $newFileName;

                if (compressFoodImageToMax100KB($fileTmp, $destPath, $mimeType)) {
                    // Remove previous uploaded image if replacing
                    if (!empty($image_path) && strpos($image_path, 'uploads/restaurant/') === 0 && file_exists(ROOT_PATH . '/' . $image_path)) {
                        @unlink(ROOT_PATH . '/' . $image_path);
                    }
                    $image_path = 'uploads/restaurant/' . $newFileName;
                } else {
                    $errorMsg = 'Failed to compress and save image.';
                }
            } else {
                $errorMsg = 'Invalid image format or file exceeds 15MB. Only JPG, PNG, and WEBP are allowed.';
            }
        }

        if (empty($name)) {
            $errorMsg = 'Item name is required.';
        } elseif (empty($errorMsg)) {
            try {
                if ($id > 0) {
                    // Update
                    $sql = "UPDATE restaurant_items SET name=:name, description=:desc, category=:cat, is_veg=:veg, image_path=:img WHERE id=:id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([':name'=>$name, ':desc'=>$description, ':cat'=>$category, ':veg'=>$is_veg, ':img'=>$image_path, ':id'=>$id]);
                    $successMsg = "Menu item updated successfully.";
                } else {
                    // Insert
                    $sql = "INSERT INTO restaurant_items (name, description, price, category, is_veg, image_path, status) VALUES (:name, :desc, 0.00, :cat, :veg, :img, 'active')";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([':name'=>$name, ':desc'=>$description, ':cat'=>$category, ':veg'=>$is_veg, ':img'=>$image_path]);
                    $successMsg = "Menu item added successfully.";
                }
            } catch (PDOException $e) {
                $errorMsg = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Fetch all items
$stmt = $pdo->query("SELECT * FROM restaurant_items ORDER BY category ASC, name ASC");
$items = $stmt->fetchAll();

// Edit mode setup
$editMode = false;
$editData = [];
if (isset($_GET['edit'])) {
    $editMode = true;
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM restaurant_items WHERE id = :id");
    $stmt->execute([':id' => $editId]);
    $editData = $stmt->fetch();
}

$csrfToken = generate_csrf_token();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1">Labanya's Heshel Ghar &ndash; Menu Items</h2>
        <p class="text-muted mb-0">Manage Bengali, Chinese, and Mughlai culinary selections &amp; food photos</p>
    </div>
    <?php if ($editMode): ?>
        <a href="restaurant.php" class="btn btn-secondary"><i class="bi bi-x-circle me-1"></i> Cancel Edit</a>
    <?php endif; ?>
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
    <div class="col-12 mb-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold"><i class="bi bi-egg-fried me-2 text-primary"></i><?php echo $editMode ? 'Edit Menu Item' : 'Add New Item'; ?></h5>
            </div>
            <div class="card-body">
                <form method="POST" action="restaurant.php" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <?php if ($editMode): ?>
                        <input type="hidden" name="id" value="<?php echo $editData['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-7 mb-3">
                            <label class="form-label fw-semibold">Item Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" value="<?php echo $editMode ? htmlspecialchars($editData['name']) : ''; ?>" placeholder="e.g. Authentic Bengali Special Thali" required>
                        </div>
                        
                        <div class="col-md-5 mb-3">
                            <label class="form-label fw-semibold">Cuisine / Category <span class="text-danger">*</span></label>
                            <select class="form-select" name="category" required>
                                <?php 
                                $cuisines = ['Bengali', 'Chinese', 'Mughlai', 'Beverages / Desserts'];
                                $currCat = $editMode ? $editData['category'] : 'Bengali';
                                foreach ($cuisines as $c): ?>
                                    <option value="<?php echo $c; ?>" <?php echo (strcasecmp($currCat, $c) === 0) ? 'selected' : ''; ?>>
                                        <?php echo $c; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Food Dish Image</label>
                        <input type="file" class="form-control" name="food_image" accept="image/jpeg,image/png,image/webp">
                        <small class="text-muted"><i class="bi bi-magic me-1 text-success"></i>Auto-compressed to &le; 100 KB on upload. Formats: JPG, PNG, WEBP.</small>
                        <?php if ($editMode && !empty($editData['image_path'])): ?>
                            <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($editData['image_path']); ?>">
                            <div class="mt-2 d-flex align-items-center gap-2">
                                <img src="../<?php echo ltrim($editData['image_path'], '/'); ?>" alt="Current Image" style="width: 80px; height: 60px; object-fit: cover; border-radius: 6px; border: 1px solid #ddd;">
                                <span class="small text-muted">Current image preview</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="vegSwitch" name="is_veg" <?php echo ($editMode && !empty($editData['is_veg'])) ? 'checked' : ''; ?>>
                            <label class="form-check-label fw-semibold" for="vegSwitch">Vegetarian Dish (Veg)</label>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description / Preparations</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="Ingredients, taste notes, or preparation details..."><?php echo $editMode ? htmlspecialchars($editData['description']) : ''; ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> <?php echo $editMode ? 'Update Item' : 'Add to Menu'; ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Table Col -->
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold"><i class="bi bi-card-list me-2 text-primary"></i>Current Menu Offerings</h5>
                <span class="badge bg-primary"><?php echo count($items); ?> Items</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 80px;">Image</th>
                                <th>Cuisine</th>
                                <th>Item &amp; Description</th>
                                <th>Diet</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($items) > 0): ?>
                                <?php foreach ($items as $item): ?>
                                <tr>
                                    <td>
                                        <?php 
                                        $displayImg = '';
                                        $isUploaded = false;
                                        $imgSizeKB = 0;

                                        if (!empty($item['image_path'])) {
                                            $clean = ltrim($item['image_path'], '/\\');
                                            $full = ROOT_PATH . '/' . $clean;
                                            if (file_exists($full)) {
                                                $displayImg = '../' . $clean;
                                                $imgSizeKB = round(filesize($full) / 1024, 1);
                                                $isUploaded = (strpos($clean, 'uploads/restaurant/') === 0);
                                            }
                                        }

                                        if (empty($displayImg)) {
                                            // Fallback by cuisine category
                                            if (stripos($item['category'], 'Chinese') !== false) {
                                                $fallbackRel = 'image/chinese_food.jpg';
                                            } elseif (stripos($item['category'], 'Mughlai') !== false) {
                                                $fallbackRel = 'image/mughlai_food.jpg';
                                            } else {
                                                $fallbackRel = 'image/food2.jpg';
                                            }
                                            $displayImg = '../' . $fallbackRel;
                                            $fullFb = ROOT_PATH . '/' . $fallbackRel;
                                            $imgSizeKB = file_exists($fullFb) ? round(filesize($fullFb) / 1024, 1) : 0;
                                        }
                                        ?>
                                        <img src="<?php echo htmlspecialchars($displayImg); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" style="width: 55px; height: 42px; object-fit: cover; border-radius: 6px; border: 1px solid #e0e0e0;">
                                        <?php if ($imgSizeKB > 0): ?>
                                            <span class="badge <?php echo $isUploaded ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-muted border'; ?> d-block mt-1" style="font-size: 9px; padding: 2px 4px;">
                                                <?php echo $imgSizeKB; ?> KB
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $badgeBg = 'primary';
                                        if (stripos($item['category'], 'Bengali') !== false) $badgeBg = 'warning';
                                        elseif (stripos($item['category'], 'Chinese') !== false) $badgeBg = 'info';
                                        elseif (stripos($item['category'], 'Mughlai') !== false) $badgeBg = 'danger';
                                        ?>
                                        <span class="badge bg-<?php echo $badgeBg; ?>-subtle text-<?php echo $badgeBg; ?> border border-<?php echo $badgeBg; ?>-subtle">
                                            <?php echo htmlspecialchars($item['category']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($item['name']); ?></div>
                                        <small class="text-muted d-block"><?php echo htmlspecialchars($item['description']); ?></small>
                                    </td>
                                    <td>
                                        <?php if (!empty($item['is_veg'])): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-circle-fill" style="font-size:8px;"></i> Veg</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="bi bi-triangle-fill" style="font-size:8px;"></i> Non-Veg</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="restaurant.php?action=toggle_status&id=<?php echo $item['id']; ?>" class="badge text-decoration-none bg-<?php echo $item['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo ucfirst($item['status']); ?>
                                        </a>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="restaurant.php?edit=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-primary me-1" title="Edit"><i class="bi bi-pencil-square"></i></a>
                                        <button type="button" 
                                                class="btn btn-sm btn-outline-danger btn-delete-item" 
                                                data-id="<?php echo $item['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($item['name'], ENT_QUOTES); ?>"
                                                data-thumb="<?php echo htmlspecialchars($displayImg); ?>"
                                                title="Delete Menu Item">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center py-4">No menu items found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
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
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> Confirm Delete Menu Item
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
                <h5 class="fw-bold text-dark mb-2">Are you sure you want to delete this menu item?</h5>
                <p class="text-danger fw-bold mb-2" id="deleteItemName" style="font-size: 1.1rem;"></p>
                <p class="text-muted small mb-0">This dish and its uploaded photo will be permanently deleted from the restaurant menu. This action cannot be undone.</p>
            </div>
            <div class="modal-footer bg-light border-0 justify-content-center gap-2 py-3 px-4">
                <button type="button" class="btn btn-secondary px-4 fw-semibold" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i> Cancel
                </button>
                <a href="#" id="confirmDeleteLink" class="btn btn-danger px-4 fw-semibold shadow-sm">
                    <i class="bi bi-trash3-fill me-1"></i> Yes, Delete Dish
                </a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const deleteModalEl = document.getElementById('deleteConfirmModal');
    let deleteModalInstance = null;
    if (deleteModalEl && window.bootstrap && window.bootstrap.Modal) {
        deleteModalInstance = new bootstrap.Modal(deleteModalEl);
    }

    document.querySelectorAll('.btn-delete-item').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');
            const thumb = this.getAttribute('data-thumb');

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

            document.getElementById('confirmDeleteLink').href = 'restaurant.php?action=delete&id=' + encodeURIComponent(id);

            if (deleteModalInstance) {
                deleteModalInstance.show();
            } else {
                if (confirm('Are you sure you want to permanently delete "' + name + '"?')) {
                    window.location.href = 'restaurant.php?action=delete&id=' + encodeURIComponent(id);
                }
            }
        });
    });
});
</script>

<?php require_once ROOT_PATH . '/views/admin/layouts/footer.php'; ?>




