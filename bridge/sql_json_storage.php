<?php
/**
 * JSON-backed storage for uploaded SQL scripts with table detection
 */

const SQL_JSON_DIRECTORY = __DIR__ . '/../json';

function sql_json_directory(): string {
    if (!is_dir(SQL_JSON_DIRECTORY) && !mkdir(SQL_JSON_DIRECTORY, 0750, true) && !is_dir(SQL_JSON_DIRECTORY)) {
        throw new RuntimeException('Unable to create SQL script storage.');
    }
    return SQL_JSON_DIRECTORY;
}

function sql_script_filename(string $scriptId): string {
    if (!preg_match('/^[a-f0-9]{32}$/', $scriptId)) {
        throw new InvalidArgumentException('Invalid script ID.');
    }
    return sql_json_directory() . DIRECTORY_SEPARATOR . $scriptId . '.json';
}

/**
 * Detect database tables referenced in SQL.
 *
 * Detects tables referenced in:
 *  - SELECT ... FROM
 *  - [LEFT|RIGHT|INNER|FULL|CROSS] JOIN
 *  - INSERT INTO
 *  - UPDATE
 *  - DELETE FROM
 *  - MERGE ... INTO
 *  - WITH (CTE definitions and references)
 *  - Subqueries / nested queries
 *
 * For each table returns:
 *  - database: schema name when qualified (e.g. db.users), otherwise null
 *  - table: table name
 *  - full_reference: the full qualified reference as written
 *  - alias: table alias when present (AS alias or bare alias)
 *
 * Duplicate references are returned only once while preserving order.
 */
