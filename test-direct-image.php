<?php
/**
 * Test: Serve image directly (bypass storage symlink)
 */

// Path to actual storage
$storagePath = __DIR__ . '/../trading_app/storage/app/public';

// Get requested file from query string
// Usage: test-direct-image.php?file=logo/filename.png
$requestedFile = $_GET['file'] ?? '';

if (empty($requestedFile)) {
    die('Usage: ?file=logo/filename.png');
}

// Sanitize path (prevent directory traversal)
$requestedFile = str_replace(['..', '\\'], '', $requestedFile);
$fullPath = $storagePath . '/' . $requestedFile;

// Check if file exists
if (!file_exists($fullPath)) {
    header('HTTP/1.1 404 Not Found');
    die('File not found: ' . htmlspecialchars($requestedFile));
}

// Get file info
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $fullPath);
finfo_close($finfo);

// Set headers
header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($fullPath));
header('Cache-Control: public, max-age=31536000');

// Output file
readfile($fullPath);
exit;
