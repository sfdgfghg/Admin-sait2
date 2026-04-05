<?php
// ===== НАСТРОЙКИ БД =====
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_USER', 'root');
define('DB_PASSWORD', '');
define('DB_NAME_MAIN', 'ra3_main');
define('DB_NAME_LOGS', 'ra3_mainlogs');

// ===== НАСТРОЙКИ САЙТА =====
define('SERVER_NAME', 'RedAge');
define('SESSION_LIFETIME', 86400); // 24 часа

// ===== RATE LIMIT =====
define('RATE_LIMIT_WINDOW', 60);   // секунд
define('RATE_LIMIT_MAX', 120);     // запросов за окно
