<?php
/**
 * Environment Variable Loader
 * Load .env file into environment
 * 
 * USAGE: Include this file in your index.php or config bootstrap
 * require_once __DIR__ . '/api/helpers/env.php';
 */

class EnvLoader {
    
    /**
     * Load .env file
     */
    public static function load($filePath = null) {
        if ($filePath === null) {
            // Try common locations
            $possiblePaths = [
                __DIR__ . '/../../.env',
                __DIR__ . '/../.env',
                __DIR__ . '/.env',
                $_SERVER['DOCUMENT_ROOT'] . '/.env',
            ];
            
            foreach ($possiblePaths as $path) {
                if (file_exists($path)) {
                    $filePath = $path;
                    break;
                }
            }
        }
        
        if ($filePath && file_exists($filePath)) {
            $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                // Skip comments
                if (strpos(trim($line), '#') === 0) {
                    continue;
                }
                
                // Parse KEY=VALUE
                if (strpos($line, '=') !== false) {
                    [$key, $value] = explode('=', $line, 2);
                    $key = trim($key);
                    $value = trim($value);
                    
                    // Remove quotes if present
                    if ((substr($value, 0, 1) === '"' && substr($value, -1) === '"') ||
                        (substr($value, 0, 1) === "'" && substr($value, -1) === "'")) {
                        $value = substr($value, 1, -1);
                    }
                    
                    // Set in $_ENV and putenv
                    $_ENV[$key] = $value;
                    putenv("$key=$value");
                }
            }
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Get environment variable with default
     */
    public static function get($key, $default = null) {
        return $_ENV[$key] ?? getenv($key) ?: $default;
    }
}

// Auto-load .env file
if (!function_exists('loadEnv')) {
    function loadEnv() {
        EnvLoader::load();
    }
}

// Load immediately
EnvLoader::load();

?>
