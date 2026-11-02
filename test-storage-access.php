<?php
/**
 * Test Storage Access Patterns
 * 
 * Tests different folder locations in storage to find which ones are blocked
 */

// === CONFIGURATION ===
$laravelPath = __DIR__ . '/../trading_app';

if (!file_exists($laravelPath . '/vendor/autoload.php')) {
    $laravelPath = __DIR__;
}

require_once $laravelPath . '/vendor/autoload.php';
$app = require_once $laravelPath . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$results = [];
$results[] = ['type' => 'info', 'message' => '=== TEST STORAGE ACCESS PATTERNS ==='];
$results[] = ['type' => 'info', 'message' => 'Started: ' . date('Y-m-d H:i:s')];
$results[] = ['type' => 'info', 'message' => ''];

$storagePath = storage_path('app/public');

// Create test image (1x1 transparent PNG)
$testImageData = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');

// Test different folder structures
$testLocations = [
    'logo/test-logo.png',
    'images/test-image.png',
    'uploads/test-upload.png',
    'files/test-file.png',
    'assets/test-asset.png',
    'media/test-media.png',
    'test-root.png',
];

$results[] = ['type' => 'info', 'message' => '=== CREATING TEST FILES ==='];
$results[] = ['type' => 'info', 'message' => ''];

$created = [];

foreach ($testLocations as $location) {
    $fullPath = $storagePath . '/' . $location;
    $dir = dirname($fullPath);
    
    // Create directory if needed
    if (!file_exists($dir)) {
        @mkdir($dir, 0755, true);
    }
    
    // Create test file
    if (@file_put_contents($fullPath, $testImageData)) {
        @chmod($fullPath, 0644);
        $created[] = $location;
        $results[] = ['type' => 'success', 'message' => "✓ Created: {$location}"];
    } else {
        $results[] = ['type' => 'error', 'message' => "✗ Failed to create: {$location}"];
    }
}

$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => '=== TESTING HTTP ACCESS ==='];
$results[] = ['type' => 'info', 'message' => ''];

$accessible = [];
$forbidden = [];

foreach ($created as $location) {
    $url = asset('storage/' . $location);
    $results[] = ['type' => 'info', 'message' => "Testing: {$location}"];
    $results[] = ['type' => 'info', 'message' => "  URL: {$url}"];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode == 200) {
        $results[] = ['type' => 'success', 'message' => "  ✓ HTTP {$httpCode} - ACCESSIBLE"];
        $accessible[] = $location;
    } elseif ($httpCode == 403) {
        $results[] = ['type' => 'error', 'message' => "  ✗ HTTP {$httpCode} - FORBIDDEN"];
        $forbidden[] = $location;
    } else {
        $results[] = ['type' => 'warning', 'message' => "  ⚠️  HTTP {$httpCode}"];
    }
    
    $results[] = ['type' => 'info', 'message' => ''];
}

// Check existing files
$results[] = ['type' => 'info', 'message' => '=== CHECKING EXISTING FILES ==='];
$results[] = ['type' => 'info', 'message' => ''];

$existingChecks = [
    'logo/app-logo.png',
    'logo/xeyLzhMPDXHa6OSYDsOerFbyiPOc7EQblAm7X9If.png', // favicon
];

foreach ($existingChecks as $path) {
    $fullPath = $storagePath . '/' . $path;
    if (file_exists($fullPath)) {
        $url = asset('storage/' . $path);
        $results[] = ['type' => 'info', 'message' => "Existing: {$path}"];
        $results[] = ['type' => 'info', 'message' => "  URL: {$url}"];
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode == 200) {
            $results[] = ['type' => 'success', 'message' => "  ✓ HTTP {$httpCode} - ACCESSIBLE"];
        } elseif ($httpCode == 403) {
            $results[] = ['type' => 'error', 'message' => "  ✗ HTTP {$httpCode} - FORBIDDEN"];
        } else {
            $results[] = ['type' => 'warning', 'message' => "  ⚠️  HTTP {$httpCode}"];
        }
        
        $results[] = ['type' => 'info', 'message' => ''];
    }
}

