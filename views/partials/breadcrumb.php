<?php
/**
 * views/partials/breadcrumb.php
 *
 * Reusable breadcrumb navigation component.
 *
 * Expects $breadcrumbs array in format:
 *   [['label' => 'Home', 'url' => '/'], ['label' => 'Booking', 'url' => null]]
 *
 * Usage:
 *   $breadcrumbs = [['label' => 'Home', 'url' => '/'], ['label' => 'Booking']];
 *   include ROOT_PATH . '/views/partials/breadcrumb.php';
 */

if (!isset($breadcrumbs) || empty($breadcrumbs)) {
    return;
}
?>
<nav aria-label="breadcrumb" class="site-breadcrumb">
    <div class="container">
        <ol class="breadcrumb mb-0 py-2">
            <?php foreach ($breadcrumbs as $index => $crumb): ?>
                <?php $isLast = ($index === count($breadcrumbs) - 1); ?>
                <li class="breadcrumb-item <?= $isLast ? 'active' : '' ?>" <?= $isLast ? 'aria-current="page"' : '' ?>>
                    <?php if (!$isLast && !empty($crumb['url'])): ?>
                        <a href="<?= htmlspecialchars($crumb['url']) ?>"><?= htmlspecialchars($crumb['label']) ?></a>
                    <?php else: ?>
                        <?= htmlspecialchars($crumb['label']) ?>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</nav>
