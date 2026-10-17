<?php
// admin/policies.php
// config loaded via ROOT_PATH below
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 3));
if (!isset($pdo)) { require_once ROOT_PATH . '/includes/config.php'; }
require_once ROOT_PATH . '/includes/policies_helper.php';
require_once ROOT_PATH . '/views/admin/layouts/header.php';

// Auto-seed default 18 guidelines if table is empty
seed_policies_if_empty($pdo);
$categories = get_policy_category_metadata();

$successMsg = '';
$errorMsg = '';

// Handle Form Submission (Add/Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Invalid CSRF token.';
    } else {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $title = trim($_POST['title'] ?? '');
        $type = $_POST['type'] ?? 'other';
        $content = trim($_POST['content'] ?? '');
        $status = $_POST['status'] ?? 'active';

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

// Handle Delete
if (isset($_GET['action']) && isset($_GET['id'])) {
    if ($_GET['action'] === 'delete') {
        try {
            $stmt = $pdo->prepare("DELETE FROM policies WHERE id = :id");
            if ($stmt->execute([':id' => (int)$_GET['id']])) {
                $successMsg = "Policy deleted successfully.";
            }
        } catch (PDOException $e) {
            $errorMsg = "Database error: " . $e->getMessage();
        }
    }
}

// Optional category filter
$filterType = $_GET['filter_type'] ?? '';

// Fetch all policies
$querySql = "SELECT * FROM policies ";
$params = [];
if (!empty($filterType) && isset($categories[$filterType])) {
    $querySql .= "WHERE type = :ft ";
    $params[':ft'] = $filterType;
}
$querySql .= "ORDER BY FIELD(type, 'checkin', 'dining', 'cancellation', 'stay', 'pool', 'other'), id ASC";

$stmt = $pdo->prepare($querySql);
$stmt->execute($params);
$policies = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1 fw-bold"><i class="bi bi-shield-check text-primary me-2"></i>Resort Policies &amp; Rules</h2>
        <p class="text-muted mb-0">Manage all 18 guest guidelines and resort regulations dynamically displayed on <code>/rules</code></p>
    </div>
    <?php if ($editMode): ?>
        <a href="policies.php" class="btn btn-secondary shadow-sm"><i class="bi bi-arrow-left me-1"></i> Cancel Edit</a>
    <?php endif; ?>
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

<div class="row">
    <!-- Form Col -->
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
                    <?php if ($editMode): ?>
                        <input type="hidden" name="id" value="<?php echo $editData['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label fw-semibold">Policy Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="title" placeholder="e.g. Mandatory Guest Identification" value="<?php echo $editMode ? htmlspecialchars($editData['title']) : ''; ?>" required>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Policy Category / Type <span class="text-danger">*</span></label>
                            <select class="form-select" name="type" required>
                                <?php foreach ($categories as $catKey => $catInfo): ?>
                                    <option value="<?php echo $catKey; ?>" <?php echo ($editMode && $editData['type'] == $catKey) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($catInfo['label']); ?> (<?php echo htmlspecialchars($catInfo['title']); ?>)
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
                                <i class="bi bi-save me-1"></i> <?php echo $editMode ? 'Update Policy' : 'Save & Publish Policy'; ?>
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
                <div class="btn-group btn-group-sm" role="group">
                    <a href="policies.php" class="btn <?php echo empty($filterType) ? 'btn-dark' : 'btn-outline-secondary'; ?>">All</a>
                    <?php foreach ($categories as $ck => $ci): ?>
                        <a href="policies.php?filter_type=<?php echo $ck; ?>" class="btn <?php echo $filterType === $ck ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                            <?php echo htmlspecialchars($ci['label']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3" style="width: 60px;">#</th>
                                <th style="width: 170px;">Category</th>
                                <th style="width: 250px;">Title</th>
                                <th>Content Details</th>
                                <th style="width: 110px;">Status</th>
                                <th class="text-end pe-3" style="width: 110px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($policies) > 0): ?>
                                <?php foreach ($policies as $idx => $pol): 
                                    $catMeta = $categories[$pol['type']] ?? [
                                        'label' => ucfirst($pol['type']),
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
                                            <?php echo htmlspecialchars($catMeta['label']); ?>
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
                                        <a href="policies.php?action=delete&id=<?php echo $pol['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete policy: <?php echo htmlspecialchars(addslashes($pol['title'])); ?>?');" title="Delete Policy">
                                            <i class="bi bi-trash"></i>
                                        </a>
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
</div>

<?php require_once ROOT_PATH . '/views/admin/layouts/footer.php'; ?>
