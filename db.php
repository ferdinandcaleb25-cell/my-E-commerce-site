<?php
/* All queries use prepared statements, which blocks SQL injection. */
function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $pdo = new PDO(config('db_dsn'), config('db_user'), config('db_pass'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        if (is_mysql($pdo)) $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
        else $pdo->exec('PRAGMA foreign_keys = ON'); // SQLite is used only by the tests
    }
    return $pdo;
}
function is_mysql(PDO $p): bool { return $p->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'; }
function q(string $sql, array $args = []): PDOStatement { $s = db()->prepare($sql); $s->execute($args); return $s; }
function all(string $sql, array $args = []): array { return q($sql, $args)->fetchAll(); }
function row(string $sql, array $args = []): ?array { return q($sql, $args)->fetch() ?: null; }
function val(string $sql, array $args = []) { $v = q($sql, $args)->fetchColumn(); return $v === false ? null : $v; }
/* Locks the selected row until the transaction ends (MySQL only). */
function lock(string $sql): string { return is_mysql(db()) ? "$sql FOR UPDATE" : $sql; }
function insert(string $table, array $data): int {
    $cols = implode(',', array_keys($data));
    $marks = implode(',', array_fill(0, count($data), '?'));
    q("INSERT INTO $table ($cols) VALUES ($marks)", array_values($data));
    return (int)db()->lastInsertId();
}
function update(string $table, array $data, string $key, $id): void {
    $set = implode(',', array_map(fn($c) => "$c = ?", array_keys($data)));
    q("UPDATE $table SET $set WHERE $key = ?", [...array_values($data), $id]);
}
function transaction(callable $work) {
    db()->beginTransaction();
    try { $result = $work(); db()->commit(); return $result; }
    catch (Throwable $e) { db()->rollBack(); throw $e; }
}
