<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

/**
 * Muat konfigurasi lokal dari file .env jika tersedia.
 * Jangan unggah file .env ke repositori publik.
 */
$envFile = __DIR__ . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value, " \t\"'");

        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
}

// Konfigurasi database
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'glocamprent');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

// Konfigurasi pembayaran otomatis (Midtrans Snap)
define('MIDTRANS_SERVER_KEY', getenv('MIDTRANS_SERVER_KEY') ?: '');
define('MIDTRANS_CLIENT_KEY', getenv('MIDTRANS_CLIENT_KEY') ?: '');
define('MIDTRANS_IS_PRODUCTION', filter_var(getenv('MIDTRANS_IS_PRODUCTION') ?: 'false', FILTER_VALIDATE_BOOLEAN));

function midtrans_base_url(): string
{
    return MIDTRANS_IS_PRODUCTION
        ? 'https://app.midtrans.com'
        : 'https://app.sandbox.midtrans.com';
}

// Inisialisasi koneksi PDO
try {
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_NAME);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan MySQL aktif dan database glocamprent sudah di-import melalui phpMyAdmin.');
}

// Helper tampilan & sesi
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah(int|float|string $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function go(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function role_home(?string $role = null): string
{
    $role = $role ?? (current_user()['role'] ?? 'pengguna');
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $nested = str_contains($scriptName, '/admin/') || str_contains($scriptName, '/mitra/');
    $prefix = $nested ? '../' : '';

    return match ($role) {
        'admin' => $prefix . 'admin/index.php',
        'mitra' => $prefix . 'mitra/index.php',
        default => $prefix . 'index.php',
    };
}

function require_login(): void
{
    if (!current_user()) {
        go('login.php');
    }
}

function require_role(string $role): void
{
    require_login();
    if ((current_user()['role'] ?? '') !== $role) {
        go(role_home());
    }
}

function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

function take_flash(): string
{
    $message = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);

    return (string) $message;
}

// Helper domain aplikasi
function trips_enabled(): bool
{
    global $pdo;

    try {
        $stmt = $pdo->query("SELECT setting_value FROM site_settings WHERE setting_key = 'open_trip_enabled' LIMIT 1");
        $value = $stmt->fetchColumn();

        return $value === '1';
    } catch (Throwable $e) {
        return false;
    }
}

function release_order_stock(int $orderId): void
{
    global $pdo;

    $stmt = $pdo->prepare('SELECT stock_released FROM orders WHERE id = ? FOR UPDATE');
    $stmt->execute([$orderId]);
    $released = $stmt->fetchColumn();

    if ($released === false || (int) $released === 1) {
        return;
    }

    $itemsStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
    $itemsStmt->execute([$orderId]);

    $updateProductStmt = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
    foreach ($itemsStmt->fetchAll() as $item) {
        $updateProductStmt->execute([
            (int) $item['quantity'],
            (int) $item['product_id'],
        ]);
    }

    $updateOrderStmt = $pdo->prepare('UPDATE orders SET stock_released = 1 WHERE id = ?');
    $updateOrderStmt->execute([$orderId]);
}