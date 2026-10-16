<?php
// admin/room_categories.php
// config loaded via ROOT_PATH below
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 3));
if (!isset($pdo)) { require_once ROOT_PATH . '/includes/config.php'; }
require_once ROOT_PATH . '/views/admin/layouts/header.php';

$successMsg = '';
$errorMsg = '';

// Handle Delete/Status Toggle
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];
    
    if ($action === 'delete') {
        try {
            // Delete associated room images from filesystem
            $imgStmt = $pdo->prepare("SELECT image_path FROM room_images WHERE category_id = :id");
            $imgStmt->execute([':id' => $id]);
            while ($rImg = $imgStmt->fetch()) {
                if (!empty($rImg['image_path'])) {
                    deleteUploadedImageFile($rImg['image_path']);
                }
            }
            $pdo->prepare("DELETE FROM room_images WHERE category_id = :id")->execute([':id' => $id]);

            $stmt = $pdo->prepare("DELETE FROM room_categories WHERE id = :id");
            if ($stmt->execute([':id' => $id])) {
                $successMsg = "Category and its images deleted successfully.";
            }
        } catch (PDOException $e) {
            $errorMsg = "Cannot delete category as it may have linked bookings or rates.";
        }
    } elseif ($action === 'toggle_status') {
        try {
            $stmt = $pdo->prepare("UPDATE room_categories SET status = IF(status='active', 'inactive', 'active') WHERE id = :id");
            if ($stmt->execute([':id' => $id])) {
                $successMsg = "Status updated successfully.";
            }
        } catch (PDOException $e) {
            $errorMsg = "Database error: " . $e->getMessage();
        }
    }
}

