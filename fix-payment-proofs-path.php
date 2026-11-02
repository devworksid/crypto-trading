<?php
/**
 * Fix Payment Proofs Path in Database
 */

require_once '/home/dorp8298/laravel_v2/vendor/autoload.php';

$app = require_once '/home/dorp8298/laravel_v2/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Payment;

$results = [];

$results[] = ['type' => 'info', 'message' => '=== FIX PAYMENT PROOFS PATH ==='];
$results[] = ['type' => 'info', 'message' => ''];

$uploadPath = '/home/dorp8298/public_html/web.salutjamgadang.com/uploads';

// Get all payments with bukti_pembayaran
$payments = Payment::whereNotNull('bukti_pembayaran')->get();

if ($payments->isEmpty()) {
    $results[] = ['type' => 'warning', 'message' => '⚠ No payments with bukti_pembayaran found'];
} else {
    $results[] = ['type' => 'success', 'message' => "✓ Found {$payments->count()} payments with bukti_pembayaran"];
    $results[] = ['type' => 'info', 'message' => ''];
    
    $fixed = 0;
    $alreadyCorrect = 0;
    $notFound = 0;
    
    foreach ($payments as $payment) {
        $results[] = ['type' => 'info', 'message' => "=== Payment: {$payment->kode_pembayaran} ==="];
        $results[] = ['type' => 'info', 'message' => "ID: {$payment->id}"];
        $results[] = ['type' => 'info', 'message' => "Current path: {$payment->bukti_pembayaran}"];
        
        // Check if path already correct (starts with payment-proofs/)
        if (strpos($payment->bukti_pembayaran, 'payment-proofs/') === 0) {
            // Check if file exists
            $fullPath = $uploadPath . '/' . $payment->bukti_pembayaran;
            if (file_exists($fullPath)) {
                $results[] = ['type' => 'success', 'message' => '✓ Path already correct and file exists'];
                $alreadyCorrect++;
            } else {
                $results[] = ['type' => 'error', 'message' => '✗ Path format correct but file NOT FOUND'];
                $notFound++;
            }
        } else {
            // Try to find the file
            $filename = basename($payment->bukti_pembayaran);
            $possiblePaths = [
                $uploadPath . '/' . $payment->bukti_pembayaran,
                $uploadPath . '/payment-proofs/' . $filename,
                $uploadPath . '/' . $filename,
            ];
            
            $foundPath = null;
            foreach ($possiblePaths as $path) {
                if (file_exists($path)) {
                    $foundPath = $path;
                    break;
                }
            }
            
            if ($foundPath) {
                // Update database with correct path
                $correctPath = 'payment-proofs/' . $filename;
                
                $payment->bukti_pembayaran = $correctPath;
                $payment->save();
                
                $results[] = ['type' => 'success', 'message' => "✓ FIXED: Updated to {$correctPath}"];
                $results[] = ['type' => 'info', 'message' => "  File found at: {$foundPath}"];
                $fixed++;
            } else {
                $results[] = ['type' => 'error', 'message' => '✗ File NOT FOUND in any location'];
                $notFound++;
            }
        }
        
        $results[] = ['type' => 'info', 'message' => ''];
    }
    
    $results[] = ['type' => 'info', 'message' => '=== SUMMARY ==='];
    $results[] = ['type' => 'info', 'message' => ''];
    $results[] = ['type' => 'success', 'message' => "Already correct: {$alreadyCorrect}"];
    $results[] = ['type' => 'success', 'message' => "Fixed: {$fixed}"];
    $results[] = ['type' => 'error', 'message' => "Not found: {$notFound}"];
    $results[] = ['type' => 'info', 'message' => "Total processed: {$payments->count()}"];
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Fix Payment Proofs Path</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 3px solid #4CAF50; padding-bottom: 10px; }
        .result { padding: 12px 15px; margin: 8px 0; border-radius: 4px; border-left: 4px solid; font-size: 14px; font-family: monospace; white-space: pre-wrap; word-break: break-all; }
        .success { background: #e8f5e9; border-color: #4CAF50; color: #2e7d32; }
        .info { background: #e3f2fd; border-color: #2196F3; color: #1565c0; }
        .warning { background: #fff3e0; border-color: #ff9800; color: #e65100; }
        .error { background: #ffebee; border-color: #f44336; color: #c62828; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Fix Payment Proofs Path</h1>
        
        <h2>Results:</h2>
        <div style="max-height: 600px; overflow-y: auto; border: 1px solid #ddd; border-radius: 4px; padding: 10px;">
            <?php foreach ($results as $result): ?>
                <div class="result <?= $result['type'] ?>">
<?= htmlspecialchars($result['message']) ?></div>
            <?php endforeach; ?>
        </div>
        
        <div style="margin-top: 20px; text-align: center;">
            <a href="javascript:location.reload()" style="display: inline-block; padding: 12px 24px; background: #4CAF50; color: white; text-decoration: none; border-radius: 4px; font-weight: 500;">
                🔄 Refresh
            </a>
        </div>
    </div>
</body>
</html>
