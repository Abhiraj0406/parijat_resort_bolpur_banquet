<?php
/**
 * views/partials/flash.php
 *
 * Reusable flash message component.
 * Reads from $_SESSION['flash'] and outputs Bootstrap-compatible alert HTML.
 * Auto-dismisses after 5 seconds via inline JS.
 *
 * Usage: <?php include ROOT_PATH . '/views/partials/flash.php'; ?>
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['flash'])): ?>
    <?php foreach ($_SESSION['flash'] as $type => $messages): ?>
        <?php
        // Map internal type to Bootstrap alert class
        $alertClass = match ($type) {
            'success' => 'alert-success',
            'error'   => 'alert-danger',
            'warning' => 'alert-warning',
            'info'    => 'alert-info',
            default   => 'alert-secondary',
        };
        ?>
        <?php foreach ((array) $messages as $message): ?>
        <div class="alert <?= $alertClass ?> alert-dismissible fade show" role="alert" id="flash-msg-<?= uniqid() ?>">
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endforeach; ?>
    <?php endforeach; ?>

    <script>
        // Auto-dismiss flash messages after 5 seconds
        document.addEventListener('DOMContentLoaded', function () {
            setTimeout(function () {
                document.querySelectorAll('.alert.fade.show').forEach(function (el) {
                    el.classList.remove('show');
                    setTimeout(function () { el.remove(); }, 300);
                });
            }, 5000);
        });
    </script>
<?php endif;

// Clear flash messages after rendering
unset($_SESSION['flash']);
?>