// Handle Form Submission (Add/Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Invalid CSRF token.';
    } else {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $facilities = trim($_POST['facilities'] ?? '');
        $total_rooms = (int)($_POST['total_rooms'] ?? 1);
        $ac = 1;
        $has_balcony = 1;
        $is_convertible_ac = 1;
        $max_occupancy = (int)($_POST['max_occupancy'] ?? 2);
        $adult_capacity = (int)($_POST['adult_capacity'] ?? 2);
        $kids_capacity = (int)($_POST['kids_capacity'] ?? 0);
        $extra_person_charge = 0.00;
        $status = $_POST['status'] ?? 'active';

        if (empty($name)) {
            $errorMsg = 'Category Name is required.';
        } else {
            try {
                if ($id > 0) {
                    // Update
                    $sql = "UPDATE room_categories SET 
                            name=:name, description=:desc, facilities=:facilities, total_rooms=:total, 
                            ac=:ac, has_balcony=:balcony, is_convertible_ac=:conv, 
                            max_occupancy=:max, adult_capacity=:adult, kids_capacity=:kids, 
                            extra_person_charge=:extra, status=:status 
                            WHERE id=:id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':name' => $name, ':desc' => $description, ':facilities' => $facilities,
                        ':total' => $total_rooms, ':ac' => $ac, ':balcony' => $has_balcony,
                        ':conv' => $is_convertible_ac, ':max' => $max_occupancy,
                        ':adult' => $adult_capacity, ':kids' => $kids_capacity,
                        ':extra' => $extra_person_charge, ':status' => $status, ':id' => $id
                    ]);
                    $successMsg = "Category updated successfully.";
                } else {
                    // Insert
                    $sql = "INSERT INTO room_categories 
                            (name, description, facilities, total_rooms, ac, has_balcony, is_convertible_ac, max_occupancy, adult_capacity, kids_capacity, extra_person_charge, status) 
                            VALUES (:name, :desc, :facilities, :total, :ac, :balcony, :conv, :max, :adult, :kids, :extra, :status)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':name' => $name, ':desc' => $description, ':facilities' => $facilities,
                        ':total' => $total_rooms, ':ac' => $ac, ':balcony' => $has_balcony,
                        ':conv' => $is_convertible_ac, ':max' => $max_occupancy,
                        ':adult' => $adult_capacity, ':kids' => $kids_capacity,
                        ':extra' => $extra_person_charge, ':status' => $status
                    ]);
                    $successMsg = "Category added successfully.";
                }
            } catch (PDOException $e) {
                $errorMsg = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Fetch all categories
$stmt = $pdo->query("SELECT * FROM room_categories ORDER BY id ASC");
$categories = $stmt->fetchAll();

// Edit mode setup
$editMode = false;
$editData = [];
if (isset($_GET['edit'])) {
    $editMode = true;
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM room_categories WHERE id = :id");
    $stmt->execute([':id' => $editId]);
    $editData = $stmt->fetch();
}

$csrfToken = generate_csrf_token();
$totalRoomsSum = array_sum(array_column($categories, 'total_rooms'));
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1">Room Categories</h2>
        <p class="text-muted mb-0">Total Resort Rooms: <strong class="text-primary font-weight-bold"><?php echo $totalRoomsSum; ?> / 19</strong> rooms configured</p>
    </div>
    <?php if ($editMode): ?>
        <a href="room_categories.php" class="btn btn-secondary"><i class="bi bi-x-circle me-1"></i> Cancel Edit</a>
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
                <h5 class="mb-0 fw-bold"><i class="bi bi-door-open me-2 text-primary"></i><?php echo $editMode ? 'Edit Category' : 'Add New Category'; ?></h5>
            </div>
            <div class="card-body">
                <form method="POST" action="room_categories.php">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <?php if ($editMode): ?>
                        <input type="hidden" name="id" value="<?php echo $editData['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" value="<?php echo $editMode ? htmlspecialchars($editData['name']) : ''; ?>" placeholder="e.g. Deluxe Cottage Rooms with Balcony" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="Brief appealing description of this room type..."><?php echo $editMode ? htmlspecialchars($editData['description']) : ''; ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Facilities (comma-separated tags)</label>
                        <textarea class="form-control" name="facilities" rows="2" placeholder="e.g. Balcony, Free Wi-Fi, Queen Bed, LED TV, Geyser, Pool Access"><?php echo $editMode ? htmlspecialchars($editData['facilities'] ?? '') : ''; ?></textarea>
                        <small class="text-muted">These tags will appear as facility badges on the website.</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Number of Rooms <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" name="total_rooms" min="1" value="<?php echo $editMode ? $editData['total_rooms'] : '1'; ?>" required>
                    </div>

                    
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Adults</label>
                            <input type="number" class="form-control" name="adult_capacity" min="1" value="<?php echo $editMode ? $editData['adult_capacity'] : '2'; ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Kids</label>
                            <input type="number" class="form-control" name="kids_capacity" min="0" value="<?php echo $editMode ? $editData['kids_capacity'] : '1'; ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Max Total</label>
                            <input type="number" class="form-control" name="max_occupancy" min="1" value="<?php echo $editMode ? $editData['max_occupancy'] : '3'; ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Status</label>
                        <select class="form-select" name="status">
                            <option value="active" <?php echo ($editMode && $editData['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($editMode && $editData['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> <?php echo $editMode ? 'Update Room Category' : 'Save Room Category'; ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Table Col -->
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold"><i class="bi bi-list-stars me-2 text-primary"></i>Configured Room Categories</h5>
                <span class="badge bg-primary"><?php echo count($categories); ?> Categories</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Category</th>
                                <th class="text-center">Rooms</th>
                                <th>Capacity</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($categories) > 0): ?>
                                <?php foreach ($categories as $cat): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($cat['name']); ?></div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-dark fs-6 px-2 py-1"><?php echo $cat['total_rooms']; ?></span>
                                    </td>
                                    <td>
                                        <div class="small">
                                            <i class="bi bi-person-fill text-muted"></i> <?php echo $cat['adult_capacity']; ?> Adults, <?php echo $cat['kids_capacity']; ?> Kids<br>
                                            <span class="text-muted">Max: <?php echo $cat['max_occupancy']; ?></span>
                                        </div>
                                    </td>

                                    <td>
                                        <a href="room_categories.php?action=toggle_status&id=<?php echo $cat['id']; ?>" class="badge text-decoration-none bg-<?php echo $cat['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo ucfirst($cat['status']); ?>
                                        </a>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="room_categories.php?edit=<?php echo $cat['id']; ?>" class="btn btn-sm btn-outline-primary me-1" title="Edit"><i class="bi bi-pencil-square"></i></a>
                                        <button type="button" 
                                                class="btn btn-sm btn-outline-danger btn-delete-cat" 
                                                data-id="<?php echo $cat['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($cat['name'], ENT_QUOTES); ?>"
                                                title="Delete Category">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center py-4">No categories found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Alert Modal -->
<div class="modal fade" id="deleteCategoryModal" tabindex="-1" aria-labelledby="deleteCategoryLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-danger text-white border-0 py-3 px-4">
                <h5 class="modal-title fw-bold" id="deleteCategoryLabel">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> Confirm Delete Category
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="rounded-circle bg-danger-subtle text-danger mx-auto mb-3 d-inline-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                    <i class="bi bi-trash3-fill fs-2"></i>
                </div>
                <h5 class="fw-bold text-dark mb-2">Are you sure you want to delete this room category?</h5>
                <p class="text-danger fw-bold mb-2" id="deleteCatName" style="font-size: 1.1rem;"></p>
                <p class="text-muted small mb-0">This room category and its associated configurations will be removed. This action cannot be undone.</p>
            </div>
            <div class="modal-footer bg-light border-0 justify-content-center gap-2 py-3 px-4">
                <button type="button" class="btn btn-secondary px-4 fw-semibold" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i> Cancel
                </button>
                <a href="#" id="confirmDeleteCatLink" class="btn btn-danger px-4 fw-semibold shadow-sm">
                    <i class="bi bi-trash3-fill me-1"></i> Yes, Delete Category
                </a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modalEl = document.getElementById('deleteCategoryModal');
    let modalInstance = null;
    if (modalEl && window.bootstrap && window.bootstrap.Modal) {
        modalInstance = new bootstrap.Modal(modalEl);
    }

    document.querySelectorAll('.btn-delete-cat').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');

            document.getElementById('deleteCatName').textContent = name;
            document.getElementById('confirmDeleteCatLink').href = 'room_categories.php?action=delete&id=' + encodeURIComponent(id);

            if (modalInstance) {
                modalInstance.show();
            } else {
                if (confirm('Are you sure you want to permanently delete "' + name + '"?')) {
                    window.location.href = 'room_categories.php?action=delete&id=' + encodeURIComponent(id);
                }
            }
        });
    });
});
</script>

<?php require_once ROOT_PATH . '/views/admin/layouts/footer.php'; ?>



