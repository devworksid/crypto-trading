<?php
/**
 * Fix Storage Permissions
 * 
 * This script fixes file and folder permissions in storage/app/public
 * to resolve 403 Forbidden errors when accessing uploaded images.
 * 
 * Common issue: Files/folders uploaded have wrong permissions (e.g., 600/700)
 * which prevents web server from reading them.
 * 
 * Correct permissions:
 * - Folders: 755 (rwxr-xr-x) - readable and executable by web server
 * - Files: 644 (rw-r--r--) - readable by web server
 */

// === CONFIGURATION ===
$laravelPath = __DIR__ . '/../trading_app';

if (!file_exists($laravelPath . '/vendor/autoload.php')) {
    $laravelPath = __DIR__;
}

$vendorPath = $laravelPath . '/vendor/autoload.php';
$bootstrapPath = $laravelPath . '/bootstrap/app.php';

if (!file_exists($vendorPath)) {
    die("ERROR: Cannot find vendor/autoload.php at: {$vendorPath}");
}

require_once $vendorPath;
$app = require_once $bootstrapPath;
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$results = [];
$results[] = ['type' => 'info', 'message' => '=== FIX STORAGE PERMISSIONS ==='];
$results[] = ['type' => 'info', 'message' => 'Script started: ' . date('Y-m-d H:i:s')];
$results[] = ['type' => 'info', 'message' => ''];

$storagePath = storage_path('app/public');
$results[] = ['type' => 'info', 'message' => "Storage path: {$storagePath}"];
$results[] = ['type' => 'info', 'message' => ''];

// Check if storage path exists
if (!file_exists($storagePath)) {
    $results[] = ['type' => 'error', 'message' => 'ERROR: Storage path does not exist!'];
    $results[] = ['type' => 'error', 'message' => "Path: {$storagePath}"];
    goto display;
}

// Counters
$foldersFixed = 0;
$filesFixed = 0;
$foldersAlreadyOk = 0;
$filesAlreadyOk = 0;
$errors = 0;

// Recursive function to fix permissions
function fixPermissionsRecursive($path, &$results, &$foldersFixed, &$filesFixed, &$foldersAlreadyOk, &$filesAlreadyOk, &$errors, $level = 0) {
    $indent = str_repeat('  ', $level);
    
    if (!file_exists($path)) {
        return;
    }
    
    // Get current permissions
    $currentPerms = fileperms($path);
    $currentPermsOctal = substr(sprintf('%o', $currentPerms), -3);
    
    if (is_dir($path)) {
        // Directory - should be 755
        $targetPerms = 0755;
        $targetPermsOctal = '755';
        
        if ($currentPermsOctal !== $targetPermsOctal) {
            if (@chmod($path, $targetPerms)) {
                $results[] = ['type' => 'success', 'message' => "{$indent}✓ DIR {$currentPermsOctal}→{$targetPermsOctal}: " . basename($path)];
                $foldersFixed++;
            } else {
                $results[] = ['type' => 'error', 'message' => "{$indent}✗ Failed to chmod: " . basename($path)];
                $errors++;
            }
        } else {
            $foldersAlreadyOk++;
        }
        
        // Process directory contents
        $items = @scandir($path);
        if ($items !== false) {
            foreach ($items as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }
                fixPermissionsRecursive($path . '/' . $item, $results, $foldersFixed, $filesFixed, $foldersAlreadyOk, $filesAlreadyOk, $errors, $level + 1);
            }
        }
    } else {
        // File - should be 644
        $targetPerms = 0644;
        $targetPermsOctal = '644';
        
        if ($currentPermsOctal !== $targetPermsOctal) {
            if (@chmod($path, $targetPerms)) {
                $results[] = ['type' => 'success', 'message' => "{$indent}✓ FILE {$currentPermsOctal}→{$targetPermsOctal}: " . basename($path)];
                $filesFixed++;
            } else {
                $results[] = ['type' => 'error', 'message' => "{$indent}✗ Failed to chmod: " . basename($path)];
                $errors++;
            }
        } else {
            $filesAlreadyOk++;
        }
    }
}

// Start fixing permissions
$results[] = ['type' => 'info', 'message' => '=== SCANNING AND FIXING PERMISSIONS ==='];
$results[] = ['type' => 'info', 'message' => ''];

// Check root storage/app/public permissions first
$rootPerms = fileperms($storagePath);
$rootPermsOctal = substr(sprintf('%o', $rootPerms), -3);
$results[] = ['type' => 'info', 'message' => "Root folder current permissions: {$rootPermsOctal}"];

if ($rootPermsOctal !== '755') {
    if (@chmod($storagePath, 0755)) {
        $results[] = ['type' => 'success', 'message' => "✓ Root folder fixed: {$rootPermsOctal} → 755"];
        $foldersFixed++;
    } else {
        $results[] = ['type' => 'error', 'message' => '✗ Failed to fix root folder permissions'];
        $errors++;
    }
} else {
    $results[] = ['type' => 'success', 'message' => '✓ Root folder permissions already correct'];
    $foldersAlreadyOk++;
}

$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => 'Processing subdirectories and files...'];
$results[] = ['type' => 'info', 'message' => '(Only showing files that need fixing)'];
$results[] = ['type' => 'info', 'message' => ''];

