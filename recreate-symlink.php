<?php
/**
 * Recreate Storage Symlink Properly
 * 
 * The diagnostic showed storage is a "regular directory" not a "symlink"
 * This script will delete and recreate it as proper symlink
 */

$results = [];
$results[] = ['type' => 'info', 'message' => '=== RECREATE STORAGE SYMLINK ==='];
$results[] = ['type' => 'info', 'message' => 'Started: ' . date('Y-m-d H:i:s')];
$results[] = ['type' => 'info', 'message' => ''];

$laravelPath = __DIR__ . '/../trading_app';
$publicPath = __DIR__;
$symlinkPath = $publicPath . '/storage';
$targetPath = $laravelPath . '/storage/app/public';

$results[] = ['type' => 'info', 'message' => 'Paths:'];
$results[] = ['type' => 'info', 'message' => "  Public: {$publicPath}"];
$results[] = ['type' => 'info', 'message' => "  Symlink: {$symlinkPath}"];
$results[] = ['type' => 'info', 'message' => "  Target: {$targetPath}"];
$results[] = ['type' => 'info', 'message' => ''];

// Step 1: Check current state
$results[] = ['type' => 'info', 'message' => '=== CURRENT STATE ==='];
$results[] = ['type' => 'info', 'message' => ''];

if (file_exists($symlinkPath)) {
    if (is_link($symlinkPath)) {
        $currentTarget = readlink($symlinkPath);
        $results[] = ['type' => 'info', 'message' => '✓ Exists as SYMLINK'];
        $results[] = ['type' => 'info', 'message' => "  Points to: {$currentTarget}"];
        
        if (realpath($currentTarget) === realpath($targetPath)) {
            $results[] = ['type' => 'success', 'message' => '  ✓ Target is CORRECT'];
            $results[] = ['type' => 'success', 'message' => ''];
            $results[] = ['type' => 'success', 'message' => '✅ Symlink is already correct!'];
            $results[] = ['type' => 'info', 'message' => ''];
            $results[] = ['type' => 'warning', 'message' => 'If images still show 403, the issue is:'];
            $results[] = ['type' => 'warning', 'message' => '1. Server security rule (ModSecurity/WAF)'];
            $results[] = ['type' => 'warning', 'message' => '2. LiteSpeed cache blocking'];
            $results[] = ['type' => 'warning', 'message' => '3. Hosting panel security setting'];
            $results[] = ['type' => 'warning', 'message' => ''];
            $results[] = ['type' => 'warning', 'message' => 'Contact hosting support with this info:'];
            $results[] = ['type' => 'warning', 'message' => '- Files in /storage/ return 403'];
            $results[] = ['type' => 'warning', 'message' => '- Symlink is correct'];
            $results[] = ['type' => 'warning', 'message' => '- File permissions are 644'];
            $results[] = ['type' => 'warning', 'message' => '- Ask them to check ModSecurity/WAF rules'];
            goto display;
        } else {
            $results[] = ['type' => 'error', 'message' => '  ✗ Target is WRONG'];
            $results[] = ['type' => 'info', 'message' => "  Expected: {$targetPath}"];
            $results[] = ['type' => 'info', 'message' => "  Actual: {$currentTarget}"];
        }
    } else {
        $results[] = ['type' => 'warning', 'message' => '⚠️  Exists as REGULAR DIRECTORY (not symlink)'];
        $results[] = ['type' => 'info', 'message' => '  This needs to be recreated as proper symlink'];
    }
} else {
    $results[] = ['type' => 'error', 'message' => '✗ Does NOT exist'];
}

$results[] = ['type' => 'info', 'message' => ''];

// Step 2: Backup if regular directory
if (file_exists($symlinkPath) && !is_link($symlinkPath)) {
    $results[] = ['type' => 'info', 'message' => '=== BACKUP EXISTING DIRECTORY ==='];
    $results[] = ['type' => 'info', 'message' => ''];
    
    $backupPath = $publicPath . '/storage_backup_' . time();
    
    if (@rename($symlinkPath, $backupPath)) {
        $results[] = ['type' => 'success', 'message' => "✓ Backed up to: " . basename($backupPath)];
        $results[] = ['type' => 'warning', 'message' => '  You can delete this backup after verifying everything works'];
    } else {
        $results[] = ['type' => 'error', 'message' => '✗ Failed to backup - trying direct delete...'];
        
        // Try to delete if empty or just has .gitignore
        $contents = @scandir($symlinkPath);
        if ($contents && count($contents) <= 3) { // ., .., and maybe .gitignore
            if (@rmdir($symlinkPath) || @unlink($symlinkPath)) {
                $results[] = ['type' => 'success', 'message' => '✓ Removed old directory'];
            } else {
                $results[] = ['type' => 'error', 'message' => '✗ Cannot remove - please delete manually via cPanel'];
                $results[] = ['type' => 'warning', 'message' => '  Path: ' . $symlinkPath];
                goto display;
            }
        } else {
            $results[] = ['type' => 'error', 'message' => '✗ Directory is not empty - manual intervention needed'];
            goto display;
        }
    }
    
    $results[] = ['type' => 'info', 'message' => ''];
}

// Step 3: Remove if exists
if (file_exists($symlinkPath)) {
    $results[] = ['type' => 'info', 'message' => '=== REMOVING OLD SYMLINK ==='];
    $results[] = ['type' => 'info', 'message' => ''];
    
    if (@unlink($symlinkPath)) {
        $results[] = ['type' => 'success', 'message' => '✓ Old symlink removed'];
    } else {
        $results[] = ['type' => 'error', 'message' => '✗ Failed to remove old symlink'];
        $results[] = ['type' => 'warning', 'message' => '  Please delete manually: ' . $symlinkPath'];
        goto display;
    }
    
    $results[] = ['type' => 'info', 'message' => ''];
}

// Step 4: Create new symlink
$results[] = ['type' => 'info', 'message' => '=== CREATING NEW SYMLINK ==='];
$results[] = ['type' => 'info', 'message' => ''];

if (@symlink($targetPath, $symlinkPath)) {
    $results[] = ['type' => 'success', 'message' => '✓ Symlink created successfully!'];
    
    // Verify
    if (is_link($symlinkPath)) {
        $newTarget = readlink($symlinkPath);
        $results[] = ['type' => 'success', 'message' => "  Type: Symbolic link"];
        $results[] = ['type' => 'success', 'message' => "  Points to: {$newTarget}"];
        
        if (realpath($newTarget) === realpath($targetPath)) {
            $results[] = ['type' => 'success', 'message' => '  ✓ Target verified CORRECT'];
        }
    }
} else {
    $results[] = ['type' => 'error', 'message' => '✗ Failed to create symlink'];
    $results[] = ['type' => 'warning', 'message' => ''];
    $results[] = ['type' => 'warning', 'message' => 'Try manually via SSH:'];
    $results[] = ['type' => 'warning', 'message' => "ln -s {$targetPath} {$symlinkPath}"];
}

$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'success', 'message' => '✅ DONE! Now test your images.'];

display:
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recreate Storage Symlink</title>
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
        <h1>🔗 Recreate Storage Symlink</h1>
        
        <div class="results-container">
            <?php foreach ($results as $result): ?>
                <div class="result <?= $result['type'] ?>"><?= htmlspecialchars($result['message']) ?></div>
            <?php endforeach; ?>
        </div>
        
        <div class="button-group">
            <a href="javascript:location.reload()" class="btn">
                🔄 Refresh
            </a>
            <a href="https://indaxtc.com/admin/settings" class="btn" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                ⚙️ Go to Settings
            </a>
        </div>
    </div>
</body>
</html>
