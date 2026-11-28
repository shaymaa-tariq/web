<?php


define('DB_HOST', 'localhost');
define('DB_NAME', 'web1222002_souvenirStore');
define('DB_USER', 'web1222002_web1222002');
define('DB_PASS', 'tbt6U^@Q@h');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
          
        ]
    );
} catch (PDOException $e) {
    echo ('<p>Database connection failed: ' .($e->getMessage()) . '</p>');
}
