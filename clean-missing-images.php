<?php
/**
 * Clean Missing Image References from Database
 * Sets proof_image to NULL for records where file doesn't exist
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
$results[] = ['type' => 'info', 'message' => '=== CLEAN MISSING IMAGE REFERENCES ==='];
$results[] = ['type' => 'info', 'message' => 'Started: ' . date('Y-m-d H:i:s')];
$results[] = ['type' => 'info', 'message' => ''];

$storagePath = storage_path('app/public');
$cleaned = 0;

// Check Deposits
$results[] = ['type' => 'info', 'message' => '1. Checking Deposits...'];
$deposits = DB::table('deposits')->whereNotNull('proof_image')->get();

foreach ($deposits as $deposit) {
    $filePath = $storagePath . '/' . $deposit->proof_image;
    
    if (!file_exists($filePath) || filesize($filePath) == 0) {
        $results[] = ['type' => 'warning', 'message' => "  Deposit #{$deposit->id}: {$deposit->proof_image}"];
        $results[] = ['type' => 'error', 'message' => "    ✗ File missing or empty"];
        
        // Clean database reference
        DB::table('deposits')->where('id', $deposit->id)->update(['proof_image' => null]);
        $results[] = ['type' => 'success', 'message' => "    ✓ Cleaned from database"];
        
        $cleaned++;
    }
}

$results[] = ['type' => 'info', 'message' => ''];

// Check Withdrawals
$results[] = ['type' => 'info', 'message' => '2. Checking Withdrawals...'];
$withdrawals = DB::table('withdrawals')->whereNotNull('proof_image')->get();

foreach ($withdrawals as $withdrawal) {
    $filePath = $storagePath . '/' . $withdrawal->proof_image;
    
    if (!file_exists($filePath) || filesize($filePath) == 0) {
        $results[] = ['type' => 'warning', 'message' => "  Withdrawal #{$withdrawal->id}: {$withdrawal->proof_image}"];
        $results[] = ['type' => 'error', 'message' => "    ✗ File missing or empty"];
        
        // Clean database reference
        DB::table('withdrawals')->where('id', $withdrawal->id)->update(['proof_image' => null]);
        $results[] = ['type' => 'success', 'message' => "    ✓ Cleaned from database"];
        
        $cleaned++;
    }
}

$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => '=== SUMMARY ==='];
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'warning', 'message' => "Found {$cleaned} records with missing files"];
$results[] = ['type' => 'info', 'message' => ''];

if ($cleaned > 0) {
    $results[] = ['type' => 'success', 'message' => '✅ DATABASE CLEANED!'];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'info', 'message' => "{$cleaned} records updated (proof_image set to NULL)"];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'warning', 'message' => '⚠️  Users affected may need to re-upload proof images'];
} else {
    $results[] = ['type' => 'success', 'message' => '✅ All proof_image references have existing files!'];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clean Missing Images</title>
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
            padding: 10px 14px; 
            margin: 6px 0; 
            border-radius: 6px; 
            border-left: 4px solid; 
            font-size: 13px; 
            font-family: 'Monaco', 'Consolas', monospace;
            line-height: 1.5;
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
            padding: 12px 24px; 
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
        <h1>🧹 Clean Missing Image References</h1>
        
        <?php foreach ($results as $result): ?>
            <div class="result <?= $result['type'] ?>"><?= htmlspecialchars($result['message']) ?></div>
        <?php endforeach; ?>
        
        <div class="button-group">
            <a href="javascript:location.reload()" class="btn">🔄 Refresh</a>
            <a href="verify-image-urls.php" class="btn" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">✅ Verify URLs</a>
        </div>
    </div>
</body>
</html>
