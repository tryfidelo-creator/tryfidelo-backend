<?php

namespace App\Config;

class SupabaseAPI {
    private static ?SupabaseAPI $instance = null;
    private string $url;
    private string $apiKey;
    private string $projectId;

    private function __construct() {
        $this->url = $_ENV['SUPABASE_URL'] ?? '';
        $this->apiKey = $_ENV['SUPABASE_SERVICE_ROLE_KEY'] ?? '';
        
        // Extract project ID from URL
        // URL format: https://qkgltmibujmuvjtjlkae.supabase.co
        preg_match('/https:\/\/([a-z0-9]+)\.supabase\.co/', $this->url, $matches);
        $this->projectId = $matches[1] ?? '';
    }

    public static function getInstance(): SupabaseAPI {
        if (self::$instance === null) {
            self::$instance = new SupabaseAPI();
        }
        return self::$instance;
    }

    /**
     * Execute a SELECT query via REST API
     */
    public function select(string $table, array $columns = ['*'], array $conditions = [], string $order = '', int $limit = null): array {
        $url = "{$this->url}/rest/v1/{$table}";
        $params = ['select=' . implode(',', $columns)];
        
        // Add WHERE conditions with proper Supabase filter syntax
        foreach ($conditions as $column => $value) {
            if (is_array($value)) {
                // Handle IN operator
                $formatted_values = implode(',', array_map(fn($v) => urlencode($v), $value));
                $params[] = "{$column}=in.({$formatted_values})";
            } else {
                // Use eq operator with URL-encoded value
                $params[] = "{$column}=eq." . urlencode($value);
            }
        }
        
        // Add ORDER BY
        if ($order) {
            $params[] = "order=" . urlencode($order);
        }
        
        // Add LIMIT
        if ($limit) {
            $params[] = "limit={$limit}";
        }
        
        // Build final URL
        if (!empty($params)) {
            $url .= "?" . implode("&", $params);
        }
        
        $response = $this->request('GET', $url);
        return is_array($response) ? $response : [];
    }

    /**
     * Insert a record via REST API
     */
    public function insert(string $table, array $data): array {
        $url = "{$this->url}/rest/v1/{$table}";
        $response = $this->request('POST', $url, $data);
        return is_array($response) ? $response : [];
    }

    /**
     * Update a record via REST API
     */
    public function update(string $table, array $data, array $conditions): array {
        $url = "{$this->url}/rest/v1/{$table}?";
        
        // Add WHERE conditions
        $condParts = [];
        foreach ($conditions as $column => $value) {
            $condParts[] = "$column=eq.$value";
        }
        $url .= implode('&', $condParts);
        
        $response = $this->request('PATCH', $url, $data);
        return is_array($response) ? $response : [];
    }

    /**
     * Delete a record via REST API
     */
    public function delete(string $table, array $conditions): bool {
        $url = "{$this->url}/rest/v1/{$table}?";
        
        // Add WHERE conditions
        $condParts = [];
        foreach ($conditions as $column => $value) {
            $condParts[] = "$column=eq.$value";
        }
        $url .= implode('&', $condParts);
        
        $this->request('DELETE', $url);
        return true;
    }

    /**
     * Execute raw RPC function call
     */
    public function rpc(string $function, array $params = []): array {
        $url = "{$this->url}/rest/v1/rpc/{$function}";
        $response = $this->request('POST', $url, $params);
        return is_array($response) ? $response : [];
    }

    /**
     * Make HTTP request to Supabase REST API
     */
    private function request(string $method, string $url, array $data = []): mixed {
        // Debug: Log the URL
        error_log("SupabaseAPI Request: $method $url");
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        // Disable SSL verification (development only - for local network issues)
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        
        // Headers
        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey,
            'apikey: ' . $this->apiKey,
            'Prefer: return=representation'
        ];
        
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        
        // Add body for POST/PATCH/PUT
        if ($method !== 'GET' && $method !== 'DELETE') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            throw new \Exception("Supabase API Error: $curlError");
        }
        
        if ($httpCode >= 400) {
            throw new \Exception("Supabase API Error (HTTP $httpCode): $response");
        }
        
        return json_decode($response, true);
    }
}
