<?php
/**
 * Fix File Ownership and Permissions
 * 
 * Compare working vs non-working files to find the difference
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
$results[] = ['type' => 'info', 'message' => '=== FIX FILE OWNERSHIP ==='];
$results[] = ['type' => 'info', 'message' => 'Started: ' . date('Y-m-d H:i:s')];
$results[] = ['type' => 'info', 'message' => ''];

$storagePath = storage_path('app/public');

// Compare working vs non-working file
$workingFile = $storagePath . '/logo/xeyLzhMPDXHa6OSYDsOerFbyiPOc7EQblAm7X9If.png';
$brokenFile = $storagePath . '/logo/app-logo.png';

$results[] = ['type' => 'info', 'message' => '=== FILE COMPARISON ==='];
$results[] = ['type' => 'info', 'message' => ''];

$files = [
    'WORKING (favicon)' => $workingFile,
    'BROKEN (app logo)' => $brokenFile,
];

foreach ($files as $label => $file) {
    $results[] = ['type' => 'info', 'message' => "--- {$label} ---"];
    $results[] = ['type' => 'info', 'message' => basename($file)];
    
    if (!file_exists($file)) {
        $results[] = ['type' => 'error', 'message' => '✗ File does not exist'];
        $results[] = ['type' => 'info', 'message' => ''];
        continue;
    }
    
    // Get file info
    $stat = stat($file);
    $perms = fileperms($file);
    $permsOctal = substr(sprintf('%o', $perms), -4);
    
    $results[] = ['type' => 'info', 'message' => "Permissions: {$permsOctal}"];
    $results[] = ['type' => 'info', 'message' => "Owner UID: {$stat['uid']}"];
    $results[] = ['type' => 'info', 'message' => "Group GID: {$stat['gid']}"];
    $results[] = ['type' => 'info', 'message' => "Size: " . $stat['size'] . " bytes"];
    $results[] = ['type' => 'info', 'message' => "Modified: " . date('Y-m-d H:i:s', $stat['mtime'])];
    
    // Try to get owner name
    if (function_exists('posix_getpwuid')) {
        $ownerInfo = posix_getpwuid($stat['uid']);
        $groupInfo = posix_getgrgid($stat['gid']);
        $results[] = ['type' => 'info', 'message' => "Owner name: " . ($ownerInfo['name'] ?? 'unknown')];
        $results[] = ['type' => 'info', 'message' => "Group name: " . ($groupInfo['name'] ?? 'unknown')];
    }
    
    $results[] = ['type' => 'info', 'message' => ''];
}

// Try to copy working file properties to broken file
$results[] = ['type' => 'info', 'message' => '=== ATTEMPTING FIX ==='];
$results[] = ['type' => 'info', 'message' => ''];

if (file_exists($workingFile) && file_exists($brokenFile)) {
    $workingStat = stat($workingFile);
    
    // Try to match permissions exactly
    $results[] = ['type' => 'info', 'message' => '1. Matching file permissions...'];
    $workingPerms = fileperms($workingFile) & 0777;
    
    if (@chmod($brokenFile, $workingPerms)) {
        $results[] = ['type' => 'success', 'message' => '   ✓ Permissions copied'];
    } else {
        $results[] = ['type' => 'warning', 'message' => '   ⚠️  Could not change permissions'];
    }
    
    // Try to match ownership (will likely fail without root, but worth trying)
    $results[] = ['type' => 'info', 'message' => '2. Matching file ownership...'];
    
    if (@chown($brokenFile, $workingStat['uid'])) {
        $results[] = ['type' => 'success', 'message' => '   ✓ Owner copied'];
    } else {
        $results[] = ['type' => 'warning', 'message' => '   ⚠️  Could not change owner (requires root)'];
    }
    
    if (@chgrp($brokenFile, $workingStat['gid'])) {
        $results[] = ['type' => 'success', 'message' => '   ✓ Group copied'];
    } else {
        $results[] = ['type' => 'warning', 'message' => '   ⚠️  Could not change group'];
    }
    
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'info', 'message' => '3. Testing HTTP access after fix...'];
    
    sleep(2); // Wait for changes to propagate
    
    $testUrl = asset('storage/logo/app-logo.png');
    $ch = curl_init($testUrl);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode == 200) {
        $results[] = ['type' => 'success', 'message' => "   ✅ SUCCESS! File is now accessible (HTTP 200)"];
    } else {
        $results[] = ['type' => 'error', 'message' => "   ✗ Still blocked (HTTP {$httpCode})"];
    }
}

$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => '=== ALTERNATIVE SOLUTION ==='];
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'warning', 'message' => 'If the fix above didn\'t work, try this:'];
$results[] = ['type' => 'warning', 'message' => ''];
$results[] = ['type' => 'warning', 'message' => '1. Go to Admin Settings page in browser'];
$results[] = ['type' => 'warning', 'message' => '2. Re-upload the app logo using the form'];
$results[] = ['type' => 'warning', 'message' => '3. Files uploaded via browser form have correct permissions'];
$results[] = ['type' => 'warning', 'message' => ''];
$results[] = ['type' => 'warning', 'message' => 'OR contact hosting support about:'];
$results[] = ['type' => 'warning', 'message' => '- ModSecurity blocking new files in /storage/'];
$results[] = ['type' => 'warning', 'message' => '- File ownership/permission requirements'];

$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => '=== PHP PROCESS INFO ==='];
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => 'PHP User: ' . get_current_user()];
$results[] = ['type' => 'info', 'message' => 'PHP UID: ' . getmyuid()];
$results[] = ['type' => 'info', 'message' => 'PHP GID: ' . getmygid()];

if (function_exists('posix_getpwuid')) {
    $processUser = posix_getpwuid(getmyuid());
    $results[] = ['type' => 'info', 'message' => 'Process owner: ' . ($processUser['name'] ?? 'unknown')];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix File Ownership</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            padding: 20px; 
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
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
            border-bottom: 4px solid #f5576c; 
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
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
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
        .results-container::-webkit-scrollbar-thumb { background: #f5576c; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Fix File Ownership</h1>
        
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
