# Запретить прямой доступ к конфигам
<FilesMatch "\.(php)$">
    Order Allow,Deny
    Allow from all
</FilesMatch>

<FilesMatch "^(config|db|auth|dictionaries)\.php$">
    Order Deny,Allow
    Deny from all
</FilesMatch>

# Отключить листинг директорий
Options -Indexes

# Кодировка
AddDefaultCharset UTF-8

# PHP настройки (если разрешены)
<IfModule mod_php7.c>
    php_value session.cookie_httponly 1
    php_value session.cookie_samesite Lax
    php_value session.gc_maxlifetime 86400
</IfModule>
