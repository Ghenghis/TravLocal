<?php
declare(strict_types=1);

// Bootstrap for env config; include from your front controller if present.
// Requires composer install.
$autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoload)) {
    require $autoload;
    if (class_exists(\Dotenv\Dotenv::class)) {
        $dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
        $dotenv->safeLoad();
    }
}

// Example: DB constants (if original project expects defines)
if (!defined('DB_SERVER')) define('DB_SERVER', $_ENV['DB_HOST'] ?? 'localhost');
if (!defined('DB_PORT'))   define('DB_PORT', (int)($_ENV['DB_PORT'] ?? 3306));
if (!defined('DB_USER'))   define('DB_USER', $_ENV['DB_USER'] ?? 'root');
if (!defined('DB_PASS'))   define('DB_PASS', $_ENV['DB_PASS'] ?? '');
if (!defined('DB_NAME'))   define('DB_NAME', $_ENV['DB_NAME'] ?? 'travianz');
if (!defined('TB_PREFIX')) define('TB_PREFIX', $_ENV['TABLE_PREFIX'] ?? '');
