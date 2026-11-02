<?php
/**
 * Diagnose Storage Issues
 * 
 * Comprehensive diagnostic script to identify why images return 403/404 errors.
 * Checks:
 * - Symlink existence and correctness
 * - File existence in actual storage location
 * - File permissions
 * - Web server access via HTTP request
 */

// === CONFIGURATION ===
$laravelPath = __DIR__ . '/../trading_app';

if (!file_exists($laravelPath . '/vendor/autoload.php')) {
    $laravelPath = __DIR__;
}

require_once $laravelPath . '/vendor/autoload.php';
$app = require_once $laravelPath . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Deposit;

$results = [];
$results[] = ['type' => 'info', 'message' => '=== STORAGE DIAGNOSTIC TOOL ==='];
$results[] = ['type' => 'info', 'message' => 'Started: ' . date('Y-m-d H:i:s')];
$results[] = ['type' => 'info', 'message' => ''];

// === 1. CHECK PATHS ===
$results[] = ['type' => 'info', 'message' => '=== 1. PATH CONFIGURATION ==='];
$results[] = ['type' => 'info', 'message' => ''];

$publicPath = $laravelPath . '/../public_html';
$storagePath = $laravelPath . '/storage/app/public';
$symlinkPath = $publicPath . '/storage';

$results[] = ['type' => 'info', 'message' => "Laravel app path: {$laravelPath}"];
$results[] = ['type' => 'info', 'message' => "Public web root: {$publicPath}"];
$results[] = ['type' => 'info', 'message' => "Storage actual: {$storagePath}"];
$results[] = ['type' => 'info', 'message' => "Symlink location: {$symlinkPath}"];
$results[] = ['type' => 'info', 'message' => ''];

// === 2. CHECK SYMLINK ===
$results[] = ['type' => 'info', 'message' => '=== 2. SYMLINK CHECK ==='];
$results[] = ['type' => 'info', 'message' => ''];

if (!file_exists($symlinkPath)) {
    $results[] = ['type' => 'error', 'message' => '✗ Symlink DOES NOT EXIST!'];
    $results[] = ['type' => 'warning', 'message' => "Expected at: {$symlinkPath}"];
    $results[] = ['type' => 'warning', 'message' => 'Run: php artisan storage:link'];
} else {
    $results[] = ['type' => 'success', 'message' => '✓ Symlink exists'];
    
    if (is_link($symlinkPath)) {
        $target = readlink($symlinkPath);
        $results[] = ['type' => 'info', 'message' => "  Type: Symbolic link"];
        $results[] = ['type' => 'info', 'message' => "  Points to: {$target}"];
        
        // Check if target is correct
        $expectedTarget = $storagePath;
        if ($target === $expectedTarget || realpath($target) === realpath($expectedTarget)) {
            $results[] = ['type' => 'success', 'message' => "  ✓ Target is CORRECT"];
        } else {
            $results[] = ['type' => 'error', 'message' => "  ✗ Target is WRONG!"];
            $results[] = ['type' => 'warning', 'message' => "  Expected: {$expectedTarget}"];
            $results[] = ['type' => 'warning', 'message' => "  Actual: {$target}"];
        }
        
        // Check if target exists
        if (file_exists($target)) {
            $results[] = ['type' => 'success', 'message' => "  ✓ Target directory exists"];
        } else {
            $results[] = ['type' => 'error', 'message' => "  ✗ Target directory NOT FOUND!"];
        }
    } else {
        $results[] = ['type' => 'warning', 'message' => "  Type: Regular directory (not a symlink)"];
        $results[] = ['type' => 'warning', 'message' => "  This might work but symlink is recommended"];
    }
}

$results[] = ['type' => 'info', 'message' => ''];

// === 3. TEST ACTUAL FILES ===
$results[] = ['type' => 'info', 'message' => '=== 3. FILE EXISTENCE TEST ==='];
$results[] = ['type' => 'info', 'message' => ''];

// Get a few deposit records to test
$deposits = Deposit::whereNotNull('proof_image')->take(5)->get();

