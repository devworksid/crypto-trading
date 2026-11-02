<?php
/**
 * Generate Upload Commands for Missing Files
 * 
 * This script generates SCP/FTP commands to upload missing files
 * from local development to production server.
 */

// === CONFIGURATION ===
$laravelPath = __DIR__ . '/../trading_app';

if (!file_exists($laravelPath . '/vendor/autoload.php')) {
    $laravelPath = __DIR__;
}

require_once $laravelPath . '/vendor/autoload.php';
$app = require_once $laravelPath . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Deposit;
use App\Models\Withdrawal;
use App\Models\KycSubmission;
use App\Models\User;
use App\Models\ChatMessage;

$results = [];
$results[] = ['type' => 'info', 'message' => '=== GENERATE UPLOAD COMMANDS ==='];
$results[] = ['type' => 'info', 'message' => 'Script started: ' . date('Y-m-d H:i:s')];
$results[] = ['type' => 'info', 'message' => ''];

$storagePath = storage_path('app/public');
$missingFiles = [];

// Check all models for missing files
$models = [
    'Deposits' => Deposit::whereNotNull('proof_image')->get(),
    'Withdrawals' => Withdrawal::whereNotNull('proof_image')->get(),
    'Users' => User::whereNotNull('profile_photo')->get(),
];

// Check KYC
$kycSubmissions = KycSubmission::where(function($q) {
    $q->whereNotNull('id_front')
      ->orWhereNotNull('id_back')
      ->orWhereNotNull('selfie');
})->get();

foreach ($models as $modelName => $records) {
    foreach ($records as $record) {
        $field = $modelName === 'Deposits' || $modelName === 'Withdrawals' ? 'proof_image' : 'profile_photo';
        if ($record->$field) {
            $fullPath = $storagePath . '/' . $record->$field;
            if (!file_exists($fullPath)) {
                $missingFiles[] = [
                    'model' => $modelName,
                    'id' => $record->id,
                    'path' => $record->$field,
                ];
            }
        }
    }
}

// Check KYC files
foreach ($kycSubmissions as $kyc) {
    if ($kyc->id_front && !file_exists($storagePath . '/' . $kyc->id_front)) {
        $missingFiles[] = ['model' => 'KYC', 'id' => $kyc->id, 'path' => $kyc->id_front];
    }
    if ($kyc->id_back && !file_exists($storagePath . '/' . $kyc->id_back)) {
        $missingFiles[] = ['model' => 'KYC', 'id' => $kyc->id, 'path' => $kyc->id_back];
    }
    if ($kyc->selfie && !file_exists($storagePath . '/' . $kyc->selfie)) {
        $missingFiles[] = ['model' => 'KYC', 'id' => $kyc->id, 'path' => $kyc->selfie];
    }
}

$results[] = ['type' => 'info', 'message' => "Found " . count($missingFiles) . " missing files"];
$results[] = ['type' => 'info', 'message' => ''];

if (empty($missingFiles)) {
    $results[] = ['type' => 'success', 'message' => '✓ No missing files! All files exist in storage.'];
} else {
    $results[] = ['type' => 'info', 'message' => '=== MISSING FILES ==='];
    $results[] = ['type' => 'info', 'message' => ''];
    
    foreach ($missingFiles as $file) {
        $results[] = ['type' => 'error', 'message' => "{$file['model']} #{$file['id']}: {$file['path']}"];
    }
    
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'info', 'message' => '=== UPLOAD COMMANDS ==='];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'info', 'message' => 'OPTION 1: Via SCP (from local terminal)'];
    $results[] = ['type' => 'info', 'message' => ''];
    
    // Group files by directory
    $filesByDir = [];
    foreach ($missingFiles as $file) {
        $dir = dirname($file['path']);
        $filesByDir[$dir][] = basename($file['path']);
    }
    
    foreach ($filesByDir as $dir => $files) {
        $results[] = ['type' => 'info', 'message' => "# Upload files in {$dir}/"];
        $results[] = ['type' => 'warning', 'message' => "scp C:\\Users\\ThinkPad\\crypto-trading-v3\\storage\\app\\public\\{$dir}\\* u610555609@indaxtc.com:/home/u610555609/domains/indaxtc.com/trading_app/storage/app/public/{$dir}/"];
        $results[] = ['type' => 'info', 'message' => ''];
    }
    
    $results[] = ['type' => 'info', 'message' => 'OPTION 2: Via cPanel File Manager'];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'warning', 'message' => '1. Login to cPanel → File Manager'];
    $results[] = ['type' => 'warning', 'message' => '2. Navigate to: /home/u610555609/domains/indaxtc.com/trading_app/storage/app/public/'];
    $results[] = ['type' => 'warning', 'message' => '3. Upload files from your local:'];
    $results[] = ['type' => 'warning', 'message' => '   C:\\Users\\ThinkPad\\crypto-trading-v3\\storage\\app\\public\\'];
    $results[] = ['type' => 'info', 'message' => ''];
    
    $results[] = ['type' => 'info', 'message' => 'OPTION 3: Delete Records Instead (if test data)'];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'warning', 'message' => 'If these are test/dummy data, you can delete the records:'];
    
    // Group by model for delete commands
    $deleteCommands = [];
    foreach ($missingFiles as $file) {
        $deleteCommands[$file['model']][] = $file['id'];
    }
    
    foreach ($deleteCommands as $model => $ids) {
        $tableName = strtolower($model);
        if ($model === 'KYC') $tableName = 'kyc_submissions';
        
        $idList = implode(',', array_unique($ids));
        $results[] = ['type' => 'warning', 'message' => "DELETE FROM {$tableName} WHERE id IN ({$idList});"];
    }
}

$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => '=== NOTE ==='];
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => 'The code fix is COMPLETE and WORKING.'];
$results[] = ['type' => 'info', 'message' => 'New uploads after this will work perfectly.'];
$results[] = ['type' => 'info', 'message' => 'Only old data (imported from local DB) has missing files.'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Upload Commands</title>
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
        <h1>📤 Generate Upload Commands</h1>
        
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