function detect_sql_tables(string $sql): array {
    // Strip block comments /* ... */ and line comments -- ...
    $sql = preg_replace('/\/\*.*?\*\//s', '', $sql);
    $sql = preg_replace('/--[^\n]*/m', '', $sql);
    // Normalize whitespace to make regex matching easier
    $sql = preg_replace('/\s+/', ' ', $sql);

    $found = [];
    $seen = [];

    $addTable = static function (?string $database, string $table, ?string $alias) use (&$found, &$seen): void {
        $database = ($database !== null && $database !== '') ? $database : null;
        $table = trim($table, '`');
        if ($table === '') return;
        // Skip CTE names (they are captured separately) - we still include them
        // but dedupe by full reference
        $fullRef = $database ? "{$database}.{$table}" : $table;
        $key = strtolower($fullRef);
        if (isset($seen[$key])) return;
        $seen[$key] = true;
        $found[] = [
            'database' => $database,
            'table' => $table,
            'full_reference' => $fullRef,
            'alias' => $alias !== '' ? $alias : null,
        ];
    };

    // Helper to parse an optional alias after a table reference
    $parseAlias = static function (string $remainder): ?string {
        $remainder = ltrim($remainder);
        if ($remainder === '') return null;
        // AS alias
        if (preg_match('/^AS\s+`?(\w+)`?/i', $remainder, $m)) return $m[1];
        // bare alias (next word that is not a SQL keyword)
        if (preg_match('/^`?(\w+)`?/', $remainder, $m)) {
            $word = strtoupper($m[1]);
            $keywords = [
                'ON','USING','WHERE','GROUP','ORDER','HAVING','LIMIT','UNION','INTERSECT',
                'EXCEPT','JOIN','LEFT','RIGHT','INNER','FULL','CROSS','OUTER','AND','OR',
                'SET','VALUES','SELECT','FROM','INTO','INSERT','UPDATE','DELETE','MERGE',
                'WITH','AS','NOT','IN','EXISTS','BETWEEN','LIKE','IS','NULL','BY','ASC',
                'DESC','OFFSET','FETCH','RETURNING','WHEN','MATCHED','THEN','ELSE','END',
                'CASE','WHEN','NATURAL','STRAIGHT_JOIN','PARTITION','INDEX','USE','IGNORE','FORCE'
            ];
            if (!in_array($word, $keywords, true)) return $m[1];
        }
        return null;
    };

    // 1) FROM clause tables (handles comma-separated list and subquery detection)
    if (preg_match_all('/\bFROM\s+(.*?)(?=\bWHERE\b|\bGROUP\b|\bORDER\b|\bHAVING\b|\bLIMIT\b|\bUNION\b|\bINTERSECT\b|\bEXCEPT\b|\bJOIN\b|\bLEFT\b|\bRIGHT\b|\bINNER\b|\bFULL\b|\bCROSS\b|\bOUTER\b|\bNATURAL\b|\bSTRAIGHT_JOIN\b|$)/is', $sql, $fromMatches, PREG_SET_ORDER)) {
        foreach ($fromMatches as $fm) {
            $fromPart = $fm[1];
            // Split on commas at top level (not inside parentheses)
            $items = preg_split('/,(?![^()]*\))/', $fromPart);
            foreach ($items as $item) {
                $item = trim($item);
                if ($item === '') continue;
                // Skip subqueries: ( SELECT ... )
                if (preg_match('/^\(\s*SELECT/i', $item)) continue;
                // Match optional schema.table and optional alias
                if (preg_match('/^(?:`?(\w+)`?\.)?`?(\w+)`?(.*)$/i', $item, $tm)) {
                    $db = $tm[1] ?? null;
                    $tbl = $tm[2] ?? '';
                    if ($tbl === '') continue;
                    $alias = $parseAlias($tm[3] ?? '');
                    $addTable($db, $tbl, $alias);
                }
            }
        }
    }

    // 2) JOIN clauses: [LEFT|RIGHT|INNER|FULL|CROSS|OUTER|NATURAL] JOIN
    if (preg_match_all('/\b(?:LEFT|RIGHT|INNER|FULL|CROSS|OUTER|NATURAL)?\s*(?:OUTER)?\s*JOIN\s+(.*?)(?=\bON\b|\bUSING\b|\bWHERE\b|\bGROUP\b|\bORDER\b|\bHAVING\b|\bLIMIT\b|\bUNION\b|\bJOIN\b|\bLEFT\b|\bRIGHT\b|\bINNER\b|\bFULL\b|\bCROSS\b|\bOUTER\b|\bNATURAL\b|$)/is', $sql, $joinMatches, PREG_SET_ORDER)) {
        foreach ($joinMatches as $jm) {
            $joinPart = trim($jm[1]);
            if ($joinPart === '') continue;
            if (preg_match('/^\(\s*SELECT/i', $joinPart)) continue;
            if (preg_match('/^(?:`?(\w+)`?\.)?`?(\w+)`?(.*)$/i', $joinPart, $tm)) {
                $db = $tm[1] ?? null;
                $tbl = $tm[2] ?? '';
                if ($tbl === '') continue;
                $alias = $parseAlias($tm[3] ?? '');
                $addTable($db, $tbl, $alias);
            }
        }
    }

    // 3) INSERT INTO
    if (preg_match_all('/\bINSERT\s+INTO\s+(?:`?(\w+)`?\.)?`?(\w+)`?/i', $sql, $m, PREG_SET_ORDER)) {
        foreach ($m as $tm) {
            $addTable($tm[1] ?? null, $tm[2] ?? '', null);
        }
    }

    // 4) UPDATE (first table is the target; additional tables appear in FROM/JOIN)
    if (preg_match_all('/\bUPDATE\s+(?:`?(\w+)`?\.)?`?(\w+)`?/i', $sql, $m, PREG_SET_ORDER)) {
        foreach ($m as $tm) {
            $addTable($tm[1] ?? null, $tm[2] ?? '', null);
        }
    }

    // 5) DELETE FROM
    if (preg_match_all('/\bDELETE\s+FROM\s+(?:`?(\w+)`?\.)?`?(\w+)`?/i', $sql, $m, PREG_SET_ORDER)) {
        foreach ($m as $tm) {
            $addTable($tm[1] ?? null, $tm[2] ?? '', null);
        }
    }

    // 6) MERGE INTO
    if (preg_match_all('/\bMERGE\s+INTO\s+(?:`?(\w+)`?\.)?`?(\w+)`?/i', $sql, $m, PREG_SET_ORDER)) {
        foreach ($m as $tm) {
            $addTable($tm[1] ?? null, $tm[2] ?? '', null);
        }
    }

    // 7) WITH (CTE definitions): WITH name AS ( ... ), name2 AS ( ... )
    if (preg_match_all('/\bWITH\s+(.*?)(?=\bSELECT\b|\bINSERT\b|\bUPDATE\b|\bDELETE\b|\bMERGE\b)/is', $sql, $withMatches, PREG_SET_ORDER)) {
        foreach ($withMatches as $wm) {
            $withPart = $wm[1];
            // Match CTE names: name AS ( or name (col) AS (
            if (preg_match_all('/`?(\w+)`?(?:\s*\([^)]*\))?\s+AS\s*\(/i', $withPart, $cteMatches, PREG_SET_ORDER)) {
                foreach ($cteMatches as $cm) {
                    $addTable(null, $cm[1] ?? '', null);
                }
            }
        }
    }

    return array_values($found);
}

