<?php
if (!defined('DOCKET')) { exit; }

/** Shared PDO connection (lazy, singleton). */
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) { return $pdo; }
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,   // real prepared statements
    ]);
    $pdo->exec("SET time_zone = '+00:00'");
    return $pdo;
}

function db_all(string $sql, array $params = []): array {
    $st = db()->prepare($sql); $st->execute($params); return $st->fetchAll();
}
function db_row(string $sql, array $params = []): ?array {
    $st = db()->prepare($sql); $st->execute($params); $r = $st->fetch(); return $r ?: null;
}
function db_val(string $sql, array $params = []) {
    $st = db()->prepare($sql); $st->execute($params); $v = $st->fetchColumn(); return $v === false ? null : $v;
}
function db_exec(string $sql, array $params = []): int {
    $st = db()->prepare($sql); $st->execute($params); return $st->rowCount();
}
function db_insert(string $sql, array $params = []): int {
    $st = db()->prepare($sql); $st->execute($params); return (int) db()->lastInsertId();
}
