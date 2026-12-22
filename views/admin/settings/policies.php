<?php
// admin/policies.php
// config loaded via ROOT_PATH below
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 3));
if (!isset($pdo)) { require_once ROOT_PATH . '/includes/config.php'; }
require_once ROOT_PATH . '/includes/policies_helper.php';
require_once ROOT_PATH . '/views/admin/layouts/header.php';

// Auto-seed default 19 guidelines and categories if empty
seed_policies_if_empty($pdo);

$successMsg = '';
$errorMsg = '';

// Handle Category Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_category') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Invalid CSRF token.';
    } else {
        $catName  = trim($_POST['category_name'] ?? '');
        $catTitle = trim($_POST['category_title'] ?? '');
        $catIcon  = trim($_POST['category_icon'] ?? 'fa-shield');
        $catSort  = (int)($_POST['category_sort'] ?? 0);

        $res = create_policy_category($pdo, $catName, $catTitle, $catIcon, $catSort);
        if ($res['success']) {
            $successMsg = $res['message'];
        } else {
            $errorMsg = $res['message'];
        }
    }
}

// Handle Category Deletion
if (isset($_GET['action']) && $_GET['action'] === 'delete_category' && isset($_GET['cat_id'])) {
    $catId = (int)$_GET['cat_id'];
    $res = delete_policy_category($pdo, $catId);
    if ($res['success']) {
        $successMsg = $res['message'];
    } else {
        $errorMsg = $res['message'];
    }
}