/**
 * Find columns explicitly referenced by a SQL statement. This is deliberately
 * dialect-tolerant: quoted identifiers, aliases, schema-qualified tables, and
 * SELECT aliases are all handled without requiring a MySQL parser.
 */
function detect_sql_columns(string $sql, array $tables): array {
    $clean = preg_replace('/\/\*.*?\*\//s', '', $sql) ?? $sql;
    $clean = preg_replace('/--[^\n]*/m', '', $clean) ?? $clean;
    $clean = preg_replace("/'(?:[^'\\\\]|\\\\.)*'/", "''", $clean) ?? $clean;
    $byQualifier = [];
    foreach ($tables as $index => $table) {
        foreach (array_filter([$table['alias'] ?? null, $table['table'] ?? null, $table['full_reference'] ?? null]) as $qualifier) {
            $byQualifier[strtolower((string) $qualifier)] = $index;
        }
        $tables[$index]['referenced_columns'] = [];
    }
    $add = static function (int $index, string $name, ?string $alias = null) use (&$tables): void {
        $name = trim($name, " `\"[]");
        if ($name === '' || $name === '*') return;
        foreach ($tables[$index]['referenced_columns'] as $column) {
            if (strcasecmp($column['name'], $name) === 0 && ($column['alias'] ?? null) === $alias) return;
        }
        $tables[$index]['referenced_columns'][] = ['name' => $name, 'alias' => $alias];
    };

    // Qualified references work in SELECT, JOIN predicates, WHERE, GROUP BY,
    // ORDER BY and dialect variants such as [alias].[column].
    if (preg_match_all('/(?:`?([A-Za-z_][\w$]*)`?|\[([^\]]+)\]|"([^"]+)")\s*\.\s*(?:`?([A-Za-z_][\w$]*)`?|\[([^\]]+)\]|"([^"]+)")/', $clean, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $match) {
            $qualifier = $match[1] ?: ($match[2] ?: $match[3]);
            $column = $match[4] ?: ($match[5] ?: $match[6]);
            if (isset($byQualifier[strtolower($qualifier)])) $add($byQualifier[strtolower($qualifier)], $column);
        }
    }

    // Preserve a SELECT-list alias alongside its source column.
    if (preg_match_all('/(?:`?([A-Za-z_][\w$]*)`?)\s*\.\s*(?:`?([A-Za-z_][\w$]*)`?)\s+(?:AS\s+)?(?:`?([A-Za-z_][\w$]*)`?)/i', $clean, $aliases, PREG_SET_ORDER)) {
        foreach ($aliases as $match) {
            if (in_array(strtoupper($match[3]), ['FROM','WHERE','JOIN','ON','GROUP','ORDER','HAVING','LIMIT'], true)) continue;
            $index = $byQualifier[strtolower($match[1])] ?? null;
            if ($index === null) continue;
            foreach ($tables[$index]['referenced_columns'] as &$column) {
                if (strcasecmp($column['name'], $match[2]) === 0) $column['alias'] = $match[3];
            }
            unset($column);
        }
    }

    // For a single table, unqualified names in SELECT and predicates belong to
    // that table. Ignore SQL keywords/functions and aliases following AS.
    if (count($tables) === 1) {
        $keywords = ['SELECT','FROM','WHERE','AND','OR','AS','ON','JOIN','LEFT','RIGHT','INNER','OUTER','FULL','CROSS','GROUP','BY','ORDER','HAVING','LIMIT','OFFSET','DISTINCT','CASE','WHEN','THEN','ELSE','END','ASC','DESC','NULL','IS','IN','LIKE','BETWEEN','NOT','EXISTS','TRUE','FALSE'];
        if (preg_match_all('/\b([A-Za-z_][\w$]*)\b/', $clean, $words, PREG_OFFSET_CAPTURE)) {
            foreach ($words[1] as [$word, $offset]) {
                if (in_array(strtoupper($word), $keywords, true)) continue;
                if (in_array(strtolower($word), array_map('strtolower', array_filter([$tables[0]['alias'] ?? null, $tables[0]['table'] ?? null])), true)) continue;
                if (preg_match('/\bAS\s*$/i', substr($clean, 0, $offset))) continue;
                $before = substr($clean, max(0, $offset - 1), 1);
                $after = substr($clean, $offset + strlen($word), 1);
                if ($before === '.' || $after === '.') continue;
                if (preg_match('/\b(?:COUNT|SUM|AVG|MIN|MAX|COALESCE|CAST|DATE|YEAR|MONTH)\s*\($/i', substr($clean, 0, $offset))) continue;
                $add(0, $word);
            }
        }
    }
    return $tables;
}

