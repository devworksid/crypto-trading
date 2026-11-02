<?php
/**
 * Check Storage Symlink Status
 * Simple diagnostic to see what's wrong
 */

$results = [];
$results[] = ['type' => 'info', 'message' => '=== CHECK STORAGE SYMLINK ==='];
$results[] = ['type' => 'info', 'message' => 'Started: ' . date('Y-m-d H:i:s')];
$results[] = ['type' => 'info', 'message' => ''];

// Try to find Laravel path
$possiblePaths = [
    __DIR__ . '/../trading_app',
    __DIR__ . '/../../trading_app',
    __DIR__ . '/../laravel',
    __DIR__,
];

$laravelPath = null;
foreach ($possiblePaths as $path) {
    if (file_exists($path . '/artisan')) {
        $laravelPath = realpath($path);
        break;
    }
}

if (!$laravelPath) {
    $results[] = ['type' => 'error', 'message' => '✗ Cannot find Laravel installation'];
    $results[] = ['type' => 'info', 'message' => '  Searched in:'];
    foreach ($possiblePaths as $path) {
        $results[] = ['type' => 'info', 'message' => "  - {$path}"];
    }
    goto display;
}

$results[] = ['type' => 'success', 'message' => "✓ Laravel found at: {$laravelPath}"];
$results[] = ['type' => 'info', 'message' => ''];

// Paths
$publicPath = __DIR__;
$symlinkPath = $publicPath . '/storage';
$targetPath = $laravelPath . '/storage/app/public';

$results[] = ['type' => 'info', 'message' => 'Paths:'];
$results[] = ['type' => 'info', 'message' => "  Public:  {$publicPath}"];
$results[] = ['type' => 'info', 'message' => "  Symlink: {$symlinkPath}"];
$results[] = ['type' => 'info', 'message' => "  Target:  {$targetPath}"];
$results[] = ['type' => 'info', 'message' => ''];

// Check symlink
$results[] = ['type' => 'info', 'message' => '=== SYMLINK STATUS ==='];
$results[] = ['type' => 'info', 'message' => ''];

