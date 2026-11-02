<?php
/**
 * Fix Image Paths in Database
 * 
 * This script verifies and normalizes all image paths stored in the database
 * to ensure they work correctly with the updated model URL attributes that
 * now use asset() helper instead of hardcoded /storage/ paths.
 * 
 * What this script does:
 * - Checks all image-related columns across multiple tables
 * - Verifies files exist in storage/app/public
 * - Normalizes paths to be relative to storage/ (e.g., "deposits/10/image.jpg")
 * - Reports any missing files
 * 
 * IMPORTANT: Run this AFTER deploying code changes and BEFORE updating APP_URL
 */

// === CONFIGURATION ===
// Adjust these paths for your production server structure
// Based on your index.php: public_html/ (web root) and trading_app/ (Laravel app)

// If script is placed in public_html/, Laravel app is in ../trading_app/
$laravelPath = __DIR__ . '/../trading_app';

// Check if we can find the Laravel installation
if (!file_exists($laravelPath . '/vendor/autoload.php')) {
    // Fallback: maybe script is in Laravel root itself
    $laravelPath = __DIR__;
}

$vendorPath = $laravelPath . '/vendor/autoload.php';
$bootstrapPath = $laravelPath . '/bootstrap/app.php';

// Verify paths exist
if (!file_exists($vendorPath)) {
    die("ERROR: Cannot find vendor/autoload.php at: {$vendorPath}\n\nPlease adjust the \$laravelPath in this script.");
}

if (!file_exists($bootstrapPath)) {
    die("ERROR: Cannot find bootstrap/app.php at: {$bootstrapPath}\n\nPlease adjust the \$laravelPath in this script.");
}

require_once $vendorPath;

$app = require_once $bootstrapPath;
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Deposit;
use App\Models\Withdrawal;
use App\Models\KycSubmission;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Models\ChatMessage;
use Illuminate\Support\Facades\Artisan;

$results = [];
$results[] = ['type' => 'info', 'message' => '=== FIX IMAGE PATHS IN DATABASE ==='];
$results[] = ['type' => 'info', 'message' => 'Script started: ' . date('Y-m-d H:i:s')];
$results[] = ['type' => 'info', 'message' => ''];

// Storage path (storage/app/public)
$storagePath = storage_path('app/public');
$results[] = ['type' => 'info', 'message' => "Storage path: {$storagePath}"];
$results[] = ['type' => 'info', 'message' => ''];

// === COUNTERS ===
$totalProcessed = 0;
$totalFixed = 0;
$totalAlreadyCorrect = 0;
$totalMissing = 0;

// === HELPER FUNCTION ===
function normalizeImagePath(?string $path): ?string
{
    if (empty($path)) {
        return null;
    }
    
    // Remove any leading slashes or "storage/" prefix
    $path = ltrim($path, '/');
    $path = preg_replace('#^storage/#', '', $path);
    
    return $path;
}

function verifyAndFixPath(?string $currentPath, string $storagePath, string $identifier): array
{
    if (empty($currentPath)) {
        return ['status' => 'empty', 'newPath' => null, 'fileExists' => false];
    }
    
    // Normalize the path
    $normalizedPath = normalizeImagePath($currentPath);
    $fullPath = $storagePath . '/' . $normalizedPath;
    
    // Check if file exists
    $fileExists = file_exists($fullPath);
    
    // Check if path was changed during normalization
    $wasChanged = ($normalizedPath !== $currentPath);
    
    $result = [
        'status' => $fileExists ? ($wasChanged ? 'fixed' : 'correct') : 'missing',
        'newPath' => $normalizedPath,
        'fileExists' => $fileExists,
        'originalPath' => $currentPath,
        'fullPath' => $fullPath,
    ];
    
    return $result;
}

// ========================================
// 1. FIX DEPOSIT PROOF IMAGES
// ========================================
$results[] = ['type' => 'info', 'message' => '=== 1. DEPOSITS (proof_image) ==='];
$results[] = ['type' => 'info', 'message' => ''];

$deposits = Deposit::whereNotNull('proof_image')->get();
$results[] = ['type' => 'info', 'message' => "Found {$deposits->count()} deposits with proof images"];

