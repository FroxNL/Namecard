<?php

declare(strict_types=1);

if (defined('NAMECARD_BOOT')) {
    return;
}
define('NAMECARD_BOOT', true);
define('APP_ROOT', dirname(__DIR__));

require_once __DIR__ . '/Romanize.php';
require_once __DIR__ . '/CardParser.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Csrf.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Contacts.php';
require_once __DIR__ . '/Photos.php';

function app_config(): array
{
    static $loaded = false;
    static $cfg = [];
    if ($loaded) {
        return $cfg;
    }
    $loaded = true;
    $path = APP_ROOT . '/config.php';
    if (!is_file($path)) {
        return $cfg;
    }
    $data = require $path;
    if (is_array($data)) {
        $cfg = $data;
    }

    return $cfg;
}

function has_config(): bool
{
    return is_file(APP_ROOT . '/config.php');
}

function storage_path(string $rel = ''): string
{
    $base = APP_ROOT . '/storage';
    if ($rel === '') {
        return $base;
    }
    $rel = str_replace('\\', '/', $rel);
    if (str_contains($rel, '..')) {
        throw new RuntimeException('bad storage path');
    }

    return $base . '/' . ltrim($rel, '/');
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_href(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    if (preg_match('#^(.*?)/public(?:/|$)#', $script, $m)) {
        return $m[1] . '/public';
    }
    $dir = rtrim(dirname($script), '/');
    if (str_ends_with($dir, '/api')) {
        $dir = substr($dir, 0, -4);
    }
    if ($dir === '' || $dir === '/' || $dir === '.') {
        return '';
    }

    return $dir;
}

function cookie_path(): string
{
    $base = base_href();

    return $base === '' ? '/' : $base;
}

function url_path(string $path): string
{
    if (preg_match('#^https?://#i', $path) || str_starts_with($path, '/')) {
        return $path;
    }

    return base_href() . '/' . ltrim($path, '/');
}

function href(string $path): string
{
    return e(url_path($path));
}

function redirect(string $to): never
{
    header('Location: ' . url_path($to));
    exit;
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    if ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443') {
        return true;
    }

    return strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    if ($ip === '' || strlen($ip) > 45) {
        return 'unknown';
    }

    return $ip;
}

function current_lang(): string
{
    return ($_COOKIE['lang'] ?? '') === 'en' ? 'en' : 'ko';
}

function t(string $key, array $vars = []): string
{
    static $dict = null;
    if ($dict === null) {
        $dict = require __DIR__ . '/i18n.php';
    }
    $lang = current_lang();
    $text = $dict[$lang][$key] ?? $dict['ko'][$key] ?? $key;
    foreach ($vars as $name => $value) {
        $text = str_replace('{' . $name . '}', (string) $value, $text);
    }

    return $text;
}

function js_i18n(): array
{
    return [
        'needPhoto' => t('js_need_photo'),
        'prep' => t('js_prep'),
        'load' => t('js_load'),
        'read' => t('js_read'),
        'done' => t('js_done'),
        'fail' => t('js_fail'),
        'empty' => t('js_empty'),
        'copied' => t('js_copied'),
    ];
}

function lang_url(string $lang): string
{
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $parts = parse_url($uri);
    $query = [];
    parse_str((string) ($parts['query'] ?? ''), $query);
    $query['lang'] = $lang;
    $path = (string) ($parts['path'] ?? '/');

    return $path . '?' . http_build_query($query);
}

function installed(): bool
{
    return is_file(storage_path('installed.lock'));
}

function require_installed(): void
{
    if (!installed()) {
        redirect('setup.php');
    }
}

function app_log(string $message): void
{
    $dir = APP_ROOT . '/storage/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    @file_put_contents($dir . '/app.log', date('c') . ' ' . str_replace(["\r", "\n"], ' ', $message) . "\n", FILE_APPEND);
}

function flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

/** @return list<array{type: string, message: string}> */
function take_flashes(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);

    return is_array($flashes) ? $flashes : [];
}

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

/** @param array<string, string> $errors */
function field_error(array $errors, string $key): string
{
    if (!isset($errors[$key])) {
        return '';
    }

    return '<p class="field-error">' . e(t($errors[$key])) . '</p>';
}

function format_date(?string $ymd): string
{
    if ($ymd === null || $ymd === '') {
        return '';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $ymd);
    if (!$dt) {
        return $ymd;
    }
    if (current_lang() === 'ko') {
        return $dt->format('Y.n.j');
    }

    return $dt->format('j M Y');
}

function follow_state(?string $ymd): string
{
    if ($ymd === null || $ymd === '') {
        return '';
    }
    $today = (new DateTime('today'))->format('Y-m-d');
    if ($ymd < $today) {
        return 'overdue';
    }
    if ($ymd === $today) {
        return 'today';
    }

    return 'soon';
}

function contact_title(array $contact): string
{
    foreach (['name_ko', 'name_roman', 'company'] as $key) {
        if (!empty($contact[$key])) {
            return (string) $contact[$key];
        }
    }

    return t('unnamed');
}

function initial_mark(array $contact): string
{
    $title = contact_title($contact);
    if ($title === t('unnamed')) {
        return '·';
    }

    return mb_substr($title, 0, 1);
}

