<?php
declare(strict_types=1);

use App\Core\Env;
use App\Core\Session;
use App\Core\Csrf;

function env(string $key, ?string $default = null): ?string
{
    return Env::get($key, $default);
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $base = rtrim((string) env('APP_URL', ''), '/');
    if ($base === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $base = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }
    return $base . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $path): void
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

function csrf_field(): string
{
    $token = Csrf::token();
    return '<input type="hidden" name="_csrf" value="' . e($token) . '">';
}

function csrf_token(): string
{
    return Csrf::token();
}

function old(string $key, string $default = ''): string
{
    $old = $_SESSION['_old'] ?? [];
    return e((string) ($old[$key] ?? $default));
}

function flash_set(string $type, string $message): void
{
    $_SESSION['_flash'][$type] = $message;
}

function flash_get(string $type): ?string
{
    if (!isset($_SESSION['_flash'][$type])) return null;
    $msg = $_SESSION['_flash'][$type];
    unset($_SESSION['_flash'][$type]);
    return $msg;
}

function money(float|string|null $value): string
{
    return '₹' . format_inr_number($value);
}

/**
 * Indian-style number formatting: comma every 2 digits after the first 3.
 * 1234567.89 -> "12,34,567.89"
 */
function format_inr_number(float|string|null $value): string
{
    $raw = number_format((float) ($value ?? 0), 2, '.', '');
    [$int, $dec] = array_pad(explode('.', $raw), 2, '00');

    $neg = '';
    if (str_starts_with($int, '-')) { $neg = '-'; $int = substr($int, 1); }

    if (strlen($int) <= 3) return $neg . $int . '.' . $dec;

    $last3 = substr($int, -3);
    $rest  = substr($int, 0, -3);
    $rest  = strrev(implode(',', str_split(strrev($rest), 2)));
    return $neg . $rest . ',' . $last3 . '.' . $dec;
}

function format_wallet_number(?string $num): string
{
    $n = preg_replace('/\D/', '', (string) $num);
    return trim(chunk_split((string) $n, 4, ' '));
}

function client_ip(): string
{
    return $_SERVER['HTTP_X_FORWARDED_FOR']
        ?? $_SERVER['REMOTE_ADDR']
        ?? '0.0.0.0';
}

function user_agent(): string
{
    return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
}

function view(string $template, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require APP_PATH . '/Views/' . str_replace('.', '/', $template) . '.php';
}

function partial(string $template, array $data = []): void
{
    view($template, $data);
}

/**
 * Reads `from` and `to` query params (YYYY-MM-DD), falling back to last N days.
 * Returns ['from' => 'Y-m-d', 'to' => 'Y-m-d', 'sqlFrom' => 'Y-m-d 00:00:00', 'sqlToExclusive' => 'Y-m-d 00:00:00']
 * `sqlToExclusive` is `to + 1 day` so you can use `< :sqlToExclusive` for inclusive end-of-day.
 */
function parse_date_range(int $defaultDays = 30): array
{
    $fromRaw = (string) ($_GET['from'] ?? '');
    $toRaw   = (string) ($_GET['to']   ?? '');

    $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromRaw) ? $fromRaw : date('Y-m-d', strtotime('-' . ($defaultDays - 1) . ' days'));
    $to   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $toRaw)   ? $toRaw   : date('Y-m-d');

    if (strtotime($to) < strtotime($from)) {
        [$from, $to] = [$to, $from];
    }

    return [
        'from'           => $from,
        'to'             => $to,
        'sqlFrom'        => $from . ' 00:00:00',
        'sqlToExclusive' => date('Y-m-d 00:00:00', strtotime($to . ' +1 day')),
    ];
}

/**
 * Stream rows as a CSV download. Caller passes header row + iterator of rows.
 * Caps at 50,000 rows for shared-hosting memory safety.
 */
function stream_csv(string $filename, array $headers, iterable $rows): void
{
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^\w.-]/', '_', $filename) . '"');
    header('Cache-Control: no-store');

    $fh = fopen('php://output', 'w');
    fwrite($fh, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads accents/₹ correctly
    fputcsv($fh, $headers);

    $i = 0;
    foreach ($rows as $row) {
        if (++$i > 50000) break;
        fputcsv($fh, $row);
    }
    fclose($fh);
    exit;
}
