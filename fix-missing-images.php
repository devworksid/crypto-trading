<?php
/**
 * Fix Missing Images - Find & Report
 * 
 * This script checks which images in the database are missing from storage
 */

$laravelPath = __DIR__ . '/../trading_app';

if (!file_exists($laravelPath . '/artisan')) {
    $laravelPath = __DIR__;
}

require_once $laravelPath . '/vendor/autoload.php';
$app = require_once $laravelPath . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

$results = [];
$results[] = ['type' => 'info', 'message' => '=== FIX MISSING IMAGES ==='];
$results[] = ['type' => 'info', 'message' => 'Started: ' . date('Y-m-d H:i:s')];
$results[] = ['type' => 'info', 'message' => ''];

$storagePath = storage_path('app/public');
$missing = [];
$found = [];

// Check Settings table
$results[] = ['type' => 'info', 'message' => '1. Checking Settings images...'];
$settings = DB::table('settings')->whereNotNull('value')->get();

foreach ($settings as $setting) {
    if (in_array($setting->key, ['app_logo', 'favicon', 'login_background'])) {
        $value = $setting->value;
        
        // Try to extract path from value
        $paths = [];
        if (strpos($value, 'logo/') !== false) {
            preg_match('#logo/[^"\']+\.(?:png|jpg|jpeg|gif|webp)#i', $value, $matches);
            if ($matches) {
                $paths[] = $matches[0];
            }
        }
        
        foreach ($paths as $path) {
            $fullPath = $storagePath . '/' . $path;
            
            if (!file_exists($fullPath)) {
                $missing[] = [
                    'table' => 'settings',
                    'key' => $setting->key,
                    'path' => $path,
                    'full_path' => $fullPath,
                ];
                $results[] = ['type' => 'error', 'message' => "   ✗ MISSING: {$setting->key} → {$path}"];
            } else {
                $found[] = [
                    'table' => 'settings',
                    'key' => $setting->key,
                    'path' => $path,
                    'size' => filesize($fullPath),
                ];
                $results[] = ['type' => 'success', 'message' => "   ✓ Found: {$setting->key} → {$path}"];
            }
        }
    }
}

$results[] = ['type' => 'info', 'message' => ''];

// Check Deposits
$results[] = ['type' => 'info', 'message' => '2. Checking Deposits proof_image...'];
$deposits = DB::table('deposits')->whereNotNull('proof_image')->get();

foreach ($deposits as $deposit) {
    $path = $deposit->proof_image;
    $fullPath = $storagePath . '/' . $path;
    
    if (!file_exists($fullPath)) {
        $missing[] = [
            'table' => 'deposits',
            'id' => $deposit->id,
            'path' => $path,
            'full_path' => $fullPath,
        ];
        $results[] = ['type' => 'error', 'message' => "   ✗ MISSING: Deposit #{$deposit->id} → {$path}"];
    } else {
        $found[] = [
            'table' => 'deposits',
            'id' => $deposit->id,
            'path' => $path,
            'size' => filesize($fullPath),
        ];
    }
}

$results[] = ['type' => 'info', 'message' => ''];

// Check Payment Methods
$results[] = ['type' => 'info', 'message' => '3. Checking PaymentMethods qr_image...'];
$paymentMethods = DB::table('payment_methods')->whereNotNull('qr_image')->get();

foreach ($paymentMethods as $method) {
    $path = $method->qr_image;
    $fullPath = $storagePath . '/' . $path;
    
    if (!file_exists($fullPath)) {
        $missing[] = [
            'table' => 'payment_methods',
            'id' => $method->id,
            'label' => $method->label,
            'path' => $path,
            'full_path' => $fullPath,
        ];
        $results[] = ['type' => 'error', 'message' => "   ✗ MISSING: PaymentMethod #{$method->id} ({$method->label}) → {$path}"];
    } else {
        $found[] = [
            'table' => 'payment_methods',
            'id' => $method->id,
            'path' => $path,
            'size' => filesize($fullPath),
        ];
    }
}

$results[] = ['type' => 'info', 'message' => ''];

// Summary
$results[] = ['type' => 'info', 'message' => '=== SUMMARY ==='];
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'success', 'message' => "✓ Found: " . count($found)];
$results[] = ['type' => 'error', 'message' => "✗ Missing: " . count($missing)];
$results[] = ['type' => 'info', 'message' => ''];

if (count($missing) > 0) {
    $results[] = ['type' => 'warning', 'message' => '⚠️  MISSING FILES NEED TO BE UPLOADED:'];
    $results[] = ['type' => 'info', 'message' => ''];
    
    foreach ($missing as $item) {
        $results[] = ['type' => 'info', 'message' => "Table: {$item['table']}"];
        if (isset($item['key'])) {
            $results[] = ['type' => 'info', 'message' => "Key: {$item['key']}"];
        }
        if (isset($item['id'])) {
            $results[] = ['type' => 'info', 'message' => "ID: {$item['id']}"];
        }
        if (isset($item['label'])) {
            $results[] = ['type' => 'info', 'message' => "Label: {$item['label']}"];
        }
        $results[] = ['type' => 'info', 'message' => "Path: {$item['path']}"];
        $results[] = ['type' => 'info', 'message' => "Expected at: {$item['full_path']}"];
        $results[] = ['type' => 'info', 'message' => ''];
    }
    
    $results[] = ['type' => 'warning', 'message' => ''];
    $results[] = ['type' => 'warning', 'message' => '📋 SOLUTION:'];
    $results[] = ['type' => 'warning', 'message' => ''];
    $results[] = ['type' => 'warning', 'message' => 'Option 1: Upload via Admin Panel'];
    $results[] = ['type' => 'info', 'message' => '  Go to Admin → Settings and re-upload the images'];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'warning', 'message' => 'Option 2: Copy from Local/Backup'];
    $results[] = ['type' => 'info', 'message' => '  If you have backup, upload files to:'];
    $results[] = ['type' => 'info', 'message' => '  /home/u610555609/domains/indaxtc.com/trading_app/storage/app/public/'];
    $results[] = ['type' => 'info', 'message' => '  via cPanel File Manager or FTP'];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'warning', 'message' => 'Option 3: Use Placeholder'];
    $results[] = ['type' => 'info', 'message' => '  Update database to use existing working images temporarily'];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Missing Images</title>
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
            font-size: 28px;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .stat-card {
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        .stat-card.found {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
        }
        .stat-card.missing {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
        }
        .stat-number {
            font-size: 48px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .stat-label {
            font-size: 14px;
            color: #7f8c8d;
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
        <h1>🔧 Fix Missing Images</h1>
        
        <div class="stats">
            <div class="stat-card found">
                <div class="stat-number" style="color: #28a745;"><?= count($found) ?></div>
                <div class="stat-label">Files Found</div>
            </div>
            <div class="stat-card missing">
                <div class="stat-number" style="color: #dc3545;"><?= count($missing) ?></div>
                <div class="stat-label">Files Missing</div>
            </div>
        </div>
        
        <?php foreach ($results as $result): ?>
            <div class="result <?= $result['type'] ?>"><?= htmlspecialchars($result['message']) ?></div>
        <?php endforeach; ?>
        
        <div class="button-group">
            <a href="javascript:location.reload()" class="btn">🔄 Refresh</a>
            <a href="https://indaxtc.com/admin/settings" class="btn" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">⚙️ Go to Settings</a>
        </div>
    </div>
</body>
</html>