/** Load real column metadata for detected tables that exist on this MySQL server. */
function enrich_sql_tables(array $tables): array {
    foreach ($tables as &$table) {
        $schema = $table['database'] ?: DB_NAME;
        $stmt = db()->prepare('SELECT COLUMN_NAME, DATA_TYPE, COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :table ORDER BY ORDINAL_POSITION');
        $stmt->execute([':schema' => $schema, ':table' => $table['table']]);
        $table['columns'] = array_map(static function (array $column): array {
            $type = strtolower($column['DATA_TYPE']);
            $inputType = in_array($type, ['date', 'datetime', 'timestamp'], true) ? 'date'
                : (in_array($type, ['tinyint', 'smallint', 'mediumint', 'int', 'bigint', 'decimal', 'float', 'double'], true) ? 'number' : 'text');
            $options = [];
            if ($type === 'enum' && preg_match_all("/'((?:[^'\\\\]|\\\\.)*)'/", $column['COLUMN_TYPE'], $matches)) $options = $matches[1];
            return ['name' => $column['COLUMN_NAME'], 'data_type' => $type, 'input_type' => $options ? 'select' : $inputType, 'options' => $options];
        }, $stmt->fetchAll());
    }
    unset($table);
    return $tables;
}

function analyse_sql_metadata(string $sql): array {
    return detect_sql_columns($sql, enrich_sql_tables(detect_sql_tables($sql)));
}

/** Split an SQL list without breaking function calls, literals, or nested expressions. */
function sql_split_top_level_list(string $list): array {
    $items = []; $start = 0; $depth = 0; $quote = null;
    for ($i = 0, $length = strlen($list); $i < $length; $i++) {
        $char = $list[$i];
        if ($quote !== null) { if ($char === $quote && ($i === 0 || $list[$i - 1] !== '\\')) $quote = null; continue; }
        if (in_array($char, ["'", '"', '`'], true)) { $quote = $char; continue; }
        if ($char === '(') $depth++; elseif ($char === ')') $depth = max(0, $depth - 1);
        elseif ($char === ',' && $depth === 0) { $items[] = trim(substr($list, $start, $i - $start)); $start = $i + 1; }
    }
    $tail = trim(substr($list, $start)); if ($tail !== '') $items[] = $tail;
    return $items;
}

