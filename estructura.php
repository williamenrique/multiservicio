<?php
/**
 * VISUALIZADOR DE ESTRUCTURA DE ARCHIVOS (RAÍZ DEL SISTEMA)
 * Muestra todos los archivos y carpetas dentro de la raíz del sistema y sus subcarpetas.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

define('MAX_SCAN_DEPTH', 50);

// Raíz estricta del sistema (solo este directorio y lo que está dentro de él)
$systemRoot = realpath(__DIR__);
$rootPath = $systemRoot;

// Si se pasa ?path=..., validar que esté dentro de $systemRoot
$customPath = isset($_GET['path']) ? trim($_GET['path']) : '';
if ($customPath !== '') {
    $candidate = is_dir($customPath)
        ? realpath($customPath)
        : realpath($systemRoot . DIRECTORY_SEPARATOR . $customPath);

    if ($candidate !== false && is_dir($candidate)) {
        $normalizedRoot = rtrim(strtolower($systemRoot), '\\/');
        $normalizedCandidate = rtrim(strtolower($candidate), '\\/');
        if ($normalizedCandidate === $normalizedRoot || strpos($normalizedCandidate, $normalizedRoot . DIRECTORY_SEPARATOR) === 0) {
            $rootPath = $candidate;
        }
    }
}

$excludeDirs = ['.git', 'vendor', 'node_modules', 'cache', 'tmp', '.idea', '.vscode'];
$excludeFiles = ['.env', '.gitignore', '.htaccess', 'composer.json', 'composer.lock', 'package.json', 'package-lock.json'];

function getIcon($name, $isDir = false)
{
    if ($isDir) {
        return '📁';
    }

    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

    $icons = [
        'php' => '🐘',
        'html' => '🌐',
        'css' => '🎨',
        'js' => '📜',
        'json' => '📋',
        'xml' => '📄',
        'sql' => '🗄️',
        'txt' => '📝',
        'md' => '📖',
        'log' => '📊',
        'png' => '🖼️',
        'jpg' => '🖼️',
        'jpeg' => '🖼️',
        'gif' => '🖼️',
        'svg' => '🖼️',
        'ico' => '🖼️',
        'pdf' => '📕',
        'doc' => '📘',
        'docx' => '📘',
        'xls' => '📗',
        'xlsx' => '📗',
        'ppt' => '📙',
        'pptx' => '📙',
        'zip' => '📦',
        'rar' => '📦',
        'tar' => '📦',
        'gz' => '📦',
        'exe' => '⚙️',
        'sh' => '💻',
        'bat' => '💻',
        'yml' => '📋',
        'yaml' => '📋',
        'ini' => '⚙️',
        'conf' => '⚙️',
        'htaccess' => '🔒',
        'env' => '🔐',
        'lock' => '🔒',
    ];

    return $icons[$ext] ?? '📄';
}

function getColor($name, $isDir = false)
{
    if ($isDir) {
        return '#2c3e50';
    }

    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

    $colors = [
        'php' => '#777BB4',
        'html' => '#E34F26',
        'css' => '#1572B6',
        'js' => '#b59b00',
        'json' => '#000000',
        'sql' => '#4479A1',
        'md' => '#083FA1',
        'log' => '#FF6B6B',
        'pdf' => '#FF0000',
        'zip' => '#FF8C00',
        'sh' => '#4EAA25',
        'env' => '#FF6B6B',
    ];

    return $colors[$ext] ?? '#333333';
}

function scanDirectory($dir, $indent = 0, $excludeDirs = [], $excludeFiles = [], $depth = 0)
{
    if ($depth > MAX_SCAN_DEPTH) {
        return [[
            'name' => '⚠️ Límite de profundidad alcanzado',
            'path' => $dir,
            'isDir' => false,
            'size' => 0,
            'modified' => '',
            'indent' => $indent,
            'children' => []
        ]];
    }

    if (!is_dir($dir) || !is_readable($dir)) {
        return [[
            'name' => '⚠️ Sin acceso: ' . basename($dir),
            'path' => $dir,
            'isDir' => false,
            'size' => 0,
            'modified' => '',
            'indent' => $indent,
            'children' => []
        ]];
    }

    $items = @scandir($dir);
    if ($items === false) {
        return [[
            'name' => '⚠️ Error al leer: ' . basename($dir),
            'path' => $dir,
            'isDir' => false,
            'size' => 0,
            'modified' => '',
            'indent' => $indent,
            'children' => []
        ]];
    }

    $result = [];

    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }

        $fullPath = $dir . DIRECTORY_SEPARATOR . $item;

        if (is_link($fullPath)) {
            continue;
        }

        $isDir = @is_dir($fullPath);

        if ($isDir && in_array($item, $excludeDirs, true)) {
            continue;
        }
        if (!$isDir && in_array($item, $excludeFiles, true)) {
            continue;
        }

        $size = null;
        $modified = '';
        if (!$isDir && @is_file($fullPath)) {
            $size = @filesize($fullPath);
            $mtime = @filemtime($fullPath);
            $modified = $mtime ? date('Y-m-d H:i:s', $mtime) : '';
        } elseif ($isDir) {
            $mtime = @filemtime($fullPath);
            $modified = $mtime ? date('Y-m-d H:i:s', $mtime) : '';
        }

        $result[] = [
            'name' => $item,
            'path' => $fullPath,
            'isDir' => $isDir,
            'size' => $size,
            'modified' => $modified,
            'indent' => $indent,
            'children' => $isDir ? scanDirectory($fullPath, $indent + 1, $excludeDirs, $excludeFiles, $depth + 1) : []
        ];
    }

    usort($result, function($a, $b) {
        if ($a['isDir'] && !$b['isDir']) return -1;
        if (!$a['isDir'] && $b['isDir']) return 1;
        return strcasecmp($a['name'], $b['name']);
    });

    return $result;
}

function formatSize($bytes)
{
    if ($bytes === null) return '';
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, 1) . ' ' . $units[$i];
}

function countExtensions($items, &$stats = [])
{
    foreach ($items as $item) {
        if ($item['isDir']) {
            countExtensions($item['children'], $stats);
        } else {
            $ext = strtolower(pathinfo($item['name'], PATHINFO_EXTENSION));
            if (empty($ext)) $ext = 'sin_extensión';
            $stats[$ext] = ($stats[$ext] ?? 0) + 1;
        }
    }
    return $stats;
}

function countItems($items, &$counts = ['files' => 0, 'dirs' => 0])
{
    foreach ($items as $item) {
        if ($item['isDir']) {
            $counts['dirs']++;
            countItems($item['children'], $counts);
        } else {
            $counts['files']++;
        }
    }
    return $counts;
}

function calculateTotalSize($items)
{
    $total = 0;
    foreach ($items as $item) {
        if ($item['isDir']) {
            $total += calculateTotalSize($item['children']);
        } elseif ($item['size'] !== null) {
            $total += (int)$item['size'];
        }
    }
    return $total;
}

function generateTextTree($items, $level = 0, &$output = '')
{
    foreach ($items as $item) {
        $indent = str_repeat('  ', $level);
        $prefix = $item['isDir'] ? '📁 ' : '📄 ';

        $output .= $indent . $prefix . $item['name'];

        if (!$item['isDir'] && $item['size'] !== null) {
            $output .= ' (' . formatSize($item['size']) . ')';
        }

        $output .= "\n";

        if ($item['isDir'] && !empty($item['children'])) {
            generateTextTree($item['children'], $level + 1, $output);
        }
    }
    return $output;
}

$structure = scanDirectory($rootPath, 0, $excludeDirs, $excludeFiles);
$extStats = countExtensions($structure);
$itemCounts = countItems($structure);
$totalSize = calculateTotalSize($structure);

$exportAction = $_GET['action'] ?? '';
if ($exportAction === 'export_txt') {
    $header = "============================================\n";
    $header .= "ESTRUCTURA DE ARCHIVOS (RAÍZ DEL SISTEMA)\n";
    $header .= "============================================\n";
    $header .= "Fecha: " . date('Y-m-d H:i:s') . "\n";
    $header .= "Raíz: " . $rootPath . "\n";
    $header .= "Total Items: " . ($itemCounts['files'] + $itemCounts['dirs']) . "\n";
    $header .= "Directorios: " . $itemCounts['dirs'] . "\n";
    $header .= "Archivos: " . $itemCounts['files'] . "\n";
    $header .= "Tamaño Total: " . formatSize($totalSize) . "\n";
    $header .= "============================================\n\n";

    $treeContent = generateTextTree($structure);
    $fullContent = $header . $treeContent;

    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="estructura_' . date('Y-m-d_H-i-s') . '.txt"');
    header('Content-Length: ' . strlen($fullContent));
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo $fullContent;
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estructura de Archivos - Raíz del Sistema</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f6fa;
            padding: 30px;
            color: #2d3436;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            padding: 30px;
        }
        .header {
            border-bottom: 2px solid #dfe6e9;
            padding-bottom: 20px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        .header-left h1 {
            font-size: 26px;
            color: #2d3436;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .header-left h1 span {
            background: #0984e3;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 13px;
        }
        .header-left p { color: #636e72; margin-top: 8px; }
        .header-actions { display: flex; gap: 10px; flex-wrap: wrap; }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.25s ease;
            text-decoration: none;
        }
        .btn-success { background: #00b894; color: white; }
        .btn-success:hover { background: #00a381; }
        .btn-secondary { background: #dfe6e9; color: #2d3436; }
        .btn-secondary:hover { background: #d0d7db; }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 20px 0 25px 0;
            background: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
        }
        .stat-item { text-align: center; }
        .stat-item .number { font-size: 28px; font-weight: 700; color: #0984e3; }
        .stat-item .label { font-size: 13px; color: #636e72; margin-top: 4px; }
        .stat-item .number.green { color: #00b894; }
        .stat-item .number.orange { color: #e17055; }
        .stat-item .number.purple { color: #6c5ce7; }
        .ext-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 15px 0 25px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 12px;
        }
        .ext-tag {
            background: #dfe6e9;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-family: 'Consolas', monospace;
        }
        .ext-tag .count {
            background: #2d3436;
            color: white;
            padding: 0 8px;
            border-radius: 10px;
            margin-left: 4px;
            font-size: 11px;
        }
        .tree {
            font-family: 'Consolas', 'Courier New', monospace;
            font-size: 14px;
            line-height: 1.8;
            padding: 5px 0;
        }
        .tree-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 2px 5px;
            border-radius: 4px;
        }
        .tree-item:hover { background: #f0f0f0; }
        .tree-item .icon { font-size: 18px; width: 28px; text-align: center; flex-shrink: 0; }
        .tree-item .name { font-weight: 500; }
        .tree-item .name.dir { color: #0984e3; font-weight: 600; cursor: pointer; }
        .indent { display: inline-block; width: 24px; flex-shrink: 0; }
        .indent-line { display: inline-block; width: 24px; flex-shrink: 0; color: #dfe6e9; }
        .tree-children { padding-left: 8px; }
        .tree-item .arrow { color: #636e72; font-size: 12px; margin-right: 4px; cursor: pointer; user-select: none; }
        .badge {
            font-size: 10px;
            padding: 1px 8px;
            border-radius: 10px;
            background: #dfe6e9;
            color: #636e72;
        }
        .badge.php { background: #777BB4; color: white; }
        .badge.css { background: #1572B6; color: white; }
        .badge.js { background: #F7DF1E; color: #2d3436; }
        .badge.html { background: #E34F26; color: white; }
        .badge.sql { background: #4479A1; color: white; }
        .badge.md { background: #083FA1; color: white; }
        .badge.log { background: #FF6B6B; color: white; }
        .badge.dir { background: #0984e3; color: white; }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #dfe6e9;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            color: #636e72;
            font-size: 13px;
        }
        .search-box { margin: 15px 0 20px 0; display: flex; gap: 10px; flex-wrap: wrap; }
        .search-box input {
            flex: 1;
            min-width: 200px;
            padding: 10px 16px;
            border: 2px solid #dfe6e9;
            border-radius: 8px;
            font-size: 14px;
            outline: none;
        }
        .search-box input:focus { border-color: #0984e3; }
        .tree-item .file-size { color: #636e72; font-size: 12px; margin-left: 8px; }
        .tree-item .modified { color: #b2bec3; font-size: 11px; margin-left: 12px; }
        .toast {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: #00b894;
            color: white;
            padding: 14px 24px;
            border-radius: 10px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.2);
            font-size: 14px;
            font-weight: 600;
            transform: translateY(100px);
            opacity: 0;
            transition: all 0.4s ease;
            z-index: 9999;
        }
        .toast.show { transform: translateY(0); opacity: 1; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-left">
                <h1>
                    📂 Estructura de Archivos
                    <span>Solo Raíz del Sistema</span>
                </h1>
                <p>
                    <strong>Raíz:</strong> <?= htmlspecialchars($rootPath) ?>
                    <?php if ($rootPath !== $systemRoot): ?>
                        <a href="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>" class="btn btn-secondary" style="padding: 2px 10px; font-size: 12px; margin-left: 10px;">↩ Volver a raíz</a>
                    <?php endif; ?>
                </p>
            </div>
            <div class="header-actions">
                <button class="btn btn-success" onclick="exportStructure()">📥 Exportar a TXT</button>
                <button class="btn btn-secondary" onclick="expandAll()">📂 Expandir Todo</button>
                <button class="btn btn-secondary" onclick="collapseAll()">📁 Colapsar Todo</button>
                <button class="btn btn-secondary" onclick="scrollToTop()">⬆️ Ir Arriba</button>
            </div>
        </div>

        <div class="stats">
            <div class="stat-item">
                <div class="number"><?= $itemCounts['files'] + $itemCounts['dirs'] ?></div>
                <div class="label">Total Items</div>
            </div>
            <div class="stat-item">
                <div class="number green"><?= $itemCounts['dirs'] ?></div>
                <div class="label">📁 Directorios</div>
            </div>
            <div class="stat-item">
                <div class="number orange"><?= $itemCounts['files'] ?></div>
                <div class="label">📄 Archivos</div>
            </div>
            <div class="stat-item">
                <div class="number purple"><?= formatSize($totalSize) ?></div>
                <div class="label">💾 Tamaño Total</div>
            </div>
        </div>

        <?php if (!empty($extStats)): ?>
        <div class="ext-stats">
            <strong style="color: #636e72; margin-right: 10px;">Extensiones:</strong>
            <?php
            arsort($extStats);
            foreach ($extStats as $ext => $count):
                $badgeClass = match($ext) {
                    'php' => 'php',
                    'css' => 'css',
                    'js' => 'js',
                    'html' => 'html',
                    'sql' => 'sql',
                    'md' => 'md',
                    'log' => 'log',
                    default => ''
                };
            ?>
                <span class="ext-tag <?= $badgeClass ?>">
                    <?= getIcon('.' . $ext, false) ?> .<?= htmlspecialchars($ext) ?>
                    <span class="count"><?= $count ?></span>
                </span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="search-box">
            <input type="text" id="searchInput" placeholder="🔍 Buscar archivos o carpetas dentro del sistema..." onkeyup="filterTree()">
            <button class="btn btn-secondary" onclick="clearSearch()">✖️ Limpiar</button>
        </div>

        <div class="tree" id="treeContainer">
            <?php renderTree($structure, 0); ?>
        </div>

        <div class="footer">
            <span>Estructura de Raíz del Sistema • <?= date('d/m/Y H:i:s') ?></span>
            <span>📊 <?= $itemCounts['files'] + $itemCounts['dirs'] ?> items</span>
        </div>
    </div>

    <div class="toast" id="toast">✅ Estructura exportada correctamente</div>

    <script>
        function filterTree() {
            const query = document.getElementById('searchInput').value.toLowerCase().trim();
            const items = document.querySelectorAll('.tree-item');

            items.forEach(item => {
                const name = item.querySelector('.name')?.textContent?.toLowerCase() || '';
                const path = item.dataset.path?.toLowerCase() || '';

                if (query === '' || name.includes(query) || path.includes(query)) {
                    item.style.display = 'flex';
                    item.style.background = (query !== '' && name.includes(query)) ? '#fdcb6e' : '';
                } else {
                    item.style.display = 'none';
                }
            });

            document.querySelectorAll('.tree-children').forEach(container => {
                const parentItem = container.parentElement;
                const hasVisibleChildren = container.querySelector('.tree-item[style*="display: flex"]') !== null;
                if (parentItem) {
                    parentItem.style.display = hasVisibleChildren ? 'flex' : 'none';
                }
            });
        }

        function clearSearch() {
            document.getElementById('searchInput').value = '';
            filterTree();
        }

        function toggleChildren(element) {
            const children = element.parentElement.parentElement?.querySelector('.tree-children');
            if (children) {
                const isHidden = children.style.display === 'none';
                children.style.display = isHidden ? '' : 'none';
                element.textContent = isHidden ? '▼' : '▶';
            }
        }

        function expandAll() {
            document.querySelectorAll('.tree-children').forEach(el => el.style.display = '');
            document.querySelectorAll('.arrow').forEach(el => el.textContent = '▼');
        }

        function collapseAll() {
            document.querySelectorAll('.tree-children').forEach(el => el.style.display = 'none');
            document.querySelectorAll('.arrow').forEach(el => el.textContent = '▶');
        }

        function scrollToTop() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function exportStructure() {
            const toast = document.getElementById('toast');
            toast.textContent = '⏳ Generando archivo de exportación...';
            toast.className = 'toast show';
            window.location.href = '<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>?action=export_txt';
            setTimeout(() => {
                toast.textContent = '✅ Estructura exportada correctamente';
                setTimeout(() => { toast.className = 'toast'; }, 2500);
            }, 1000);
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                clearSearch();
                document.getElementById('searchInput').blur();
            }
            if (e.key === 'f' && (e.ctrlKey || e.metaKey)) {
                e.preventDefault();
                document.getElementById('searchInput').focus();
                document.getElementById('searchInput').select();
            }
        });
    </script>
</body>
</html>

<?php
function renderTree($items, $level = 0)
{
    foreach ($items as $item):
        $isDir = $item['isDir'];
        $name = htmlspecialchars($item['name']);
        $icon = getIcon($item['name'], $isDir);
        $color = getColor($item['name'], $isDir);
        $size = $isDir ? '' : formatSize($item['size']);
        $modified = $isDir ? '' : $item['modified'];
        $hasChildren = $isDir && !empty($item['children']);

        $ext = strtolower(pathinfo($item['name'], PATHINFO_EXTENSION));
        $badgeClass = match($ext) {
            'php' => 'php',
            'css' => 'css',
            'js' => 'js',
            'html' => 'html',
            'sql' => 'sql',
            'md' => 'md',
            'log' => 'log',
            default => ''
        };
        $badgeText = $isDir ? 'dir' : ($ext ? $ext : 'file');
        $badgeClass = $isDir ? 'dir' : $badgeClass;
        ?>
        <div class="tree-item" data-path="<?= htmlspecialchars($item['path']) ?>">
            <?php for ($i = 0; $i < $level; $i++): ?>
                <span class="indent-line">│</span>
            <?php endfor; ?>

            <?php if ($hasChildren): ?>
                <span class="arrow" onclick="toggleChildren(this)">▼</span>
            <?php else: ?>
                <span class="indent"> </span>
            <?php endif; ?>

            <span class="icon"><?= $icon ?></span>

            <?php if ($isDir): ?>
                <span class="name dir" onclick="toggleChildren(this)"><?= $name ?></span>
            <?php else: ?>
                <span class="name <?= $badgeClass ?>" style="color: <?= $color ?>"><?= $name ?></span>
            <?php endif; ?>

            <?php if ($badgeClass): ?>
                <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($badgeText) ?></span>
            <?php endif; ?>

            <?php if ($size): ?>
                <span class="file-size"><?= htmlspecialchars($size) ?></span>
            <?php endif; ?>

            <?php if ($modified): ?>
                <span class="modified"><?= htmlspecialchars($modified) ?></span>
            <?php endif; ?>
        </div>

        <?php if ($hasChildren): ?>
            <div class="tree-children">
                <?php renderTree($item['children'], $level + 1); ?>
            </div>
        <?php endif; ?>
    <?php endforeach;
}
?>