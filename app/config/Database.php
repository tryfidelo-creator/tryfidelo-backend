<?php

namespace App\Config;

class Database {
    private static ?SupabaseAPI $api = null;

    public static function connect(): SupabaseAPI {
        if (self::$api === null) {
            self::$api = SupabaseAPI::getInstance();
        }
        return self::$api;
    }

    public static function disconnect(): void {
        self::$api = null;
    }

    /**
     * Begin transaction (dummy for compatibility - Supabase handles this)
     */
    public static function beginTransaction(): void {
        // Supabase handles transactions automatically
    }

    /**
     * Commit transaction (dummy for compatibility)
     */
    public static function commit(): void {
        // Supabase handles transactions automatically
    }

    /**
     * Rollback transaction (dummy for compatibility)
     */
    public static function rollback(): void {
        // Supabase handles transactions automatically
    }

    /**
     * Query helper - for SQL-like queries, parse and convert to Supabase calls
     */
    public static function query(string $sqlOrTable, array $params = []): array {
        try {
            // If it looks like SQL, parse it
            if (strpos($sqlOrTable, 'SELECT') === 0) {
                return self::parseSQLQuery($sqlOrTable, $params);
            }
            
            // Otherwise treat as table name with conditions
            return self::connect()->select($sqlOrTable);
        } catch (\Exception $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Database query failed: ' . $e->getMessage()]));
        }
    }

    /**
     * Parse SQL SELECT query and convert to Supabase API call
     */
    private static function parseSQLQuery(string $sql, array $params = []): array {
        // Simple SQL parser for common SELECT queries
        // Example: "SELECT id FROM users WHERE email = ? LIMIT 1"
        // Example: "SELECT id, email, password_hash, ... FROM users WHERE email = ? LIMIT 1"
        
        $sql = trim($sql);
        
        // Fix: The WHERE clause might contain column names like "email_verified"
        // We need to match up to the actual WHERE condition, not just "WHERE "
        // Pattern: SELECT ... FROM table WHERE condition ... [LIMIT ...]
        if (preg_match('/SELECT\s+(.*?)\s+FROM\s+(\w+)\s+WHERE\s+(.+?)(?:\s+LIMIT)?$/is', $sql, $matches)) {
            $columnStr = trim($matches[1]);
            $table = $matches[2];
            $where = trim($matches[3]);
            
            // Parse columns - handle both single and multiple
            if ($columnStr === '*') {
                $columns = ['*'];
            } else {
                $columns = array_map('trim', explode(',', $columnStr));
            }
            
            // Parse WHERE clause - looking for "column = ?"
            if (preg_match('/(\w+)\s*=\s*\?/', $where, $whereMatch)) {
                $column = $whereMatch[1];
                $value = $params[0] ?? null;
                
                if ($value !== null) {
                    $conditions = [$column => $value];
                    return self::connect()->select($table, $columns, $conditions);
                }
            }
        }
        
        // Fallback
        return [];
    }

    /**
     * Fetch all results
     */
    public static function fetchAll(string $table, array $columns = ['*'], array $conditions = []): array {
        try {
            return self::connect()->select($table, $columns, $conditions);
        } catch (\Exception $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Database query failed: ' . $e->getMessage()]));
        }
    }

    /**
     * Fetch single result - supports both old SQL-style and new array-style
     */
    public static function fetchOne($sqlOrTable, $columnsOrParams = ['*'], $conditions = []) {
        try {
            // If first param is a SQL string, parse it
            if (is_string($sqlOrTable) && strpos($sqlOrTable, 'SELECT') === 0) {
                $results = self::parseSQLQuery($sqlOrTable, is_array($columnsOrParams) ? $columnsOrParams : []);
                return $results[0] ?? null;
            }
            
            // Otherwise use standard table-based approach
            $table = $sqlOrTable;
            $cols = is_array($columnsOrParams) && !array_key_exists(0, $columnsOrParams) ? $columnsOrParams : ['*'];
            
            $results = self::connect()->select($table, $cols, $conditions);
            return $results[0] ?? null;
        } catch (\Exception $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Database query failed: ' . $e->getMessage()]));
        }
    }

    /**
     * Insert record
     */
    public static function insert(string $table, array $data) {
        try {
            $result = self::connect()->insert($table, $data);
            
            // Supabase returns the inserted row(s) as an array
            // For compatibility with existing code that expects just the ID string
            // Check if we're in a context that expects just the ID
            if (is_array($result) && count($result) > 0) {
                // If called from code expecting just ID, return the ID
                // Otherwise return full record for new code
                $firstRecord = $result[0];
                
                // Return the ID of the inserted record
                if (isset($firstRecord['id'])) {
                    return $firstRecord['id'];
                } elseif (isset($firstRecord['user_id'])) {
                    return $firstRecord['user_id'];
                }
                
                // If no ID field, return the entire first record
                return $firstRecord;
            }
            
            return null;
        } catch (\Exception $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Database insert failed: ' . $e->getMessage()]));
        }
    }

    /**
     * Update record
     */
    public static function update(string $table, array $data, array $conditions): int {
        try {
            $result = self::connect()->update($table, $data, $conditions);
            return is_array($result) ? count($result) : 0;
        } catch (\Exception $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Database update failed: ' . $e->getMessage()]));
        }
    }

    /**
     * Delete record
     */
    public static function delete(string $table, array $conditions): bool {
        try {
            return self::connect()->delete($table, $conditions);
        } catch (\Exception $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Database delete failed: ' . $e->getMessage()]));
        }
    }
}