/** Extract output columns from the outer SELECT clause, including expressions and aliases. */
function detect_select_output_columns(string $sql, array $tables): array {
    $selectAt = null; $fromAt = null; $depth = 0; $quote = null;
    for ($i = 0, $length = strlen($sql); $i < $length; $i++) {
        $char = $sql[$i];
        if ($quote !== null) { if ($char === $quote && ($i === 0 || $sql[$i - 1] !== '\\')) $quote = null; continue; }
        if (in_array($char, ["'", '"', '`'], true)) { $quote = $char; continue; }
        if ($char === '(') { $depth++; continue; } if ($char === ')') { $depth = max(0, $depth - 1); continue; }
        if ($depth !== 0 || !preg_match('/[A-Za-z]/', $char)) continue;
        if (preg_match('/\GSELECT\b/i', $sql, $m, 0, $i)) { $selectAt = $i; $i += strlen($m[0]) - 1; continue; }
        if ($selectAt !== null && preg_match('/\GFROM\b/i', $sql, $m, 0, $i)) { $fromAt = $i; break; }
    }
    if ($selectAt === null || $fromAt === null) return [];
    $physical = [];
    foreach ($tables as $table) foreach ($table['columns'] ?? [] as $column) {
        foreach (array_filter([$table['alias'] ?? null, $table['table'] ?? null]) as $key) $physical[strtolower($key . '.' . $column['name'])] = $column['data_type'];
    }
    $outputs = [];
    foreach (sql_split_top_level_list(substr($sql, $selectAt + 6, $fromAt - ($selectAt + 6))) as $item) {
        if ($item === '*' || str_ends_with(trim($item), '.*')) continue;
        $expression = trim($item); $alias = null;
        if (preg_match('/\s+AS\s+([\[\]`"A-Za-z_][\w$\[\]`"]*)\s*$/i', $expression, $m)) { $alias = trim($m[1], "[]`\""); $expression = trim(substr($expression, 0, -strlen($m[0]))); }
        elseif (preg_match('/^(.+?)\s+([A-Za-z_][\w$]*)$/s', $expression, $m) && !preg_match('/\.$/', $m[1])) { $alias = $m[2]; $expression = trim($m[1]); }
        $sources = [];
        preg_match_all('/(?:`?([A-Za-z_][\w$]*)`?\.)?`?([A-Za-z_][\w$]*)`?/', $expression, $refs, PREG_SET_ORDER);
        foreach ($refs as $ref) {
            $candidate = ($ref[1] ? $ref[1] . '.' : '') . $ref[2];
            if (!in_array(strtoupper($ref[2]), ['COALESCE','CASE','WHEN','THEN','ELSE','END','SUM','COUNT','AVG','MIN','MAX','DATE','CAST'], true) && !in_array($candidate, $sources, true)) $sources[] = $candidate;
        }
        $source = $sources[0] ?? null;
        $type = 'text'; $enum = [];
        if (preg_match('/\bCASE\b/i', $expression)) { $type = 'enum'; preg_match_all("/\b(?:THEN|ELSE)\s+'((?:[^'\\\\]|\\\\.)*)'/i", $expression, $values); $enum = array_values(array_unique($values[1] ?? [])); }
        elseif (preg_match('/\b(COUNT|SUM|AVG|MIN|MAX)\s*\(|[+\-*\/]\s*\d|\bCOALESCE\s*\(/i', $expression)) $type = 'numeric';
        elseif (preg_match('/\b(date|time|year|month|day|timestamp)\b/i', $expression) || preg_match('/(?:_at|_date)$/i', $alias ?: $source ?: '')) $type = 'date';
        elseif (preg_match('/^(is_|has_|active_|.*_flag$)/i', $alias ?: $source ?: '')) $type = 'boolean';
        elseif ($source && isset($physical[strtolower($source)])) {
            $dbType = $physical[strtolower($source)];
            $type = in_array($dbType, ['int','bigint','decimal','float','double'], true) ? 'numeric' : (in_array($dbType, ['date','datetime','timestamp'], true) ? 'date' : 'text');
        }
        $outputs[] = ['name' => $alias ?: ($source ?: $expression), 'source_column' => $source, 'alias' => $alias, 'expression' => $expression, 'data_type' => $type, 'enum_values' => $enum];
    }
    return $outputs;
}