// Check .htaccess in storage
$results[] = ['type' => 'info', 'message' => '=== CHECKING .HTACCESS FILES ==='];
$results[] = ['type' => 'info', 'message' => ''];

$htaccessLocations = [
    $storagePath . '/.htaccess',
    $storagePath . '/logo/.htaccess',
    $laravelPath . '/../public_html/storage/.htaccess',
    $laravelPath . '/../public_html/storage/logo/.htaccess',
];

foreach ($htaccessLocations as $htPath) {
    if (file_exists($htPath)) {
        $results[] = ['type' => 'warning', 'message' => "Found .htaccess: {$htPath}"];
        $content = file_get_contents($htPath);
        $lines = explode("\n", trim($content));
        foreach (array_slice($lines, 0, 15) as $line) {
            if (trim($line)) {
                $results[] = ['type' => 'info', 'message' => "  " . $line];
            }
        }
        $results[] = ['type' => 'info', 'message' => ''];
    }
}

// Summary
$results[] = ['type' => 'info', 'message' => '=== SUMMARY ==='];
$results[] = ['type' => 'info', 'message' => ''];

if (!empty($accessible)) {
    $results[] = ['type' => 'success', 'message' => 'ACCESSIBLE folders:'];
    foreach ($accessible as $loc) {
        $results[] = ['type' => 'success', 'message' => "  ✓ " . dirname($loc)];
    }
    $results[] = ['type' => 'info', 'message' => ''];
}

if (!empty($forbidden)) {
    $results[] = ['type' => 'error', 'message' => 'FORBIDDEN folders:'];
    foreach ($forbidden as $loc) {
        $results[] = ['type' => 'error', 'message' => "  ✗ " . dirname($loc)];
    }
    $results[] = ['type' => 'info', 'message' => ''];
}

$results[] = ['type' => 'info', 'message' => '=== RECOMMENDATIONS ==='];
$results[] = ['type' => 'info', 'message' => ''];

if (!empty($forbidden)) {
    if (in_array('logo/test-logo.png', $forbidden)) {
        $results[] = ['type' => 'warning', 'message' => '⚠️  The "logo/" folder is BLOCKED by server'];
        $results[] = ['type' => 'info', 'message' => ''];
        
        if (!empty($accessible)) {
            $goodFolder = dirname($accessible[0]);
            $results[] = ['type' => 'success', 'message' => "✓ SOLUTION: Use \"{$goodFolder}/\" folder instead"];
            $results[] = ['type' => 'info', 'message' => "  We can move app logo to {$goodFolder}/ and it will work!"];
        }
    }
    
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'warning', 'message' => 'Possible causes:'];
    $results[] = ['type' => 'warning', 'message' => '1. Folder name "logo" is blocked by hosting provider'];
    $results[] = ['type' => 'warning', 'message' => '2. .htaccess rule blocking specific folders'];
    $results[] = ['type' => 'warning', 'message' => '3. ModSecurity WAF rule'];
    $results[] = ['type' => 'warning', 'message' => '4. cPanel/Hosting panel security setting'];
} else {
    $results[] = ['type' => 'success', 'message' => '✓ All test files are accessible!'];
    $results[] = ['type' => 'info', 'message' => 'The issue might be specific to certain file names.'];
}

// Cleanup test files
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => '=== CLEANUP ==='];
$results[] = ['type' => 'info', 'message' => ''];

foreach ($created as $location) {
    $fullPath = $storagePath . '/' . $location;
    if (@unlink($fullPath)) {
        $results[] = ['type' => 'success', 'message' => "✓ Deleted test file: {$location}"];
    }
}

// Try to remove empty test directories
foreach (['images', 'uploads', 'files', 'assets', 'media'] as $dir) {
    $dirPath = $storagePath . '/' . $dir;
    if (file_exists($dirPath) && count(scandir($dirPath)) == 2) {
        @rmdir($dirPath);
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Storage Access</title>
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
        <h1>🧪 Test Storage Access Patterns</h1>
        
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