if ($deposits->isNotEmpty()) {
    foreach ($deposits as $deposit) {
        $identifier = "Deposit #{$deposit->id}";
        $verification = verifyAndFixPath($deposit->proof_image, $storagePath, $identifier);
        
        $totalProcessed++;
        
        if ($verification['status'] === 'fixed') {
            $deposit->proof_image = $verification['newPath'];
            $deposit->save();
            $results[] = ['type' => 'success', 'message' => "✓ {$identifier}: FIXED"];
            $results[] = ['type' => 'info', 'message' => "  From: {$verification['originalPath']}"];
            $results[] = ['type' => 'info', 'message' => "  To:   {$verification['newPath']}"];
            $totalFixed++;
        } elseif ($verification['status'] === 'correct') {
            $results[] = ['type' => 'success', 'message' => "✓ {$identifier}: Already correct"];
            $totalAlreadyCorrect++;
        } else {
            $results[] = ['type' => 'error', 'message' => "✗ {$identifier}: FILE MISSING"];
            $results[] = ['type' => 'info', 'message' => "  Path: {$verification['originalPath']}"];
            $results[] = ['type' => 'info', 'message' => "  Expected at: {$verification['fullPath']}"];
            $totalMissing++;
        }
    }
}

$results[] = ['type' => 'info', 'message' => ''];

// ========================================
// 2. FIX WITHDRAWAL PROOF IMAGES
// ========================================
$results[] = ['type' => 'info', 'message' => '=== 2. WITHDRAWALS (proof_image) ==='];
$results[] = ['type' => 'info', 'message' => ''];

$withdrawals = Withdrawal::whereNotNull('proof_image')->get();
$results[] = ['type' => 'info', 'message' => "Found {$withdrawals->count()} withdrawals with proof images"];

if ($withdrawals->isNotEmpty()) {
    foreach ($withdrawals as $withdrawal) {
        $identifier = "Withdrawal #{$withdrawal->id}";
        $verification = verifyAndFixPath($withdrawal->proof_image, $storagePath, $identifier);
        
        $totalProcessed++;
        
        if ($verification['status'] === 'fixed') {
            $withdrawal->proof_image = $verification['newPath'];
            $withdrawal->save();
            $results[] = ['type' => 'success', 'message' => "✓ {$identifier}: FIXED"];
            $results[] = ['type' => 'info', 'message' => "  From: {$verification['originalPath']}"];
            $results[] = ['type' => 'info', 'message' => "  To:   {$verification['newPath']}"];
            $totalFixed++;
        } elseif ($verification['status'] === 'correct') {
            $results[] = ['type' => 'success', 'message' => "✓ {$identifier}: Already correct"];
            $totalAlreadyCorrect++;
        } else {
            $results[] = ['type' => 'error', 'message' => "✗ {$identifier}: FILE MISSING"];
            $results[] = ['type' => 'info', 'message' => "  Path: {$verification['originalPath']}"];
            $totalMissing++;
        }
    }
}

$results[] = ['type' => 'info', 'message' => ''];

// ========================================
// 3. FIX KYC SUBMISSION IMAGES
// ========================================
$results[] = ['type' => 'info', 'message' => '=== 3. KYC SUBMISSIONS (id_front, id_back, selfie) ==='];
$results[] = ['type' => 'info', 'message' => ''];

$kycSubmissions = KycSubmission::where(function($query) {
    $query->whereNotNull('id_front')
          ->orWhereNotNull('id_back')
          ->orWhereNotNull('selfie');
})->get();

$results[] = ['type' => 'info', 'message' => "Found {$kycSubmissions->count()} KYC submissions with images"];

