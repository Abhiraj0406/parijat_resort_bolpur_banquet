<?php
/**
 * ImageCompressor – High-quality automatic image compression utility.
 *
 * Compresses uploaded JPG, PNG, and WebP images to stay within a target
 * maximum file size (default 100 KB) while preserving visual quality.
 */
class ImageCompressor
{
    public const DEFAULT_MAX_BYTES = 102400; // 100 KB

    /**
     * Validate, compress, and save an uploaded image into $destDir.
     *
     * @param string $sourcePath Temporary uploaded file path.
     * @param string $destDir    Destination directory (created if missing).
     * @param string $baseName   Base filename without extension.
     * @param int    $maxBytes   Maximum output size in bytes (default 100 KB).
     * @return array{success:bool,filename:string,path:string,error:string}
     */
    public static function compressAndSave(
        string $sourcePath,
        string $destDir,
        string $baseName,
        int $maxBytes = self::DEFAULT_MAX_BYTES
    ): array {
        if (!is_file($sourcePath)) {
            return self::fail('Uploaded file could not be read.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = $finfo ? finfo_file($finfo, $sourcePath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($mimeType, $allowedMimes, true)) {
            return self::fail('Invalid file type. Only JPG, PNG, and WebP are allowed.');
        }

        $destDir = rtrim(str_replace('\\', '/', $destDir), '/') . '/';
        if (!is_dir($destDir) && !mkdir($destDir, 0755, true)) {
            return self::fail('Failed to create upload directory.');
        }

        if (!extension_loaded('gd')) {
            return self::saveUncompressedFallback($sourcePath, $destDir, $baseName, $mimeType);
        }

        $srcImg = self::createImageFromMime($sourcePath, $mimeType);
        if (!$srcImg) {
            return self::fail('Failed to process image file.');
        }

        if ($mimeType === 'image/jpeg') {
            $srcImg = self::fixJpegOrientation($srcImg, $sourcePath);
        }

        $useWebp = function_exists('imagewebp');
        $ext = $useWebp ? 'webp' : 'jpg';
        $filename = $baseName . '.' . $ext;
        $destPath = $destDir . $filename;

        $origW = imagesx($srcImg);
        $origH = imagesy($srcImg);

        // Try high quality at full/capped resolution first, then scale down only if needed.
        $maxDims = [1920, 1600, 1280, 1024, 800, 640];
        $saved = false;

        foreach ($maxDims as $index => $maxDim) {
            $qualities = ($index === 0) ? [90, 84, 78, 72, 65] : [82, 74, 66];
            $resized = self::resizeToFit($srcImg, $origW, $origH, $maxDim, !$useWebp);

            foreach ($qualities as $quality) {
                $ok = $useWebp
                    ? imagewebp($resized, $destPath, $quality)
                    : imagejpeg($resized, $destPath, $quality);

                clearstatcache(true, $destPath);
                if ($ok && is_file($destPath) && filesize($destPath) <= $maxBytes) {
                    $saved = true;
                    break;
                }
            }

            if ($resized !== $srcImg) {
                imagedestroy($resized);
            }
            if ($saved) {
                break;
            }
        }

        imagedestroy($srcImg);

        if (!$saved && !is_file($destPath)) {
            return self::fail('Failed to save compressed image.');
        }

        return [
            'success'  => true,
            'filename' => $filename,
            'path'     => $destPath,
            'error'    => '',
        ];
    }

    private static function createImageFromMime(string $path, string $mime)
    {
        switch ($mime) {
            case 'image/jpeg':
                return @imagecreatefromjpeg($path);
            case 'image/png':
                return @imagecreatefrompng($path);
            case 'image/webp':
                return function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false;
            default:
                return false;
        }
    }

    private static function fixJpegOrientation($img, string $path)
    {
        if (!function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($path);
        if (!$exif || empty($exif['Orientation'])) {
            return $img;
        }

        $angle = 0;
        switch ((int)$exif['Orientation']) {
            case 3:
                $angle = 180;
                break;
            case 6:
                $angle = -90;
                break;
            case 8:
                $angle = 90;
                break;
        }

        if ($angle !== 0) {
            $rotated = imagerotate($img, $angle, 0);
            if ($rotated) {
                imagedestroy($img);
                return $rotated;
            }
        }

        return $img;
    }

    private static function resizeToFit($srcImg, int $origW, int $origH, int $maxDim, bool $flattenAlpha)
    {
        $scale = min(1.0, $maxDim / max($origW, $origH));
        $newW = max(1, (int)round($origW * $scale));
        $newH = max(1, (int)round($origH * $scale));

        $dst = imagecreatetruecolor($newW, $newH);
        if ($flattenAlpha) {
            $white = imagecolorallocate($dst, 255, 255, 255);
            imagefill($dst, 0, 0, $white);
        } else {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefilledrectangle($dst, 0, 0, $newW, $newH, $transparent);
        }

        imagecopyresampled($dst, $srcImg, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
        return $dst;
    }

    private static function saveUncompressedFallback(string $sourcePath, string $destDir, string $baseName, string $mimeType): array
    {
        $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $ext = $extMap[$mimeType] ?? 'jpg';
        $filename = $baseName . '.' . $ext;
        $destPath = $destDir . $filename;

        $moved = is_uploaded_file($sourcePath)
            ? move_uploaded_file($sourcePath, $destPath)
            : copy($sourcePath, $destPath);

        if (!$moved) {
            return self::fail('Failed to save uploaded file.');
        }

        return [
            'success'  => true,
            'filename' => $filename,
            'path'     => $destPath,
            'error'    => '',
        ];
    }

    private static function fail(string $message): array
    {
        return [
            'success'  => false,
            'filename' => '',
            'path'     => '',
            'error'    => $message,
        ];
    }
}
