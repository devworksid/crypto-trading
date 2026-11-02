<?php
/**
 * Fix Forbidden Images by Renaming
 * 
 * Some files with long random names get blocked by mod_security/WAF.
 * This script renames them to shorter, cleaner names.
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
use Illuminate\Support\Facades\DB;

$results = [];
$results[] = ['type' => 'info', 'message' => '=== FIX FORBIDDEN IMAGES ==='];
$results[] = ['type' => 'info', 'message' => 'Started: ' . date('Y-m-d H:i:s')];
$results[] = ['type' => 'info', 'message' => ''];

$storagePath = storage_path('app/public');
$fixed = 0;
$errors = 0;

// Get all settings with images
$imageSettings = Setting::whereIn('key', [
    'app_logo', 'favicon', 
    'btc_logo', 'eth_logo', 'sol_logo', 'bnb_logo', 'xrp_logo', 'xau_logo', 'usdt_logo'
])->whereNotNull('value')->get();

foreach ($imageSettings as $setting) {
    $oldPath = $setting->value;
    $fullOldPath = $storagePath . '/' . $oldPath;
    
    // Check if file exists
    if (!file_exists($fullOldPath)) {
        $results[] = ['type' => 'warning', 'message' => "{$setting->key}: File not found, skipping"];
        continue;
    }
    
    // Test HTTP access
    $testUrl = asset('storage/' . $oldPath);
    $ch = curl_init($testUrl);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    // If accessible (200), skip
    if ($httpCode == 200) {
        $results[] = ['type' => 'success', 'message' => "✓ {$setting->key}: Already accessible (HTTP 200)"];
        continue;
    }
    
    // If 403, rename to shorter name
    if ($httpCode == 403) {
        $results[] = ['type' => 'warning', 'message' => "⚠️  {$setting->key}: HTTP 403 - Renaming..."];
        $results[] = ['type' => 'info', 'message' => "   Old: {$oldPath}"];
        
        // Generate new short name
        $ext = pathinfo($oldPath, PATHINFO_EXTENSION);
        $dir = dirname($oldPath);
        
        // Clean name based on key
        $cleanName = match($setting->key) {
            'app_logo' => 'app-logo',
            'favicon' => 'favicon',
            'btc_logo' => 'btc-logo',
            'eth_logo' => 'eth-logo',
            'sol_logo' => 'sol-logo',
            'bnb_logo' => 'bnb-logo',
            'xrp_logo' => 'xrp-logo',
            'xau_logo' => 'xau-logo',
            'usdt_logo' => 'usdt-logo',
            default => 'logo-' . time(),
        };
        
        $newFilename = $cleanName . '.' . $ext;
        $newPath = $dir . '/' . $newFilename;
        $fullNewPath = $storagePath . '/' . $newPath;
        
        // If new file already exists, add timestamp
        if (file_exists($fullNewPath)) {
            $newFilename = $cleanName . '-' . time() . '.' . $ext;
            $newPath = $dir . '/' . $newFilename;
            $fullNewPath = $storagePath . '/' . $newPath;
        }
        
        // Rename file
        if (@rename($fullOldPath, $fullNewPath)) {
            $results[] = ['type' => 'success', 'message' => "   ✓ File renamed successfully"];
            $results[] = ['type' => 'info', 'message' => "   New: {$newPath}"];
            
            // Update database
            try {
                DB::table('settings')
                    ->where('key', $setting->key)
                    ->update(['value' => $newPath]);
                
                $results[] = ['type' => 'success', 'message' => "   ✓ Database updated"];
                
                // Test new URL
                $newTestUrl = asset('storage/' . $newPath);
                $results[] = ['type' => 'info', 'message' => "   Testing new URL: {$newTestUrl}"];
                
                sleep(1); // Give server time to update
                
                $ch = curl_init($newTestUrl);
                curl_setopt($ch, CURLOPT_NOBODY, true);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_exec($ch);
                $newHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                
                if ($newHttpCode == 200) {
                    $results[] = ['type' => 'success', 'message' => "   ✓ NEW FILE ACCESSIBLE! (HTTP 200)"];
                    $fixed++;
                } else {
                    $results[] = ['type' => 'error', 'message' => "   ✗ Still blocked: HTTP {$newHttpCode}"];
                }
                
            } catch (Exception $e) {
                $results[] = ['type' => 'error', 'message' => "   ✗ Database update failed: " . $e->getMessage()];
                // Rollback: rename file back
                @rename($fullNewPath, $fullOldPath);
                $errors++;
            }
        } else {
            $results[] = ['type' => 'error', 'message' => "   ✗ Failed to rename file"];
            $errors++;
        }
    }
    
    $results[] = ['type' => 'info', 'message' => ''];
}

// Clear config cache after updates
if ($fixed > 0) {
    $results[] = ['type' => 'info', 'message' => '=== CLEARING CACHE ==='];
    $results[] = ['type' => 'info', 'message' => ''];
    
    try {
        Artisan::call('config:clear');
        $results[] = ['type' => 'success', 'message' => '✓ Config cache cleared'];
        
        Artisan::call('config:cache');
        $results[] = ['type' => 'success', 'message' => '✓ Config cache rebuilt'];
    } catch (Exception $e) {
        $results[] = ['type' => 'warning', 'message' => '⚠️  Cache clear failed: ' . $e->getMessage()];
    }
    
    $results[] = ['type' => 'info', 'message' => ''];
}

$results[] = ['type' => 'info', 'message' => '=== SUMMARY ==='];
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'success', 'message' => "Fixed: {$fixed}"];
if ($errors > 0) {
    $results[] = ['type' => 'error', 'message' => "Errors: {$errors}"];
}
$results[] = ['type' => 'info', 'message' => ''];

if ($fixed > 0) {
    $results[] = ['type' => 'success', 'message' => '✅ Images fixed! Please refresh admin settings page.'];
} else {
    $results[] = ['type' => 'info', 'message' => 'ℹ️  No forbidden images found or all already accessible.'];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Forbidden Images</title>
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
        <h1>🔧 Fix Forbidden Images</h1>
        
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