if ($kycSubmissions->isNotEmpty()) {
    foreach ($kycSubmissions as $kyc) {
        $identifier = "KYC #{$kyc->id} (User: {$kyc->user->name})";
        
        // Check id_front
        if ($kyc->id_front) {
            $verification = verifyAndFixPath($kyc->id_front, $storagePath, $identifier);
            $totalProcessed++;
            
            if ($verification['status'] === 'fixed') {
                $kyc->id_front = $verification['newPath'];
                $kyc->save();
                $results[] = ['type' => 'success', 'message' => "✓ {$identifier} [id_front]: FIXED"];
                $totalFixed++;
            } elseif ($verification['status'] === 'correct') {
                $results[] = ['type' => 'success', 'message' => "✓ {$identifier} [id_front]: Already correct"];
                $totalAlreadyCorrect++;
            } else {
                $results[] = ['type' => 'error', 'message' => "✗ {$identifier} [id_front]: FILE MISSING"];
                $totalMissing++;
            }
        }
        
        // Check id_back
        if ($kyc->id_back) {
            $verification = verifyAndFixPath($kyc->id_back, $storagePath, $identifier);
            $totalProcessed++;
            
            if ($verification['status'] === 'fixed') {
                $kyc->id_back = $verification['newPath'];
                $kyc->save();
                $results[] = ['type' => 'success', 'message' => "✓ {$identifier} [id_back]: FIXED"];
                $totalFixed++;
            } elseif ($verification['status'] === 'correct') {
                $results[] = ['type' => 'success', 'message' => "✓ {$identifier} [id_back]: Already correct"];
                $totalAlreadyCorrect++;
            } else {
                $results[] = ['type' => 'error', 'message' => "✗ {$identifier} [id_back]: FILE MISSING"];
                $totalMissing++;
            }
        }
        
        // Check selfie
        if ($kyc->selfie) {
            $verification = verifyAndFixPath($kyc->selfie, $storagePath, $identifier);
            $totalProcessed++;
            
            if ($verification['status'] === 'fixed') {
                $kyc->selfie = $verification['newPath'];
                $kyc->save();
                $results[] = ['type' => 'success', 'message' => "✓ {$identifier} [selfie]: FIXED"];
                $totalFixed++;
            } elseif ($verification['status'] === 'correct') {
                $results[] = ['type' => 'success', 'message' => "✓ {$identifier} [selfie]: Already correct"];
                $totalAlreadyCorrect++;
            } else {
                $results[] = ['type' => 'error', 'message' => "✗ {$identifier} [selfie]: FILE MISSING"];
                $totalMissing++;
            }
        }
    }
}

$results[] = ['type' => 'info', 'message' => ''];

// ========================================
// 4. FIX PAYMENT METHOD QR IMAGES
// ========================================
$results[] = ['type' => 'info', 'message' => '=== 4. PAYMENT METHODS (qr_image) ==='];
$results[] = ['type' => 'info', 'message' => ''];

$paymentMethods = PaymentMethod::whereNotNull('qr_image')->get();
$results[] = ['type' => 'info', 'message' => "Found {$paymentMethods->count()} payment methods with QR images"];

if ($paymentMethods->isNotEmpty()) {
    foreach ($paymentMethods as $method) {
        $identifier = "PaymentMethod #{$method->id} ({$method->label})";
        $verification = verifyAndFixPath($method->qr_image, $storagePath, $identifier);
        
        $totalProcessed++;
        
        if ($verification['status'] === 'fixed') {
            $method->qr_image = $verification['newPath'];
            $method->save();
            $results[] = ['type' => 'success', 'message' => "✓ {$identifier}: FIXED"];
            $results[] = ['type' => 'info', 'message' => "  From: {$verification['originalPath']}"];
            $results[] = ['type' => 'info', 'message' => "  To:   {$verification['newPath']}"];
            $totalFixed++;
        } elseif ($verification['status'] === 'correct') {
            $results[] = ['type' => 'success', 'message' => "✓ {$identifier}: Already correct"];
            $totalAlreadyCorrect++;
        } else {
            $results[] = ['type' => 'error', 'message' => "✗ {$identifier}: FILE MISSING"];
            $results[] = ['type' => 'info', 'message' => "  Path: {$verification['originalPath']}"];
            $totalMissing++;
        }
    }
}

$results[] = ['type' => 'info', 'message' => ''];

// ========================================
// 5. FIX USER PROFILE PHOTOS
// ========================================
$results[] = ['type' => 'info', 'message' => '=== 5. USERS (profile_photo) ==='];
$results[] = ['type' => 'info', 'message' => ''];

$users = User::whereNotNull('profile_photo')->get();
$results[] = ['type' => 'info', 'message' => "Found {$users->count()} users with profile photos"];

if ($users->isNotEmpty()) {
    foreach ($users as $user) {
        $identifier = "User #{$user->id} ({$user->name})";
        $verification = verifyAndFixPath($user->profile_photo, $storagePath, $identifier);
        
        $totalProcessed++;
        
        if ($verification['status'] === 'fixed') {
            $user->profile_photo = $verification['newPath'];
            $user->save();
            $results[] = ['type' => 'success', 'message' => "✓ {$identifier}: FIXED"];
            $results[] = ['type' => 'info', 'message' => "  From: {$verification['originalPath']}"];
            $results[] = ['type' => 'info', 'message' => "  To:   {$verification['newPath']}"];
            $totalFixed++;
        } elseif ($verification['status'] === 'correct') {
            $results[] = ['type' => 'success', 'message' => "✓ {$identifier}: Already correct"];
            $totalAlreadyCorrect++;
        } else {
            $results[] = ['type' => 'error', 'message' => "✗ {$identifier}: FILE MISSING"];
            $results[] = ['type' => 'info', 'message' => "  Path: {$verification['originalPath']}"];
            $totalMissing++;
        }
    }
}

