<?php
/**
 * List All Files in Storage
 */

$storagePath = __DIR__ . '/../trading_app/storage/app/public';

if (!is_dir($storagePath)) {
    die("Storage path not found: {$storagePath}");
}

function listFiles($dir, $prefix = '') {
    $results = [];
    $items = @scandir($dir);
    
    if (!$items) {
        return $results;
    }
    
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        
        $fullPath = $dir . '/' . $item;
        $relativePath = $prefix . $item;
        
        if (is_dir($fullPath)) {
            $results[] = [
                'type' => 'dir',
                'path' => $relativePath,
                'size' => null,
                'perms' => substr(sprintf('%o', fileperms($fullPath)), -4),
            ];
            // Recursively list subdirectory
            $results = array_merge($results, listFiles($fullPath, $relativePath . '/'));
        } else {
            $results[] = [
                'type' => 'file',
                'path' => $relativePath,
                'size' => filesize($fullPath),
                'perms' => substr(sprintf('%o', fileperms($fullPath)), -4),
            ];
        }
    }
    
    return $results;
}

$files = listFiles($storagePath);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Storage Files List</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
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
            margin-bottom: 20px;
            font-size: 28px;
        }
        .stats {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .stat-item {
            text-align: center;
        }
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #667eea;
        }
        .stat-label {
            font-size: 14px;
            color: #7f8c8d;
            margin-top: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 13px;
        }
        th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: 600;
        }
        td {
            padding: 10px 12px;
            border-bottom: 1px solid #e1e8ed;
        }
        tr:hover {
            background: #f8f9fa;
        }
        .file { color: #2c3e50; }
        .dir { color: #667eea; font-weight: 600; }
        .perms { 
            font-family: monospace; 
            background: #f8f9fa; 
            padding: 2px 6px; 
            border-radius: 3px;
            font-size: 12px;
        }
        .size { 
            text-align: right; 
            color: #7f8c8d;
        }
        .test-link {
            color: #667eea;
            text-decoration: none;
            font-size: 11px;
        }
        .test-link:hover {
            text-decoration: underline;
        }
        .filter-box {
            margin-bottom: 20px;
        }
        .filter-box input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e1e8ed;
            border-radius: 6px;
            font-size: 14px;
        }
        .filter-box input:focus {
            outline: none;
            border-color: #667eea;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📂 Storage Files List</h1>
        
        <div class="stats">
            <div class="stat-item">
                <div class="stat-number"><?= count(array_filter($files, fn($f) => $f['type'] === 'dir')) ?></div>
                <div class="stat-label">Directories</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?= count(array_filter($files, fn($f) => $f['type'] === 'file')) ?></div>
                <div class="stat-label">Files</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?= round(array_sum(array_column(array_filter($files, fn($f) => $f['type'] === 'file'), 'size')) / 1024 / 1024, 2) ?> MB</div>
                <div class="stat-label">Total Size</div>
            </div>
        </div>
        
        <div class="filter-box">
            <input type="text" id="filterInput" placeholder="🔍 Filter by filename..." onkeyup="filterTable()">
        </div>
        
        <table id="filesTable">
            <thead>
                <tr>
                    <th style="width: 50px;">Type</th>
                    <th>Path</th>
                    <th style="width: 100px; text-align: right;">Size</th>
                    <th style="width: 80px;">Perms</th>
                    <th style="width: 100px;">Test</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($files as $file): ?>
                    <tr>
                        <td class="<?= $file['type'] ?>">
                            <?= $file['type'] === 'dir' ? '📁' : '📄' ?>
                        </td>
                        <td class="<?= $file['type'] ?>">
                            <?= htmlspecialchars($file['path']) ?>
                        </td>
                        <td class="size">
                            <?php if ($file['type'] === 'file'): ?>
                                <?php if ($file['size'] < 1024): ?>
                                    <?= $file['size'] ?> B
                                <?php elseif ($file['size'] < 1024 * 1024): ?>
                                    <?= round($file['size'] / 1024, 2) ?> KB
                                <?php else: ?>
                                    <?= round($file['size'] / 1024 / 1024, 2) ?> MB
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="perms"><?= $file['perms'] ?></span>
                        </td>
                        <td>
                            <?php if ($file['type'] === 'file'): ?>
                                <a href="test-direct-image.php?file=<?= urlencode($file['path']) ?>" 
                                   target="_blank" 
                                   class="test-link">
                                    🔗 Test
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <script>
        function filterTable() {
            const input = document.getElementById('filterInput');
            const filter = input.value.toLowerCase();
            const table = document.getElementById('filesTable');
            const rows = table.getElementsByTagName('tr');
            
            for (let i = 1; i < rows.length; i++) {
                const pathCell = rows[i].getElementsByTagName('td')[1];
                if (pathCell) {
                    const textValue = pathCell.textContent || pathCell.innerText;
                    if (textValue.toLowerCase().indexOf(filter) > -1) {
                        rows[i].style.display = '';
                    } else {
                        rows[i].style.display = 'none';
                    }
                }
            }
        }
    </script>
</body>
</html>
