<?php

/**
 * includes/image_optimizer.php
 * Centralized Image Compression Loader & Storage Manager
 *
 * Delegates <= 100 KB compression to image_compress/compressor.php and provides
 * safe file deletion for admin media management.
 */

defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__));

require_once ROOT_PATH . '/image_compress/compressor.php';

/**
 * Safely delete an image file from the disk/uploads folder when an admin deletes a record.
 *
 * @param string|null $imagePath Relative path stored in DB (e.g. 'uploads/gallery/abc.webp')
 * @return bool True if file was deleted or did not exist, false on error
 */
function deleteUploadedImageFile(?string $imagePath): bool
{
    if (empty($imagePath)) {
        return true;
    }

    $clean = ltrim(str_replace('\\', '/', $imagePath), '/');

    // Security guard: Ensure we only delete from allowed public uploads folders
    if (!preg_match('#^uploads/#i', $clean)) {
        return false;
    }

    // Delete file at project root uploads directory
    $targetPath = ROOT_PATH . '/' . $clean;
    if (file_exists($targetPath) && is_file($targetPath)) {
        @unlink($targetPath);
    }

    return true;
}