function sql_quote_value(mixed $value): string {
    return db()->quote((string) $value);
}

/** Append validated, table-aware filters to SELECT SQL. */
function apply_sql_filters(string $sql, array $tables, array $filters, array $outputColumns = []): string {
    if ($outputColumns) {
        $allowed = [];
        foreach ($outputColumns as $column) $allowed[$column['name']] = $column;
        $conditions = [];
        foreach ($filters as $filter) {
            $column = $allowed[(string) ($filter['column'] ?? '')] ?? null;
            if (!$column) throw new InvalidArgumentException('A selected output column is invalid.');
            $field = $column['source_column'] ?: $column['expression'];
            $operator = strtoupper((string) ($filter['operator'] ?? '='));
            $value = $filter['value'] ?? ''; $end = $filter['end_value'] ?? '';
            if ($operator === 'BETWEEN') { if ($value === '' || $end === '') throw new InvalidArgumentException('Both range values are required.'); $conditions[] = "$field BETWEEN " . sql_quote_value($value) . ' AND ' . sql_quote_value($end); }
            elseif (in_array($operator, ['CONTAINS','STARTS WITH','ENDS WITH'], true)) { $needle = $operator === 'CONTAINS' ? "%$value%" : ($operator === 'STARTS WITH' ? "$value%" : "%$value"); $conditions[] = "$field LIKE " . sql_quote_value($needle); }
            elseif (in_array($operator, ['=','!=','>','>=','<','<=','LIKE','IN','NOT IN'], true) && $value !== '') { $conditions[] = "$field $operator " . sql_quote_value($value); }
        }
        if (!$conditions) return $sql;
        $suffix = str_ends_with(rtrim($sql), ';') ? ';' : ''; $base = $suffix ? rtrim(substr(rtrim($sql), 0, -1)) : rtrim($sql);
        $filter = (preg_match('/\bWHERE\b/i', $base) ? ' AND ' : ' WHERE ') . implode(' AND ', $conditions);
        if (preg_match('/\b(GROUP\s+BY|HAVING|ORDER\s+BY|LIMIT|OFFSET|FETCH)\b/i', $base, $clause, PREG_OFFSET_CAPTURE)) {
            $position = $clause[0][1];
            return rtrim(substr($base, 0, $position)) . $filter . ' ' . ltrim(substr($base, $position)) . $suffix;
        }
        return $base . $filter . $suffix;
    }
    $allowed = [];
    foreach ($tables as $table) {
        $qualifier = $table['alias'] ?: $table['table'];
        foreach ($table['columns'] ?? [] as $column) $allowed[$table['full_reference'] . '.' . $column['name']] = [$qualifier, $column];
    }
    $conditions = [];
    foreach ($filters as $filter) {
        $key = (string) ($filter['table'] ?? '') . '.' . (string) ($filter['column'] ?? '');
        if (!isset($allowed[$key])) throw new InvalidArgumentException('A selected filter field is invalid.');
        [$qualifier, $column] = $allowed[$key];
        $field = '`' . str_replace('`', '``', $qualifier) . '`.`' . str_replace('`', '``', $column['name']) . '`';
        $operator = strtoupper((string) ($filter['operator'] ?? '='));
        if (!in_array($operator, ['=', '!=', '>', '>=', '<', '<=', 'LIKE', 'BETWEEN'], true)) throw new InvalidArgumentException('A selected filter operator is invalid.');
        $value = $filter['value'] ?? '';
        if ($operator === 'BETWEEN') {
            $end = $filter['end_value'] ?? '';
            if ($value === '' || $end === '') throw new InvalidArgumentException('Both start and end values are required for range filters.');
            $conditions[] = "$field BETWEEN " . sql_quote_value($value) . ' AND ' . sql_quote_value($end);
        } elseif ($value !== '') {
            $conditions[] = "$field $operator " . sql_quote_value($value);
        }
    }
    if (!$conditions) return $sql;
    $suffix = ';';
    $sql = rtrim($sql);
    if (str_ends_with($sql, ';')) $sql = rtrim(substr($sql, 0, -1)); else $suffix = '';
    $connector = preg_match('/\bWHERE\b/i', $sql) ? ' AND ' : ' WHERE ';
    return $sql . $connector . implode(' AND ', $conditions) . $suffix;
}

