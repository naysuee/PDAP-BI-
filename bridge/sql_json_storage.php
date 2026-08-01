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
 * Detect database tables referenced in SQL
 */
function detect_sql_tables(string $sql): array {
    $tables = [];
    $sql = preg_replace('/\/\*.*?\*\//s', '', $sql); // Remove comments
    $sql = preg_replace('/--[^\n]*/m', '', $sql); // Remove line comments
    
    // Match patterns like: FROM table, JOIN table, INTO table, UPDATE table, WITH table
    $patterns = [
        '/\bFROM\s+(?:`?(\w+)`?\.)?`?(\w+)`?\s+(?:AS\s+)?`?(\w+)`?/i' => 'from',
        '/\bJOIN\s+(?:`?(\w+)`?\.)?`?(\w+)`?\s+(?:AS\s+)?`?(\w+)`?/i' => 'join',
        '/\bINTO\s+(?:`?(\w+)`?\.)?`?(\w+)`?/i' => 'into',
        '/\bUPDATE\s+(?:`?(\w+)`?\.)?`?(\w+)`?/i' => 'update',
        '/\bWITH\s+(?:`?(\w+)`?\.)?`?(\w+)`?\s+(?:AS\s+)?`?(\w+)`?/i' => 'with',
        '/\bTABLE\s+(?:`?(\w+)`?\.)?`?(\w+)`?/i' => 'table',
    ];
    
    $found = [];
    
    foreach ($patterns as $pattern => $type) {
        if (preg_match_all($pattern, $sql, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $database = $match[1] ?? null;
                $table = $match[2] ?? '';
                $alias = $match[3] ?? null;
                
                if ($table && !isset($found[$table])) {
                    $found[$table] = [
                        'database' => $database ?: 'database_name',
                        'table' => $table,
                        'full_reference' => $database ? "{$database}.{$table}" : $table,
                        'alias' => $alias,
                        'type' => $type
                    ];
                }
            }
        }
    }
    
    return array_values($found);
}

function sql_parameter_metadata(string $sql): array {
    return array_map(static fn(string $name): array => [
        'name' => $name,
        'type' => infer_param_type($name),
        'value' => null,
        'default_value' => null,
        'label' => ucwords(str_replace('_', ' ', $name)),
        'required' => true,
    ], detect_sql_parameters($sql));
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
    $tables = detect_sql_tables($content);
    
    return [
        'script_id' => bin2hex(random_bytes(16)),
        'script_name' => pathinfo($originalName, PATHINFO_FILENAME),
        'original_filename' => $originalName,
        'stored_filename' => $storedName,
        'sql_content' => $content,
        'parsed_sql_content' => $content,
        'statements' => sql_statements($content),
        'parameters' => sql_parameter_metadata($content),
        'tables' => $tables,
        'table_count' => count($tables),
        'status' => 'read',
        'created_at' => $now,
        'updated_at' => $now,
        'uploaded_by' => ['id' => $actor['id'], 'username' => $actor['username']],
    ];
}
