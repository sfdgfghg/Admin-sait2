<?php
require_once __DIR__ . '/../auth.php';

$user = requireAuth();

$accounts = queryMain('SELECT login, viplvl, vipdate, redbucks FROM accounts WHERE login = ?', [$user['login']]);
if (empty($accounts)) jsonResponse(['error' => 'Account not found'], 404);

jsonResponse([
    'login' => $user['login'],
    'isAdmin' => $user['isAdmin'],
    'adminLevel' => $user['adminLevel'],
    'characterUUIDs' => $user['characterUUIDs'],
    'viplvl' => (int)$accounts[0]['viplvl'],
    'redbucks' => (int)$accounts[0]['redbucks'],
]);
