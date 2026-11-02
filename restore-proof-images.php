<?php
/**
 * Restore proof_image paths that were set to NULL
 * This restores the database references (but files still need to be uploaded)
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
$results[] = ['type' => 'info', 'message' => '=== RESTORE PROOF IMAGE PATHS ==='];
$results[] = ['type' => 'info', 'message' => 'Started: ' . date('Y-m-d H:i:s')];
$results[] = ['type' => 'info', 'message' => ''];

// Restore specific deposits based on the IDs we saw earlier
$restoreData = [
    ['id' => 18, 'proof_image' => 'deposits/7/dFj9DaJ2Q3vfwjyFv5Jwpcu7LYYLFYHs80wAc1Uh.png'],
    ['id' => 19, 'proof_image' => 'deposits/10/ZDLxtNJOpJTPtZCACT5H6BeFz2oaPl7OEptv8hUU.jpg'],
    ['id' => 20, 'proof_image' => 'deposits/10/xCn0HjMz1QDN1tGUuSqVNMFYhXFf12jaR5Pg4nup.jpg'],
];

$restored = 0;

$results[] = ['type' => 'info', 'message' => '1. Restoring Deposit proof_image paths...'];
$results[] = ['type' => 'info', 'message' => ''];

foreach ($restoreData as $data) {
    $deposit = DB::table('deposits')->where('id', $data['id'])->first();
    
    if ($deposit) {
        if (empty($deposit->proof_image)) {
            // Restore the path
            DB::table('deposits')
                ->where('id', $data['id'])
                ->update(['proof_image' => $data['proof_image']]);
            
            $results[] = ['type' => 'success', 'message' => "✓ Restored Deposit #{$data['id']}"];
            $results[] = ['type' => 'info', 'message' => "  Path: {$data['proof_image']}"];
            $restored++;
        } else {
            $results[] = ['type' => 'warning', 'message' => "⚠ Deposit #{$data['id']} already has proof_image"];
            $results[] = ['type' => 'info', 'message' => "  Current: {$deposit->proof_image}"];
        }
    } else {
        $results[] = ['type' => 'error', 'message' => "✗ Deposit #{$data['id']} not found"];
    }
    $results[] = ['type' => 'info', 'message' => ''];
}

$results[] = ['type' => 'info', 'message' => '=== SUMMARY ==='];
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'success', 'message' => "Restored: {$restored} records"];
$results[] = ['type' => 'info', 'message' => ''];

if ($restored > 0) {
    $results[] = ['type' => 'warning', 'message' => '⚠️  IMPORTANT:'];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'info', 'message' => 'Database paths have been restored, but THE FILES ARE STILL MISSING!'];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'info', 'message' => 'You need to:'];
    $results[] = ['type' => 'info', 'message' => '1. Upload the actual image files to storage/app/public/'];
    $results[] = ['type' => 'info', 'message' => '2. Or ask users to re-upload proof images'];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'info', 'message' => 'Files needed:'];
    foreach ($restoreData as $data) {
        $results[] = ['type' => 'info', 'message' => "  - {$data['proof_image']}"];
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restore Proof Images</title>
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
        <h1>♻️ Restore Proof Images</h1>
        
        <?php foreach ($results as $result): ?>
            <div class="result <?= $result['type'] ?>"><?= htmlspecialchars($result['message']) ?></div>
        <?php endforeach; ?>
        
        <div class="button-group">
            <a href="verify-image-urls.php" class="btn">✅ Verify URLs</a>
            <a href="https://indaxtc.com/admin/deposits" class="btn" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">📋 View Deposits</a>
        </div>
    </div>
</body>
</html>
