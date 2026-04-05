<?php
require_once __DIR__ . '/config.php';

// Глобальный обработчик ошибок — всегда JSON
set_exception_handler(function($e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Ошибка сервера: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    exit;
});
set_error_handler(function($errno, $errstr) {
    throw new ErrorException($errstr, 0, $errno);
});

function getDbMain() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME_MAIN . ';charset=utf8mb4',
                DB_USER, DB_PASSWORD,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 5]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Нет подключения к БД: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
    return $pdo;
}

function getDbLogs() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME_LOGS . ';charset=utf8mb4',
                DB_USER, DB_PASSWORD,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 5]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Нет подключения к БД логов: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
    return $pdo;
}

function queryMain($sql, $params = []) {
    $stmt = getDbMain()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function queryMainExec($sql, $params = []) {
    $stmt = getDbMain()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

function queryLogs($sql, $params = []) {
    $stmt = getDbLogs()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function queryLogsExec($sql, $params = []) {
    $stmt = getDbLogs()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

// Rate limiter (file-based, простой)
function checkRateLimit($ip) {
    $file = sys_get_temp_dir() . '/rl_' . md5($ip);
    $now = time();
    $data = ['start' => $now, 'count' => 0];
    if (file_exists($file)) {
        $data = json_decode(file_get_contents($file), true) ?: $data;
        if ($now - $data['start'] > RATE_LIMIT_WINDOW) {
            $data = ['start' => $now, 'count' => 0];
        }
    }
    $data['count']++;
    file_put_contents($file, json_encode($data));
    return $data['count'] <= RATE_LIMIT_MAX;
}