function sql_statements(string $sql): array {
    $statements = [];
    $buffer = '';
    $quote = null;
    $length = strlen($sql);
    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];
        if ($quote !== null) {
            $buffer .= $char;
            if ($char === $quote && ($i === 0 || $sql[$i - 1] !== '\\')) $quote = null;
            continue;
        }
        if ($char === "'" || $char === '"' || $char === '`') {
            $quote = $char;
            $buffer .= $char;
            continue;
        }
        if ($char === ';') {
            $statement = trim($buffer);
            if ($statement !== '') $statements[] = $statement;
            $buffer = '';
            continue;
        }
        $buffer .= $char;
    }
    $statement = trim($buffer);
    if ($statement !== '') $statements[] = $statement;
    return array_map(static fn(string $statement, int $index): array => [
        'index' => $index + 1,
        'type' => strtoupper(strtok(ltrim($statement), " \t\r\n")) ?: 'UNKNOWN',
        'sql' => $statement,
    ], $statements, array_keys($statements));
}

function write_sql_script(array $script): void {
    $path = sql_script_filename($script['script_id']);
    $encoded = json_encode($script, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $temporaryPath = $path . '.tmp';
    if (file_put_contents($temporaryPath, $encoded, LOCK_EX) === false || !rename($temporaryPath, $path)) {
        @unlink($temporaryPath);
        throw new RuntimeException('Unable to save processed SQL data.');
    }
}

function read_sql_script(string $scriptId): ?array {
    $path = sql_script_filename($scriptId);
    if (!is_file($path)) return null;
    $contents = file_get_contents($path);
    if ($contents === false) throw new RuntimeException('Unable to read processed SQL data.');
    $script = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
    return is_array($script) ? $script : null;
}

function list_sql_scripts(): array {
    $scripts = [];
    foreach (glob(sql_json_directory() . DIRECTORY_SEPARATOR . '*.json') ?: [] as $path) {
        try {
            $script = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            if (is_array($script) && isset($script['script_id'])) $scripts[] = $script;
        } catch (Throwable $e) {
            error_log('Skipping invalid SQL script JSON: ' . basename($path));
        }
    }
    usort($scripts, static fn(array $a, array $b): int => strcmp($b['updated_at'] ?? '', $a['updated_at'] ?? ''));
    return $scripts;
}

function delete_sql_script(string $scriptId): bool {
    $path = sql_script_filename($scriptId);
    $script = is_file($path) ? read_sql_script($scriptId) : null;
    if (is_file($path) && !unlink($path)) return false;
    $storedName = $script['stored_filename'] ?? '';
    if (is_string($storedName) && preg_match('/^[a-f0-9]{32}\\.sql$/', $storedName)) {
        $sourcePath = __DIR__ . '/../uploads/sql/' . $storedName;
        if (is_file($sourcePath) && !unlink($sourcePath)) return false;
    }
    return true;
}

function new_sql_script(string $originalName, string $storedName, string $content, array $actor): array {
    $now = gmdate('c');
    $tables = analyse_sql_metadata($content);
    $outputColumns = detect_select_output_columns($content, $tables);
    
    return [
        'script_id' => bin2hex(random_bytes(16)),
        'script_name' => pathinfo($originalName, PATHINFO_FILENAME),
        'original_filename' => $originalName,
        'stored_filename' => $storedName,
        'sql_content' => $content,
        'parsed_sql_content' => $content,
        'statements' => sql_statements($content),
        'tables' => $tables,
        'output_columns' => $outputColumns,
        'table_count' => count($tables),
        'status' => 'read',
        'created_at' => $now,
        'updated_at' => $now,
        'uploaded_by' => ['id' => $actor['id'], 'username' => $actor['username']],
    ];
}
