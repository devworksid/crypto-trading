<?php
/**
 * Replace all asset('storage/' to asset('files/' in blade views
 */

$results = [];
$results[] = ['type' => 'info', 'message' => '=== REPLACE STORAGE TO FILES IN VIEWS ==='];
$results[] = ['type' => 'info', 'message' => 'Started: ' . date('Y-m-d H:i:s')];
$results[] = ['type' => 'info', 'message' => ''];

$laravelPath = __DIR__ . '/../trading_app';
if (!file_exists($laravelPath . '/artisan')) {
    $laravelPath = __DIR__;
}

$viewsPath = $laravelPath . '/resources/views';

// Find all blade files
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($viewsPath),
    RecursiveIteratorIterator::LEAVES_ONLY
);

$totalFiles = 0;
$replacedFiles = 0;
$totalReplacements = 0;

foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $totalFiles++;
        $filePath = $file->getRealPath();
        $content = file_get_contents($filePath);
        $originalContent = $content;
        
        // Replace asset('storage/' with asset('files/'
        $content = str_replace("asset('storage/", "asset('files/", $content);
        
        // Replace asset("storage/" with asset("files/"
        $content = str_replace('asset("storage/', 'asset("files/', $content);
        
        // Replace public_path('storage/' with public_path('files/'
        // Note: public_path for filemtime should remain 'storage' because
        // files are physically in storage/app/public, not public/files
        // So we skip this replacement
        
        if ($content !== $originalContent) {
            // Count replacements
            $replacements = substr_count($originalContent, "asset('storage/") + 
                           substr_count($originalContent, 'asset("storage/');
            
            file_put_contents($filePath, $content);
            
            $relativePath = str_replace($viewsPath . DIRECTORY_SEPARATOR, '', $filePath);
            $results[] = ['type' => 'success', 'message' => "✓ {$relativePath}"];
            $results[] = ['type' => 'info', 'message' => "  Replacements: {$replacements}"];
            
            $replacedFiles++;
            $totalReplacements += $replacements;
        }
    }
}

$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => '=== SUMMARY ==='];
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => "Total blade files scanned: {$totalFiles}"];
$results[] = ['type' => 'success', 'message' => "Files updated: {$replacedFiles}"];
$results[] = ['type' => 'success', 'message' => "Total replacements: {$totalReplacements}"];

if ($replacedFiles > 0) {
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'success', 'message' => '✅ All views updated!'];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'warning', 'message' => '⚠️  IMPORTANT: Also update .htaccess'];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'info', 'message' => 'Add this rule BEFORE other rewrite rules:'];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'info', 'message' => '# Force /files/ requests through Laravel route'];
    $results[] = ['type' => 'info', 'message' => 'RewriteCond %{REQUEST_URI} ^/files/'];
    $results[] = ['type' => 'info', 'message' => 'RewriteRule ^files/(.*)$ index.php [L,QSA]'];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Replace Storage to Files</title>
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
        }
        .success { background: #d4edda; border-color: #28a745; color: #155724; }
        .info { background: #d1ecf1; border-color: #17a2b8; color: #0c5460; }
        .warning { background: #fff3cd; border-color: #ffc107; color: #856404; font-weight: 500; }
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
        <h1>🔄 Replace Storage to Files</h1>
        
        <?php foreach ($results as $result): ?>
            <div class="result <?= $result['type'] ?>"><?= htmlspecialchars($result['message']) ?></div>
        <?php endforeach; ?>
        
        <div class="button-group">
            <a href="clear-cache.php" class="btn">🧹 Clear Cache</a>
            <a href="https://indaxtc.com/admin/settings" class="btn" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">⚙️ Test Settings</a>
        </div>
    </div>
</body>
</html>