// Process all subdirectories
$subdirs = @scandir($storagePath);
if ($subdirs !== false) {
    foreach ($subdirs as $item) {
        if ($item === '.' || $item === '..' || $item === '.gitignore') {
            continue;
        }
        $fullPath = $storagePath . '/' . $item;
        fixPermissionsRecursive($fullPath, $results, $foldersFixed, $filesFixed, $foldersAlreadyOk, $filesAlreadyOk, $errors);
    }
}

// Summary
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => '=== SUMMARY ==='];
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'success', 'message' => "Folders fixed: {$foldersFixed}"];
$results[] = ['type' => 'success', 'message' => "Files fixed: {$filesFixed}"];
$results[] = ['type' => 'info', 'message' => "Folders already OK: {$foldersAlreadyOk}"];
$results[] = ['type' => 'info', 'message' => "Files already OK: {$filesAlreadyOk}"];
if ($errors > 0) {
    $results[] = ['type' => 'error', 'message' => "Errors: {$errors}"];
}
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => 'Script completed: ' . date('Y-m-d H:i:s')];

if ($foldersFixed > 0 || $filesFixed > 0) {
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'success', 'message' => '✅ Permissions fixed! Images should now be accessible.'];
    $results[] = ['type' => 'info', 'message' => 'Please refresh your browser and check if images load correctly.'];
}

if ($errors > 0) {
    $results[] = ['type' => 'warning', 'message' => ''];
    $results[] = ['type' => 'warning', 'message' => "⚠️  {$errors} errors occurred during permission fixing."];
    $results[] = ['type' => 'warning', 'message' => 'You may need to fix these manually via SSH or cPanel File Manager.'];
}

display:
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Storage Permissions</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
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
            margin-bottom: 10px;
            font-size: 32px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .subtitle {
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        .results-container {
            max-height: 700px; 
            overflow-y: auto; 
            border: 2px solid #e1e8ed; 
            border-radius: 8px; 
            padding: 20px;
            background: #f8f9fa;
        }
        .result { 
            padding: 12px 16px; 
            margin: 6px 0; 
            border-radius: 6px; 
            border-left: 4px solid; 
            font-size: 14px; 
            font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', 'Consolas', monospace;
            white-space: pre-wrap; 
            word-break: break-all;
            line-height: 1.5;
        }
        .success { background: #d4edda; border-color: #28a745; color: #155724; }
        .info { background: #d1ecf1; border-color: #17a2b8; color: #0c5460; }
        .warning { background: #fff3cd; border-color: #ffc107; color: #856404; }
        .error { background: #f8d7da; border-color: #dc3545; color: #721c24; }
        
        .summary-box {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            padding: 25px;
            border-radius: 8px;
            margin-top: 30px;
        }
        .summary-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        .stat-card {
            background: rgba(255, 255, 255, 0.2);
            padding: 15px;
            border-radius: 6px;
            backdrop-filter: blur(10px);
        }
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .button-group {
            margin-top: 30px; 
            text-align: center;
            display: flex;
            gap: 15px;
            justify-content: center;
        }
        .btn {
            display: inline-block; 
            padding: 14px 28px; 
            color: white; 
            text-decoration: none; 
            border-radius: 6px; 
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 15px;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .btn-primary {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        .btn-secondary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .results-container::-webkit-scrollbar { width: 10px; }
        .results-container::-webkit-scrollbar-track { background: #e1e8ed; border-radius: 4px; }
        .results-container::-webkit-scrollbar-thumb { background: #f5576c; border-radius: 4px; }
        .results-container::-webkit-scrollbar-thumb:hover { background: #f093fb; }
    </style>
</head>
<body>
    <div class="container">
        <h1>
            <span style="font-size: 28px;">🔐</span>
            Fix Storage Permissions
        </h1>
        
        <p class="subtitle">
            This script fixes file and folder permissions in storage/app/public to resolve <strong>403 Forbidden</strong> errors.<br>
            <strong>Target permissions:</strong> Folders: 755 (drwxr-xr-x) | Files: 644 (-rw-r--r--)
        </p>
        
        <div class="summary-box">
            <h3>📊 Execution Summary</h3>
            <div class="summary-stats">
                <div class="stat-card">
                    <div class="stat-number"><?= $foldersFixed ?></div>
                    <div>Folders Fixed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= $filesFixed ?></div>
                    <div>Files Fixed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= $foldersAlreadyOk ?></div>
                    <div>Folders Already OK</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= $filesAlreadyOk ?></div>
                    <div>Files Already OK</div>
                </div>
            </div>
        </div>
        
        <h2 style="margin-top: 30px; margin-bottom: 15px; color: #34495e;">📝 Detailed Results:</h2>
        <div class="results-container">
            <?php foreach ($results as $result): ?>
                <div class="result <?= $result['type'] ?>"><?= htmlspecialchars($result['message']) ?></div>
            <?php endforeach; ?>
        </div>
        
        <div class="button-group">
            <a href="javascript:location.reload()" class="btn btn-primary">
                🔄 Refresh & Re-run
            </a>
            <a href="javascript:window.close()" class="btn btn-secondary">
                ✓ Close
            </a>
        </div>
    </div>
</body>
</html>
