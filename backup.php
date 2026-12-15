<?php
/* A copy of the data. Restore: import schema.sql into an empty database, then import database.sql. */
function backup_sql(): string {
    preg_match_all('/CREATE TABLE (\w+)/', file_get_contents(ROOT . '/database/schema.sql'), $m);
    $sql = "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n";
    foreach (array_diff($m[1], ['rate_limits', 'tokens']) as $t) {
        $sql .= "DELETE FROM $t;\n";
        foreach (q("SELECT * FROM $t") as $r)
            $sql .= "INSERT INTO $t (" . implode(',', array_keys($r)) . ') VALUES (' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : db()->quote((string)$v), $r)) . ");\n";
    }
    return $sql . "SET FOREIGN_KEY_CHECKS=1;\n";
}
/* Writes a zip with the database and all uploaded files, or only the .sql if zip is not available. */
function write_backup(string $folder): string {
    if (!is_dir($folder)) mkdir($folder, 0700, true);
    $base = "$folder/backup-" . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4));
    if (!class_exists('ZipArchive')) { file_put_contents("$base.sql", backup_sql()); return "$base.sql"; }
    $zip = new ZipArchive();
    if ($zip->open("$base.zip", ZipArchive::CREATE) !== true) throw new RuntimeException('Cannot create backup');
    $zip->addFromString('database.sql', backup_sql());
    foreach (['public/uploads', 'storage/private'] as $dir)
        foreach (glob(ROOT . "/$dir/*") as $f) if (is_file($f)) $zip->addFile($f, "$dir/" . basename($f));
    $zip->close();
    return "$base.zip";
}
