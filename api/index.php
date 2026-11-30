<?php

/**
 * Vercel serverless entry point.
 *
 * Applies the production defaults for a read-only, serverless filesystem, then
 * hands off to Laravel's regular front controller. Secrets (APP_KEY, APP_URL,
 * DB_URL, AWS_*) come from the Vercel project's environment variables, which
 * always take precedence over the defaults below.
 */
ini_set('display_errors', '0');

$serverlessDefaults = [
    'APP_NAME' => 'LPS',
    'APP_ENV' => 'production',
    'APP_DEBUG' => 'false',
    'APP_LOCALE' => 'id',
    'LARAVEL_STORAGE_PATH' => '/tmp/storage',
    'VIEW_COMPILED_PATH' => '/tmp/storage/framework/views',
    'LOG_CHANNEL' => 'stderr',
    'LOG_LEVEL' => 'warning',
    'DB_CONNECTION' => 'pgsql',
    'DB_SSLMODE' => 'require',
    'DB_EMULATE_PREPARES' => 'true',
    'SESSION_DRIVER' => 'database',
    'SESSION_SECURE_COOKIE' => 'true',
    'SESSION_ENCRYPT' => 'false',
    'CACHE_STORE' => 'database',
    'QUEUE_CONNECTION' => 'sync',
    'UPLOADS_DISK' => 's3',
    'AWS_USE_PATH_STYLE_ENDPOINT' => 'true',
    'MAIL_MAILER' => 'log',
];

// Map Supabase / Vercel DATABASE_URL or POSTGRES_URL to DB_URL if not explicitly set
if (getenv('DB_URL') === false) {
    if (getenv('DATABASE_URL') !== false) {
        putenv('DB_URL='.getenv('DATABASE_URL'));
        $_ENV['DB_URL'] = $_SERVER['DB_URL'] = getenv('DATABASE_URL');
    } elseif (getenv('POSTGRES_URL') !== false) {
        putenv('DB_URL='.getenv('POSTGRES_URL'));
        $_ENV['DB_URL'] = $_SERVER['DB_URL'] = getenv('POSTGRES_URL');
    }
}

// Adapt Neon URLs for vercel-php's bundled libpq (no channel_binding and no TLS SNI).
$dbUrl = getenv('DB_URL');
if (is_string($dbUrl) && $dbUrl !== '') {
    $parts = parse_url($dbUrl);
    if (is_array($parts) && isset($parts['host']) && preg_match('/^(ep-[a-z0-9-]+?)(?:-pooler)?\..*\.neon\.tech$/i', $parts['host'], $matches) === 1) {
        $endpointId = $matches[1];
        $user = isset($parts['user']) ? rawurldecode($parts['user']) : '';
        $pass = isset($parts['pass']) ? rawurldecode($parts['pass']) : '';

        if ($pass !== '' && ! str_starts_with($pass, 'endpoint=')) {
            $pass = 'endpoint='.$endpointId.'$'.$pass;
        }

        $queryParams = [];
        if (isset($parts['query'])) {
            parse_str($parts['query'], $queryParams);
            unset($queryParams['channel_binding']);
        }

        $auth = rawurlencode($user).($pass !== '' ? ':'.rawurlencode($pass) : '');
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        $path = $parts['path'] ?? '';
        $query = $queryParams !== [] ? '?'.http_build_query($queryParams) : '';
        $scheme = $parts['scheme'] ?? 'postgresql';

        $sanitizedDbUrl = "{$scheme}://{$auth}@{$parts['host']}{$port}{$path}{$query}";
        putenv("DB_URL={$sanitizedDbUrl}");
        $_ENV['DB_URL'] = $_SERVER['DB_URL'] = $sanitizedDbUrl;
    }
}

foreach ($serverlessDefaults as $key => $value) {
    if (getenv($key) === false) {
        putenv("{$key}={$value}");
        $_ENV[$key] = $_SERVER[$key] = $value;
    }
}

$storagePath = getenv('LARAVEL_STORAGE_PATH') ?: '/tmp/storage';

foreach (['app/private', 'app/public', 'fonts', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $directory) {
    if (! is_dir("{$storagePath}/{$directory}")) {
        @mkdir("{$storagePath}/{$directory}", 0755, true);
    }
}

require __DIR__.'/../public/index.php';
