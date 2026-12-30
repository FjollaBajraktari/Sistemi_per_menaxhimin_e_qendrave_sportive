<?php
declare(strict_types=1);

$localConfig = [];
$localConfigFile = __DIR__ . '/config.local.php';
if (is_file($localConfigFile) && is_readable($localConfigFile)) {
    $loaded = require $localConfigFile;
    if (is_array($loaded)) {
        $localConfig = $loaded;
    }
}

$host = (string)($localConfig['db_host'] ?? getenv('DB_HOST') ?: 'localhost');
$db   = (string)($localConfig['db_name'] ?? getenv('DB_NAME') ?: 'qendra_sportive');
$user = (string)($localConfig['db_user'] ?? getenv('DB_USER') ?: 'root');
$pass = (string)($localConfig['db_pass'] ?? getenv('DB_PASS') ?: '');

$dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $db);

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Gabim gjatë lidhjes me databazën. Provoni më vonë.');
}
