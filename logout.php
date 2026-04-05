<?php
require_once __DIR__ . '/../auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$input = json_decode(file_get_contents('php://input'), true);
$login = trim($input['login'] ?? '');
$password = $input['password'] ?? '';

if (!$login || !$password) jsonResponse(['error' => 'Введите логин и пароль'], 400);

$user = authenticateUser($login, $password);
if (!$user) jsonResponse(['error' => 'Неверный логин или пароль'], 401);

loginUser($user);

jsonResponse([
    'success' => true,
    'user' => [
        'login' => $user['login'],
        'isAdmin' => $user['isAdmin'],
        'adminLevel' => $user['adminLevel'],
        'viplvl' => $user['viplvl'],
        'redbucks' => $user['redbucks'],
    ],
]);
