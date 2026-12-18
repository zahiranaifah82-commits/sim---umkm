<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(mixed $value): string
{
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function tenant_id(): int
{
    $user = current_user();
    if (!$user || empty($user['tenant_id'])) {
        throw new DomainException('Akun ini tidak terhubung ke tenant.');
    }
    return (int) $user['tenant_id'];
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('error', 'Silakan masuk terlebih dahulu.');
        redirect_to('login');
    }
    return $user;
}

function require_roles(array $roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        throw new DomainException('Anda tidak memiliki izin untuk membuka halaman tersebut.');
    }
    return $user;
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $value;
}

function csrf_field(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
}

function verify_csrf(): void
{
    $provided = (string) ($_POST['csrf_token'] ?? '');
    $stored = (string) ($_SESSION['csrf_token'] ?? '');
    if ($stored === '' || !hash_equals($stored, $provided)) {
        throw new DomainException('Sesi formulir tidak valid. Muat ulang halaman lalu coba kembali.');
    }
}

function redirect_to(string $page, array $params = []): void
{
    $query = http_build_query(['page' => $page] + $params);
    header('Location: index.php?' . $query);
    exit;
}

function slugify(string $text): string
{
    $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'umkm';
}

function valid_city_coordinates(float $latitude, float $longitude): bool
{
    return $latitude >= -5.50 && $latitude <= -5.30
        && $longitude >= 105.15 && $longitude <= 105.35;
}

function valid_product_image_reference(string $image): bool
{
    if ($image === '' || strlen($image) > 500) {
        return false;
    }

    if (preg_match('/\Aassets\/products\/[a-z0-9_-]+\.(?:svg|png|jpe?g|webp)\z/i', $image) === 1) {
        $absolutePath = dirname(__DIR__) . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $image);
        return is_file($absolutePath);
    }

    $url = filter_var($image, FILTER_VALIDATE_URL);
    return $url !== false
        && strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https'
        && (string) parse_url($url, PHP_URL_HOST) !== '';
}

function distance_km(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $earthRadius = 6371;
    $latDelta = deg2rad($lat2 - $lat1);
    $lonDelta = deg2rad($lon2 - $lon1);
    $a = sin($latDelta / 2) ** 2
        + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lonDelta / 2) ** 2;
    return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

function districts(): array
{
    return db()->query(
        'SELECT id, district_name, subdistrict_name FROM districts ORDER BY district_name, subdistrict_name'
    )->fetchAll();
}

function role_label(string $role): string
{
    return [
        'super_admin' => 'Super Admin',
        'tenant_admin' => 'Admin UMKM',
        'staff' => 'Staf',
        'courier' => 'Kurir',
        'customer' => 'Pelanggan',
    ][$role] ?? $role;
}

function order_status_label(string $status): string
{
    return [
        'pending' => 'Menunggu konfirmasi',
        'confirmed' => 'Dikonfirmasi',
        'cooking' => 'Sedang disiapkan',
        'ready_for_pickup' => 'Siap diambil',
        'on_delivery' => 'Dalam pengantaran',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ][$status] ?? $status;
}

function payment_status_label(string $status): string
{
    return [
        'pending' => 'Menunggu pembayaran',
        'paid' => 'Lunas',
        'failed' => 'Gagal',
        'expired' => 'Kedaluwarsa',
        'refunded' => 'Dikembalikan',
    ][$status] ?? $status;
}

function payment_method_label(string $method): string
{
    return [
        'qris' => 'QRIS',
        'ewallet' => 'E-wallet (DANA)',
        'manual_transfer' => 'Transfer bank',
        'virtual_account' => 'Virtual account',
        'cash' => 'Tunai / COD',
    ][$method] ?? $method;
}

function payment_instructions(string $method): ?array
{
    $instructions = app_config('payment_instructions');
    return is_array($instructions) && isset($instructions[$method]) && is_array($instructions[$method])
        ? $instructions[$method]
        : null;
}
