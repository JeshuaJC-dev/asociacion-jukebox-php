<?php
// Script de comprobación de conectividad a bases de datos mediante PDO

header('Content-Type: application/json; charset=utf-8');

$response = [
    'status' => 'ok',
    'timestamp' => date('c'),
    'engines' => []
];

$httpStatus = 200;

// 1. Probar conexión a PostgreSQL
try {
    $pgHost = getenv('PGHOST') ?: 'postgres';
    $pgPort = getenv('PGPORT') ?: '5432';
    $pgDb   = getenv('PGDATABASE') ?: 'jukebox_pg';
    $pgUser = getenv('PGUSER') ?: 'jukebox';
    $pgPass = getenv('PGPASSWORD') ?: '';

    $dsnPg = "pgsql:host={$pgHost};port={$pgPort};dbname={$pgDb}";
    $pdoPg = new PDO($dsnPg, $pgUser, $pgPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 3,
    ]);

    $pgDbName = $pdoPg->query('SELECT current_database()')->fetchColumn();

    $response['engines']['postgresql'] = [
        'status' => 'ok',
        'database' => $pgDbName,
        'driver' => 'pdo_pgsql'
    ];
} catch (PDOException $e) {
    $httpStatus = 503;
    $response['status'] = 'error';
    $response['engines']['postgresql'] = [
        'status' => 'error',
        'message' => 'No se pudo conectar con PostgreSQL'
    ];
}

// 2. Probar conexión a MariaDB
try {
    $mariaHost = getenv('MARIA_HOST') ?: 'mariadb';
    $mariaPort = getenv('MARIA_PORT') ?: '3306';
    $mariaDb   = getenv('MARIA_DATABASE') ?: 'jukebox_maria';
    $mariaUser = getenv('MARIA_USER') ?: 'jukebox';
    $mariaPass = getenv('MARIA_PASSWORD') ?: '';

    $dsnMaria = "mysql:host={$mariaHost};port={$mariaPort};dbname={$mariaDb};charset=utf8mb4";
    $pdoMaria = new PDO($dsnMaria, $mariaUser, $mariaPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 3,
    ]);

    $mariaDbName = $pdoMaria->query('SELECT DATABASE()')->fetchColumn();

    $response['engines']['mariadb'] = [
        'status' => 'ok',
        'database' => $mariaDbName,
        'driver' => 'pdo_mysql'
    ];
} catch (PDOException $e) {
    $httpStatus = 503;
    $response['status'] = 'error';
    $response['engines']['mariadb'] = [
        'status' => 'error',
        'message' => 'No se pudo conectar con MariaDB'
    ];
}

http_response_code($httpStatus);
echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
