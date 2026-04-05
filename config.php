<?php
require_once __DIR__ . '/db.php';

session_set_cookie_params(['lifetime' => SESSION_LIFETIME, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
if (session_status() === PHP_SESSION_NONE) session_start();

function authenticateUser($login, $password) {
    $accounts = queryMain(
        'SELECT login, password, viplvl, vipdate, redbucks, character1, character2, character3 FROM accounts WHERE login = ?',
        [$login]
    );
    if (empty($accounts)) return null;
    $acc = $accounts[0];

    $match = false;

    // Прямое сравнение
    if ($acc['password'] === $password) $match = true;

    // bcrypt
    if (!$match && password_verify($password, $acc['password'])) $match = true;

    // SHA256
    if (!$match) {
        $sha = hash('sha256', $password);
        if ($acc['password'] === $sha || $acc['password'] === strtoupper($sha)) $match = true;
    }

    if (!$match) return null;

    $uuids = array_filter([$acc['character1'], $acc['character2'], $acc['character3']], function($id) { return $id > 0; });

    $isAdmin = false;
    $adminLevel = 0;
    if (!empty($uuids)) {
        $ph = implode(',', array_fill(0, count($uuids), '?'));
        $chars = queryMain("SELECT uuid, adminlvl FROM characters WHERE uuid IN ($ph) AND IsDelete = 0", array_values($uuids));
        foreach ($chars as $ch) {
            if ($ch['adminlvl'] > 0) {
                $isAdmin = true;
                $adminLevel = max($adminLevel, (int)$ch['adminlvl']);
            }
        }
    }

    return [
        'login' => $acc['login'],
        'viplvl' => (int)$acc['viplvl'],
        'redbucks' => (int)$acc['redbucks'],
        'characterUUIDs' => array_values($uuids),
        'isAdmin' => $isAdmin,
        'adminLevel' => $adminLevel,
    ];
}

function loginUser($userData) {
    $_SESSION['user'] = $userData;
}

function logoutUser() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function getCurrentUser() {
    return $_SESSION['user'] ?? null;
}

function requireAuth() {
    $user = getCurrentUser();
    if (!$user) { jsonResponse(['error' => 'Unauthorized'], 401); exit; }
    return $user;
}

function requireAdmin() {
    $user = requireAuth();
    if (!$user['isAdmin']) { jsonResponse(['error' => 'Access denied'], 403); exit; }
    return $user;
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}
