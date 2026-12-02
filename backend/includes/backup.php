<?php

declare(strict_types=1);

/** Utilitas backup & restore database: dump SQL dan parser statement. */

/** Nilai SQL yang aman untuk dump. */
function sql_value(PDO $pdo, mixed $value): string
{
    if ($value === null) {
        return 'NULL';
    }
    if (is_int($value) || is_float($value)) {
        return (string) $value;
    }
    return $pdo->quote((string) $value);
}

/** Buat dump SQL seluruh tabel (struktur + data). */
function dump_database(PDO $pdo): string
{
    $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN, 0);

    $out = "-- Backup database SIMPAB\n";
    $out .= '-- Dibuat: ' . date('Y-m-d H:i:s') . "\n";
    $out .= '-- Database: ' . (string) ($pdo->query('SELECT DATABASE()')->fetchColumn() ?: '-') . "\n\n";
    $out .= "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";

    foreach ($tables as $table) {
        $safeTable = str_replace('`', '``', (string) $table);
        $create = $pdo->query('SHOW CREATE TABLE `' . $safeTable . '`')->fetch(PDO::FETCH_NUM);
        if (!$create || !isset($create[1])) {
            continue;
        }

        $out .= "DROP TABLE IF EXISTS `{$safeTable}`;\n";
        $out .= $create[1] . ";\n\n";

        $rows = $pdo->query('SELECT * FROM `' . $safeTable . '`')->fetchAll(PDO::FETCH_ASSOC);
        if (count($rows) === 0) {
            continue;
        }

        $columns = array_keys($rows[0]);
        $columnList = '`' . implode('`,`', array_map(static fn($c) => str_replace('`', '``', (string) $c), $columns)) . '`';

        foreach (array_chunk($rows, 100) as $chunk) {
            $values = [];
            foreach ($chunk as $row) {
                $parts = [];
                foreach ($columns as $column) {
                    $parts[] = sql_value($pdo, $row[$column] ?? null);
                }
                $values[] = '(' . implode(', ', $parts) . ')';
            }
            $out .= "INSERT INTO `{$safeTable}` ({$columnList}) VALUES\n" . implode(",\n", $values) . ";\n";
        }
        $out .= "\n";
    }

    // Trigger (hilang saat tabel di-drop, jadi ikut dibackup).
    try {
        $triggers = $pdo->query(
            "SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() ORDER BY TRIGGER_NAME"
        )->fetchAll(PDO::FETCH_COLUMN, 0);

        foreach ($triggers as $trigger) {
            $safeTrigger = str_replace('`', '``', (string) $trigger);
            $row = $pdo->query('SHOW CREATE TRIGGER `' . $safeTrigger . '`')->fetch(PDO::FETCH_ASSOC);
            $statement = $row['SQL Original Statement'] ?? $row['Create Trigger'] ?? '';
            if ($statement === '') {
                continue;
            }
            // Buang DEFINER agar backup bisa di-restore oleh user DB lain.
            $statement = (string) preg_replace('/^CREATE\s+DEFINER\s*=\s*(?:`[^`]*`@`[^`]*`|\S+)\s+/i', 'CREATE ', $statement);
            $out .= "DROP TRIGGER IF EXISTS `{$safeTrigger}`;\n";
            $out .= "DELIMITER //\n{$statement} //\nDELIMITER ;\n\n";
        }
    } catch (Throwable $e) {
        // Lewati trigger bila user DB tidak punya akses information_schema.
    }

    // View.
    try {
        $views = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'")->fetchAll(PDO::FETCH_COLUMN, 0);
        foreach ($views as $view) {
            $safeView = str_replace('`', '``', (string) $view);
            $create = $pdo->query('SHOW CREATE VIEW `' . $safeView . '`')->fetch(PDO::FETCH_NUM);
            if (!$create || !isset($create[1])) {
                continue;
            }
            $viewSql = (string) preg_replace('/DEFINER\s*=\s*(?:`[^`]*`@`[^`]*`|\S+)\s+/i', '', $create[1], 1);
            $out .= "DROP VIEW IF EXISTS `{$safeView}`;\n";
            $out .= $viewSql . ";\n\n";
        }
    } catch (Throwable $e) {
        // Lewati view bila tidak tersedia.
    }

    $out .= "SET FOREIGN_KEY_CHECKS = 1;\n";
    return $out;
}

/**
 * Pecah file SQL menjadi statement. Mendukung tanda kutip, komentar,
 * dan perintah DELIMITER (untuk trigger/procedure).
 *
 * @return string[]
 */
function split_sql(string $sql): array
{
    $statements = [];
    $buffer = '';
    $quote = null;
    $delimiter = ';';
    $length = strlen($sql);
    $i = 0;

    while ($i < $length) {
        if (($i === 0 || $sql[$i - 1] === "\n") && preg_match('/\G[ \t]*DELIMITER[ \t]+(\S+)[^\n]*/i', $sql, $match, 0, $i)) {
            $delimiter = $match[1];
            $i += strlen($match[0]);
            continue;
        }

        $char = $sql[$i];

        if ($quote !== null) {
            $buffer .= $char;
            if ($char === '\\' && $quote !== '`') {
                $i++;
                if ($i < $length) {
                    $buffer .= $sql[$i];
                }
                $i++;
                continue;
            }
            if ($char === $quote) {
                if (($sql[$i + 1] ?? '') === $quote) {
                    $buffer .= $quote;
                    $i += 2;
                    continue;
                }
                $quote = null;
            }
            $i++;
            continue;
        }

        if ($char === "'" || $char === '"' || $char === '`') {
            $quote = $char;
            $buffer .= $char;
            $i++;
            continue;
        }

        if ($char === '-' && ($sql[$i + 1] ?? '') === '-' && in_array(($sql[$i + 2] ?? "\n"), [' ', "\t", "\r", "\n"], true)) {
            while ($i < $length && $sql[$i] !== "\n") {
                $i++;
            }
            $buffer .= "\n";
            $i++;
            continue;
        }

        if ($char === '#') {
            while ($i < $length && $sql[$i] !== "\n") {
                $i++;
            }
            $buffer .= "\n";
            $i++;
            continue;
        }

        if ($char === '/' && ($sql[$i + 1] ?? '') === '*') {
            $end = strpos($sql, '*/', $i + 2);
            $i = $end === false ? $length : $end + 2;
            continue;
        }

        if ($delimiter !== '' && substr($sql, $i, strlen($delimiter)) === $delimiter) {
            $statement = trim($buffer);
            if ($statement !== '') {
                $statements[] = $statement;
            }
            $buffer = '';
            $i += strlen($delimiter);
            continue;
        }

        $buffer .= $char;
        $i++;
    }

    $statement = trim($buffer);
    if ($statement !== '') {
        $statements[] = $statement;
    }

    return $statements;
}