// Handle Form Submission (Add/Edit Policy)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!isset($_POST['action']) || $_POST['action'] === 'save_policy')) {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Invalid CSRF token.';
    } else {
        $id      = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $title   = trim($_POST['title'] ?? '');
        $type    = trim($_POST['type'] ?? 'other');
        $content = trim($_POST['content'] ?? '');
        $status  = $_POST['status'] ?? 'active';

        if (empty($title) || empty($content)) {
            $errorMsg = 'Title and content are required.';
        } else {
            try {
                if ($id > 0) {
                    $sql = "UPDATE policies SET title=:title, type=:type, content=:content, status=:status WHERE id=:id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([':title'=>$title, ':type'=>$type, ':content'=>$content, ':status'=>$status, ':id'=>$id]);
                    $successMsg = "Policy updated successfully.";
                } else {
                    $sql = "INSERT INTO policies (title, type, content, status) VALUES (:title, :type, :content, :status)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([':title'=>$title, ':type'=>$type, ':content'=>$content, ':status'=>$status]);
                    $successMsg = "Policy added successfully.";
                }
            } catch (PDOException $e) {
                $errorMsg = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Handle Policy Delete
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM policies WHERE id = :id");
        if ($stmt->execute([':id' => (int)$_GET['id']])) {
            $successMsg = "Policy deleted successfully.";
        }
    } catch (PDOException $e) {
        $errorMsg = "Database error: " . $e->getMessage();
    }
}

// Refresh Categories List
$categories = get_policy_categories($pdo);

// Optional category filter
$filterType = $_GET['filter_type'] ?? '';

// Fetch all policies
$querySql = "SELECT * FROM policies ";
$params = [];
if (!empty($filterType) && isset($categories[$filterType])) {
    $querySql .= "WHERE LOWER(type) = LOWER(:ft) ";
    $params[':ft'] = $filterType;
}
$querySql .= "ORDER BY id ASC";

$stmt = $pdo->prepare($querySql);
$stmt->execute($params);
$policies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count policies per category
$policyCounts = [];
try {
    $countRows = $pdo->query("SELECT type, COUNT(*) as cnt FROM policies GROUP BY type")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($countRows as $cr) {
        $tKey = strtolower(trim((string)$cr['type']));
        $policyCounts[$tKey] = ($policyCounts[$tKey] ?? 0) + (int)$cr['cnt'];
    }
} catch (Exception $e) {}

// Edit mode setup
$editMode = false;
$editData = [];
if (isset($_GET['edit'])) {
    $editMode = true;
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM policies WHERE id = :id");
    $stmt->execute([':id' => $editId]);
    $editData = $stmt->fetch(PDO::FETCH_ASSOC);
}

$csrfToken = generate_csrf_token();
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    function showDeleteConfirmation(opts) {
        var modalEl = document.getElementById('deleteConfirmModal');
        var targetTitle = document.getElementById('deleteModalTargetTitle');
        var targetDesc = document.getElementById('deleteModalTargetDesc');
        var warningBox = document.getElementById('deleteModalWarningBox');
        var warningText = document.getElementById('deleteModalWarningText');
        var actionBtn = document.getElementById('modalConfirmDeleteActionBtn');

        if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            targetTitle.textContent = opts.title;
            targetDesc.textContent = opts.desc;
            if (opts.warning) {
                warningText.textContent = opts.warning;
                warningBox.classList.remove('d-none');
            } else {
                warningBox.classList.add('d-none');
            }
            actionBtn.href = opts.actionUrl;

            var bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
            bsModal.show();
        } else {
            // Native fallback alert
            var alertText = "⚠️ " + opts.title + "\n\n" + opts.desc + "\n";
            if (opts.warning) {
                alertText += "\nWARNING: " + opts.warning + "\n";
            }
            alertText += "\nClick OK to permanently delete or Cancel to keep.";
            if (window.confirm(alertText)) {
                window.location.href = opts.actionUrl;
            }
        }
    }

    // Delete Category Event Listener
    document.addEventListener('click', function(e) {
        var catBtn = e.target.closest('.btn-delete-category');
        if (catBtn) {
            e.preventDefault();
            e.stopPropagation();

            var catId = catBtn.getAttribute('data-id');
            var catName = catBtn.getAttribute('data-name') || 'this category';
            var policyCount = parseInt(catBtn.getAttribute('data-count') || '0', 10);

            showDeleteConfirmation({
                title: 'Delete Category: "' + catName + '"?',
                desc: 'Are you sure you want to permanently delete this category? This action cannot be undone.',
                warning: policyCount > 0 ? 'All ' + policyCount + ' active policy rule(s) assigned to this category will also be permanently deleted!' : '',
                actionUrl: 'policies.php?action=delete_category&cat_id=' + encodeURIComponent(catId)
            });
            return false;
        }

        // Delete Policy Event Listener
        var polBtn = e.target.closest('.btn-delete-policy');
        if (polBtn) {
            e.preventDefault();
            e.stopPropagation();

            var polId = polBtn.getAttribute('data-id');
            var polTitle = polBtn.getAttribute('data-title') || 'this policy';
            var filter = polBtn.getAttribute('data-filter') || '';

            var targetUrl = 'policies.php?action=delete&id=' + encodeURIComponent(polId);
            if (filter) {
                targetUrl += '&filter_type=' + encodeURIComponent(filter);
            }

            showDeleteConfirmation({
                title: 'Delete Policy: "' + polTitle + '"?',
                desc: 'Are you sure you want to permanently delete this policy rule? This action cannot be undone.',
                warning: '',
                actionUrl: targetUrl
            });
            return false;
        }
    });
});
</script>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="mb-1 fw-bold"><i class="bi bi-shield-check text-primary me-2"></i>Resort Policies &amp; Categories</h2>
        <p class="text-muted mb-0">Create categories, delete categories with alert confirmation, and manage guidelines displayed on <code>/rules</code></p>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-primary shadow-sm" type="button" data-bs-toggle="collapse" data-bs-target="#categoryManagementCollapse" aria-expanded="false" aria-controls="categoryManagementCollapse">
            <i class="bi bi-folder-plus me-1"></i> Manage Categories (<?php echo count($categories); ?>)
        </button>
        <?php if ($editMode): ?>
            <a href="policies.php" class="btn btn-secondary shadow-sm"><i class="bi bi-arrow-left me-1"></i> Cancel Edit</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($errorMsg): ?>
    <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($errorMsg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
<?php if ($successMsg): ?>
    <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i><?php echo htmlspecialchars($successMsg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- ========================================== -->
<!-- CATEGORY CREATION & MANAGEMENT COLLAPSE -->
<!-- ========================================== -->
<div class="collapse mb-4" id="categoryManagementCollapse">
    <div class="card shadow-sm border-0 border-top border-4 border-primary">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-tags-fill me-2"></i>Policy Categories Management</h5>
            <span class="badge bg-primary rounded-pill"><?php echo count($categories); ?> Categories Available</span>
        </div>
        <div class="card-body p-4">
            <div class="row">
                <!-- Create Category Form -->
                <div class="col-lg-5 mb-4 mb-lg-0 border-end-lg pe-lg-4">
                    <h6 class="fw-bold text-dark mb-3"><i class="bi bi-plus-circle me-1 text-success"></i> Create New Category</h6>
                    <form method="POST" action="policies.php">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                        <input type="hidden" name="action" value="create_category">

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Category Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="category_name" placeholder="e.g. Spa & Wellness or Pet Policy" required>
                            <small class="text-muted">Unique name for this section.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Section Heading / Title (on Rules page)</label>
                            <input type="text" class="form-control" name="category_title" placeholder="e.g. Spa &amp; Wellness Rejuvenation Guidelines">
                        </div>

                        <div class="row">
                            <div class="col-md-7 mb-3">
                                <label class="form-label fw-semibold small">Section Icon</label>
                                <select class="form-select" name="category_icon">
                                    <option value="fa-shield">fa-shield (Standard Shield)</option>
                                    <option value="fa-clock-o">fa-clock-o (Clock / Timings)</option>
                                    <option value="fa-cutlery">fa-cutlery (Dining / Food)</option>
                                    <option value="fa-credit-card">fa-credit-card (Payment / Booking)</option>
                                    <option value="fa-users">fa-users (Guests / Visitors)</option>
                                    <option value="fa-tint">fa-tint (Swimming Pool / Water)</option>
                                    <option value="fa-bed">fa-bed (Housekeeping / Room)</option>
                                    <option value="fa-heart">fa-heart (Spa / Wellness)</option>
                                    <option value="fa-paw">fa-paw (Pets / Animals)</option>
                                    <option value="fa-car">fa-car (Parking / Vehicles)</option>
                                    <option value="fa-music">fa-music (Events / Music)</option>
                                    <option value="fa-camera">fa-camera (Photography / Video)</option>
                                    <option value="fa-bell">fa-bell (Concierge / Service)</option>
                                    <option value="fa-info-circle">fa-info-circle (General Info)</option>
                                </select>
                            </div>
                            <div class="col-md-5 mb-3">
                                <label class="form-label fw-semibold small">Sort Order</label>
                                <input type="number" class="form-control" name="category_sort" value="<?php echo count($categories) + 1; ?>">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success w-100 fw-semibold py-2 shadow-sm">
                            <i class="bi bi-check-lg me-1"></i> Create Category
                        </button>
                    </form>
                </div>

                <!-- Existing Categories Table with Alert Confirmations -->
                <div class="col-lg-7 ps-lg-4">
                    <h6 class="fw-bold text-dark mb-3"><i class="bi bi-list-ul me-1 text-primary"></i> Existing Categories</h6>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Category</th>
                                    <th>Slug</th>
                                    <th class="text-center">Policies</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $cSlug => $cat): 
                                    $pCount = $policyCounts[strtolower($cSlug)] ?? 0;
                                ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <i class="fa <?php echo htmlspecialchars($cat['icon']); ?> me-2 text-primary"></i>
                                            <div>
                                                <strong class="d-block text-dark"><?php echo htmlspecialchars($cat['name']); ?></strong>
                                                <small class="text-muted d-block" style="font-size: 0.75rem;"><?php echo htmlspecialchars($cat['title']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><code><?php echo htmlspecialchars($cat['slug']); ?></code></td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border font-monospace"><?php echo $pCount; ?></span>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" 
                                                class="btn btn-sm btn-outline-danger btn-delete-category" 
                                                data-id="<?php echo (int)$cat['id']; ?>" 
                                                data-name="<?php echo htmlspecialchars($cat['name'], ENT_QUOTES); ?>" 
                                                data-count="<?php echo (int)$pCount; ?>" 
                                                title="Delete Category">
                                            <i class="bi bi-trash"></i> Delete
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Policy Form Col -->
    <div class="col-12 mb-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="mb-0 fw-bold">
                    <i class="bi <?php echo $editMode ? 'bi-pencil-square text-warning' : 'bi-plus-circle-fill text-primary'; ?> me-2"></i>
                    <?php echo $editMode ? 'Edit Policy #' . $editData['id'] : 'Add New Policy'; ?>
                </h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="policies.php">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <input type="hidden" name="action" value="save_policy">
                    <?php if ($editMode): ?>
                        <input type="hidden" name="id" value="<?php echo $editData['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-7 mb-3">
                            <label class="form-label fw-semibold">Policy Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="title" placeholder="e.g. Mandatory Guest Identification" value="<?php echo $editMode ? htmlspecialchars($editData['title']) : ''; ?>" required>
                        </div>
                        
                        <div class="col-md-5 mb-3">
                            <label class="form-label fw-semibold d-flex justify-content-between">
                                <span>Category <span class="text-danger">*</span></span>
                                <a href="javascript:void(0)" class="small text-decoration-none" onclick="var el = document.getElementById('categoryManagementCollapse'); var bsCollapse = new bootstrap.Collapse(el, {toggle: true});">+ New Category</a>
                            </label>
                            <select class="form-select" name="type" required>
                                <?php foreach ($categories as $catKey => $catInfo): ?>
                                    <option value="<?php echo $catKey; ?>" <?php echo ($editMode && strtolower(trim((string)$editData['type'])) === strtolower((string)$catKey)) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($catInfo['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Policy Content &amp; Details <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="content" rows="4" placeholder="Enter clear, comprehensive instructions for guests..." required><?php echo $editMode ? htmlspecialchars($editData['content']) : ''; ?></textarea>
                        <small class="text-muted">Plain text or basic HTML tags allowed.</small>
                    </div>
                    
                    <div class="row align-items-center">
                        <div class="col-md-4 mb-3 mb-md-0">
                            <label class="form-label fw-semibold">Display Status</label>
                            <select class="form-select" name="status">
                                <option value="active" <?php echo ($editMode && $editData['status'] == 'active') ? 'selected' : ''; ?>>Active (Visible to Guests)</option>
                                <option value="inactive" <?php echo ($editMode && $editData['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive (Hidden)</option>
                            </select>
                        </div>
                        <div class="col-md-8 text-md-end mt-2 mt-md-4">
                            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold shadow-sm">
                                <i class="bi bi-save me-1"></i> <?php echo $editMode ? 'Update Policy' : 'Save &amp; Publish Policy'; ?>
                            </button>
                            <?php if ($editMode): ?>
                                <a href="policies.php" class="btn btn-outline-secondary px-3 py-2 ms-2">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Table Col -->
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center">
                    <h5 class="mb-0 fw-bold me-3"><i class="bi bi-list-check me-2 text-primary"></i>Configured Resort Policies</h5>
                    <span class="badge bg-primary rounded-pill px-3 py-2"><?php echo count($policies); ?> Total</span>
                </div>
                <!-- Filter Tabs -->
                <div class="btn-group btn-group-sm flex-wrap" role="group">
                    <a href="policies.php" class="btn <?php echo empty($filterType) ? 'btn-dark' : 'btn-outline-secondary'; ?>">All</a>
                    <?php foreach ($categories as $ck => $ci): ?>
                        <a href="policies.php?filter_type=<?php echo $ck; ?>" class="btn <?php echo $filterType === $ck ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                            <?php echo htmlspecialchars($ci['name']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3" style="width: 50px;">#</th>
                                <th style="width: 170px;">Category</th>
                                <th style="width: 250px;">Title</th>
                                <th>Content Details</th>
                                <th style="width: 100px;">Status</th>
                                <th class="text-end pe-3" style="width: 110px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($policies) > 0): ?>
                                <?php foreach ($policies as $idx => $pol): 
                                    $polTypeKey = strtolower(trim((string)$pol['type']));
                                    $catMeta = $categories[$pol['type']] ?? $categories[$polTypeKey] ?? [
                                        'name' => ucfirst($pol['type']),
                                        'admin_badge' => 'bg-secondary text-white'
                                    ];
                                    $snippet = strip_tags($pol['content']);
                                    if (mb_strlen($snippet) > 130) {
                                        $snippet = mb_substr($snippet, 0, 127) . '...';
                                    }
                                ?>
                                <tr>
                                    <td class="ps-3 text-muted font-monospace small"><?php echo $idx + 1; ?></td>
                                    <td>
                                        <span class="badge <?php echo $catMeta['admin_badge']; ?> rounded-pill px-3 py-1">
                                            <?php echo htmlspecialchars($catMeta['name']); ?>
                                        </span>
                                    </td>
                                    <td class="fw-semibold text-dark">
                                        <?php echo htmlspecialchars($pol['title']); ?>
                                    </td>
                                    <td class="text-muted small">
                                        <?php echo htmlspecialchars($snippet); ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $pol['status'] == 'active' ? 'success' : 'secondary'; ?> rounded-pill px-3 py-1">
                                            <?php echo ucfirst($pol['status']); ?>
                                        </span>
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="policies.php?edit=<?php echo $pol['id']; ?>" class="btn btn-sm btn-outline-primary me-1" title="Edit Policy">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <button type="button" 
                                                class="btn btn-sm btn-outline-danger btn-delete-policy" 
                                                data-id="<?php echo (int)$pol['id']; ?>" 
                                                data-title="<?php echo htmlspecialchars($pol['title'], ENT_QUOTES); ?>" 
                                                data-filter="<?php echo htmlspecialchars($filterType, ENT_QUOTES); ?>" 
                                                title="Delete Policy">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center py-4 text-muted">No policies found for this selection.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<!-- Deletion Confirmation Modal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true" style="z-index: 1055;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header bg-danger text-white py-3 border-0">
                <h5 class="modal-title fw-bold d-flex align-items-center" id="deleteConfirmModalLabel">
                    <i class="bi bi-exclamation-triangle-fill fs-4 me-2"></i> Confirmation of Delete
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="mb-3">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 64px; height: 64px;">
                        <i class="bi bi-trash3-fill fs-2"></i>
                    </div>
                </div>
                <h5 class="fw-bold text-dark mb-2" id="deleteModalTargetTitle">Are you sure you want to delete this?</h5>
                <p class="text-muted small mb-0" id="deleteModalTargetDesc">This action cannot be undone and will permanently remove this record from the database.</p>
                <div id="deleteModalWarningBox" class="alert alert-warning py-2 px-3 small mt-3 mb-0 text-start d-none">
                    <i class="bi bi-exclamation-triangle-fill me-1 text-warning"></i>
                    <span id="deleteModalWarningText"></span>
                </div>
            </div>
            <div class="modal-footer bg-light border-0 py-3 d-flex justify-content-center gap-2">
                <button type="button" class="btn btn-outline-secondary px-4 fw-semibold" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i> Cancel
                </button>
                <a href="#" id="modalConfirmDeleteActionBtn" class="btn btn-danger px-4 fw-semibold shadow-sm">
                    <i class="bi bi-trash-fill me-1"></i> Yes, Delete Permanently
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/views/admin/layouts/footer.php'; ?>
