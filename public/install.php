<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| FreeNetly Billing - web installer and updater
|--------------------------------------------------------------------------
|
| First run (no .env / not installed yet):
|   Shows a form for the site, database, admin account and billing details.
|   It writes .env, creates the tables, adds the plans and the admin user.
|
| Later runs (already installed):
|   Asks for an admin login. After login it downloads the latest code from
|   GitHub (TheAceMotiur/FreeNetly-Billing, branch main), copies it over the
|   app, and runs database migrations. .env and storage files are kept.
|
| Open this file in a browser: https://your-site/install.php
|
*/

error_reporting(E_ALL);
ini_set('display_errors', '0');

const FN_REPO = 'TheAceMotiur/FreeNetly-Billing';
const FN_BRANCH = 'main';
const FN_ADMIN_KEY = 'fn_install_admin';
const FN_SESSION_TTL = 1800;

$root = dirname(__DIR__);
$envPath = $root . '/.env';
$examplePath = $root . '/.env.example';
$lockPath = $root . '/storage/app/install.json';

/* ---------------------------------------------------------------------
 | Small helpers
 * ------------------------------------------------------------------- */

function fn_h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fn_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $https = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_name('freenetly_install');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $https,
    ]);
    session_start();
}

function fn_csrf(): string
{
    if (empty($_SESSION['fn_csrf'])) {
        $_SESSION['fn_csrf'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['fn_csrf'];
}

function fn_csrf_ok(): bool
{
    $sent = $_POST['csrf'] ?? '';

    return is_string($sent) && ! empty($_SESSION['fn_csrf']) && hash_equals((string) $_SESSION['fn_csrf'], $sent);
}

function fn_flash_set(string $key, mixed $value): void
{
    $_SESSION['fn_flash'][$key] = $value;
}

function fn_flash_get(string $key): mixed
{
    $value = $_SESSION['fn_flash'][$key] ?? null;
    unset($_SESSION['fn_flash'][$key]);

    return $value;
}

function fn_redirect(string $query = ''): never
{
    header('Location: install.php' . ($query !== '' ? '?' . $query : ''));
    exit;
}

function fn_base_path(): string
{
    $dir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/')));
    $dir = rtrim($dir, '/');
    if ($dir === '.' || $dir === '/') {
        return '';
    }

    return $dir;
}

function fn_url(string $path = ''): string
{
    return fn_base_path() . '/' . ltrim($path, '/');
}

/* ---------------------------------------------------------------------
 | .env and install lock file
 * ------------------------------------------------------------------- */

/**
 * @return array<string, string>
 */
function fn_env_read(string $path): array
{
    $values = [];

    if (! is_file($path)) {
        return $values;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if (! preg_match('/^\s*([A-Za-z0-9_]+)\s*=\s*(.*)\s*$/', $line, $m)) {
            continue;
        }

        $value = trim($m[2]);

        if ($value !== '' && ($value[0] === '"' || $value[0] === "'")) {
            $quote = $value[0];
            $value = substr($value, 1);
            if ($value !== '' && substr($value, -1) === $quote) {
                $value = substr($value, 0, -1);
            }
            if ($quote === '"') {
                $value = stripcslashes($value);
            }
        }

        $values[$m[1]] = $value;
    }

    return $values;
}

function fn_env_format(string $value): string
{
    if ($value === '') {
        return '';
    }

    if (preg_match('/^[A-Za-z0-9_.:\/@+\-]+$/', $value)) {
        return $value;
    }

    if (! str_contains($value, "'") && ! str_contains($value, "\n") && ! str_contains($value, "\r")) {
        return "'" . $value . "'";
    }

    return '"' . addcslashes($value, "\\\"\$\n\r") . '"';
}

/**
 * @param  array<string, string>  $values
 */
function fn_env_write(string $envPath, string $examplePath, array $values): void
{
    $example = is_file($examplePath) ? (file($examplePath, FILE_IGNORE_NEW_LINES) ?: []) : [];
    $written = [];
    $lines = [];

    foreach ($example as $line) {
        if (preg_match('/^\s*([A-Za-z0-9_]+)\s*=/', $line, $m) && array_key_exists($m[1], $values)) {
            $lines[] = $m[1] . '=' . fn_env_format($values[$m[1]]);
            $written[$m[1]] = true;
        } else {
            $lines[] = $line;
        }
    }

    foreach ($values as $key => $value) {
        if (! isset($written[$key])) {
            $lines[] = $key . '=' . fn_env_format($value);
        }
    }

    if (@file_put_contents($envPath, implode("\n", $lines) . "\n", LOCK_EX) === false) {
        throw new RuntimeException('Could not write the .env file. Check that the project folder is writable.');
    }

    @chmod($envPath, 0600);
}

function fn_is_installed(string $envPath, string $lockPath): bool
{
    if (is_file($lockPath)) {
        return true;
    }

    $env = fn_env_read($envPath);

    return trim((string) ($env['APP_KEY'] ?? '')) !== '';
}

/**
 * @return array<string, mixed>
 */
function fn_lock_read(string $lockPath): array
{
    if (! is_file($lockPath)) {
        return [];
    }

    $data = json_decode((string) @file_get_contents($lockPath), true);

    return is_array($data) ? $data : [];
}

/**
 * @param  array<string, mixed>  $data
 */
function fn_lock_write(string $lockPath, array $data): void
{
    $dir = dirname($lockPath);
    if (! is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    @file_put_contents($lockPath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n", LOCK_EX);
}

/* ---------------------------------------------------------------------
 | Requirements
 * ------------------------------------------------------------------- */

/**
 * @return list<array{label: string, hint: string, ok: bool}>
 */
function fn_requirements(string $root, bool $fresh): array
{
    $items = [];

    $items[] = [
        'label' => 'PHP 8.3 or newer',
        'hint' => 'Current: PHP ' . PHP_VERSION,
        'ok' => version_compare(PHP_VERSION, '8.3.0', '>='),
    ];

    $extensions = [
        'pdo_mysql' => 'MySQL connection',
        'mbstring' => 'Text handling',
        'openssl' => 'Encryption and keys',
        'ctype' => 'Text validation',
        'fileinfo' => 'File checks',
        'tokenizer' => 'Template engine',
        'curl' => 'GitHub downloads (update)',
    ];

    foreach ($extensions as $ext => $hint) {
        $items[] = [
            'label' => 'PHP extension: ' . $ext,
            'hint' => $hint,
            'ok' => extension_loaded($ext),
        ];
    }

    $items[] = [
        'label' => 'PHP extension: zip or phar',
        'hint' => 'Needed to unpack the update file',
        'ok' => class_exists('ZipArchive') || class_exists('PharData'),
    ];

    $hasVendor = is_file($root . '/vendor/autoload.php');
    $hasVendorZip = is_file($root . '/vendor.zip');
    $items[] = [
        'label' => 'Composer packages (vendor folder)',
        'hint' => $hasVendor
            ? 'Found'
            : ($hasVendorZip ? 'Could not unpack vendor.zip. Check that the zip extension is on and the project folder is writable, or run "composer install" in the project folder.' : 'Missing. Run "composer install" in the project folder, or upload vendor.zip from the deploy workflow.'),
        'ok' => $hasVendor,
    ];

    if ($fresh) {
        $items[] = [
            'label' => '.env.example file',
            'hint' => is_file($root . '/.env.example') ? 'Found' : 'Missing. Upload the full project.',
            'ok' => is_file($root . '/.env.example'),
        ];
    }

    foreach (['Project folder (writes .env)' => $root, 'storage folder' => $root . '/storage', 'storage/app folder' => $root . '/storage/app', 'bootstrap/cache folder' => $root . '/bootstrap/cache'] as $label => $dir) {
        $items[] = [
            'label' => $label . ' is writable',
            'hint' => is_writable($dir) ? 'Writable' : 'Make this folder writable for the web server user.',
            'ok' => is_writable($dir),
        ];
    }

    return $items;
}

/* ---------------------------------------------------------------------
 | Laravel helpers
 * ------------------------------------------------------------------- */

function fn_boot(string $root): void
{
    if (! is_file($root . '/vendor/autoload.php')) {
        throw new RuntimeException('The vendor folder is missing. Run "composer install" in the project folder first.');
    }

    if (! defined('LARAVEL_START')) {
        define('LARAVEL_START', microtime(true));
    }

    require_once $root . '/vendor/autoload.php';

    $app = require $root . '/bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();
}

/**
 * Unpack vendor.zip (put there by the deploy workflow) when the vendor folder
 * is missing. Only files inside vendor/ are extracted.
 */
function fn_unpack_vendor(string $root): bool
{
    if (is_file($root . '/vendor/autoload.php')) {
        return true;
    }

    $zipPath = $root . '/vendor.zip';
    if (! is_file($zipPath) || ! class_exists('ZipArchive')) {
        return false;
    }

    @set_time_limit(0);
    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) {
        return false;
    }

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = (string) $zip->getNameIndex($i);
        if (str_contains($name, '..') || str_starts_with($name, '/') || str_contains($name, '\\') || ! str_starts_with($name, 'vendor/')) {
            $zip->close();

            return false;
        }
    }

    $ok = $zip->extractTo($root);
    $zip->close();

    if ($ok && is_file($root . '/vendor/autoload.php')) {
        @unlink($zipPath);

        return true;
    }

    return is_file($root . '/vendor/autoload.php');
}

function fn_clear_caches(string $root): void
{
    foreach (['bootstrap/cache/config.php', 'bootstrap/cache/routes-v7.php', 'bootstrap/cache/events.php'] as $file) {
        if (is_file($root . '/' . $file)) {
            @unlink($root . '/' . $file);
        }
    }

    foreach (glob($root . '/storage/framework/views/*.php') ?: [] as $file) {
        @unlink($file);
    }
}

/**
 * @return array{ok: bool, output: string}
 */
function fn_artisan_call(string $command, array $params = []): array
{
    try {
        $code = Illuminate\Support\Facades\Artisan::call($command, $params);

        return ['ok' => $code === 0, 'output' => trim(Illuminate\Support\Facades\Artisan::output())];
    } catch (Throwable $e) {
        return ['ok' => false, 'output' => $e->getMessage()];
    }
}

/**
 * Run "php artisan ..." as a separate process. Returns ran=false when the
 * server does not allow starting processes.
 *
 * @return array{ran: bool, ok: bool, output: string}
 */
function fn_run_artisan(string $root, array $args): array
{
    $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));

    if (! function_exists('proc_open') || in_array('proc_open', $disabled, true)) {
        return ['ran' => false, 'ok' => false, 'output' => ''];
    }

    $php = is_executable(PHP_BINDIR . '/php') ? PHP_BINDIR . '/php' : PHP_BINARY;
    $cmd = escapeshellarg($php) . ' ' . escapeshellarg($root . '/artisan') . ' '
        . implode(' ', array_map('escapeshellarg', $args)) . ' 2>&1';

    $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $proc = @proc_open($cmd, $descriptors, $pipes, $root);

    if (! is_resource($proc)) {
        return ['ran' => false, 'ok' => false, 'output' => ''];
    }

    fclose($pipes[0]);
    $output = (string) stream_get_contents($pipes[1]) . (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($proc);

    return ['ran' => true, 'ok' => $code === 0, 'output' => trim($output)];
}

/**
 * @return array{ok: bool, status: int, body: string, error: string}
 */
function fn_http_get(string $url, ?string $token = null, ?string $saveTo = null): array
{
    if (! function_exists('curl_init')) {
        return ['ok' => false, 'status' => 0, 'body' => '', 'error' => 'The PHP curl extension is missing.'];
    }

    $headers = [
        'User-Agent: FreeNetly-Installer',
        'Accept: application/vnd.github+json',
    ];

    if ($token !== null && $token !== '') {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    $ch = curl_init($url);
    $fp = null;

    $options = [
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 180,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];

    if ($saveTo !== null) {
        $fp = @fopen($saveTo, 'wb');
        if ($fp === false) {
            return ['ok' => false, 'status' => 0, 'body' => '', 'error' => 'Could not open a temporary file in storage/app.'];
        }
        $options[CURLOPT_FILE] = $fp;
    } else {
        $options[CURLOPT_RETURNTRANSFER] = true;
    }

    curl_setopt_array($ch, $options);
    $body = curl_exec($ch);
    $error = curl_errno($ch) ? curl_error($ch) : '';
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if (is_resource($fp)) {
        fclose($fp);
    }

    return [
        'ok' => $error === '' && $status >= 200 && $status < 300,
        'status' => $status,
        'body' => is_string($body) ? $body : '',
        'error' => $error,
    ];
}

/**
 * @return array{sha: string, message: string, date: string, url: string}|null
 */
function fn_github_latest(?string $token): ?array
{
    $res = fn_http_get('https://api.github.com/repos/' . FN_REPO . '/commits/' . rawurlencode(FN_BRANCH), $token);

    if (! $res['ok']) {
        return null;
    }

    $data = json_decode($res['body'], true);

    if (! is_array($data) || empty($data['sha'])) {
        return null;
    }

    $message = (string) ($data['commit']['message'] ?? '');
    $firstLine = trim(explode("\n", $message)[0] ?? '');

    return [
        'sha' => (string) $data['sha'],
        'message' => $firstLine,
        'date' => (string) ($data['commit']['committer']['date'] ?? ''),
        'url' => (string) ($data['html_url'] ?? ''),
    ];
}

/* ---------------------------------------------------------------------
 | Login throttle (for the admin login on the update screen)
 * ------------------------------------------------------------------- */

function fn_throttle_read(string $root): array
{
    $path = $root . '/storage/app/.install-login-attempts.json';

    if (! is_file($path)) {
        return [];
    }

    $data = json_decode((string) @file_get_contents($path), true);

    return is_array($data) ? $data : [];
}

function fn_throttle_save(string $root, array $data): void
{
    $path = $root . '/storage/app/.install-login-attempts.json';
    $cutoff = time() - 600;

    foreach ($data as $key => $times) {
        $times = array_values(array_filter(array_map('intval', (array) $times), static fn (int $t): bool => $t > $cutoff));
        if ($times) {
            $data[$key] = $times;
        } else {
            unset($data[$key]);
        }
    }

    @file_put_contents($path, json_encode($data), LOCK_EX);
    @chmod($path, 0600);
}

function fn_throttle_key(): string
{
    return hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
}

function fn_login_blocked(string $root): int
{
    $tries = array_map('intval', (array) (fn_throttle_read($root)[fn_throttle_key()] ?? []));
    $tries = array_values(array_filter($tries, static fn (int $t): bool => $t > time() - 600));

    if (count($tries) >= 5) {
        return max(1, 600 - (time() - min($tries)));
    }

    return 0;
}

function fn_login_fail(string $root): void
{
    $data = fn_throttle_read($root);
    $key = fn_throttle_key();
    $data[$key] = array_merge((array) ($data[$key] ?? []), [time()]);
    fn_throttle_save($root, $data);
}

function fn_login_success(string $root): void
{
    $data = fn_throttle_read($root);
    unset($data[fn_throttle_key()]);
    fn_throttle_save($root, $data);
}

/* ---------------------------------------------------------------------
 | Fresh install
 * ------------------------------------------------------------------- */

/**
 * @return array<string, string>
 */
function fn_default_form(): array
{
    $https = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $base = fn_base_path();
    if (preg_match('#/public$#', $base)) {
        $base = substr($base, 0, -7);
    }

    return [
        'app_url' => ($https ? 'https' : 'http') . '://' . (string) ($_SERVER['HTTP_HOST'] ?? 'localhost') . $base,
        'db_host' => '127.0.0.1',
        'db_port' => '3306',
        'db_database' => 'freenetly_billing',
        'db_username' => '',
        'admin_name' => 'FreeNetly Admin',
        'admin_email' => '',
        'payment_gateway' => 'polar',
        'currency' => 'USD',
        'license_prefix' => 'FNET',
        'billing_api_key' => strtoupper(bin2hex(random_bytes(24))),
        'polar_environment' => 'sandbox',
        'bank_account_name' => 'FreeNetly',
        'bank_instructions' => 'Send the exact amount and put the order number in the payment note.',
    ];
}

/**
 * @param  array<string, mixed>  $post
 * @return array{0: array<string, string>, 1: list<string>}
 */
function fn_validate_install(array $post): array
{
    $get = static fn (string $key): string => is_string($post[$key] ?? null) ? trim($post[$key]) : '';
    $raw = static fn (string $key): string => is_string($post[$key] ?? null) ? $post[$key] : '';

    $values = [];
    $errors = [];

    $appUrl = rtrim($get('app_url'), '/');
    if ($appUrl === '' || ! filter_var($appUrl, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $appUrl)) {
        $errors[] = 'Site URL must be a full URL that starts with http:// or https://.';
    }
    $values['app_url'] = $appUrl;

    $values['db_host'] = $get('db_host');
    if ($values['db_host'] === '') {
        $errors[] = 'Database host is required.';
    }

    $values['db_port'] = $get('db_port');
    if (! ctype_digit($values['db_port']) || (int) $values['db_port'] < 1 || (int) $values['db_port'] > 65535) {
        $errors[] = 'Database port must be a number between 1 and 65535.';
    }

    $values['db_database'] = $get('db_database');
    if ($values['db_database'] === '' || ! preg_match('/^[A-Za-z0-9_$.\-]{1,64}$/', $values['db_database'])) {
        $errors[] = 'Database name can use letters, numbers, "_", "$", "." and "-".';
    }

    $values['db_username'] = $get('db_username');
    if ($values['db_username'] === '') {
        $errors[] = 'Database user is required.';
    }

    $values['db_password'] = $raw('db_password');

    $values['admin_name'] = $get('admin_name');
    if ($values['admin_name'] === '' || mb_strlen($values['admin_name']) > 120) {
        $errors[] = 'Admin name is required (max 120 characters).';
    }

    $values['admin_email'] = strtolower($get('admin_email'));
    if ($values['admin_email'] === '' || ! filter_var($values['admin_email'], FILTER_VALIDATE_EMAIL) || mb_strlen($values['admin_email']) > 190) {
        $errors[] = 'Admin email is not valid.';
    }

    $password = $raw('admin_password');
    $password2 = $raw('admin_password_confirmation');
    if (strlen($password) < 8) {
        $errors[] = 'Admin password must have at least 8 characters.';
    } elseif ($password !== $password2) {
        $errors[] = 'The two admin passwords are not the same.';
    } elseif (strtolower($password) === 'password' || strcasecmp($password, $values['admin_email']) === 0) {
        $errors[] = 'Pick a stronger admin password.';
    }
    $values['admin_password'] = $password;

    $values['payment_gateway'] = $get('payment_gateway');
    if (! in_array($values['payment_gateway'], ['polar', 'manual', 'demo'], true)) {
        $errors[] = 'Payment gateway is not valid.';
    }

    $values['currency'] = strtoupper($get('currency'));
    if (! preg_match('/^[A-Z]{3}$/', $values['currency'])) {
        $errors[] = 'Currency must be a 3-letter code, for example USD.';
    }

    $values['license_prefix'] = strtoupper($get('license_prefix'));
    if (! preg_match('/^[A-Z0-9]{2,8}$/', $values['license_prefix'])) {
        $errors[] = 'License prefix must be 2 to 8 letters or numbers.';
    }

    $values['billing_api_key'] = $get('billing_api_key');
    if ($values['billing_api_key'] !== '' && (strlen($values['billing_api_key']) > 200 || preg_match('/\s/', $values['billing_api_key']))) {
        $errors[] = 'License API key must not have spaces and must be max 200 characters.';
    }

    $values['polar_environment'] = $get('polar_environment');
    if (! in_array($values['polar_environment'], ['sandbox', 'production'], true)) {
        $errors[] = 'Polar environment is not valid.';
    }

    $optional = [
        'polar_access_token' => ['Polar access token', 500],
        'polar_webhook_secret' => ['Polar webhook secret', 500],
        'bank_name' => ['Bank name', 190],
        'bank_account_name' => ['Bank account name', 190],
        'bank_account_number' => ['Bank account number', 190],
        'bank_instructions' => ['Bank instructions', 500],
    ];

    foreach ($optional as $field => [$label, $max]) {
        $values[$field] = $get($field);
        if (mb_strlen($values[$field]) > $max) {
            $errors[] = $label . ' is too long (max ' . $max . ' characters).';
        }
    }

    return [$values, $errors];
}

function fn_drop_all_tables(array $values): void
{
    $dsn = 'mysql:host=' . $values['db_host'] . ';port=' . $values['db_port'] . ';dbname=' . $values['db_database'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $values['db_username'], $values['db_password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $pdo->exec('DROP TABLE IF EXISTS `' . str_replace('`', '``', (string) $table) . '`');
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
}

/**
 * @param  array<string, string>  $values
 * @return array<string, mixed>
 */
function fn_install_fresh(string $root, string $envPath, string $examplePath, string $lockPath, array $values): array
{
    if (! is_file($examplePath)) {
        throw new RuntimeException('.env.example is missing. Upload the full project.');
    }

    $dsn = 'mysql:host=' . $values['db_host'] . ';port=' . $values['db_port'] . ';dbname=' . $values['db_database'] . ';charset=utf8mb4';

    try {
        $pdo = new PDO($dsn, $values['db_username'], $values['db_password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
    } catch (PDOException $e) {
        throw new RuntimeException('Could not connect to MySQL: ' . $e->getMessage());
    }

    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    if ($tables) {
        $names = array_slice(array_map('strval', $tables), 0, 5);
        throw new RuntimeException(
            'This database already has tables (' . implode(', ', $names) . (count($tables) > 5 ? ', ...' : '') . '). '
            . 'Use an empty database for a new install.'
        );
    }

    fn_env_write($envPath, $examplePath, [
        'APP_NAME' => 'FreeNetly Billing',
        'APP_ENV' => 'production',
        'APP_KEY' => 'base64:' . base64_encode(random_bytes(32)),
        'APP_DEBUG' => 'false',
        'APP_URL' => $values['app_url'],
        'DB_CONNECTION' => 'mysql',
        'DB_HOST' => $values['db_host'],
        'DB_PORT' => $values['db_port'],
        'DB_DATABASE' => $values['db_database'],
        'DB_USERNAME' => $values['db_username'],
        'DB_PASSWORD' => $values['db_password'],
        'LOG_LEVEL' => 'warning',
        'BILLING_CURRENCY' => $values['currency'],
        'BILLING_PAYMENT_GATEWAY' => $values['payment_gateway'],
        'BILLING_API_KEY' => $values['billing_api_key'],
        'BILLING_LICENSE_PREFIX' => $values['license_prefix'],
        'BILLING_BANK_NAME' => $values['bank_name'],
        'BILLING_BANK_ACCOUNT_NAME' => $values['bank_account_name'],
        'BILLING_BANK_ACCOUNT_NUMBER' => $values['bank_account_number'],
        'BILLING_BANK_INSTRUCTIONS' => $values['bank_instructions'],
        'POLAR_ACCESS_TOKEN' => $values['polar_access_token'],
        'POLAR_WEBHOOK_SECRET' => $values['polar_webhook_secret'],
        'POLAR_ENVIRONMENT' => $values['polar_environment'],
        'ADMIN_EMAIL' => $values['admin_email'],
        'ADMIN_PASSWORD' => $values['admin_password'],
    ]);
    fn_clear_caches($root);

    try {
        fn_boot($root);

        $migrate = fn_artisan_call('migrate', ['--force' => true]);
        if (! $migrate['ok']) {
            throw new RuntimeException('Database migration failed: ' . ($migrate['output'] ?: 'unknown error'));
        }

        $seed = fn_artisan_call('db:seed', ['--force' => true]);
        if (! $seed['ok']) {
            throw new RuntimeException('Could not add the plans and admin user: ' . ($seed['output'] ?: 'unknown error'));
        }

        $updated = Illuminate\Support\Facades\DB::table('users')
            ->where('email', $values['admin_email'])
            ->update(['name' => $values['admin_name'], 'is_admin' => true, 'updated_at' => gmdate('Y-m-d H:i:s')]);

        if (! $updated) {
            throw new RuntimeException('The admin user was not created.');
        }
    } catch (Throwable $e) {
        // Remove the half-installed state so the form can be sent again.
        try {
            fn_drop_all_tables($values);
        } catch (Throwable) {
            // Nothing more we can do here.
        }
        @unlink($envPath);
        fn_clear_caches($root);
        throw $e;
    }

    $latest = fn_github_latest(null);
    $now = gmdate('c');

    fn_lock_write($lockPath, [
        'installed_at' => $now,
        'updated_at' => $now,
        'commit' => $latest['sha'] ?? null,
        'version' => isset($latest['sha']) ? substr((string) $latest['sha'], 0, 7) : 'manual',
        'installed_by' => $values['admin_email'],
    ]);

    return [
        'site_url' => $values['app_url'],
        'admin_url' => $values['app_url'] . '/admin/login',
        'api_url' => $values['app_url'] . '/api/v1',
        'webhook_url' => $values['app_url'] . '/webhooks/polar',
        'api_key' => $values['billing_api_key'],
        'gateway' => $values['payment_gateway'],
    ];
}

/* ---------------------------------------------------------------------
 | Update code from GitHub
 * ------------------------------------------------------------------- */

function fn_skip_update_path(string $rel): bool
{
    $rel = ltrim($rel, '/');
    $first = explode('/', $rel)[0] ?? '';

    if (in_array($first, ['.git', 'storage', 'node_modules', 'vendor'], true)) {
        return true;
    }

    if (in_array($rel, ['.env', '.env.backup', '.env.production'], true)) {
        return true;
    }

    if ($rel === 'bootstrap/cache' || str_starts_with($rel, 'bootstrap/cache/')) {
        return true;
    }

    if ($rel === 'public/storage' || str_starts_with($rel, 'public/storage/')) {
        return true;
    }

    return false;
}

/**
 * @param  array{added: int, updated: int, files: list<string>}  $stats
 * @param  list<string>  $errors
 */
function fn_copy_tree(string $src, string $dst, string $rel, array &$stats, array &$errors): void
{
    foreach (scandir($src) ?: [] as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }

        $relPath = $rel === '' ? $item : $rel . '/' . $item;

        if (fn_skip_update_path($relPath)) {
            continue;
        }

        $from = $src . '/' . $item;
        $to = $dst . '/' . $item;

        if (is_link($from)) {
            continue;
        }

        if (is_dir($from)) {
            if (! is_dir($to) && ! @mkdir($to, 0775, true)) {
                $errors[] = 'Could not create folder: ' . $relPath;
                continue;
            }
            fn_copy_tree($from, $to, $relPath, $stats, $errors);
            continue;
        }

        $existed = is_file($to);

        if ($existed && @sha1_file($from) === @sha1_file($to)) {
            continue;
        }

        if (! @copy($from, $to)) {
            $errors[] = 'Could not write: ' . $relPath;
            continue;
        }

        if ($existed) {
            $stats['updated']++;
        } else {
            $stats['added']++;
        }

        if (is_executable($from)) {
            @chmod($to, 0755);
        }

        if (count($stats['files']) < 200) {
            $stats['files'][] = ($existed ? 'changed ' : 'new     ') . $relPath;
        }
    }
}

function fn_remove_tree(string $dir): void
{
    if (! is_dir($dir)) {
        return;
    }

    foreach (scandir($dir) ?: [] as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }

        $path = $dir . '/' . $item;

        if (is_dir($path) && ! is_link($path)) {
            fn_remove_tree($path);
        } else {
            @unlink($path);
        }
    }

    @rmdir($dir);
}

/**
 * Run migrations with the new code: first as a separate process ("php artisan
 * migrate"), then inside this PHP process if the first way is not allowed.
 *
 * @return array{ok: bool, output: string, mode: string}
 */
function fn_migrate_after_update(string $root): array
{
    $cli = fn_run_artisan($root, ['migrate', '--force', '--no-interaction']);

    if ($cli['ran'] && $cli['ok']) {
        fn_run_artisan($root, ['optimize:clear', '--no-interaction']);

        return ['ok' => true, 'output' => $cli['output'], 'mode' => 'cli'];
    }

    try {
        fn_boot($root);
        $inProcess = fn_artisan_call('migrate', ['--force' => true]);
    } catch (Throwable $e) {
        $output = trim(($cli['output'] ?? '') . "\n" . $e->getMessage());

        return ['ok' => false, 'output' => $output, 'mode' => 'in-process'];
    }

    if ($inProcess['ok']) {
        fn_artisan_call('optimize:clear');

        return ['ok' => true, 'output' => $inProcess['output'], 'mode' => 'in-process'];
    }

    $output = trim(($inProcess['output'] ?? '') . ($cli['output'] !== '' ? "\n" . $cli['output'] : ''));

    return ['ok' => false, 'output' => $output, 'mode' => 'in-process'];
}

/**
 * @return array<string, mixed>
 */
function fn_do_update(string $root, string $adminEmail): array
{
    $envPath = $root . '/.env';
    $lockPath = $root . '/storage/app/install.json';
    $token = trim((string) (fn_env_read($envPath)['GITHUB_TOKEN'] ?? ''));
    $latest = fn_github_latest($token !== '' ? $token : null);

    $useZip = class_exists('ZipArchive');

    if (! $useZip && ! class_exists('PharData')) {
        return ['ok' => false, 'error' => 'PHP has no zip or phar extension. The update cannot be unpacked.'];
    }

    $ext = $useZip ? 'zip' : 'tar.gz';

    if ($token !== '') {
        $url = 'https://api.github.com/repos/' . FN_REPO . '/' . ($useZip ? 'zipball' : 'tarball') . '/' . rawurlencode(FN_BRANCH);
    } else {
        $url = 'https://github.com/' . FN_REPO . '/archive/refs/heads/' . rawurlencode(FN_BRANCH) . '.' . $ext;
    }

    $suffix = bin2hex(random_bytes(5));
    $archivePath = $root . '/storage/app/install-update-' . $suffix . '.' . $ext;
    $extractDir = $root . '/storage/app/install-update-' . $suffix;
    $stats = ['added' => 0, 'updated' => 0, 'files' => []];
    $copyErrors = [];

    try {
        $download = fn_http_get($url, $token !== '' ? $token : null, $archivePath);

        if (! $download['ok'] || ! is_file($archivePath) || filesize($archivePath) < 100) {
            $hint = $token === '' ? ' If the GitHub repository is private, add GITHUB_TOKEN to .env.' : '';
            $detail = $download['error'] !== '' ? ' ' . $download['error'] : '';

            return [
                'ok' => false,
                'error' => 'Could not download the update from GitHub (HTTP ' . $download['status'] . ').' . $detail . $hint,
            ];
        }

        if (! is_dir($extractDir) && ! @mkdir($extractDir, 0775, true)) {
            throw new RuntimeException('Could not create a temporary folder in storage/app.');
        }

        if ($useZip) {
            $zip = new ZipArchive();
            if ($zip->open($archivePath) !== true) {
                throw new RuntimeException('The downloaded update file is not a valid zip file.');
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string) $zip->getNameIndex($i);
                if (str_contains($name, '..') || str_starts_with($name, '/') || str_contains($name, '\\')) {
                    $zip->close();
                    throw new RuntimeException('The update archive has an unsafe file path.');
                }
            }

            if (! $zip->extractTo($extractDir)) {
                $zip->close();
                throw new RuntimeException('Could not unpack the update zip file.');
            }

            $zip->close();
        } else {
            $tar = new PharData($archivePath);
            $tar->extractTo($extractDir, null, true);
        }

        $entries = array_values(array_filter(scandir($extractDir) ?: [], static fn (string $e): bool => $e !== '.' && $e !== '..'));
        $srcRoot = count($entries) === 1 && is_dir($extractDir . '/' . $entries[0])
            ? $extractDir . '/' . $entries[0]
            : $extractDir;

        if (! is_file($srcRoot . '/artisan') || ! is_dir($srcRoot . '/app')) {
            throw new RuntimeException('The update archive does not look like the FreeNetly Billing app.');
        }

        fn_copy_tree($srcRoot, $root, '', $stats, $copyErrors);
    } finally {
        fn_remove_tree($extractDir);
        if (is_file($archivePath)) {
            @unlink($archivePath);
        }
    }

    // Remove old caches first, so the new code and config are used.
    fn_clear_caches($root);

    $migrate = fn_migrate_after_update($root);

    if (! $migrate['ok']) {
        return [
            'ok' => false,
            'error' => 'The code files were updated, but the database update failed. Fix the error below, then run the update again.',
            'added' => $stats['added'],
            'updated' => $stats['updated'],
            'file_total' => count($stats['files']),
            'files' => $stats['files'],
            'copy_errors' => $copyErrors,
            'migrations' => $migrate['output'],
        ];
    }

    $lock = fn_lock_read($lockPath);
    $now = gmdate('c');
    $lock['installed_at'] = $lock['installed_at'] ?? $now;
    $lock['updated_at'] = $now;
    $lock['previous_commit'] = $lock['commit'] ?? null;
    $lock['commit'] = $latest['sha'] ?? ($lock['commit'] ?? null);
    $lock['version'] = isset($lock['commit']) ? substr((string) $lock['commit'], 0, 7) : 'manual';
    $lock['updated_by'] = $adminEmail;
    fn_lock_write($lockPath, $lock);

    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }

    return [
        'ok' => true,
        'added' => $stats['added'],
        'updated' => $stats['updated'],
        'file_total' => count($stats['files']),
        'files' => $stats['files'],
        'copy_errors' => $copyErrors,
        'migrations' => $migrate['output'],
        'commit' => $lock['commit'],
        'latest' => $latest,
        'already_current' => $stats['added'] === 0 && $stats['updated'] === 0,
        'updated_at' => $now,
    ];
}

/* ---------------------------------------------------------------------
 | HTML pieces
 * ------------------------------------------------------------------- */

function fn_page_top(string $title, string $subtitle = ''): void
{
    $fullTitle = $title . ' - FreeNetly Billing Installer';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= fn_h($fullTitle) ?></title>
<style>
:root { color-scheme: dark; }
* { box-sizing: border-box; }
body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: #020617; color: #e2e8f0; line-height: 1.5; }
a { color: #38bdf8; }
.wrap { max-width: 900px; margin: 0 auto; padding: 26px 16px 56px; }
.top { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; margin-bottom: 22px; }
.brand { display: flex; align-items: center; gap: 10px; font-size: 18px; font-weight: 600; }
.logo { display: inline-block; padding: 2px 8px; border-radius: 6px; background: #0ea5e9; color: #020617; font-size: 13px; font-weight: 700; }
.tag { padding: 1px 8px; border-radius: 999px; border: 1px solid #334155; color: #94a3b8; font-size: 12px; font-weight: 400; }
.quiet { color: #94a3b8; font-size: 13px; }
h1 { margin: 0 0 8px; font-size: 26px; }
h2 { margin: 0 0 12px; font-size: 17px; }
p { margin: 0 0 12px; }
.muted { color: #94a3b8; font-size: 14px; }
.card { background: #0f172a; border: 1px solid #1e293b; border-radius: 14px; padding: 20px; margin-bottom: 16px; }
.alert { border-radius: 10px; padding: 12px 14px; margin-bottom: 16px; font-size: 14px; }
.alert ul { margin: 6px 0 0; padding-left: 20px; }
.alert.err { background: #4c0519; border: 1px solid #9f1239; color: #fecdd3; }
.alert.ok { background: #052e16; border: 1px solid #166534; color: #bbf7d0; }
.alert.info { background: #082f49; border: 1px solid #075985; color: #bae6fd; }
.alert.warn { background: #451a03; border: 1px solid #92400e; color: #fde68a; }
.field { margin-bottom: 14px; }
label { display: block; margin-bottom: 4px; color: #cbd5e1; font-size: 13px; font-weight: 500; }
input[type=text], input[type=email], input[type=password], input[type=url], input[type=number], select { width: 100%; padding: 9px 11px; border-radius: 8px; border: 1px solid #334155; background: #020617; color: #e2e8f0; font-size: 14px; }
input:focus, select:focus { outline: 2px solid #0ea5e9; outline-offset: 1px; }
.hint { margin-top: 4px; color: #64748b; font-size: 12px; }
.req { color: #fb7185; }
.grid2 { display: grid; gap: 0 14px; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); }
.btn { display: inline-block; padding: 10px 18px; border-radius: 8px; border: 0; background: #0ea5e9; color: #020617; font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none; }
.btn:hover { background: #38bdf8; }
.btn.ghost { background: transparent; border: 1px solid #334155; color: #e2e8f0; }
.btn[disabled] { opacity: .5; cursor: not-allowed; }
.btn-row { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-top: 6px; }
.checklist { list-style: none; margin: 0; padding: 0; font-size: 14px; }
.checklist li { display: flex; gap: 8px; padding: 3px 0; }
.ok-mark { color: #4ade80; font-weight: 700; }
.bad-mark { color: #fb7185; font-weight: 700; }
code, pre { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
pre { margin: 8px 0 0; padding: 12px; border-radius: 8px; border: 1px solid #1e293b; background: #020617; font-size: 12px; overflow-x: auto; white-space: pre-wrap; word-break: break-word; }
dl.info { margin: 0; font-size: 14px; }
dl.info div { display: flex; flex-wrap: wrap; gap: 8px; padding: 4px 0; }
dl.info dt { width: 150px; color: #94a3b8; }
dl.info dd { margin: 0; word-break: break-word; }
.foot { margin-top: 26px; color: #64748b; font-size: 12px; }
details { margin-top: 10px; font-size: 13px; }
summary { cursor: pointer; color: #94a3b8; }
</style>
</head>
<body>
<div class="wrap">
<header class="top">
  <div class="brand"><span class="logo">FN</span> FreeNetly Billing <span class="tag">Installer</span></div>
  <div class="quiet"><?= fn_h($subtitle) ?></div>
</header>
    <?php
}

function fn_page_bottom(): void
{
    ?>
<footer class="foot">FreeNetly Billing installer. This page is not indexed by search engines.</footer>
</div>
</body>
</html>
    <?php
}

/**
 * @param  list<string>  $errors
 */
function fn_alerts(array $errors): void
{
    if (! $errors) {
        return;
    }

    echo '<div class="alert err"><strong>Please fix these items:</strong><ul>';
    foreach ($errors as $error) {
        echo '<li>' . fn_h((string) $error) . '</li>';
    }
    echo '</ul></div>';
}

function fn_field(string $label, string $name, string $value = '', array $opts = []): void
{
    $type = $opts['type'] ?? 'text';
    $hint = $opts['hint'] ?? '';
    $placeholder = $opts['placeholder'] ?? '';
    $required = $opts['required'] ?? false;
    $autocomplete = $opts['autocomplete'] ?? 'off';

    echo '<div class="field"><label for="f-' . fn_h($name) . '">' . fn_h($label) . ($required ? ' <span class="req">*</span>' : '') . '</label>';
    echo '<input id="f-' . fn_h($name) . '" type="' . fn_h($type) . '" name="' . fn_h($name) . '" value="' . fn_h($value) . '"';
    if ($placeholder !== '') {
        echo ' placeholder="' . fn_h($placeholder) . '"';
    }
    echo ($required ? ' required' : '') . ' autocomplete="' . fn_h($autocomplete) . '">';
    if ($hint !== '') {
        echo '<div class="hint">' . fn_h($hint) . '</div>';
    }
    echo '</div>';
}

/**
 * @param  array<string, string>  $options
 */
function fn_select(string $label, string $name, string $selected, array $options, string $hint = ''): void
{
    echo '<div class="field"><label for="f-' . fn_h($name) . '">' . fn_h($label) . '</label>';
    echo '<select id="f-' . fn_h($name) . '" name="' . fn_h($name) . '">';
    foreach ($options as $value => $text) {
        echo '<option value="' . fn_h((string) $value) . '"' . ((string) $value === $selected ? ' selected' : '') . '>' . fn_h($text) . '</option>';
    }
    echo '</select>';
    if ($hint !== '') {
        echo '<div class="hint">' . fn_h($hint) . '</div>';
    }
    echo '</div>';
}

/**
 * @param  array<string, mixed>  $done
 */
function fn_render_done(array $done): void
{
    $siteUrl = (string) ($done['site_url'] ?? '');
    $adminUrl = (string) ($done['admin_url'] ?? '');
    $apiUrl = (string) ($done['api_url'] ?? '');
    $webhookUrl = (string) ($done['webhook_url'] ?? '');
    $apiKey = (string) ($done['api_key'] ?? '');
    $gateway = (string) ($done['gateway'] ?? '');
    ?>
    <div class="alert ok"><strong>Installation complete.</strong> Your billing site is ready.</div>

    <div class="card">
        <h2>Your site details</h2>
        <dl class="info">
            <div><dt>Website</dt><dd><a href="<?= fn_h($siteUrl) ?>"><?= fn_h($siteUrl) ?></a></dd></div>
            <div><dt>Admin panel</dt><dd><a href="<?= fn_h($adminUrl) ?>"><?= fn_h($adminUrl) ?></a></dd></div>
            <div><dt>License API</dt><dd><code><?= fn_h($apiUrl) ?></code></dd></div>
            <div><dt>Polar webhook URL</dt><dd><code><?= fn_h($webhookUrl) ?></code></dd></div>
            <div><dt>License API key</dt><dd><code><?= fn_h($apiKey) ?></code></dd></div>
        </dl>
        <p class="hint" style="margin-top:10px">Copy the license API key into the FreeNetly control panel License page (API key field). The panel sends it in the X-API-Key header.</p>
    </div>

    <div class="card">
        <h2>Next steps</h2>
        <ul class="muted" style="margin:0; padding-left:18px">
            <?php if ($gateway === 'polar'): ?>
                <li>Open <strong>Admin &rarr; Plans</strong> and add your Polar product ID for each plan and billing cycle.</li>
                <li>In Polar, add the webhook URL above with the events <code>order.paid</code> and <code>subscription.revoked</code>. Put the webhook secret in <strong>Admin &rarr; Settings</strong> (or .env).</li>
            <?php elseif ($gateway === 'manual'): ?>
                <li>Open <strong>Admin &rarr; Settings</strong> and set your bank details for bank transfer payments.</li>
            <?php else: ?>
                <li><strong>Demo gateway is for testing only.</strong> Change the payment gateway in <strong>Admin &rarr; Settings</strong> before you sell licenses.</li>
            <?php endif; ?>
            <li>Log in at the admin panel with the admin account you just created.</li>
            <li>Keep <code>install.php</code>. To update the code later, open it again and log in with your admin account.</li>
        </ul>
        <div class="btn-row" style="margin-top:16px">
            <a class="btn" href="<?= fn_h($adminUrl) ?>">Open admin panel</a>
            <a class="btn ghost" href="<?= fn_h($siteUrl) ?>">Open website</a>
        </div>
    </div>
    <?php
}

/* ---------------------------------------------------------------------
 | Request handling
 * ------------------------------------------------------------------- */

fn_start_session();
$csrf = fn_csrf();
fn_unpack_vendor($root);
$installed = fn_is_installed($envPath, $lockPath);

// After a successful first install, show the "complete" page once.
if (($_GET['done'] ?? '') === '1') {
    $done = fn_flash_get('done');
    if (is_array($done)) {
        fn_page_top('Install', 'First-time setup');
        fn_render_done($done);
        fn_page_bottom();
        exit;
    }
    fn_redirect();
}

if (! $installed) {
    /* ================= Fresh install ================= */

    $requirements = fn_requirements($root, true);
    $reqOk = ! in_array(false, array_column($requirements, 'ok'), true);
    $form = fn_default_form();
    $errors = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'install') {
        // Keep typed values in the form (never passwords or keys).
        $repopulate = [
            'app_url', 'db_host', 'db_port', 'db_database', 'db_username', 'admin_name', 'admin_email',
            'payment_gateway', 'currency', 'license_prefix', 'billing_api_key', 'polar_environment',
            'bank_name', 'bank_account_name', 'bank_account_number', 'bank_instructions',
        ];
        foreach ($repopulate as $key) {
            if (is_string($_POST[$key] ?? null)) {
                $form[$key] = trim($_POST[$key]);
            }
        }

        if (! fn_csrf_ok()) {
            $errors[] = 'Your session expired. Reload the page and try again.';
        } elseif (! $reqOk) {
            $errors[] = 'Fix the failed requirements above, then try again.';
        } else {
            [$values, $errors] = fn_validate_install($_POST);

            if (! $errors) {
                try {
                    $done = fn_install_fresh($root, $envPath, $examplePath, $lockPath, $values);
                    fn_flash_set('done', $done);
                    fn_redirect('done=1');
                } catch (Throwable $e) {
                    $errors[] = $e->getMessage();
                }
            }
        }
    }

    fn_page_top('Install', 'First-time setup');
    ?>
    <h1>Set up FreeNetly Billing</h1>
    <p class="muted">Fill in the details below. The installer writes <code>.env</code>, creates the database tables, adds the default plans and creates your admin account.</p>

    <div class="card">
        <h2>Server requirements</h2>
        <ul class="checklist">
            <?php foreach ($requirements as $item): ?>
                <li>
                    <span class="<?= $item['ok'] ? 'ok-mark' : 'bad-mark' ?>"><?= $item['ok'] ? '&#10003;' : '&#10007;' ?></span>
                    <span><?= fn_h($item['label']) ?> <span class="hint"><?= fn_h($item['hint']) ?></span></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if (! $reqOk): ?>
            <div class="alert err" style="margin:12px 0 0">Fix the items with a red cross before you install.</div>
        <?php endif; ?>
    </div>

    <?php fn_alerts($errors); ?>

    <form method="post" action="install.php" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= fn_h($csrf) ?>">
        <input type="hidden" name="action" value="install">

        <div class="card">
            <h2>Site</h2>
            <?php fn_field('Site URL', 'app_url', $form['app_url'], [
                'type' => 'url',
                'required' => true,
                'placeholder' => 'https://billing.example.com',
                'hint' => 'The public address of this site. No slash at the end.',
            ]); ?>
        </div>

        <div class="card">
            <h2>Database (MySQL)</h2>
            <p class="muted">Create an empty database first. Use MySQL 8 or newer, or MariaDB 10.6 or newer.</p>
            <div class="grid2">
                <?php fn_field('Host', 'db_host', $form['db_host'], ['required' => true, 'placeholder' => '127.0.0.1']); ?>
                <?php fn_field('Port', 'db_port', $form['db_port'], ['type' => 'number', 'required' => true, 'placeholder' => '3306']); ?>
            </div>
            <div class="grid2">
                <?php fn_field('Database name', 'db_database', $form['db_database'], ['required' => true, 'placeholder' => 'freenetly_billing']); ?>
                <?php fn_field('User name', 'db_username', $form['db_username'], ['required' => true]); ?>
            </div>
            <?php fn_field('Password', 'db_password', '', ['type' => 'password', 'autocomplete' => 'new-password']); ?>
        </div>

        <div class="card">
            <h2>Admin account</h2>
            <?php fn_field('Name', 'admin_name', $form['admin_name'], ['required' => true]); ?>
            <?php fn_field('Email', 'admin_email', $form['admin_email'], ['type' => 'email', 'required' => true, 'placeholder' => 'you@example.com']); ?>
            <div class="grid2">
                <?php fn_field('Password (min 8 characters)', 'admin_password', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']); ?>
                <?php fn_field('Repeat password', 'admin_password_confirmation', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']); ?>
            </div>
        </div>

        <div class="card">
            <h2>Payments and licenses</h2>
            <?php fn_select('Payment gateway', 'payment_gateway', $form['payment_gateway'], [
                'polar' => 'Polar (polar.sh) - recommended',
                'manual' => 'Manual (bank transfer, admin marks paid)',
                'demo' => 'Demo - instant test payment (local testing only)',
            ]); ?>
            <div class="grid2">
                <?php fn_field('Currency', 'currency', $form['currency'], ['required' => true, 'placeholder' => 'USD', 'hint' => '3-letter code, for example USD or EUR.']); ?>
                <?php fn_field('License prefix', 'license_prefix', $form['license_prefix'], ['required' => true, 'placeholder' => 'FNET', 'hint' => 'Keys look like FNET-XXXX-XXXX-XXXX-XXXX.']); ?>
            </div>
            <?php fn_field('License API key', 'billing_api_key', $form['billing_api_key'], [
                'hint' => 'Already filled with a random key. The FreeNetly panel sends this key in the X-API-Key header. Keep it secret.',
            ]); ?>
            <?php fn_select('Polar environment', 'polar_environment', $form['polar_environment'], [
                'sandbox' => 'Sandbox (testing)',
                'production' => 'Production (live payments)',
            ]); ?>
            <?php fn_field('Polar access token', 'polar_access_token', '', ['type' => 'password', 'hint' => 'Optional now. Add or change it later in Admin -> Settings.']); ?>
            <?php fn_field('Polar webhook secret', 'polar_webhook_secret', '', ['type' => 'password', 'hint' => 'Optional now. Add or change it later in Admin -> Settings.']); ?>
            <div class="grid2">
                <?php fn_field('Bank name', 'bank_name', $form['bank_name'], ['hint' => 'Only for the Manual gateway.']); ?>
                <?php fn_field('Bank account name', 'bank_account_name', $form['bank_account_name']); ?>
            </div>
            <div class="grid2">
                <?php fn_field('Bank account number', 'bank_account_number', $form['bank_account_number']); ?>
                <?php fn_field('Bank instructions', 'bank_instructions', $form['bank_instructions']); ?>
            </div>
        </div>

        <div class="btn-row">
            <button class="btn" type="submit" <?= $reqOk ? '' : 'disabled' ?>>Install now</button>
            <span class="hint">Takes a few seconds. Do not close this page.</span>
        </div>
    </form>
    <?php
    fn_page_bottom();
    exit;
}

/* ================= Already installed: login, then update ================= */

$lock = fn_lock_read($lockPath);
$view = 'login';
$loginError = '';
$throttleWait = 0;
$email = '';

$admin = $_SESSION[FN_ADMIN_KEY] ?? null;
if (! is_array($admin) || (time() - (int) ($admin['at'] ?? 0)) > FN_SESSION_TTL) {
    unset($_SESSION[FN_ADMIN_KEY]);
    $admin = null;
}

$action = $_SERVER['REQUEST_METHOD'] === 'POST' && is_string($_POST['action'] ?? null) ? $_POST['action'] : '';

if ($action === 'logout') {
    if (fn_csrf_ok()) {
        unset($_SESSION[FN_ADMIN_KEY]);
    }
    fn_redirect();
}

if ($action === 'login' && ! $admin) {
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $throttleWait = fn_login_blocked($root);

    if (! fn_csrf_ok()) {
        $loginError = 'Your session expired. Reload the page and try again.';
    } elseif ($throttleWait > 0) {
        $loginError = 'Too many failed logins. Try again in ' . (int) ceil($throttleWait / 60) . ' minute(s).';
    } elseif ($email === '' || $password === '') {
        $loginError = 'Enter the admin email and password.';
    } else {
        try {
            fn_boot($root);
            $user = App\Models\User::where('email', strtolower($email))->first();

            if ($user && $user->is_admin && Illuminate\Support\Facades\Hash::check($password, (string) $user->password)) {
                fn_login_success($root);
                session_regenerate_id(true);
                $_SESSION[FN_ADMIN_KEY] = ['id' => $user->id, 'email' => $user->email, 'at' => time()];
                fn_redirect();
            }

            fn_login_fail($root);
            $throttleWait = fn_login_blocked($root);
            $loginError = 'The email or password is not correct, or this account is not an admin.';
        } catch (Throwable $e) {
            $loginError = 'Could not check the admin account: ' . $e->getMessage();
        }
    }
}

if ($admin && $action === 'update') {
    if (! fn_csrf_ok()) {
        fn_flash_set('update_result', ['ok' => false, 'error' => 'Your session expired. Reload the page and try again.']);
    } else {
        try {
            fn_flash_set('update_result', fn_do_update($root, (string) $admin['email']));
        } catch (Throwable $e) {
            fn_flash_set('update_result', ['ok' => false, 'error' => 'Update failed: ' . $e->getMessage()]);
        }
    }

    fn_redirect();
}

$latest = null;
$latestError = '';
$updateResult = null;

if ($admin) {
    $view = 'update_panel';
    $flashResult = fn_flash_get('update_result');
    if (is_array($flashResult)) {
        $updateResult = $flashResult;
        $lock = fn_lock_read($lockPath);
    }
}

fn_page_top('Update', 'Code update');

if (! $admin) {
    ?>
    <h1>Site is already installed</h1>
    <p class="muted">This page updates the FreeNetly Billing code from GitHub. Log in with your admin account to continue.</p>

    <?php if ($loginError !== ''): ?>
        <div class="alert err"><?= fn_h($loginError) ?></div>
    <?php endif; ?>

    <div class="card" style="max-width:460px">
        <h2>Admin login</h2>
        <form method="post" action="install.php" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= fn_h($csrf) ?>">
            <input type="hidden" name="action" value="login">
            <?php fn_field('Admin email', 'email', $email, ['type' => 'email', 'required' => true, 'autocomplete' => 'username']); ?>
            <?php fn_field('Admin password', 'password', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']); ?>
            <div class="btn-row">
                <button class="btn" type="submit" <?= $throttleWait > 0 ? 'disabled' : '' ?>>Log in</button>
                <a class="btn ghost" href="<?= fn_url() ?>">Back to site</a>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Install details</h2>
        <dl class="info">
            <div><dt>Installed at</dt><dd><?= fn_h((string) ($lock['installed_at'] ?? 'unknown')) ?></dd></div>
            <div><dt>Last code update</dt><dd><?= fn_h((string) ($lock['updated_at'] ?? 'unknown')) ?></dd></div>
            <div><dt>Version</dt><dd><code><?= fn_h((string) ($lock['version'] ?? 'manual')) ?></code></dd></div>
            <div><dt>Code source</dt><dd>github.com/<?= fn_h(FN_REPO) ?> (branch <?= fn_h(FN_BRANCH) ?>)</dd></div>
        </dl>
    </div>
    <?php
    fn_page_bottom();
    exit;
}

// Logged in as admin: show the update panel.
try {
    fn_boot($root);
    $latest = fn_github_latest(trim((string) (fn_env_read($envPath)['GITHUB_TOKEN'] ?? '')) ?: null);
} catch (Throwable $e) {
    $latestError = $e->getMessage();
}

$currentCommit = isset($lock['commit']) && is_string($lock['commit']) ? $lock['commit'] : null;
$updateAvailable = $latest !== null && $currentCommit !== $latest['sha'];
?>
<h1>Update the code</h1>
<p class="muted">Logged in as <strong><?= fn_h((string) $admin['email']) ?></strong>. Only admins can update the code.</p>

<?php if (is_array($updateResult)): ?>
    <?php if (! empty($updateResult['ok'])): ?>
        <div class="alert ok">
            <strong>Update complete.</strong>
            <?php if (! empty($updateResult['already_current'])): ?>
                Your code already matched GitHub. Nothing was changed.
            <?php else: ?>
                <?= (int) ($updateResult['added'] ?? 0) ?> new file(s), <?= (int) ($updateResult['updated'] ?? 0) ?> changed file(s).
            <?php endif; ?>
            <?php if (! empty($updateResult['commit'])): ?>
                Current version: <code><?= fn_h(substr((string) $updateResult['commit'], 0, 7)) ?></code>.
            <?php endif; ?>
        </div>

        <?php if (! empty($updateResult['copy_errors'])): ?>
            <div class="alert warn">
                <strong>Some files could not be written:</strong>
                <ul>
                    <?php foreach ((array) $updateResult['copy_errors'] as $copyError): ?>
                        <li><?= fn_h((string) $copyError) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (trim((string) ($updateResult['migrations'] ?? '')) !== ''): ?>
            <div class="card">
                <h2>Database update output</h2>
                <pre><?= fn_h((string) $updateResult['migrations']) ?></pre>
            </div>
        <?php endif; ?>

        <?php if (! empty($updateResult['files'])): ?>
            <div class="card">
                <h2>Changed files</h2>
                <details open>
                    <summary>Show <?= count((array) $updateResult['files']) ?> file(s)</summary>
                    <pre><?= fn_h(implode("\n", array_map('strval', (array) $updateResult['files']))) ?></pre>
                </details>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="alert err"><strong>Update failed.</strong> <?= fn_h((string) ($updateResult['error'] ?? 'Unknown error.')) ?></div>

        <?php if (isset($updateResult['added']) || isset($updateResult['updated'])): ?>
            <div class="alert info">
                Files copied before the failure: <?= (int) ($updateResult['added'] ?? 0) ?> new, <?= (int) ($updateResult['updated'] ?? 0) ?> changed.
            </div>
        <?php endif; ?>

        <?php if (trim((string) ($updateResult['migrations'] ?? '')) !== ''): ?>
            <div class="card">
                <h2>Database output</h2>
                <pre><?= fn_h((string) $updateResult['migrations']) ?></pre>
            </div>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>

<?php if ($latestError !== ''): ?>
    <div class="alert warn">Could not check GitHub for the latest code: <?= fn_h($latestError) ?></div>
<?php endif; ?>

<div class="card">
    <h2>Code source</h2>
    <dl class="info">
        <div><dt>Repository</dt><dd>github.com/<?= fn_h(FN_REPO) ?> (branch <?= fn_h(FN_BRANCH) ?>)</dd></div>
        <div><dt>Installed at</dt><dd><?= fn_h((string) ($lock['installed_at'] ?? 'unknown')) ?></dd></div>
        <div><dt>Last code update</dt><dd><?= fn_h((string) ($lock['updated_at'] ?? 'unknown')) ?></dd></div>
        <div><dt>Current version</dt><dd><code><?= fn_h((string) ($lock['version'] ?? 'manual')) ?></code></dd></div>
        <?php if ($latest !== null): ?>
            <div><dt>Latest on GitHub</dt><dd><code><?= fn_h(substr($latest['sha'], 0, 7)) ?></code> <?= fn_h($latest['message']) ?> <span class="hint">(<?= fn_h($latest['date']) ?>)</span></dd></div>
        <?php endif; ?>
    </dl>

    <?php if ($latest !== null): ?>
        <?php if ($updateAvailable): ?>
            <div class="alert info" style="margin:14px 0 0">New code is available on GitHub.</div>
        <?php else: ?>
            <div class="alert ok" style="margin:14px 0 0">Your code is up to date.</div>
        <?php endif; ?>
    <?php endif; ?>

    <form method="post" action="install.php" style="margin-top:14px">
        <input type="hidden" name="csrf" value="<?= fn_h($csrf) ?>">
        <input type="hidden" name="action" value="update">
        <div class="btn-row">
            <button class="btn" type="submit">Update code now</button>
        </div>
    </form>
    <form method="post" action="install.php" style="margin-top:10px">
        <input type="hidden" name="csrf" value="<?= fn_h($csrf) ?>">
        <input type="hidden" name="action" value="logout">
        <button class="btn ghost" type="submit">Log out</button>
    </form>
    <p class="hint" style="margin-top:10px">
        The update downloads the latest code from GitHub, copies it over the app and runs database migrations.
        Your <code>.env</code> file, storage files and the database are kept.
    </p>
</div>
<?php
fn_page_bottom();
