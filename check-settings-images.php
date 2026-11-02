<?php
/**
 * Check Settings Page Images
 * 
 * This script checks all image URLs generated in the admin settings page
 * and verifies if they're accessible via HTTP.
 */

// === CONFIGURATION ===
$laravelPath = __DIR__ . '/../trading_app';

if (!file_exists($laravelPath . '/vendor/autoload.php')) {
    $laravelPath = __DIR__;
}

require_once $laravelPath . '/vendor/autoload.php';
$app = require_once $laravelPath . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Setting;

$results = [];
$results[] = ['type' => 'info', 'message' => '=== CHECK SETTINGS PAGE IMAGES ==='];
$results[] = ['type' => 'info', 'message' => 'Started: ' . date('Y-m-d H:i:s')];
$results[] = ['type' => 'info', 'message' => ''];

// Get all settings
$settings = Setting::pluck('value', 'key')->toArray();

$results[] = ['type' => 'info', 'message' => '=== APP CONFIGURATION ==='];
$results[] = ['type' => 'info', 'message' => 'APP_URL: ' . config('app.url')];
$results[] = ['type' => 'info', 'message' => 'APP_ENV: ' . config('app.env')];
$results[] = ['type' => 'info', 'message' => ''];

// Test helper functions
$results[] = ['type' => 'info', 'message' => '=== HELPER FUNCTION TEST ==='];
$results[] = ['type' => 'info', 'message' => ''];

$testPath = 'logo/test.png';
$assetUrl = asset('storage/' . $testPath);
$results[] = ['type' => 'info', 'message' => "asset('storage/{$testPath}') = {$assetUrl}"];
$results[] = ['type' => 'info', 'message' => ''];

// Check images in settings
$imagesToCheck = [];

// 1. App Logo
if (!empty($settings['app_logo'])) {
    $path = $settings['app_logo'];
    $url = asset('storage/' . $path);
    $imagesToCheck[] = [
        'name' => 'App Logo',
        'db_path' => $path,
        'generated_url' => $url,
        'file_path' => storage_path('app/public/' . $path),
    ];
}

// 2. Favicon
if (!empty($settings['favicon'])) {
    $path = $settings['favicon'];
    $url = asset('storage/' . $path);
    $imagesToCheck[] = [
        'name' => 'Favicon',
        'db_path' => $path,
        'generated_url' => $url,
        'file_path' => storage_path('app/public/' . $path),
    ];
}

// 3. Asset Logos (BTC, ETH, SOL, etc.)
$assetKeys = ['btc_logo', 'eth_logo', 'sol_logo', 'bnb_logo', 'xrp_logo', 'xau_logo', 'usdt_logo'];
foreach ($assetKeys as $key) {
    if (!empty($settings[$key])) {
        $path = $settings[$key];
        $url = asset('storage/' . $path);
        $symbol = strtoupper(str_replace('_logo', '', $key));
        $imagesToCheck[] = [
            'name' => "{$symbol} Logo",
            'db_path' => $path,
            'generated_url' => $url,
            'file_path' => storage_path('app/public/' . $path),
        ];
    }
}

if (empty($imagesToCheck)) {
    $results[] = ['type' => 'warning', 'message' => '⚠️  No images configured in settings'];
    $results[] = ['type' => 'info', 'message' => 'Upload some images via admin settings page first'];
} else {
    $results[] = ['type' => 'info', 'message' => '=== IMAGE VERIFICATION ==='];
    $results[] = ['type' => 'info', 'message' => ''];
    
    foreach ($imagesToCheck as $image) {
        $results[] = ['type' => 'info', 'message' => "--- {$image['name']} ---"];
        $results[] = ['type' => 'info', 'message' => "DB path: {$image['db_path']}"];
        $results[] = ['type' => 'info', 'message' => "Generated URL: {$image['generated_url']}"];
        
        // Check if file exists
        if (file_exists($image['file_path'])) {
            $results[] = ['type' => 'success', 'message' => '✓ File EXISTS in storage'];
            
            $perms = fileperms($image['file_path']);
            $permsOctal = substr(sprintf('%o', $perms), -3);
            $results[] = ['type' => 'info', 'message' => "  Permissions: {$permsOctal}"];
            
            $size = filesize($image['file_path']);
            $sizeKB = round($size / 1024, 2);
            $results[] = ['type' => 'info', 'message' => "  Size: {$sizeKB} KB"];
        } else {
            $results[] = ['type' => 'error', 'message' => '✗ File NOT FOUND in storage'];
            $results[] = ['type' => 'info', 'message' => "  Expected at: {$image['file_path']}"];
        }
        
        // Test HTTP access
        $results[] = ['type' => 'info', 'message' => 'Testing HTTP access...'];
        
        $ch = curl_init($image['generated_url']);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // For testing
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $effectiveUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);
        
        if ($httpCode == 200) {
            $results[] = ['type' => 'success', 'message' => "  ✓ HTTP {$httpCode} - Image is ACCESSIBLE"];
        } elseif ($httpCode == 403) {
            $results[] = ['type' => 'error', 'message' => "  ✗ HTTP {$httpCode} - FORBIDDEN"];
            $results[] = ['type' => 'warning', 'message' => "  This image will show broken in browser"];
        } elseif ($httpCode == 404) {
            $results[] = ['type' => 'error', 'message' => "  ✗ HTTP {$httpCode} - NOT FOUND"];
        } else {
            $results[] = ['type' => 'warning', 'message' => "  ⚠️  HTTP {$httpCode} - Unexpected status"];
        }
        
        if ($effectiveUrl !== $image['generated_url']) {
            $results[] = ['type' => 'warning', 'message' => "  Redirected to: {$effectiveUrl}"];
        }
        
        $results[] = ['type' => 'info', 'message' => ''];
    }
}

