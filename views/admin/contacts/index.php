<?php
// admin/contacts.php
// config loaded via ROOT_PATH below
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 3));
if (!isset($pdo)) { require_once ROOT_PATH . '/includes/config.php'; }
require_once ROOT_PATH . '/views/admin/layouts/header.php';

$successMsg = '';
$errorMsg = '';

// Ensure contact_inquiries table exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS contact_inquiries (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        email VARCHAR(150) NOT NULL,
        phone VARCHAR(30) NULL,
        subject VARCHAR(200) NOT NULL DEFAULT 'Website Contact Form',
        message TEXT NOT NULL,
        status ENUM('new', 'unread', 'read', 'closed') NOT NULL DEFAULT 'new',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_contact_status_created (status, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Exception $e) {}

// Handle Delete/Status Update
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];
    
    if ($action === 'delete') {
        try {
            $stmt = $pdo->prepare("DELETE FROM contact_inquiries WHERE id = :id");
            if ($stmt->execute([':id' => $id])) {
                $successMsg = "Message deleted successfully.";
            }
        } catch (PDOException $e) {
            $errorMsg = "Database error: " . $e->getMessage();
        }
    } elseif ($action === 'mark_read') {
        try {
            $stmt = $pdo->prepare("UPDATE contact_inquiries SET status = 'read' WHERE id = :id");
            if ($stmt->execute([':id' => $id])) {
                $successMsg = "Message marked as read.";
            }
        } catch (PDOException $e) {
            $errorMsg = "Database error: " . $e->getMessage();
        }
    } elseif ($action === 'mark_closed') {
        try {
            $stmt = $pdo->prepare("UPDATE contact_inquiries SET status = 'closed' WHERE id = :id");
            if ($stmt->execute([':id' => $id])) {
                $successMsg = "Message marked as closed.";
            }
        } catch (PDOException $e) {
            $errorMsg = "Database error: " . $e->getMessage();
        }
    }
}

// Filter and Search
$filterStatus = trim($_GET['status'] ?? '');
$searchQuery = trim($_GET['q'] ?? '');

$sql = "SELECT * FROM contact_inquiries WHERE 1=1";
$params = [];

if (!empty($filterStatus)) {
    if ($filterStatus === 'new') {
        $sql .= " AND (status = 'new' OR status = 'unread')";
    } else {
        $sql .= " AND status = :status";
        $params[':status'] = $filterStatus;
    }
}

if (!empty($searchQuery)) {
    $sql .= " AND (name LIKE :q OR email LIKE :q OR phone LIKE :q OR subject LIKE :q OR message LIKE :q)";
    $params[':q'] = "%$searchQuery%";
}

$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$messages = $stmt->fetchAll();

// Counts for tabs
$counts = ['all' => 0, 'new' => 0, 'read' => 0, 'closed' => 0];
try {
    $countStmt = $pdo->query("SELECT status, COUNT(*) as cnt FROM contact_inquiries GROUP BY status");
    if ($countStmt) {
        while ($row = $countStmt->fetch()) {
            if ($row['status'] === 'new' || $row['status'] === 'unread') {
                $counts['new'] += (int)$row['cnt'];
            } elseif ($row['status'] === 'read') {
                $counts['read'] += (int)$row['cnt'];
            } elseif ($row['status'] === 'closed') {
                $counts['closed'] += (int)$row['cnt'];
            }
            $counts['all'] += (int)$row['cnt'];
        }
    }
} catch (Exception $e) {}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="mb-1 fw-bold text-dark"><i class="bi bi-chat-left-dots-fill text-primary me-2"></i>Contact Enquiries</h2>
        <p class="text-muted mb-0">Manage and reply to guest inquiries from website contact and booking forms.</p>
    </div>
    <div>
        <a href="<?php echo base_url('contact'); ?>" target="_blank" class="btn btn-outline-success fw-semibold shadow-sm">
            <i class="bi bi-box-arrow-up-right me-1"></i> View Live Contact Page
        </a>
    </div>
</div>

