<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/includes/bootstrap.php';

$email = filter_var(getenv('SIM_ADMIN_EMAIL') ?: '', FILTER_VALIDATE_EMAIL);
$password = getenv('SIM_ADMIN_PASSWORD') ?: '';
$name = trim(getenv('SIM_ADMIN_NAME') ?: 'Administrator Platform');

if ($email === false || strlen($password) < 12) {
    fwrite(STDERR, "Set SIM_ADMIN_EMAIL and SIM_ADMIN_PASSWORD (at least 12 characters) before running this script.\n");
    exit(1);
}

$statement = db()->prepare(
    'INSERT INTO users (tenant_id, name, email, password, role)
     VALUES (NULL, ?, ?, ?, "super_admin")'
);
$statement->execute([$name, strtolower($email), password_hash($password, PASSWORD_DEFAULT)]);
fwrite(STDOUT, "Super admin account created for {$email}.\n");
