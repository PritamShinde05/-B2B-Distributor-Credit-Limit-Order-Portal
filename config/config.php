<?php

declare(strict_types=1);

/**
 * Loads environment variables from root .env file if present,
 * then builds and returns the application configuration array.
 */

$rootPath = dirname(__DIR__);
$envFile = $rootPath . DIRECTORY_SEPARATOR . '.env';

if (is_file($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines !== false) {
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $eqPos = strpos($trimmed, '=');
            if ($eqPos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $eqPos));
            $value = trim(substr($trimmed, $eqPos + 1));

            if (
                (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                (str_starts_with($value, "'") && str_ends_with($value, "'"))
            ) {
                $value = substr($value, 1, -1);
            }

            if ($key !== '' && getenv($key) === false) {
                putenv("{$key}={$value}");
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }
    }
}

$env = static function (string $key, mixed $default = null): mixed {
    $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($val === false || $val === null || $val === '') {
        return $default;
    }
    return $val;
};

$appEnv = (string) $env('APP_ENV', 'local');
$appDebug = filter_var($env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);

date_default_timezone_set((string) $env('APP_TIMEZONE', 'Asia/Kolkata'));

ini_set('log_errors', '1');
ini_set('error_log', $rootPath . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'php_errors.log');
if ($appEnv === 'production' || !$appDebug) {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

return [
    'app' => [
        'name' => (string) $env('APP_NAME', 'Meridian B2B Distributor Portal'),
        'env' => $appEnv,
        'debug' => $appDebug,
        'url' => rtrim((string) $env('APP_URL', 'http://127.0.0.1:8000'), '/'),
        'root_path' => $rootPath,
        'storage_path' => $rootPath . DIRECTORY_SEPARATOR . 'storage',
        'invoices_path' => $rootPath . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'invoices',
        'logs_path' => $rootPath . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs',
        'per_page' => 20,
    ],
    'db' => [
        'host' => (string) $env('DB_HOST', '127.0.0.1'),
        'port' => (int) $env('DB_PORT', 3306),
        'name' => (string) $env('DB_NAME', 'distributor_portal_db'),
        'username' => (string) $env('DB_USERNAME', 'root'),
        'password' => (string) ($env('DB_PASSWORD', '') ?? ''),
        'charset' => 'utf8mb4',
    ],
    'security' => [
        'session_idle_timeout' => (int) $env('SESSION_IDLE_TIMEOUT', 1800),
        'login_max_attempts' => 5,
        'login_window_minutes' => 15,
    ],
    'seller' => [
        'name' => (string) $env('SELLER_NAME', 'Meridian Wholesale Distributors Pvt. Ltd.'),
        'gstin' => (string) $env('SELLER_GSTIN', '27AABCM1234D1Z5'),
        'state' => (string) $env('SELLER_STATE', 'Maharashtra'),
        'address' => (string) $env('SELLER_ADDRESS', 'Plot 42, MIDC Industrial Estate, Andheri East, Mumbai - 400093, Maharashtra'),
        'phone' => (string) $env('SELLER_PHONE', '+91-22-40981100'),
        'email' => (string) $env('SELLER_EMAIL', 'billing@meridiandist.in'),
        'payment_terms' => (string) $env('PAYMENT_TERMS', 'Net 30 Days from Invoice Date. Subject to approved retailer credit limit.'),
    ],
];