$results[] = ['type' => 'info', 'message' => ''];

// ========================================
// 6. FIX CHAT MESSAGE ATTACHMENTS
// ========================================
$results[] = ['type' => 'info', 'message' => '=== 6. CHAT MESSAGES (attachment_path) ==='];
$results[] = ['type' => 'info', 'message' => ''];

$chatMessages = ChatMessage::whereNotNull('attachment_path')
    ->whereIn('type', ['image', 'document']) // Skip audio/video as they use route()
    ->get();
$results[] = ['type' => 'info', 'message' => "Found {$chatMessages->count()} chat messages with attachments (image/document)"];

if ($chatMessages->isNotEmpty()) {
    foreach ($chatMessages as $message) {
        $identifier = "ChatMessage #{$message->id}";
        $verification = verifyAndFixPath($message->attachment_path, $storagePath, $identifier);
        
        $totalProcessed++;
        
        if ($verification['status'] === 'fixed') {
            $message->attachment_path = $verification['newPath'];
            $message->save();
            $results[] = ['type' => 'success', 'message' => "✓ {$identifier}: FIXED"];
            $results[] = ['type' => 'info', 'message' => "  From: {$verification['originalPath']}"];
            $results[] = ['type' => 'info', 'message' => "  To:   {$verification['newPath']}"];
            $totalFixed++;
        } elseif ($verification['status'] === 'correct') {
            $results[] = ['type' => 'success', 'message' => "✓ {$identifier}: Already correct"];
            $totalAlreadyCorrect++;
        } else {
            $results[] = ['type' => 'error', 'message' => "✗ {$identifier}: FILE MISSING"];
            $results[] = ['type' => 'info', 'message' => "  Path: {$verification['originalPath']}"];
            $totalMissing++;
        }
    }
}

$results[] = ['type' => 'info', 'message' => ''];

// ========================================
// SUMMARY
// ========================================
$results[] = ['type' => 'info', 'message' => '=== SUMMARY ==='];
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'success', 'message' => "✓ Already correct: {$totalAlreadyCorrect}"];
$results[] = ['type' => 'success', 'message' => "✓ Fixed: {$totalFixed}"];
$results[] = ['type' => 'error', 'message' => "✗ Missing files: {$totalMissing}"];
$results[] = ['type' => 'info', 'message' => "Total processed: {$totalProcessed}"];
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => 'Script completed: ' . date('Y-m-d H:i:s')];

if ($totalMissing > 0) {
    $results[] = ['type' => 'warning', 'message' => ''];
    $results[] = ['type' => 'warning', 'message' => "⚠️  WARNING: {$totalMissing} files are missing from storage!"];
    $results[] = ['type' => 'warning', 'message' => 'These records exist in the database but their files are not found in storage/app/public.'];
    $results[] = ['type' => 'warning', 'message' => 'You may want to investigate why these files are missing.'];
}

// ========================================
// AUTO-FIX PRODUCTION CONFIGURATION
// ========================================
$results[] = ['type' => 'info', 'message' => ''];
$results[] = ['type' => 'info', 'message' => '=== AUTO-FIX PRODUCTION CONFIGURATION ==='];
$results[] = ['type' => 'info', 'message' => ''];

$autoFixActions = [];

