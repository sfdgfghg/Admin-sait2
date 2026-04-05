<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../dictionaries.php';

$user = requireAdmin();

if (!checkRateLimit($_SERVER['REMOTE_ADDR'] ?? 'unknown')) jsonResponse(['error' => 'Слишком много запросов'], 429);

$table = $_GET['table'] ?? 'adminlog';
$search = $_GET['search'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = min(100, max(1, (int)($_GET['limit'] ?? 50)));
$offset = ($page - 1) * $limit;

if (!isset($LOG_COLUMNS[$table])) jsonResponse(['error' => 'Invalid log table'], 400);

$cols = $LOG_COLUMNS[$table];
$colsStr = implode(', ', $cols);

$where = '';
$params = [];

if ($search) {
    $textCols = array_filter($cols, function($c) { return !in_array($c, ['time','`in`','`out`','`until`']); });
    $dateCols = array_filter($cols, function($c) { return in_array($c, ['time','`in`','`out`','`until`']); });
    $conditions = [];

    foreach ($textCols as $c) {
        $conditions[] = "$c LIKE ?";
        $params[] = "%$search%";
    }

    // Поиск по дате дд.мм.гггг
    if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $search, $m)) {
        $dateStr = $m[3] . '-' . str_pad($m[2], 2, '0', STR_PAD_LEFT) . '-' . str_pad($m[1], 2, '0', STR_PAD_LEFT);
        foreach ($dateCols as $c) {
            $conditions[] = "DATE($c) = ?";
            $params[] = $dateStr;
        }
    } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $search)) {
        foreach ($dateCols as $c) {
            $conditions[] = "DATE($c) = ?";
            $params[] = $search;
        }
    }

    if (!empty($conditions)) $where = 'WHERE ' . implode(' OR ', $conditions);
}

$countParams = $params;
$countRow = queryLogs("SELECT COUNT(*) as total FROM `$table` $where", $countParams);
$total = (int)$countRow[0]['total'];

$timeCol = ($table === 'idlog') ? '`in`' : $cols[0];
$rows = queryLogs("SELECT $colsStr FROM `$table` $where ORDER BY $timeCol DESC LIMIT $limit OFFSET $offset", $params);

// Убрать backticks из имён колонок для фронтенда
$cleanCols = array_map(function($c) { return str_replace('`', '', $c); }, $cols);

jsonResponse([
    'table' => $table,
    'tableName' => $LOG_TABS[$table] ?? $table,
    'columns' => $cleanCols,
    'rows' => $rows,
    'total' => $total,
    'page' => $page,
    'limit' => $limit,
    'totalPages' => max(1, (int)ceil($total / $limit)),
]);