if (!file_exists($symlinkPath)) {
    $results[] = ['type' => 'error', 'message' => '✗ /storage does NOT exist'];
    $results[] = ['type' => 'warning', 'message' => ''];
    $results[] = ['type' => 'warning', 'message' => '⚠️  SOLUTION: Create symlink manually'];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'info', 'message' => 'Via SSH, run:'];
    $results[] = ['type' => 'info', 'message' => "ln -s {$targetPath} {$symlinkPath}"];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'info', 'message' => 'OR via cPanel File Manager:'];
    $results[] = ['type' => 'info', 'message' => '1. Login to cPanel → File Manager'];
    $results[] = ['type' => 'info', 'message' => '2. Go to public_html/'];
    $results[] = ['type' => 'info', 'message' => '3. Click "Create" → "Symbolic Link"'];
    $results[] = ['type' => 'info', 'message' => "4. Link To: {$targetPath}"];
    $results[] = ['type' => 'info', 'message' => "5. Link Name: storage"];
} elseif (is_link($symlinkPath)) {
    $currentTarget = readlink($symlinkPath);
    $results[] = ['type' => 'success', 'message' => '✓ Exists as SYMBOLIC LINK'];
    $results[] = ['type' => 'info', 'message' => "  Points to: {$currentTarget}"];
    
    if (realpath($currentTarget) === realpath($targetPath)) {
        $results[] = ['type' => 'success', 'message' => '  ✓ Target is CORRECT'];
        $results[] = ['type' => 'success', 'message' => ''];
        $results[] = ['type' => 'success', 'message' => '✅ Symlink is OK!'];
        $results[] = ['type' => 'info', 'message' => ''];
        $results[] = ['type' => 'warning', 'message' => 'If images still 403, issue is SERVER SECURITY:'];
        $results[] = ['type' => 'warning', 'message' => ''];
        $results[] = ['type' => 'warning', 'message' => '📧 Contact Hostinger Support:'];
        $results[] = ['type' => 'info', 'message' => ''];
        $results[] = ['type' => 'info', 'message' => 'Subject: HTTP 403 on /storage/ files'];
        $results[] = ['type' => 'info', 'message' => ''];
        $results[] = ['type' => 'info', 'message' => 'Message:'];
        $results[] = ['type' => 'info', 'message' => 'Files in /storage/ path return HTTP 403 Forbidden.'];
        $results[] = ['type' => 'info', 'message' => 'The symlink is correct and file permissions are 644.'];
        $results[] = ['type' => 'info', 'message' => 'Please check if ModSecurity or WAF is blocking this path.'];
        $results[] = ['type' => 'info', 'message' => ''];
        $results[] = ['type' => 'info', 'message' => 'Example:'];
        $results[] = ['type' => 'info', 'message' => 'https://indaxtc.com/storage/logo/vNxUHPRg2y6cmxYEl80g0cPxmEnXHqabcYadmxUS.png'];
        $results[] = ['type' => 'info', 'message' => 'Returns: HTTP 403 Forbidden'];
    } else {
        $results[] = ['type' => 'error', 'message' => '  ✗ Target is WRONG'];
        $results[] = ['type' => 'info', 'message' => "  Expected: {$targetPath}"];
        $results[] = ['type' => 'warning', 'message' => ''];
        $results[] = ['type' => 'warning', 'message' => '⚠️  SOLUTION: Delete and recreate symlink'];
        $results[] = ['type' => 'info', 'message' => ''];
        $results[] = ['type' => 'info', 'message' => 'Via SSH, run:'];
        $results[] = ['type' => 'info', 'message' => "rm {$symlinkPath}"];
        $results[] = ['type' => 'info', 'message' => "ln -s {$targetPath} {$symlinkPath}"];
    }
} else {
    // It's a regular directory
    $results[] = ['type' => 'error', 'message' => '✗ Exists as REGULAR DIRECTORY (not symlink!)'];
    $results[] = ['type' => 'warning', 'message' => ''];
    $results[] = ['type' => 'warning', 'message' => '⚠️  THIS IS THE PROBLEM!'];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'warning', 'message' => 'SOLUTION: Delete directory and create symlink'];
    $results[] = ['type' => 'info', 'message' => ''];
    
    // Check if directory is empty or has files
    $contents = @scandir($symlinkPath);
    $itemCount = $contents ? (count($contents) - 2) : 0; // -2 for . and ..
    
    $results[] = ['type' => 'info', 'message' => "Directory contains: {$itemCount} items"];
    $results[] = ['type' => 'info', 'message' => ''];
    
    if ($itemCount > 0) {
        $results[] = ['type' => 'warning', 'message' => '⚠️  Directory is NOT EMPTY - backup first!'];
        $results[] = ['type' => 'info', 'message' => ''];
        $results[] = ['type' => 'info', 'message' => 'Via cPanel File Manager:'];
        $results[] = ['type' => 'info', 'message' => '1. Login to cPanel → File Manager'];
        $results[] = ['type' => 'info', 'message' => '2. Go to public_html/'];
        $results[] = ['type' => 'info', 'message' => '3. Right-click "storage" → Rename → "storage_backup_old"'];
        $results[] = ['type' => 'info', 'message' => '4. Click "Create" → "Symbolic Link"'];
        $results[] = ['type' => 'info', 'message' => "5. Link To: {$targetPath}"];
        $results[] = ['type' => 'info', 'message' => '6. Link Name: storage'];
    } else {
        $results[] = ['type' => 'success', 'message' => '✓ Directory is empty - safe to delete'];
        $results[] = ['type' => 'info', 'message' => ''];
        $results[] = ['type' => 'info', 'message' => 'Via cPanel File Manager:'];
        $results[] = ['type' => 'info', 'message' => '1. Login to cPanel → File Manager'];
        $results[] = ['type' => 'info', 'message' => '2. Go to public_html/'];
        $results[] = ['type' => 'info', 'message' => '3. Select "storage" folder → Delete'];
        $results[] = ['type' => 'info', 'message' => '4. Click "Create" → "Symbolic Link"'];
        $results[] = ['type' => 'info', 'message' => "5. Link To: {$targetPath}"];
        $results[] = ['type' => 'info', 'message' => '6. Link Name: storage'];
    }
    
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'info', 'message' => 'OR Via SSH:'];
    $results[] = ['type' => 'info', 'message' => "mv {$symlinkPath} {$symlinkPath}_backup_old"];
    $results[] = ['type' => 'info', 'message' => "ln -s {$targetPath} {$symlinkPath}"];
}

display:
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Storage Symlink</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            padding: 20px; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .container { 
            max-width: 1200px; 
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
            font-size: 13px; 
            font-family: 'Monaco', 'Consolas', monospace;
            white-space: pre-wrap; 
            word-break: break-word;
            line-height: 1.6;
        }
        .success { background: #d4edda; border-color: #28a745; color: #155724; }
        .info { background: #d1ecf1; border-color: #17a2b8; color: #0c5460; }
        .warning { background: #fff3cd; border-color: #ffc107; color: #856404; font-weight: 500; }
        .error { background: #f8d7da; border-color: #dc3545; color: #721c24; font-weight: 500; }
        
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
            margin: 0 5px;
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
        <h1>🔍 Check Storage Symlink Status</h1>
        
        <div class="results-container">
            <?php foreach ($results as $result): ?>
                <div class="result <?= $result['type'] ?>"><?= htmlspecialchars($result['message']) ?></div>
            <?php endforeach; ?>
        </div>
        
        <div class="button-group">
            <a href="javascript:location.reload()" class="btn">🔄 Refresh</a>
            <a href="https://indaxtc.com/admin/settings" class="btn" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">⚙️ Settings</a>
        </div>
    </div>
</body>
</html>
