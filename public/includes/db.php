<?php
/** Database access. Every query goes through prepared statements. */
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        // Keep MySQL's clock on Dar es Salaam time, like PHP's.
        $pdo->exec("SET time_zone = '+03:00'");
    }
    return $pdo;
}

/** Run a query and return the statement. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    foreach (array_values($params) as $i => $v) {
        $st->bindValue($i + 1, $v, match (true) {
            is_int($v)  => PDO::PARAM_INT,
            is_bool($v) => PDO::PARAM_INT,
            $v === null => PDO::PARAM_NULL,
            default     => PDO::PARAM_STR,
        });
    }
    $st->execute();
    return $st;
}

function rows(string $sql, array $params = []): array { return q($sql, $params)->fetchAll(); }
function row(string $sql, array $params = []): ?array { return q($sql, $params)->fetch() ?: null; }
function val(string $sql, array $params = []): mixed  { return q($sql, $params)->fetchColumn(); }

/** Table and column names cannot be bound, so only plain identifiers are allowed through. */
function ident(string $name): string
{
    if (!preg_match('/^[a-z][a-z0-9_]*$/', $name)) {
        throw new InvalidArgumentException('Bad identifier');
    }
    return '`' . $name . '`';
}

function insert(string $table, array $data): int
{
    $cols = implode(', ', array_map('ident', array_keys($data)));
    $marks = implode(', ', array_fill(0, count($data), '?'));
    q('INSERT INTO ' . ident($table) . " ($cols) VALUES ($marks)", array_values($data));
    return (int) db()->lastInsertId();
}

function update(string $table, array $data, int $id): void
{
    $set = implode(', ', array_map(static fn($c) => ident($c) . ' = ?', array_keys($data)));
    q('UPDATE ' . ident($table) . " SET $set WHERE id = ?", [...array_values($data), $id]);
}
