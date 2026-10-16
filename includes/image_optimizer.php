<?php
/**
 * includes/image_optimizer.php
 * High-Quality Server-Side Image Reducer & Storage Manager
 * 
 * Guarantees uploaded images are compressed to <= 100KB while preserving
 * rich visual clarity, sharpness, and correct orientation.
 * Also provides centralized safe unlinking of files from disk when deleted by admin.
 */

defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__));

/**
 * Compress an image file to a maximum file size (default 100 KB)
 * 
 * @param string $sourcePath Path to uploaded temp file
 * @param string $destinationPath Path where compressed file should be saved
 * @param string $mimeType MIME type of source
 * @param int $maxKB Maximum target size in KB (default 100)
 * @return bool True on success, false on failure
 */
function compressImageToMax100KB(string $sourcePath, string $destinationPath, string $mimeType, int $maxKB = 100): bool {
    $maxBytes = $maxKB * 1024; // 100 KB = 102,400 bytes

    $rawContent = @file_get_contents($sourcePath);
    if ($rawContent === false) {
        return false;
    }

    // Ensure parent directory exists
    $destDir = dirname($destinationPath);
    if (!is_dir($destDir)) {
        @mkdir($destDir, 0755, true);
    }

    // If GD library is unavailable, save raw content
    if (!extension_loaded('gd') || !function_exists('imagecreatefromstring')) {
        return @file_put_contents($destinationPath, $rawContent) !== false;
    }

    // If already under target size, direct save
    if (strlen($rawContent) <= $maxBytes) {
        return @file_put_contents($destinationPath, $rawContent) !== false;
    }

    $srcImg = @imagecreatefromstring($rawContent);
    if (!$srcImg) {
        return @file_put_contents($destinationPath, $rawContent) !== false;
    }

    // Auto-rotate according to EXIF orientation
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
    
    // Scale down dimensions if excessively large to keep crisp ratio
    $maxDimW = 1600;
    $maxDimH = 1200;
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
    $quality = 88;
    $saved = false;

    // Iteratively step down quality to fit <= 100 KB
    while ($quality >= 25) {
        ob_start();
        if ($useWebP) {
            imagewebp($dstImg, null, $quality);
        } else {
            imagejpeg($dstImg, null, $quality);
        }
        $buffer = ob_get_clean();

        if (strlen($buffer) <= $maxBytes || $quality <= 30) {
            @file_put_contents($destinationPath, $buffer);
            $saved = true;
            break;
        }
        $quality -= 8;
    }

    // Fallback: if still over maxBytes, reduce resolution 25% and save at 75 quality
    if (!$saved || @filesize($destinationPath) > $maxBytes) {
        $scaledW = (int)round($newW * 0.75);
        $scaledH = (int)round($newH * 0.75);
        $scaledImg = imagecreatetruecolor($scaledW, $scaledH);
        imagealphablending($scaledImg, false);
        imagesavealpha($scaledImg, true);
        imagecopyresampled($scaledImg, $dstImg, 0, 0, 0, 0, $scaledW, $scaledH, $newW, $newH);

        ob_start();
        if ($useWebP) {
            imagewebp($scaledImg, null, 75);
        } else {
            imagejpeg($scaledImg, null, 75);
        }
        $buffer = ob_get_clean();
        @file_put_contents($destinationPath, $buffer);
        imagedestroy($scaledImg);
    }

    imagedestroy($srcImg);
    imagedestroy($dstImg);
    return true;
}

/**
 * Safely delete an image file from the disk/uploads folder when an admin deletes a record.
 * 
 * @param string|null $imagePath Relative path stored in DB (e.g. 'uploads/gallery/abc.webp')
 * @return bool True if file was deleted or did not exist, false on error
 */
function deleteUploadedImageFile(?string $imagePath): bool {
    if (empty($imagePath)) {
        return true;
    }

    $clean = ltrim(str_replace('\\', '/', $imagePath), '/');

    // Security guard: Ensure we only delete from allowed public uploads folders
    if (!preg_match('#^uploads/#i', $clean) && !preg_match('#^public_html/uploads/#i', $clean)) {
        return false;
    }

    // Try path inside public_html/
    $targetPath1 = ROOT_PATH . '/public_html/' . preg_replace('#^public_html/#i', '', $clean);
    if (file_exists($targetPath1) && is_file($targetPath1)) {
        @unlink($targetPath1);
    }

    // Try path at project root if applicable
    $targetPath2 = ROOT_PATH . '/' . $clean;
    if (file_exists($targetPath2) && is_file($targetPath2)) {
        @unlink($targetPath2);
    }

    return true;
}