// 1. Check and create storage symlink
$results[] = ['type' => 'info', 'message' => '1. Checking storage symlink...'];
try {
    $publicPath = $laravelPath . '/../public_html';
    $symlinkPath = $publicPath . '/storage';
    $targetPath = $laravelPath . '/storage/app/public';
    
    if (!file_exists($symlinkPath)) {
        $results[] = ['type' => 'warning', 'message' => '   Storage symlink does NOT exist'];
        $results[] = ['type' => 'info', 'message' => '   Creating symlink...'];
        
        // Try to create symlink
        if (@symlink($targetPath, $symlinkPath)) {
            $results[] = ['type' => 'success', 'message' => '   ✓ Storage symlink created successfully!'];
            $autoFixActions[] = 'Created storage symlink';
        } else {
            // Fallback: use Artisan via exec/passthru
            $results[] = ['type' => 'info', 'message' => '   Trying via artisan storage:link...'];
            chdir($laravelPath);
            
            // Try different execution methods
            $executed = false;
            $output = '';
            
            // Method 1: Try Artisan::call() directly (most reliable in Laravel context)
            try {
                Artisan::call('storage:link');
                $output = Artisan::output();
                if (file_exists($symlinkPath)) {
                    $results[] = ['type' => 'success', 'message' => '   ✓ Storage symlink created via artisan!'];
                    $autoFixActions[] = 'Created storage symlink via artisan';
                    $executed = true;
                }
            } catch (Exception $e) {
                $output = $e->getMessage();
            }
            
            if (!$executed) {
                $results[] = ['type' => 'error', 'message' => '   ✗ Failed to create symlink automatically'];
                $results[] = ['type' => 'warning', 'message' => '   Please run manually: php artisan storage:link'];
                if ($output) {
                    $results[] = ['type' => 'info', 'message' => '   Details: ' . $output];
                }
            }
        }
    } else {
        $results[] = ['type' => 'success', 'message' => '   ✓ Storage symlink already exists'];
    }
} catch (Exception $e) {
    $results[] = ['type' => 'error', 'message' => '   ✗ Error: ' . $e->getMessage()];
}

$results[] = ['type' => 'info', 'message' => ''];

// 2. Clear config cache
$results[] = ['type' => 'info', 'message' => '2. Clearing config cache...'];
try {
    Artisan::call('config:clear');
    $output = Artisan::output();
    $results[] = ['type' => 'success', 'message' => '   ✓ Config cache cleared'];
    if ($output) {
        $results[] = ['type' => 'info', 'message' => '   ' . trim($output)];
    }
    $autoFixActions[] = 'Cleared config cache';
} catch (Exception $e) {
    $results[] = ['type' => 'error', 'message' => '   ✗ Error: ' . $e->getMessage()];
}

$results[] = ['type' => 'info', 'message' => ''];

// 3. Rebuild config cache
$results[] = ['type' => 'info', 'message' => '3. Rebuilding config cache...'];
try {
    Artisan::call('config:cache');
    $output = Artisan::output();
    $results[] = ['type' => 'success', 'message' => '   ✓ Config cache rebuilt'];
    if ($output) {
        $results[] = ['type' => 'info', 'message' => '   ' . trim($output)];
    }
    $autoFixActions[] = 'Rebuilt config cache';
} catch (Exception $e) {
    $results[] = ['type' => 'error', 'message' => '   ✗ Error: ' . $e->getMessage()];
}

$results[] = ['type' => 'info', 'message' => ''];

// 4. Check APP_URL in .env
$results[] = ['type' => 'info', 'message' => '4. Checking APP_URL configuration...'];
try {
    $envFile = $laravelPath . '/.env';
    if (file_exists($envFile)) {
        $envContent = file_get_contents($envFile);
        
        // Check current APP_URL
        if (preg_match('/^APP_URL=(.+)$/m', $envContent, $matches)) {
            $currentUrl = trim($matches[1]);
            $results[] = ['type' => 'info', 'message' => "   Current APP_URL: {$currentUrl}"];
            
            // Check if it's set to localhost/127.0.0.1
            if (strpos($currentUrl, '127.0.0.1') !== false || strpos($currentUrl, 'localhost') !== false) {
                $results[] = ['type' => 'warning', 'message' => '   ⚠️  APP_URL is set to local address!'];
                $results[] = ['type' => 'warning', 'message' => '   This will cause CORS errors for images.'];
                $results[] = ['type' => 'info', 'message' => ''];
                $results[] = ['type' => 'warning', 'message' => '   MANUAL ACTION REQUIRED:'];
                $results[] = ['type' => 'warning', 'message' => '   Please update .env file and change:'];
                $results[] = ['type' => 'warning', 'message' => "   FROM: {$currentUrl}"];
                $results[] = ['type' => 'warning', 'message' => '   TO:   https://indaxtc.com'];
                $results[] = ['type' => 'warning', 'message' => ''];
                $results[] = ['type' => 'warning', 'message' => '   Then re-run this script to rebuild config cache.'];
            } else {
                $results[] = ['type' => 'success', 'message' => '   ✓ APP_URL is correctly configured'];
            }
        } else {
            $results[] = ['type' => 'warning', 'message' => '   ⚠️  APP_URL not found in .env'];
        }
    } else {
        $results[] = ['type' => 'error', 'message' => '   ✗ .env file not found'];
    }
} catch (Exception $e) {
    $results[] = ['type' => 'error', 'message' => '   ✗ Error: ' . $e->getMessage()];
}