// Check storage symlink specifically for public_html
$results[] = ['type' => 'info', 'message' => '=== STORAGE SYMLINK CHECK ==='];
$results[] = ['type' => 'info', 'message' => ''];

$publicPath = $laravelPath . '/../public_html';
$symlinkPath = $publicPath . '/storage';
$targetPath = $laravelPath . '/storage/app/public';

$results[] = ['type' => 'info', 'message' => "Public path: {$publicPath}"];
$results[] = ['type' => 'info', 'message' => "Symlink path: {$symlinkPath}"];
$results[] = ['type' => 'info', 'message' => "Target path: {$targetPath}"];
$results[] = ['type' => 'info', 'message' => ''];

if (file_exists($symlinkPath)) {
    $results[] = ['type' => 'success', 'message' => '✓ Symlink exists'];
    
    if (is_link($symlinkPath)) {
        $actualTarget = readlink($symlinkPath);
        $results[] = ['type' => 'info', 'message' => "  Type: Symbolic link"];
        $results[] = ['type' => 'info', 'message' => "  Points to: {$actualTarget}"];
        
        if (realpath($actualTarget) === realpath($targetPath)) {
            $results[] = ['type' => 'success', 'message' => '  ✓ Target is CORRECT'];
        } else {
            $results[] = ['type' => 'error', 'message' => '  ✗ Target is WRONG'];
            $results[] = ['type' => 'warning', 'message' => "  Expected: {$targetPath}"];
            $results[] = ['type' => 'warning', 'message' => "  Actual: {$actualTarget}"];
        }
    } else {
        $results[] = ['type' => 'warning', 'message' => '  Type: Regular directory (not symlink)'];
    }
    
    // Check if we can list contents
    $contents = @scandir($symlinkPath);
    if ($contents !== false) {
        $fileCount = count($contents) - 2; // Exclude . and ..
        $results[] = ['type' => 'success', 'message' => "  ✓ Symlink is READABLE ({$fileCount} items inside)"];
    } else {
        $results[] = ['type' => 'error', 'message' => '  ✗ Symlink is NOT READABLE'];
    }
} else {
    $results[] = ['type' => 'error', 'message' => '✗ Symlink DOES NOT EXIST'];
}

$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => '=== RECOMMENDATIONS ==='];
$results[] = ['type' => 'info', 'message' => ''];

$hasError = false;
foreach ($imagesToCheck as $image) {
    if (!file_exists($image['file_path'])) {
        $hasError = true;
        break;
    }
}

if ($hasError) {
    $results[] = ['type' => 'warning', 'message' => '1. Some image files are missing - Upload them via admin settings'];
}

if (!file_exists($symlinkPath)) {
    $results[] = ['type' => 'warning', 'message' => '2. Storage symlink missing - Run: php artisan storage:link'];
}

if (empty($imagesToCheck)) {
    $results[] = ['type' => 'info', 'message' => 'No images uploaded yet - Try uploading logo/favicon in settings'];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Settings Images</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            padding: 20px; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .container { 
            max-width: 1400px; 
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
            font-size: 32px;
        }
        .results-container {
            max-height: 800px; 
            overflow-y: auto; 
            border: 2px solid #e1e8ed; 
            border-radius: 8px; 
            padding: 20px;
            background: #f8f9fa;
        }
        .result { 
            padding: 10px 14px; 
            margin: 5px 0; 
            border-radius: 6px; 
            border-left: 4px solid; 
            font-size: 13px; 
            font-family: 'Monaco', 'Consolas', monospace;
            white-space: pre-wrap; 
            word-break: break-word;
            line-height: 1.6;
        }
        .success { background: #d4edda; border-color: #28a745; color: #155724; }
        .info { background: #d1ecf1; border-color: #17a2b8; color: #0c5460; }
        .warning { background: #fff3cd; border-color: #ffc107; color: #856404; }
        .error { background: #f8d7da; border-color: #dc3545; color: #721c24; }
        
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
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .results-container::-webkit-scrollbar { width: 10px; }
        .results-container::-webkit-scrollbar-track { background: #e1e8ed; border-radius: 4px; }
        .results-container::-webkit-scrollbar-thumb { background: #667eea; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🖼️ Check Settings Images</h1>
        
        <div class="results-container">
            <?php foreach ($results as $result): ?>
                <div class="result <?= $result['type'] ?>"><?= htmlspecialchars($result['message']) ?></div>
            <?php endforeach; ?>
        </div>
        
        <div class="button-group">
            <a href="javascript:location.reload()" class="btn">
                🔄 Refresh
            </a>
        </div>
    </div>
</body>
</html>
