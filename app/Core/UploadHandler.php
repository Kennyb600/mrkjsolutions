<?php

declare(strict_types=1);

/**
 * Safe image upload handler for client issue screenshots.
 * Validates MIME type using finfo, enforces size limits, and generates random filenames.
 */
class UploadHandler
{
    private const MAX_BYTES = 2097152; // 2 MB

    private const ALLOWED_MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Process an optional uploaded file from $_FILES.
     *
     * Returns ['filename' => ?string, 'error' => ?string].
     */
    public static function handleScreenshot(array $file, string $uploadDir): array
    {
        if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return ['filename' => null, 'error' => null];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['filename' => null, 'error' => 'The screenshot upload failed. Please try a smaller image.'];
        }

        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['filename' => null, 'error' => 'Invalid file upload request.'];
        }

        if ((int) ($file['size'] ?? 0) > self::MAX_BYTES) {
            return ['filename' => null, 'error' => 'Screenshot must not exceed 2 MB.'];
        }

        $mimeType = self::detectImageMimeType($file['tmp_name']);

        if ($mimeType === false || !isset(self::ALLOWED_MIME_TYPES[$mimeType])) {
            return ['filename' => null, 'error' => 'Only JPG, PNG, and WEBP image screenshots are allowed.'];
        }

        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
            return ['filename' => null, 'error' => 'Unable to prepare upload directory.'];
        }

        $extension = self::ALLOWED_MIME_TYPES[$mimeType];
        $safeFilename = bin2hex(random_bytes(16)) . '.' . $extension;
        $destination = rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $safeFilename;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return ['filename' => null, 'error' => 'Failed to save the uploaded screenshot.'];
        }

        return ['filename' => $safeFilename, 'error' => null];
    }

    /**
     * Detect the real image MIME type using finfo if available, or getimagesize() fallback.
     *
     * @return string|false
     */
    private static function detectImageMimeType(string $tmpPath)
    {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? finfo_file($finfo, $tmpPath) : false;
            if ($finfo) {
                finfo_close($finfo);
            }
            return $mime;
        }

        $imageInfo = @getimagesize($tmpPath);
        if ($imageInfo !== false && isset($imageInfo['mime'])) {
            return (string) $imageInfo['mime'];
        }

        return false;
    }

    /**
     * Remove a previously uploaded file if it exists.
     */
    public static function deleteFile(?string $filename, string $uploadDir): void
    {
        if ($filename === null || $filename === '') {
            return;
        }

        $safeName = basename($filename);
        $fullPath = rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $safeName;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}

