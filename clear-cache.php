<?php
/**
 * Clear All Laravel Caches
 */

$laravelPath = __DIR__ . '/../trading_app';

if (!file_exists($laravelPath . '/artisan')) {
    $laravelPath = __DIR__;
}

require_once $laravelPath . '/vendor/autoload.php';
$app = require_once $laravelPath . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Artisan;

$results = [];
$results[] = ['type' => 'info', 'message' => '=== CLEAR LARAVEL CACHES ==='];
$results[] = ['type' => 'info', 'message' => 'Started: ' . date('Y-m-d H:i:s')];
$results[] = ['type' => 'info', 'message' => ''];

// 1. Clear route cache
$results[] = ['type' => 'info', 'message' => '1. Clearing route cache...'];
try {
    Artisan::call('route:clear');
    $results[] = ['type' => 'success', 'message' => '   ✓ Route cache cleared'];
} catch (Exception $e) {
    $results[] = ['type' => 'error', 'message' => '   ✗ Error: ' . $e->getMessage()];
}

// 2. Clear config cache
$results[] = ['type' => 'info', 'message' => '2. Clearing config cache...'];
try {
    Artisan::call('config:clear');
    $results[] = ['type' => 'success', 'message' => '   ✓ Config cache cleared'];
} catch (Exception $e) {
    $results[] = ['type' => 'error', 'message' => '   ✗ Error: ' . $e->getMessage()];
}

// 3. Clear view cache
$results[] = ['type' => 'info', 'message' => '3. Clearing view cache...'];
try {
    Artisan::call('view:clear');
    $results[] = ['type' => 'success', 'message' => '   ✓ View cache cleared'];
} catch (Exception $e) {
    $results[] = ['type' => 'error', 'message' => '   ✗ Error: ' . $e->getMessage()];
}

// 4. Clear application cache
$results[] = ['type' => 'info', 'message' => '4. Clearing application cache...'];
try {
    Artisan::call('cache:clear');
    $results[] = ['type' => 'success', 'message' => '   ✓ Application cache cleared'];
} catch (Exception $e) {
    $results[] = ['type' => 'error', 'message' => '   ✗ Error: ' . $e->getMessage()];
}

$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'success', 'message' => '✅ All caches cleared!'];
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => 'Now test your images at:'];
$results[] = ['type' => 'info', 'message' => 'https://indaxtc.com/admin/settings'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clear Laravel Caches</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            padding: 20px; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .container { 
            max-width: 800px; 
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
            font-size: 14px; 
            font-family: 'Monaco', 'Consolas', monospace;
            line-height: 1.6;
        }
        .success { background: #d4edda; border-color: #28a745; color: #155724; }
        .info { background: #d1ecf1; border-color: #17a2b8; color: #0c5460; }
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
    </style>
</head>
<body>
    <div class="container">
        <h1>🧹 Clear Laravel Caches</h1>
        
        <?php foreach ($results as $result): ?>
            <div class="result <?= $result['type'] ?>"><?= htmlspecialchars($result['message']) ?></div>
        <?php endforeach; ?>
        
        <div class="button-group">
            <a href="https://indaxtc.com/admin/settings" class="btn">🔗 Test Admin Settings</a>
            <a href="javascript:location.reload()" class="btn" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">🔄 Refresh</a>
        </div>
    </div>
</body>
</html>
