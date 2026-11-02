<?php
/**
 * Verify All Image URLs are using /files/ path
 */

$laravelPath = __DIR__ . '/../trading_app';

if (!file_exists($laravelPath . '/artisan')) {
    $laravelPath = __DIR__;
}

require_once $laravelPath . '/vendor/autoload.php';
$app = require_once $laravelPath . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Deposit;
use App\Models\Withdrawal;

$results = [];
$results[] = ['type' => 'info', 'message' => '=== VERIFY IMAGE URLS ==='];
$results[] = ['type' => 'info', 'message' => 'Started: ' . date('Y-m-d H:i:s')];
$results[] = ['type' => 'info', 'message' => ''];

$correct = 0;
$wrong = 0;
$missing = 0;

// Check Deposits
$results[] = ['type' => 'info', 'message' => '1. Checking Deposits...'];
$deposits = Deposit::whereNotNull('proof_image')->limit(5)->get();

foreach ($deposits as $deposit) {
    $url = $deposit->proof_image_url;
    $dbPath = $deposit->proof_image;
    
    $results[] = ['type' => 'info', 'message' => ""];
    $results[] = ['type' => 'info', 'message' => "Deposit #{$deposit->id}"];
    $results[] = ['type' => 'info', 'message' => "  DB: {$dbPath}"];
    $results[] = ['type' => 'info', 'message' => "  URL: {$url}"];
    
    if (strpos($url, '/files/') !== false) {
        $results[] = ['type' => 'success', 'message' => "  ✓ Using /files/ path"];
        $correct++;
    } elseif (strpos($url, '/storage/') !== false) {
        $results[] = ['type' => 'error', 'message' => "  ✗ Still using /storage/ path (BLOCKED BY SERVER)"];
        $wrong++;
    } else {
        $results[] = ['type' => 'warning', 'message' => "  ? Unknown path"];
        $wrong++;
    }
    
    // Check if file exists
    $storagePath = storage_path('app/public/' . $dbPath);
    if (!file_exists($storagePath)) {
        $results[] = ['type' => 'error', 'message' => "  ✗ FILE MISSING in storage"];
        $missing++;
    } elseif (filesize($storagePath) == 0) {
        $results[] = ['type' => 'warning', 'message' => "  ⚠️  File is EMPTY (0 bytes)"];
        $missing++;
    } else {
        $results[] = ['type' => 'success', 'message' => "  ✓ File exists (" . number_format(filesize($storagePath)) . " bytes)"];
    }
}

$results[] = ['type' => 'info', 'message' => ''];

// Check Withdrawals
$results[] = ['type' => 'info', 'message' => '2. Checking Withdrawals...'];
$withdrawals = Withdrawal::whereNotNull('proof_image')->limit(5)->get();

foreach ($withdrawals as $withdrawal) {
    $url = $withdrawal->proof_image_url;
    $dbPath = $withdrawal->proof_image;
    
    $results[] = ['type' => 'info', 'message' => ""];
    $results[] = ['type' => 'info', 'message' => "Withdrawal #{$withdrawal->id}"];
    $results[] = ['type' => 'info', 'message' => "  DB: {$dbPath}"];
    $results[] = ['type' => 'info', 'message' => "  URL: {$url}"];
    
    if (strpos($url, '/files/') !== false) {
        $results[] = ['type' => 'success', 'message' => "  ✓ Using /files/ path"];
        $correct++;
    } elseif (strpos($url, '/storage/') !== false) {
        $results[] = ['type' => 'error', 'message' => "  ✗ Still using /storage/ path (BLOCKED BY SERVER)"];
        $wrong++;
    } else {
        $results[] = ['type' => 'warning', 'message' => "  ? Unknown path"];
        $wrong++;
    }
    
    // Check if file exists
    $storagePath = storage_path('app/public/' . $dbPath);
    if (!file_exists($storagePath)) {
        $results[] = ['type' => 'error', 'message' => "  ✗ FILE MISSING in storage"];
        $missing++;
    } elseif (filesize($storagePath) == 0) {
        $results[] = ['type' => 'warning', 'message' => "  ⚠️  File is EMPTY (0 bytes)"];
        $missing++;
    } else {
        $results[] = ['type' => 'success', 'message' => "  ✓ File exists (" . number_format(filesize($storagePath)) . " bytes)"];
    }
}

$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => '=== SUMMARY ==='];
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'success', 'message' => "✓ Correct URLs (/files/): {$correct}"];
$results[] = ['type' => 'error', 'message' => "✗ Wrong URLs (/storage/): {$wrong}"];
$results[] = ['type' => 'error', 'message' => "✗ Missing/Empty files: {$missing}"];

if ($wrong > 0) {
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'warning', 'message' => '⚠️  Models still using /storage/!'];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'info', 'message' => 'Solution:'];
    $results[] = ['type' => 'info', 'message' => '1. Make sure you uploaded updated model files'];
    $results[] = ['type' => 'info', 'message' => '2. Clear cache: https://indaxtc.com/clear-cache.php'];
    $results[] = ['type' => 'info', 'message' => '3. Restart PHP-FPM if possible'];
}

if ($missing > 0) {
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'warning', 'message' => '⚠️  Some files are missing or empty!'];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'info', 'message' => 'These files need to be re-uploaded via admin panel'];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Image URLs</title>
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
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .stat-card {
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }
        .stat-card.correct { background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%); }
        .stat-card.wrong { background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%); }
        .stat-card.missing { background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%); }
        .stat-number {
            font-size: 36px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .stat-label {
            font-size: 12px;
            color: #7f8c8d;
        }
        .result { 
            padding: 10px 14px; 
            margin: 6px 0; 
            border-radius: 6px; 
            border-left: 4px solid; 
            font-size: 12px; 
            font-family: 'Monaco', 'Consolas', monospace;
            line-height: 1.5;
            white-space: pre-wrap;
            word-break: break-all;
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
            padding: 12px 24px; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white; 
            text-decoration: none; 
            border-radius: 6px; 
            font-weight: 600;
            transition: all 0.3s ease;
            margin: 5px;
            font-size: 14px;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>✅ Verify Image URLs</h1>
        
        <div class="stats">
            <div class="stat-card correct">
                <div class="stat-number" style="color: #28a745;"><?= $correct ?></div>
                <div class="stat-label">Correct (/files/)</div>
            </div>
            <div class="stat-card wrong">
                <div class="stat-number" style="color: #dc3545;"><?= $wrong ?></div>
                <div class="stat-label">Wrong (/storage/)</div>
            </div>
            <div class="stat-card missing">
                <div class="stat-number" style="color: #ffc107;"><?= $missing ?></div>
                <div class="stat-label">Missing Files</div>
            </div>
        </div>
        
        <?php foreach ($results as $result): ?>
            <div class="result <?= $result['type'] ?>"><?= htmlspecialchars($result['message']) ?></div>
        <?php endforeach; ?>
        
        <div class="button-group">
            <a href="javascript:location.reload()" class="btn">🔄 Refresh</a>
            <a href="clear-cache.php" class="btn" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">🧹 Clear Cache</a>
        </div>
    </div>
</body>
</html>