<?php if ($errorMsg): ?>
    <div class="alert alert-danger shadow-sm border-0 alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-circle me-2"></i><?php echo htmlspecialchars($errorMsg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if ($successMsg): ?>
    <div class="alert alert-success shadow-sm border-0 alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($successMsg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Filters and Search Toolbar -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-3 bg-white rounded-3">
        <div class="row g-2 align-items-center">
            <div class="col-md-7 d-flex flex-wrap gap-2">
                <a href="contacts.php<?php echo !empty($searchQuery) ? '?q=' . urlencode($searchQuery) : ''; ?>" 
                   class="btn btn-sm <?php echo empty($filterStatus) ? 'btn-primary' : 'btn-light border'; ?> rounded-pill px-3 fw-semibold">
                    All (<span id="countAll"><?php echo $counts['all']; ?></span>)
                </a>
                <a href="contacts.php?status=new<?php echo !empty($searchQuery) ? '&q=' . urlencode($searchQuery) : ''; ?>" 
                   class="btn btn-sm <?php echo $filterStatus === 'new' ? 'btn-danger' : 'btn-light border'; ?> rounded-pill px-3 fw-semibold">
                    New (<span id="countNew"><?php echo $counts['new']; ?></span>)
                </a>
                <a href="contacts.php?status=read<?php echo !empty($searchQuery) ? '&q=' . urlencode($searchQuery) : ''; ?>" 
                   class="btn btn-sm <?php echo $filterStatus === 'read' ? 'btn-info text-white' : 'btn-light border'; ?> rounded-pill px-3 fw-semibold">
                    Read (<span id="countRead"><?php echo $counts['read']; ?></span>)
                </a>
                <a href="contacts.php?status=closed<?php echo !empty($searchQuery) ? '&q=' . urlencode($searchQuery) : ''; ?>" 
                   class="btn btn-sm <?php echo $filterStatus === 'closed' ? 'btn-secondary' : 'btn-light border'; ?> rounded-pill px-3 fw-semibold">
                    Closed (<span id="countClosed"><?php echo $counts['closed']; ?></span>)
                </a>
            </div>
            <div class="col-md-5">
                <form method="GET" action="contacts.php" class="d-flex gap-2">
                    <?php if (!empty($filterStatus)): ?>
                        <input type="hidden" name="status" value="<?php echo htmlspecialchars($filterStatus); ?>">
                    <?php endif; ?>
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Search by name, phone, message..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                    <button type="submit" class="btn btn-sm btn-primary px-3"><i class="bi bi-search"></i></button>
                    <?php if (!empty($searchQuery) || !empty($filterStatus)): ?>
                        <a href="contacts.php" class="btn btn-sm btn-outline-secondary" title="Reset Filters"><i class="bi bi-x-lg"></i></a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold"><i class="bi bi-envelope-open me-2 text-primary"></i>Enquiries Inbox (<?php echo count($messages); ?>)</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 140px;">Date &amp; Time</th>
                        <th style="min-width: 220px;">Sender</th>
                        <th>Subject &amp; Message</th>
                        <th style="width: 110px;">Status</th>
                        <th class="text-end pe-3" style="min-width: 180px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($messages) > 0): ?>
                        <?php foreach ($messages as $msg): 
                            $rawPhone = $msg['phone'] ?? '';
                            $cleanPhone = preg_replace('/[^0-9]/', '', $rawPhone);
                            $waNumber = (strlen($cleanPhone) === 10) ? '91' . $cleanPhone : $cleanPhone;
                            $waText = rawurlencode("Hello " . $msg['name'] . ", thank you for contacting Parijat Resort Bolpur regarding: " . $msg['subject'] . ".");
                            $waUrl = "https://api.whatsapp.com/send?phone=" . $waNumber . "&text=" . $waText;
                            $isNew = ($msg['status'] === 'new' || $msg['status'] === 'unread');
                        ?>
                        <tr class="<?php echo $isNew ? 'table-warning bg-opacity-25' : ''; ?>">
                            <td class="text-nowrap ps-3">
                                <div class="fw-bold text-dark"><?php echo date('d M Y', strtotime($msg['created_at'])); ?></div>
                                <div class="text-muted small"><?php echo date('h:i A', strtotime($msg['created_at'])); ?></div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-3 flex-shrink-0" style="width: 42px; height: 42px; font-weight: bold; font-size: 1.1rem;">
                                        <?php echo strtoupper(substr($msg['name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($msg['name']); ?></div>
                                        <?php if (!empty($rawPhone)): ?>
                                            <div class="small mb-1">
                                                <i class="bi bi-telephone text-success me-1"></i>
                                                <a href="tel:<?php echo htmlspecialchars($rawPhone); ?>" class="text-decoration-none fw-semibold text-dark">
                                                    <?php echo htmlspecialchars($rawPhone); ?>
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($msg['email']) && strpos($msg['email'], 'no-email') === false): ?>
                                            <div class="small text-muted">
                                                <i class="bi bi-envelope me-1"></i>
                                                <a href="mailto:<?php echo htmlspecialchars($msg['email']); ?>" class="text-decoration-none text-muted">
                                                    <?php echo htmlspecialchars($msg['email']); ?>
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                                    <span><?php echo htmlspecialchars($msg['subject'] ?: 'General Inquiry'); ?></span>
                                </div>
                                <div class="text-muted small" style="max-width: 380px; white-space: normal; line-height: 1.4;">
                                    <?php 
                                        $msgSnippet = htmlspecialchars($msg['message']);
                                        echo strlen($msgSnippet) > 140 ? substr($msgSnippet, 0, 140) . '...' : $msgSnippet;
                                    ?>
                                </div>
                            </td>
                            <td>
                                <?php if ($isNew): ?>
                                    <span class="badge bg-danger rounded-pill px-3 py-2">NEW</span>
                                <?php elseif ($msg['status'] === 'read'): ?>
                                    <span class="badge bg-info text-dark rounded-pill px-3 py-2">READ</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary rounded-pill px-3 py-2">CLOSED</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap text-end pe-3">
                                <div class="btn-group btn-group-sm">
                                    <!-- View Details Modal Trigger -->
                                    <button type="button" class="btn btn-outline-primary btn-view-message" 
                                            data-id="<?php echo $msg['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($msg['name']); ?>"
                                            data-phone="<?php echo htmlspecialchars($rawPhone); ?>"
                                            data-email="<?php echo htmlspecialchars($msg['email']); ?>"
                                            data-subject="<?php echo htmlspecialchars($msg['subject']); ?>"
                                            data-message="<?php echo htmlspecialchars($msg['message']); ?>"
                                            data-date="<?php echo date('d M Y, h:i A', strtotime($msg['created_at'])); ?>"
                                            data-status="<?php echo $msg['status']; ?>"
                                            data-wa="<?php echo htmlspecialchars($waUrl); ?>"
                                            title="View Full Message">
                                        <i class="bi bi-eye"></i> View
                                    </button>

                                    <!-- WhatsApp Direct Reply -->
                                    <?php if (!empty($cleanPhone)): ?>
                                        <a href="<?php echo $waUrl; ?>" target="_blank" class="btn btn-outline-success" title="Reply on WhatsApp">
                                            <i class="bi bi-whatsapp"></i>
                                        </a>
                                    <?php endif; ?>

                                    <!-- Status Update -->
                                    <?php if ($isNew): ?>
                                        <a href="contacts.php?action=mark_read&id=<?php echo $msg['id']; ?>" class="btn btn-outline-info" title="Mark Read">
                                            <i class="bi bi-check2"></i>
                                        </a>
                                    <?php elseif ($msg['status'] !== 'closed'): ?>
                                        <a href="contacts.php?action=mark_closed&id=<?php echo $msg['id']; ?>" class="btn btn-outline-secondary" title="Mark Closed">
                                            <i class="bi bi-check-all"></i>
                                        </a>
                                    <?php endif; ?>

                                    <!-- Delete Button -->
                                    <button type="button" class="btn btn-outline-danger btn-delete-msg" 
                                            data-id="<?php echo $msg['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($msg['name']); ?>"
                                            title="Delete Message">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <div class="py-4">
                                    <i class="bi bi-envelope-paper display-4 text-secondary mb-3 d-block"></i>
                                    <h5 class="fw-bold">No contact enquiries found</h5>
                                    <p class="small mb-0">Messages submitted through the website contact form will appear here in real-time.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ========================================================================== -->
<!-- VIEW MESSAGE MODAL -->
<!-- ========================================================================== -->
<div class="modal fade" id="viewMessageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-primary text-white py-3 px-4 border-0">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-envelope-open-fill me-2"></i> Message Details
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
                    <div>
                        <h4 class="fw-bold text-dark mb-1" id="modalMsgSender">Sender Name</h4>
                        <div class="text-muted small" id="modalMsgDate">Date</div>
                    </div>
                    <div>
                        <span id="modalMsgBadge" class="badge rounded-pill px-3 py-2">STATUS</span>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3">
                            <span class="text-muted small d-block">Phone / WhatsApp:</span>
                            <span class="fw-bold text-dark" id="modalMsgPhone">-</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3">
                            <span class="text-muted small d-block">Email Address:</span>
                            <span class="fw-bold text-dark" id="modalMsgEmail">-</span>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold text-uppercase">Subject / Event Type</label>
                    <div class="p-2 border rounded bg-white fw-semibold" id="modalMsgSubject">Subject</div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold text-uppercase">Full Message Content</label>
                    <div class="p-3 border rounded bg-light" id="modalMsgContent" style="white-space: pre-wrap; line-height: 1.6; min-height: 120px;"></div>
                </div>
            </div>
            <div class="modal-footer bg-light border-0 justify-content-between py-3 px-4">
                <div class="d-flex gap-2">
                    <a href="#" id="modalReplyWaBtn" target="_blank" class="btn btn-success fw-semibold shadow-sm">
                        <i class="bi bi-whatsapp me-1"></i> Reply on WhatsApp
                    </a>
                    <a href="#" id="modalReplyMailBtn" class="btn btn-outline-primary fw-semibold">
                        <i class="bi bi-envelope me-1"></i> Send Email
                    </a>
                </div>
                <div class="d-flex gap-2">
                    <a href="#" id="modalMarkReadBtn" class="btn btn-outline-info fw-semibold">
                        <i class="bi bi-check2 me-1"></i> Mark as Read
                    </a>
                    <a href="#" id="modalMarkClosedBtn" class="btn btn-outline-secondary fw-semibold">
                        <i class="bi bi-check-all me-1"></i> Mark as Closed
                    </a>
                    <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================== -->
<!-- DELETE MESSAGE CONFIRMATION MODAL -->
<!-- ========================================================================== -->
<div class="modal fade" id="deleteMessageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-danger text-white py-3 px-4 border-0">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-trash3-fill me-2"></i> Confirm Message Deletion
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="mb-3">
                    <span class="d-inline-flex align-items-center justify-content-center bg-danger bg-opacity-10 text-danger rounded-circle" style="width: 64px; height: 64px; font-size: 28px;">
                        <i class="bi bi-trash3"></i>
                    </span>
                </div>
                <h5 class="fw-bold text-dark mb-2">Delete message from <span id="delMsgName" class="text-danger"></span>?</h5>
                <p class="text-muted small mb-0">This message inquiry will be permanently deleted from the database. Are you sure you want to proceed?</p>
            </div>
            <div class="modal-footer bg-light border-0 justify-content-center gap-2 py-3 px-4">
                <button type="button" class="btn btn-secondary px-4 fw-semibold" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDeleteMsgBtn" class="btn btn-danger px-4 fw-bold shadow-sm">
                    <i class="bi bi-trash3-fill me-1"></i> Yes, Delete Permanently
                </a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // View Message Modal
    const viewModalEl = document.getElementById('viewMessageModal');
    let viewModalInstance = null;
    if (viewModalEl && window.bootstrap && window.bootstrap.Modal) {
        viewModalInstance = new bootstrap.Modal(viewModalEl);
    }

    document.querySelectorAll('.btn-view-message').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');
            const phone = this.getAttribute('data-phone');
            const email = this.getAttribute('data-email');
            const subject = this.getAttribute('data-subject');
            const message = this.getAttribute('data-message');
            const date = this.getAttribute('data-date');
            const status = this.getAttribute('data-status');
            const wa = this.getAttribute('data-wa');

            document.getElementById('modalMsgSender').textContent = name;
            document.getElementById('modalMsgDate').textContent = date;
            document.getElementById('modalMsgPhone').textContent = phone || 'Not provided';
            document.getElementById('modalMsgEmail').textContent = email || 'Not provided';
            document.getElementById('modalMsgSubject').textContent = subject || 'General Inquiry';
            document.getElementById('modalMsgContent').textContent = message;

            const badgeEl = document.getElementById('modalMsgBadge');
            if (status === 'new' || status === 'unread') {
                badgeEl.className = 'badge bg-danger rounded-pill px-3 py-2';
                badgeEl.textContent = 'NEW';
            } else if (status === 'read') {
                badgeEl.className = 'badge bg-info text-dark rounded-pill px-3 py-2';
                badgeEl.textContent = 'READ';
            } else {
                badgeEl.className = 'badge bg-secondary rounded-pill px-3 py-2';
                badgeEl.textContent = 'CLOSED';
            }

            const waBtn = document.getElementById('modalReplyWaBtn');
            if (wa && phone) {
                waBtn.href = wa;
                waBtn.style.display = 'inline-block';
            } else {
                waBtn.style.display = 'none';
            }

            const mailBtn = document.getElementById('modalReplyMailBtn');
            if (email && email.indexOf('no-email') === -1) {
                mailBtn.href = 'mailto:' + encodeURIComponent(email) + '?subject=' + encodeURIComponent('Re: ' + subject);
                mailBtn.style.display = 'inline-block';
            } else {
                mailBtn.style.display = 'none';
            }

            document.getElementById('modalMarkReadBtn').href = 'contacts.php?action=mark_read&id=' + id;
            document.getElementById('modalMarkClosedBtn').href = 'contacts.php?action=mark_closed&id=' + id;

            if (viewModalInstance) {
                viewModalInstance.show();
            }
        });
    });

    // Delete Modal
    const delModalEl = document.getElementById('deleteMessageModal');
    let delModalInstance = null;
    if (delModalEl && window.bootstrap && window.bootstrap.Modal) {
        delModalInstance = new bootstrap.Modal(delModalEl);
    }

    document.querySelectorAll('.btn-delete-msg').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');

            document.getElementById('delMsgName').textContent = '"' + name + '"';
            document.getElementById('confirmDeleteMsgBtn').href = 'contacts.php?action=delete&id=' + id;

            if (delModalInstance) {
                delModalInstance.show();
            } else if (confirm('Are you sure you want to delete this message from "' + name + '" permanently?')) {
                window.location.href = 'contacts.php?action=delete&id=' + id;
            }
        });
    });
});
</script>

<?php require_once ROOT_PATH . '/views/admin/layouts/footer.php'; ?>


