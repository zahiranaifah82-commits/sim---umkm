<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/helpers.php';

set_exception_handler(static function (Throwable $exception): void {
    error_log((string) $exception);
    http_response_code(500);
    $debugMessage = app_config('app_debug') ? $exception->getMessage() : null;
    require __DIR__ . '/views/error.php';
});

try {
    $pdo = db();
    $page = (string) ($_GET['page'] ?? 'home');
    $allowedPages = [
        'home', 'login', 'register', 'shop', 'dashboard', 'products',
        'orders', 'reports', 'staff', 'admin',
    ];
    if (!in_array($page, $allowedPages, true)) {
        http_response_code(404);
        $page = 'home';
        flash('error', 'Halaman yang diminta tidak ditemukan.');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        require __DIR__ . '/includes/actions.php';
        handle_action((string) ($_POST['action'] ?? ''));
    }

    $view = __DIR__ . '/views/' . $page . '.php';
    require __DIR__ . '/views/layout.php';
} catch (DomainException $exception) {
    $status = http_response_code();
    if ($status < 400) {
        http_response_code(400);
    }
    $errorMessage = $exception->getMessage();
    require __DIR__ . '/views/error.php';
}
