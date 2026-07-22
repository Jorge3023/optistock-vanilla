<?php
/**
 * Devuelve una conexión PDO a PostgreSQL, reutilizada entre llamadas (singleton).
 * Lee DB_URL (formato postgres://user:pass@host:port/db) si existe (Render la inyecta
 * automáticamente al enlazar una base de datos), o variables sueltas como respaldo.
 */
function getPDO(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dbUrl = getenv('DB_URL') ?: '';

    if ($dbUrl !== '') {
        $parts = parse_url($dbUrl);
        $host  = $parts['host'] ?? '127.0.0.1';
        $port  = $parts['port'] ?? 5432;
        $name  = isset($parts['path']) ? ltrim($parts['path'], '/') : 'optistock';
        $user  = $parts['user'] ?? 'postgres';
        $pass  = $parts['pass'] ?? '';
    } else {
        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '5432';
        $name = getenv('DB_NAME') ?: 'optistock';
        $user = getenv('DB_USER') ?: 'postgres';
        $pass = getenv('DB_PASSWORD') ?: '';
    }

    $sslmode = getenv('DB_SSLMODE') ?: 'prefer';
    $dsn = "pgsql:host={$host};port={$port};dbname={$name};sslmode={$sslmode}";

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    return $pdo;
}