$results[] = ['type' => 'info', 'message' => ''];

// Summary of auto-fix actions
if (!empty($autoFixActions)) {
    $results[] = ['type' => 'info', 'message' => '=== AUTO-FIX ACTIONS COMPLETED ==='];
    $results[] = ['type' => 'info', 'message' => ''];
    foreach ($autoFixActions as $action) {
        $results[] = ['type' => 'success', 'message' => "✓ {$action}"];
    }
    $results[] = ['type' => 'info', 'message' => ''];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Image Paths in Database</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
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
            margin-bottom: 10px;
            font-size: 32px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .subtitle {
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        h2 {
            color: #34495e;
            margin-top: 30px;
            margin-bottom: 15px;
            font-size: 20px;
        }
        .results-container {
            max-height: 700px; 
            overflow-y: auto; 
            border: 2px solid #e1e8ed; 
            border-radius: 8px; 
            padding: 20px;
            background: #f8f9fa;
        }
        .result { 
            padding: 12px 16px; 
            margin: 6px 0; 
            border-radius: 6px; 
            border-left: 4px solid; 
            font-size: 14px; 
            font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', 'Consolas', monospace;
            white-space: pre-wrap; 
            word-break: break-all;
            line-height: 1.5;
        }
        .success { 
            background: #d4edda; 
            border-color: #28a745; 
            color: #155724; 
        }
        .info { 
            background: #d1ecf1; 
            border-color: #17a2b8; 
            color: #0c5460; 
        }
        .warning { 
            background: #fff3cd; 
            border-color: #ffc107; 
            color: #856404; 
        }
        .error { 
            background: #f8d7da; 
            border-color: #dc3545; 
            color: #721c24; 
        }
        .summary-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 8px;
            margin-top: 30px;
        }
        .summary-box h3 {
            margin-bottom: 15px;
            font-size: 18px;
        }
        .summary-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        .stat-card {
            background: rgba(255, 255, 255, 0.2);
            padding: 15px;
            border-radius: 6px;
            backdrop-filter: blur(10px);
        }
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .stat-label {
            font-size: 13px;
            opacity: 0.9;
        }
        .button-group {
            margin-top: 30px; 
            text-align: center;
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-block; 
            padding: 14px 28px; 
            color: white; 
            text-decoration: none; 
            border-radius: 6px; 
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 15px;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .btn-secondary {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        .emoji {
            font-size: 28px;
        }
        
        /* Scrollbar styling */
        .results-container::-webkit-scrollbar {
            width: 10px;
        }
        .results-container::-webkit-scrollbar-track {
            background: #e1e8ed;
            border-radius: 4px;
        }
        .results-container::-webkit-scrollbar-thumb {
            background: #667eea;
            border-radius: 4px;
        }
        .results-container::-webkit-scrollbar-thumb:hover {
            background: #764ba2;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>
            <span class="emoji">🔧</span>
            Fix Image Paths in Database
        </h1>
        
        <p class="subtitle">
            This script normalizes all image paths in the database to ensure compatibility with the updated model URL attributes.<br>
            All paths are verified against storage/app/public and normalized to relative format (e.g., "deposits/10/image.jpg").
        </p>
        
        <div class="summary-box">
            <h3>📊 Execution Summary</h3>
            <div class="summary-stats">
                <div class="stat-card">
                    <div class="stat-number"><?= $totalProcessed ?></div>
                    <div class="stat-label">Total Processed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= $totalAlreadyCorrect ?></div>
                    <div class="stat-label">Already Correct</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= $totalFixed ?></div>
                    <div class="stat-label">Fixed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= $totalMissing ?></div>
                    <div class="stat-label">Missing Files</div>
                </div>
            </div>
        </div>
        
        <h2>📝 Detailed Results:</h2>
        <div class="results-container">
            <?php foreach ($results as $result): ?>
                <div class="result <?= $result['type'] ?>"><?= htmlspecialchars($result['message']) ?></div>
            <?php endforeach; ?>
        </div>
        
        <div class="button-group">
            <a href="javascript:location.reload()" class="btn btn-primary">
                🔄 Refresh & Re-run
            </a>
            <a href="javascript:window.print()" class="btn btn-secondary">
                🖨️ Print Results
            </a>
        </div>
    </div>
</body>
</html>