if ($deposits->isEmpty()) {
    $results[] = ['type' => 'warning', 'message' => 'No deposits with images found in database'];
} else {
    foreach ($deposits as $deposit) {
        $results[] = ['type' => 'info', 'message' => "--- Deposit #{$deposit->id} ---"];
        $results[] = ['type' => 'info', 'message' => "DB path: {$deposit->proof_image}"];
        
        // Check in actual storage
        $actualPath = $storagePath . '/' . $deposit->proof_image;
        $results[] = ['type' => 'info', 'message' => "Actual path: {$actualPath}"];
        
        if (file_exists($actualPath)) {
            $results[] = ['type' => 'success', 'message' => "✓ File EXISTS in storage"];
            
            // Check permissions
            $perms = fileperms($actualPath);
            $permsOctal = substr(sprintf('%o', $perms), -3);
            $results[] = ['type' => 'info', 'message' => "  Permissions: {$permsOctal}"];
            
            // Check file size
            $size = filesize($actualPath);
            $sizeKB = round($size / 1024, 2);
            $results[] = ['type' => 'info', 'message' => "  Size: {$sizeKB} KB"];
            
            // Check if readable
            if (is_readable($actualPath)) {
                $results[] = ['type' => 'success', 'message' => "  ✓ File is READABLE"];
            } else {
                $results[] = ['type' => 'error', 'message' => "  ✗ File is NOT READABLE"];
            }
        } else {
            $results[] = ['type' => 'error', 'message' => "✗ File NOT FOUND in storage"];
        }
        
        // Check via symlink
        $symlinkFilePath = $symlinkPath . '/' . $deposit->proof_image;
        $results[] = ['type' => 'info', 'message' => "Symlink path: {$symlinkFilePath}"];
        
        if (file_exists($symlinkFilePath)) {
            $results[] = ['type' => 'success', 'message' => "✓ File accessible via SYMLINK"];
            
            if (is_readable($symlinkFilePath)) {
                $results[] = ['type' => 'success', 'message' => "  ✓ File is READABLE via symlink"];
            } else {
                $results[] = ['type' => 'error', 'message' => "  ✗ File is NOT READABLE via symlink"];
            }
        } else {
            $results[] = ['type' => 'error', 'message' => "✗ File NOT accessible via symlink"];
        }
        
        // Generate expected URL
        $expectedUrl = "https://indaxtc.com/storage/{$deposit->proof_image}";
        $results[] = ['type' => 'info', 'message' => "Expected URL: {$expectedUrl}"];
        
        // Test HTTP access
        $results[] = ['type' => 'info', 'message' => "Testing HTTP access..."];
        $ch = curl_init($expectedUrl);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode == 200) {
            $results[] = ['type' => 'success', 'message' => "  ✓ HTTP {$httpCode} - File is ACCESSIBLE via web"];
        } elseif ($httpCode == 403) {
            $results[] = ['type' => 'error', 'message' => "  ✗ HTTP {$httpCode} - FORBIDDEN (permission issue)"];
        } elseif ($httpCode == 404) {
            $results[] = ['type' => 'error', 'message' => "  ✗ HTTP {$httpCode} - NOT FOUND"];
        } else {
            $results[] = ['type' => 'warning', 'message' => "  ⚠ HTTP {$httpCode} - Unexpected status"];
        }
        
        $results[] = ['type' => 'info', 'message' => ''];
    }
}

// === 4. CHECK .htaccess ===
$results[] = ['type' => 'info', 'message' => '=== 4. .HTACCESS CHECK ==='];
$results[] = ['type' => 'info', 'message' => ''];

$htaccessPath = $publicPath . '/.htaccess';
if (file_exists($htaccessPath)) {
    $results[] = ['type' => 'success', 'message' => '✓ .htaccess exists in public_html'];
    
    $htaccessContent = file_get_contents($htaccessPath);
    
    // Check for deny rules that might block storage
    if (preg_match('/Deny.*storage/i', $htaccessContent)) {
        $results[] = ['type' => 'error', 'message' => '✗ .htaccess contains DENY rules for storage!'];
        $results[] = ['type' => 'warning', 'message' => '  This might be blocking access to images'];
    } else {
        $results[] = ['type' => 'success', 'message' => '✓ No blocking rules found for storage'];
    }
} else {
    $results[] = ['type' => 'warning', 'message' => '⚠ .htaccess not found in public_html'];
}

$storageHtaccess = $symlinkPath . '/.htaccess';
if (file_exists($storageHtaccess)) {
    $results[] = ['type' => 'info', 'message' => '.htaccess exists in storage symlink'];
    
    $content = file_get_contents($storageHtaccess);
    if (strpos($content, 'Deny') !== false) {
        $results[] = ['type' => 'error', 'message' => '✗ storage/.htaccess contains DENY rules!'];
        $results[] = ['type' => 'warning', 'message' => '  Content:'];
        $lines = explode("\n", $content);
        foreach (array_slice($lines, 0, 10) as $line) {
            $results[] = ['type' => 'warning', 'message' => '  ' . $line];
        }
    }
}

$results[] = ['type' => 'info', 'message' => ''];

// === 5. SERVER INFO ===
$results[] = ['type' => 'info', 'message' => '=== 5. SERVER INFORMATION ==='];
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => 'PHP User: ' . get_current_user()];
$results[] = ['type' => 'info', 'message' => 'PHP Version: ' . phpversion()];
$results[] = ['type' => 'info', 'message' => 'Server Software: ' . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown')];
$results[] = ['type' => 'info', 'message' => ''];

// === RECOMMENDATIONS ===
$results[] = ['type' => 'info', 'message' => '=== RECOMMENDATIONS ==='];
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => 'Based on the diagnostic above:'];
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'warning', 'message' => '1. If symlink is missing or wrong → Run: php artisan storage:link'];
$results[] = ['type' => 'warning', 'message' => '2. If files not found in storage → Upload missing files'];
$results[] = ['type' => 'warning', 'message' => '3. If HTTP 403 persists → Check .htaccess or server config'];
$results[] = ['type' => 'warning', 'message' => '4. If all checks pass but still 403 → Contact hosting support'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Storage Diagnostic</title>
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
            word-break: break-all;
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
        <h1>🔍 Storage Diagnostic Tool</h1>
        
        <div class="results-container">
            <?php foreach ($results as $result): ?>
                <div class="result <?= $result['type'] ?>"><?= htmlspecialchars($result['message']) ?></div>
            <?php endforeach; ?>
        </div>
        
        <div class="button-group">
            <a href="javascript:location.reload()" class="btn">
                🔄 Refresh & Re-run
            </a>
        </div>
    </div>
</body>
</html>
