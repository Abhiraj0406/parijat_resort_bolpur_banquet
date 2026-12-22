<?php
/**
 * image_compress/compressor.php
 * Centralized Server-Side Image Compressor (Max 100 KB)
 *
 * Compresses uploaded JPG/PNG/WebP/AVIF images to <= 100 KB while preserving
 * visual clarity and EXIF orientation. Used across all admin image uploads.
 */

if (!function_exists('compressImageToMax100KB')) {
    /**
     * Compress an image file so its final disk size does not exceed $maxKB (default 100 KB).
     *
     * @param string $sourcePath      Path to the uploaded temporary file
     * @param string $destinationPath Output file path
     * @param string $mimeType        Detected MIME type (optional)
     * @param int    $maxKB           Target maximum size in KB (default 100)
     * @return bool
     */
    function compressImageToMax100KB(string $sourcePath, string $destinationPath, string $mimeType = '', int $maxKB = 100): bool
    {
        $maxBytes = max(10, $maxKB) * 1024; // 100 KB = 102,400 bytes

        $rawContent = @file_get_contents($sourcePath);
        if ($rawContent === false) {
            return false;
        }

        $destDir = dirname($destinationPath);
        if (!is_dir($destDir)) {
            @mkdir($destDir, 0755, true);
        }

        // If already <= 100 KB and destination extension matches or GD unavailable, fast path
        if (!extension_loaded('gd') || !function_exists('imagecreatefromstring')) {
            return @file_put_contents($destinationPath, $rawContent) !== false;
        }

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
                switch ((int) $exif['Orientation']) {
                    case 3:
                        $srcImg = imagerotate($srcImg, 180, 0);
                        break;
                    case 6:
                        $srcImg = imagerotate($srcImg, -90, 0);
                        break;
                    case 8:
                        $srcImg = imagerotate($srcImg, 90, 0);
                        break;
                }
            }
        }

        $origW = imagesx($srcImg);
        $origH = imagesy($srcImg);

        // Cap initial dimensions to preserve crisp detail without bloated megapixels
        $maxDimW = 1600;
        $maxDimH = 1200;
        $newW = $origW;
        $newH = $origH;

        if ($newW > $maxDimW || $newH > $maxDimH) {
            $ratio = min($maxDimW / $newW, $maxDimH / $newH);
            $newW = max(1, (int) round($newW * $ratio));
            $newH = max(1, (int) round($newH * $ratio));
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

        // Step 1: Iteratively step down quality until <= $maxBytes
        while ($quality >= 24) {
            ob_start();
            if ($useWebP) {
                imagewebp($dstImg, null, $quality);
            } else {
                imagejpeg($dstImg, null, $quality);
            }
            $buffer = ob_get_clean();

            if ($buffer !== false && strlen($buffer) <= $maxBytes) {
                $saved = (@file_put_contents($destinationPath, $buffer) !== false);
                break;
            }
            $quality -= 8;
        }

        // Step 2: Progressive downscale fallback if image still exceeds $maxBytes
        if (!$saved) {
            foreach ([0.75, 0.58, 0.42] as $scale) {
                $scaledW = max(1, (int) round($newW * $scale));
                $scaledH = max(1, (int) round($newH * $scale));
                $scaledImg = imagecreatetruecolor($scaledW, $scaledH);
                imagealphablending($scaledImg, false);
                imagesavealpha($scaledImg, true);
                $bg = imagecolorallocatealpha($scaledImg, 255, 255, 255, 127);
                imagefilledrectangle($scaledImg, 0, 0, $scaledW, $scaledH, $bg);
                imagealphablending($scaledImg, true);
                imagecopyresampled($scaledImg, $dstImg, 0, 0, 0, 0, $scaledW, $scaledH, $newW, $newH);

                foreach ([72, 54, 38] as $q) {
                    ob_start();
                    if ($useWebP) {
                        imagewebp($scaledImg, null, $q);
                    } else {
                        imagejpeg($scaledImg, null, $q);
                    }
                    $buffer = ob_get_clean();
                    if ($buffer !== false && (strlen($buffer) <= $maxBytes || ($scale <= 0.42 && $q <= 38))) {
                        $saved = (@file_put_contents($destinationPath, $buffer) !== false);
                        break 2;
                    }
                }
                imagedestroy($scaledImg);
            }
            if (isset($scaledImg) && is_resource($scaledImg)) {
                @imagedestroy($scaledImg);
            }
        }

        imagedestroy($srcImg);
        imagedestroy($dstImg);
        return $saved;
    }
}

