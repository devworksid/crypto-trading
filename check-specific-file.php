<?php
/**
 * Check Specific File
 */

// Get file from query string
$file = $_GET['file'] ?? 'logo/pXyIyv9SB1vSbsCOCbkd0rPFXzHdG9GeJ5Sktt8j.png';

$laravelPath = __DIR__ . '/../trading_app';
$storagePath = $laravelPath . '/storage/app/public/' . $file;

$results = [];
$results[] = ['type' => 'info', 'message' => '=== CHECK FILE: ' . $file . ' ==='];
$results[] = ['type' => 'info', 'message' => ''];

$results[] = ['type' => 'info', 'message' => 'Full path:'];
$results[] = ['type' => 'info', 'message' => $storagePath];
$results[] = ['type' => 'info', 'message' => ''];

if (file_exists($storagePath)) {
    $results[] = ['type' => 'success', 'message' => '✓ FILE EXISTS'];
    $results[] = ['type' => 'info', 'message' => 'Size: ' . filesize($storagePath) . ' bytes'];
    $results[] = ['type' => 'info', 'message' => 'Permissions: ' . substr(sprintf('%o', fileperms($storagePath)), -4)];
    $results[] = ['type' => 'info', 'message' => 'Readable: ' . (is_readable($storagePath) ? 'YES' : 'NO')];
    
    if (filesize($storagePath) == 0) {
        $results[] = ['type' => 'warning', 'message' => ''];
        $results[] = ['type' => 'warning', 'message' => '⚠️  FILE IS EMPTY (0 bytes)'];
        $results[] = ['type' => 'warning', 'message' => 'This file was not uploaded correctly'];
    }
    
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'info', 'message' => 'Test URLs:'];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'info', 'message' => 'Via Laravel route:'];
    $results[] = ['type' => 'info', 'message' => 'https://indaxtc.com/storage/' . $file];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'info', 'message' => 'Via direct script:'];
    $results[] = ['type' => 'info', 'message' => 'https://indaxtc.com/test-direct-image.php?file=' . $file];
    
} else {
    $results[] = ['type' => 'error', 'message' => '✗ FILE NOT FOUND'];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'warning', 'message' => 'This file is referenced in database but does not exist in storage.'];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'warning', 'message' => 'Solutions:'];
    $results[] = ['type' => 'info', 'message' => '1. Re-upload via Admin Settings'];
    $results[] = ['type' => 'info', 'message' => '2. Copy from backup to:'];
    $results[] = ['type' => 'info', 'message' => '   ' . $storagePath];
    $results[] = ['type' => 'info', 'message' => '3. Update database to use existing file'];
    
    // Check what files exist in logo folder
    $logoPath = $laravelPath . '/storage/app/public/logo';
    if (is_dir($logoPath)) {
        $files = scandir($logoPath);
        $files = array_filter($files, function($f) use ($logoPath) {
            return is_file($logoPath . '/' . $f) && filesize($logoPath . '/' . $f) > 0;
        });
        
        if (!empty($files)) {
            $results[] = ['type' => 'info', 'message' => ''];
            $results[] = ['type' => 'info', 'message' => 'Files available in logo/ folder:'];
            foreach ($files as $f) {
                $size = filesize($logoPath . '/' . $f);
                $results[] = ['type' => 'success', 'message' => "  ✓ {$f} (" . number_format($size) . " bytes)"];
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Specific File</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            padding: 20px; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .container { 
            max-width: 1000px; 
            margin: 0 auto; 
            background: white; 
            padding: 40px; 
            border-radius: 12px; 
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 { 
            color: #2c3e50; 
            border-bottom: 4px solid #667eea; 
            padding-bottom: 15px;
            margin-bottom: 30px;
            font-size: 28px;
        }
        .result { 
            padding: 12px 16px; 
            margin: 8px 0; 
            border-radius: 6px; 
            border-left: 4px solid; 
            font-size: 13px; 
            font-family: 'Monaco', 'Consolas', monospace;
            line-height: 1.6;
            white-space: pre-wrap;
            word-break: break-all;
        }
        .success { background: #d4edda; border-color: #28a745; color: #155724; }
        .info { background: #d1ecf1; border-color: #17a2b8; color: #0c5460; }
        .warning { background: #fff3cd; border-color: #ffc107; color: #856404; font-weight: 500; }
        .error { background: #f8d7da; border-color: #dc3545; color: #721c24; font-weight: 500; }
        
        .test-section {
            margin-top: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .test-section h2 {
            margin-bottom: 15px;
            color: #2c3e50;
        }
        .test-image {
            margin: 15px 0;
            padding: 15px;
            background: white;
            border-radius: 4px;
        }
        .test-image img {
            max-width: 200px;
            border: 2px solid #e1e8ed;
            border-radius: 4px;
            margin-top: 10px;
        }
        
        .button-group {
            margin-top: 30px; 
            text-align: center;
        }
        .btn {
            display: inline-block; 
            padding: 14px 28px; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white; 
            text-decoration: none; 
            border-radius: 6px; 
            font-weight: 600;
            transition: all 0.3s ease;
            margin: 5px;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Check Specific File</h1>
        
        <?php foreach ($results as $result): ?>
            <div class="result <?= $result['type'] ?>"><?= htmlspecialchars($result['message']) ?></div>
        <?php endforeach; ?>
        
        <?php if (file_exists($storagePath) && filesize($storagePath) > 0): ?>
            <div class="test-section">
                <h2>🖼️ Visual Test</h2>
                
                <div class="test-image">
                    <strong>Via Laravel Route (/storage/...):</strong><br>
                    <small>Should work - route is configured</small>
                    <br>
                    <img src="/storage/<?= htmlspecialchars($file) ?>?v=<?= time() ?>" 
                         alt="Test Laravel route" 
                         onerror="this.src=''; this.alt='❌ Failed: ' + this.src">
                </div>
                
                <div class="test-image">
                    <strong>Via Direct Script (test-direct-image.php):</strong><br>
                    <small>Should work - bypasses .htaccess</small>
                    <br>
                    <img src="/test-direct-image.php?file=<?= htmlspecialchars($file) ?>&v=<?= time() ?>" 
                         alt="Test direct script" 
                         onerror="this.src=''; this.alt='❌ Failed: ' + this.src">
                </div>
            </div>
        <?php endif; ?>
        
        <div class="button-group">
            <a href="javascript:location.reload()" class="btn">🔄 Refresh</a>
            <a href="list-storage-files.php" class="btn" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">📂 List All Files</a>
        </div>
    </div>
</body>
</html>
