<?php
// admin/amenities.php
// config loaded via ROOT_PATH below
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 3));
if (!isset($pdo)) { require_once ROOT_PATH . '/includes/config.php'; }
require_once ROOT_PATH . '/views/admin/layouts/header.php';

$successMsg = '';
$errorMsg = '';

// Handle Delete/Status
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];
    
    if ($action === 'delete') {
        try {
            $stmt = $pdo->prepare("DELETE FROM amenities WHERE id = :id");
            if ($stmt->execute([':id' => $id])) {
                $successMsg = "Amenity deleted successfully.";
            }
        } catch (PDOException $e) {
            $errorMsg = "Cannot delete amenity as it is linked to room categories.";
        }
    } elseif ($action === 'toggle_status') {
        try {
            $stmt = $pdo->prepare("UPDATE amenities SET status = IF(status='active', 'inactive', 'active') WHERE id = :id");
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
        $icon_class = trim($_POST['icon_class'] ?? '');

        if (empty($name)) {
            $errorMsg = 'Name is required.';
        } else {
            try {
                if ($id > 0) {
                    // Update
                    $sql = "UPDATE amenities SET name=:name, description=:desc, icon_class=:icon WHERE id=:id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([':name'=>$name, ':desc'=>$description, ':icon'=>$icon_class, ':id'=>$id]);
                    $successMsg = "Amenity updated successfully.";
                } else {
                    // Insert
                    $sql = "INSERT INTO amenities (name, description, icon_class) VALUES (:name, :desc, :icon)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([':name'=>$name, ':desc'=>$description, ':icon'=>$icon_class]);
                    $successMsg = "Amenity added successfully.";
                }
            } catch (PDOException $e) {
                $errorMsg = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Fetch all amenities
$stmt = $pdo->query("SELECT * FROM amenities ORDER BY name");
$amenities = $stmt->fetchAll();

// Edit mode setup
$editMode = false;
$editData = [];
if (isset($_GET['edit'])) {
    $editMode = true;
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM amenities WHERE id = :id");
    $stmt->execute([':id' => $editId]);
    $editData = $stmt->fetch();
}

$csrfToken = generate_csrf_token();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1">Resort Facilities</h2>
        <p class="text-muted mb-0">Manage the 6 signature resort facilities displayed on the website homepage.</p>
    </div>
    <?php if ($editMode): ?>
        <a href="amenities.php" class="btn btn-secondary"><i class="bi bi-x-circle me-1"></i> Cancel Edit</a>
    <?php endif; ?>
</div>

<?php if ($errorMsg): ?>
    <div class="alert alert-danger alert-dismissible fade show"><?php echo htmlspecialchars($errorMsg); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($successMsg): ?>
    <div class="alert alert-success alert-dismissible fade show"><?php echo htmlspecialchars($successMsg); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row">
    <!-- Form Col -->
    <div class="col-12 mb-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold"><i class="bi bi-patch-check me-2 text-primary"></i><?php echo $editMode ? 'Edit Resort Facility' : 'Add New Resort Facility'; ?></h5>
            </div>
            <div class="card-body">
                <form method="POST" action="amenities.php">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <?php if ($editMode): ?>
                        <input type="hidden" name="id" value="<?php echo $editData['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Facility Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" value="<?php echo $editMode ? htmlspecialchars($editData['name']) : ''; ?>" required placeholder="e.g. 24/7 Front Office Desk">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Icon Class (Bootstrap Icons)</label>
                            <input type="text" class="form-control" name="icon_class" value="<?php echo $editMode ? htmlspecialchars($editData['icon_class']) : ''; ?>" placeholder="e.g. bi-headset, bi-wifi, bi-water">
                            <small class="text-muted"><a href="https://icons.getbootstrap.com/" target="_blank">Browse Bootstrap Icons</a></small>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea class="form-control" name="description" rows="2" placeholder="e.g. Round-the-clock reception and travel assistance for Bolpur-Shantiniketan"><?php echo $editMode ? htmlspecialchars($editData['description']) : ''; ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                        <i class="bi bi-save me-1"></i> <?php echo $editMode ? 'Update Facility' : 'Save Resort Facility'; ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Table Col -->
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold"><i class="bi bi-list-check me-2 text-primary"></i>Configured Resort Facilities</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Icon</th>
                                <th>Name</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($amenities) > 0): ?>
                                <?php foreach ($amenities as $a): 
                                    $rawIcon = trim($a['icon_class'] ?? '');
                                    $cleanIcon = trim(preg_replace('/^(bi\s+|fa\s+|fas\s+|far\s+)+/i', '', $rawIcon));
                                    if ($cleanIcon === '') {
                                        $iconHtml = '<i class="bi bi-star text-primary fs-5"></i>';
                                    } elseif (stripos($cleanIcon, 'fa-') === 0) {
                                        $iconHtml = '<i class="fa ' . htmlspecialchars($cleanIcon) . ' text-primary fs-5"></i>';
                                    } else {
                                        if (stripos($cleanIcon, 'bi-') !== 0) {
                                            $cleanIcon = 'bi-' . $cleanIcon;
                                        }
                                        $iconHtml = '<i class="bi ' . htmlspecialchars($cleanIcon) . ' text-primary fs-5"></i>';
                                    }
                                ?>
                                <tr>
                                    <td><?php echo $iconHtml; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($a['name']); ?></strong>
                                    </td>
                                    <td>
                                        <a href="amenities.php?action=toggle_status&id=<?php echo $a['id']; ?>" class="badge bg-<?php echo $a['status'] == 'active' ? 'success' : 'secondary'; ?> text-white text-decoration-none">
                                            <?php echo ucfirst($a['status']); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <a href="amenities.php?edit=<?php echo $a['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil-square"></i></a>
                                        <button type="button" 
                                                class="btn btn-sm btn-outline-danger btn-delete-amenity" 
                                                data-id="<?php echo $a['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($a['name'], ENT_QUOTES); ?>"
                                                title="Delete Facility">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center py-4">No amenities found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Alert Modal -->
<div class="modal fade" id="deleteAmenityModal" tabindex="-1" aria-labelledby="deleteAmenityLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-danger text-white border-0 py-3 px-4">
                <h5 class="modal-title fw-bold" id="deleteAmenityLabel">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> Confirm Delete Facility
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="rounded-circle bg-danger-subtle text-danger mx-auto mb-3 d-inline-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                    <i class="bi bi-trash3-fill fs-2"></i>
                </div>
                <h5 class="fw-bold text-dark mb-2">Are you sure you want to delete this facility?</h5>
                <p class="text-danger fw-bold mb-2" id="deleteAmenityName" style="font-size: 1.1rem;"></p>
                <p class="text-muted small mb-0">This facility will be removed from the resort homepage. This action cannot be undone.</p>
            </div>
            <div class="modal-footer bg-light border-0 justify-content-center gap-2 py-3 px-4">
                <button type="button" class="btn btn-secondary px-4 fw-semibold" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i> Cancel
                </button>
                <a href="#" id="confirmDeleteAmenityLink" class="btn btn-danger px-4 fw-semibold shadow-sm">
                    <i class="bi bi-trash3-fill me-1"></i> Yes, Delete Facility
                </a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modalEl = document.getElementById('deleteAmenityModal');
    let modalInstance = null;
    if (modalEl && window.bootstrap && window.bootstrap.Modal) {
        modalInstance = new bootstrap.Modal(modalEl);
    }

    document.querySelectorAll('.btn-delete-amenity').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');

            document.getElementById('deleteAmenityName').textContent = name;
            document.getElementById('confirmDeleteAmenityLink').href = 'amenities.php?action=delete&id=' + encodeURIComponent(id);

            if (modalInstance) {
                modalInstance.show();
            } else {
                if (confirm('Are you sure you want to permanently delete "' + name + '"?')) {
                    window.location.href = 'amenities.php?action=delete&id=' + encodeURIComponent(id);
                }
            }
        });
    });
});
</script>

<?php require_once ROOT_PATH . '/views/admin/layouts/footer.php'; ?>


