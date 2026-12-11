<?php
declare(strict_types=1);

/**
 * Devuelve una conexión PDO configurada hacia la base de datos MySQL `compass_bank`.
 */
function getDbConnection(): PDO
{
    $host = '127.0.0.1';
    $port = '3306';
    $dbname = 'compass_bank';
    $username = 'danny';
    $password = 'Danny16029567*';

    $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

    return new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
