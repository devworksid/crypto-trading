<?php
/**
 * Test if Laravel Storage Route Works
 */

$laravelPath = __DIR__ . '/../trading_app';

if (!file_exists($laravelPath . '/artisan')) {
    $laravelPath = __DIR__;
}

require_once $laravelPath . '/vendor/autoload.php';
$app = require_once $laravelPath . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Route;

$results = [];
$results[] = ['type' => 'info', 'message' => '=== TEST STORAGE ROUTE ==='];
$results[] = ['type' => 'info', 'message' => 'Started: ' . date('Y-m-d H:i:s')];
$results[] = ['type' => 'info', 'message' => ''];

// Check if route exists
$results[] = ['type' => 'info', 'message' => '1. Checking if storage route exists...'];
$routes = Route::getRoutes();
$storageRoute = null;

foreach ($routes->getRoutes() as $route) {
    if (strpos($route->uri(), 'storage/{path}') !== false) {
        $storageRoute = $route;
        break;
    }
}

if ($storageRoute) {
    $results[] = ['type' => 'success', 'message' => '   ✓ Storage route found!'];
    $results[] = ['type' => 'info', 'message' => '   URI: ' . $storageRoute->uri()];
    $results[] = ['type' => 'info', 'message' => '   Name: ' . ($storageRoute->getName() ?? 'unnamed')];
} else {
    $results[] = ['type' => 'error', 'message' => '   ✗ Storage route NOT FOUND'];
    $results[] = ['type' => 'warning', 'message' => '   Routes cache might not be cleared'];
}

$results[] = ['type' => 'info', 'message' => ''];

// Test file access
$results[] = ['type' => 'info', 'message' => '2. Testing direct file access...'];
$storagePath = storage_path('app/public');
$results[] = ['type' => 'info', 'message' => "   Storage path: {$storagePath}"];

if (is_dir($storagePath)) {
    $results[] = ['type' => 'success', 'message' => '   ✓ Storage directory exists'];
    $results[] = ['type' => 'info', 'message' => '   Readable: ' . (is_readable($storagePath) ? 'YES' : 'NO')];
} else {
    $results[] = ['type' => 'error', 'message' => '   ✗ Storage directory NOT FOUND'];
}

$results[] = ['type' => 'info', 'message' => ''];

// Test specific file
$testFile = 'logo/xeyLzhMPDXHa6OSYDsOerFbyiPOc7EQblAm7X9If.png';
$testFilePath = $storagePath . '/' . $testFile;

$results[] = ['type' => 'info', 'message' => '3. Testing specific file...'];
$results[] = ['type' => 'info', 'message' => "   File: {$testFile}"];

if (file_exists($testFilePath)) {
    $results[] = ['type' => 'success', 'message' => '   ✓ File exists'];
    $results[] = ['type' => 'info', 'message' => '   Size: ' . filesize($testFilePath) . ' bytes'];
    $results[] = ['type' => 'info', 'message' => '   Readable: ' . (is_readable($testFilePath) ? 'YES' : 'NO')];
    
    $mimeType = mime_content_type($testFilePath);
    $results[] = ['type' => 'info', 'message' => '   MIME: ' . $mimeType];
} else {
    $results[] = ['type' => 'error', 'message' => '   ✗ File NOT FOUND'];
}

$results[] = ['type' => 'info', 'message' => ''];

// Check .htaccess in public
$results[] = ['type' => 'info', 'message' => '4. Checking .htaccess...'];
$htaccessPath = __DIR__ . '/.htaccess';

if (file_exists($htaccessPath)) {
    $results[] = ['type' => 'success', 'message' => '   ✓ .htaccess exists in public_html'];
    
    $htaccessContent = file_get_contents($htaccessPath);
    
    // Check for deny rules
    if (strpos($htaccessContent, 'Deny from all') !== false) {
        $results[] = ['type' => 'warning', 'message' => '   ⚠️  Contains "Deny from all"'];
    }
    
    if (preg_match('/RewriteRule.*storage.*\[F\]/', $htaccessContent)) {
        $results[] = ['type' => 'warning', 'message' => '   ⚠️  Contains rule blocking /storage/'];
    }
    
    if (strpos($htaccessContent, 'mod_rewrite') !== false) {
        $results[] = ['type' => 'info', 'message' => '   ✓ Using mod_rewrite'];
    }
} else {
    $results[] = ['type' => 'warning', 'message' => '   ⚠️  No .htaccess in public_html'];
}

$results[] = ['type' => 'info', 'message' => ''];

// Test URLs
$results[] = ['type' => 'info', 'message' => '5. Test these URLs in browser:'];
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => '   Direct via script:'];
$results[] = ['type' => 'info', 'message' => '   https://indaxtc.com/test-direct-image.php?file=' . $testFile];
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => '   Via Laravel route:'];
$results[] = ['type' => 'info', 'message' => '   https://indaxtc.com/storage/' . $testFile];
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => '   Via symlink (old way):'];
$results[] = ['type' => 'info', 'message' => '   https://indaxtc.com/storage/' . $testFile];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Storage Route</title>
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
        .warning { background: #fff3cd; border-color: #ffc107; color: #856404; }
        .error { background: #f8d7da; border-color: #dc3545; color: #721c24; }
        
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
            margin: 10px 0;
            padding: 10px;
            background: white;
            border-radius: 4px;
        }
        .test-image img {
            max-width: 200px;
            border: 2px solid #e1e8ed;
            border-radius: 4px;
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
        <h1>🔍 Test Storage Route</h1>
        
        <?php foreach ($results as $result): ?>
            <div class="result <?= $result['type'] ?>"><?= htmlspecialchars($result['message']) ?></div>
        <?php endforeach; ?>
        
        <div class="test-section">
            <h2>🖼️ Visual Test</h2>
            <p style="margin-bottom: 15px; color: #7f8c8d;">If images below show, the route works:</p>
            
            <div class="test-image">
                <strong>Via Laravel Route:</strong><br>
                <img src="/storage/<?= $testFile ?>" alt="Test via Laravel route" onerror="this.src=''; this.alt='❌ Failed to load'">
            </div>
            
            <div class="test-image">
                <strong>Via Direct Script:</strong><br>
                <img src="/test-direct-image.php?file=<?= $testFile ?>" alt="Test via direct script" onerror="this.src=''; this.alt='❌ Failed to load'">
            </div>
        </div>
        
        <div class="button-group">
            <a href="javascript:location.reload()" class="btn">🔄 Refresh</a>
            <a href="clear-cache.php" class="btn" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">🧹 Clear Cache</a>
        </div>
    </div>
</body>
</html>