function social_href(string $network, string $handle): ?string
{
    $handle = trim($handle);
    if ($handle === '') {
        return null;
    }
    if (preg_match('#^https?://#i', $handle)) {
        return $handle;
    }
    $handle = ltrim($handle, '@');

    return match ($network) {
        'instagram' => 'https://instagram.com/' . rawurlencode($handle),
        'linkedin' => str_contains($handle, '/')
            ? 'https://www.linkedin.com/' . ltrim($handle, '/')
            : 'https://www.linkedin.com/in/' . rawurlencode($handle),
        'facebook' => 'https://facebook.com/' . rawurlencode($handle),
        'x' => 'https://x.com/' . rawurlencode($handle),
        'youtube' => 'https://www.youtube.com/@' . rawurlencode($handle),
        'tiktok' => 'https://www.tiktok.com/@' . rawurlencode($handle),
        default => null,
    };
}

function network_options(string $selected): string
{
    $html = '';
    foreach (['instagram', 'kakaotalk', 'linkedin', 'facebook', 'x', 'youtube', 'tiktok', 'wechat', 'line', 'other'] as $network) {
        $html .= '<option value="' . e($network) . '"' . ($network === $selected ? ' selected' : '') . '>' . e(t('social_' . $network)) . '</option>';
    }

    return $html;
}

function filter_query(array $extra = []): string
{
    $keys = ['q', 'tag', 'category', 'company', 'met_from', 'met_to', 'followup'];
    $query = [];
    foreach ($keys as $key) {
        if (isset($_GET[$key]) && (string) $_GET[$key] !== '') {
            $query[$key] = (string) $_GET[$key];
        }
    }
    foreach ($extra as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
            continue;
        }
        $query[$key] = $value;
    }

    return http_build_query($query);
}

function safe_next(?string $next): string
{
    $next = rawurldecode((string) $next);
    if ($next === '' || !str_starts_with($next, '/') || str_starts_with($next, '//') || str_contains($next, '://') || str_contains($next, '\\')) {
        return 'index.php';
    }
    $path = (string) (parse_url($next, PHP_URL_PATH) ?? '');
    if (!preg_match('#(?:^|/)(index|add|edit|contact|settings|export|photo|delete)\.php$#', $path)) {
        return 'index.php';
    }

    return $next;
}

function due_count(): int
{
    static $count = null;
    if ($count !== null) {
        return $count;
    }
    try {
        $count = Contacts::dueCount();
    } catch (Throwable) {
        $count = 0;
    }

    return $count;
}

function csv_cell(string $value): string
{
    if ($value !== '' && preg_match('/^[=+\-@]/', $value)) {
        return "'" . $value;
    }

    return $value;
}

function block_cross_site(): void
{
    if (($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site') {
        http_response_code(403);
        exit('Forbidden');
    }
}

function run_schema(PDO $pdo): void
{
    $sql = file_get_contents(APP_ROOT . '/schema.sql');
    if ($sql === false) {
        throw new RuntimeException('schema missing');
    }
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    foreach (explode(';', $sql) as $part) {
        $statement = trim($part);
        if ($statement === '') {
            continue;
        }
        $pdo->exec($statement);
    }
}

function send_security_headers(): void
{
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('Permissions-Policy: microphone=(), geolocation=(), payment=()');
    header('Cross-Origin-Resource-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' blob: data:; style-src 'self' https://cdn.jsdelivr.net; font-src 'self' https://cdn.jsdelivr.net data:; script-src 'self' https://cdn.jsdelivr.net 'wasm-unsafe-eval'; worker-src 'self' blob: https://cdn.jsdelivr.net; connect-src 'self' https://cdn.jsdelivr.net https://tessdata.projectnaptha.com; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
    header('Cache-Control: no-store, max-age=0');
}

function layout(string $title, string $nav, string $html, bool $ocr = false): void
{
    $loggedIn = false;
    if (installed() && has_config()) {
        try {
            $loggedIn = Auth::check();
        } catch (Throwable) {
            $loggedIn = false;
        }
    }
    $pageTitle = $title;
    $currentNav = $nav;
    $content = $html;
    $needsOcr = $ocr;
    include APP_ROOT . '/app/views/layout.php';
}

function ensure_dir(string $path): void
{
    if (!is_dir($path)) {
        mkdir($path, 0775, true);
    }
}

set_exception_handler(static function (Throwable $e): void {
    $detail = $e->getMessage();
    $prev = $e->getPrevious();
    if ($prev) {
        $detail .= ' | ' . $prev->getMessage();
    }
    app_log($detail . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    $debug = (bool) (app_config()['app']['debug'] ?? false);
    if ($debug) {
        echo '<pre>' . e($detail . "\n" . $e->getTraceAsString()) . '</pre>';
        return;
    }
    echo e(t('error_generic'));
});

$tz = (string) (app_config()['app']['timezone'] ?? 'Asia/Seoul');
date_default_timezone_set($tz === '' ? 'Asia/Seoul' : $tz);

ensure_dir(storage_path('sessions'));
ensure_dir(storage_path('uploads'));
ensure_dir(storage_path('logs'));

$app = app_config()['app'] ?? [];
$lifetime = 86400 * max(1, (int) ($app['session_days'] ?? 30));
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.gc_maxlifetime', (string) $lifetime);
session_save_path(storage_path('sessions'));
session_name((string) ($app['session_name'] ?? 'NAMECARDSESSID'));
session_set_cookie_params([
    'lifetime' => $lifetime,
    'path' => cookie_path(),
    'secure' => is_https(),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
send_security_headers();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && isset($_GET['lang']) && ($_GET['lang'] === 'ko' || $_GET['lang'] === 'en')) {
    setcookie('lang', (string) $_GET['lang'], [
        'expires' => time() + 86400 * 365,
        'path' => cookie_path(),
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE['lang'] = (string) $_GET['lang'];
    $query = $_GET;
    unset($query['lang']);
    $path = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
    header('Location: ' . $path . ($query ? '?' . http_build_query($query) : ''));
    exit;
}
