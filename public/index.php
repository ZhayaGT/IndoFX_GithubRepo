<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(BASE_PATH);
$dotenv->safeLoad();

use IndoFX\Core\Router;

$config = require BASE_PATH . '/app/Config/app.php';

ini_set('display_errors', $config['debug'] ? '1' : '0');
error_reporting($config['debug'] ? E_ALL : E_ALL & ~E_DEPRECATED & ~E_STRICT);

session_name($config['session']['name']);
session_start();

// Ingat Saya: pulihkan sesi dari cookie bila sesi PHP kosong.
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
    $user = (new \IndoFX\Models\User())->findByRememberToken(hash('sha256', (string) $_COOKIE['remember_token']));

    if ($user && $user['is_active']) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['public_id'] = $user['public_id'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['store_name'] = $user['store_name'] ?? $user['name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['bio'] = $user['bio'] ?? '';
    } else {
        setcookie('remember_token', '', time() - 3600, '/');
    }
}
// Refresh permissions so blocking or changing a role also affects existing sessions.
if (isset($_SESSION['user_id'])) {
    $currentUser = (new \IndoFX\Models\User())->getUserById($_SESSION['user_id']);
    if (!$currentUser || !$currentUser['is_active']) {
        $_SESSION = [];
        session_regenerate_id(true);
        setcookie('remember_token', '', time() - 3600, '/');
        if (str_starts_with($_SERVER['REQUEST_URI'], '/api/')) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['message' => 'Akun tidak aktif. Silakan hubungi admin.']);
            exit;
        }
        header('Location: /login');
        exit;
    }
    $_SESSION['is_seller'] = $currentUser['role'] === 'seller';
    foreach (['role', 'name', 'email', 'public_id', 'bio', 'store_name'] as $field) {
        $_SESSION[$field] = $currentUser[$field] ?? '';
    }
}
$router = new Router();
require BASE_PATH . '/routes/web.php';

$router->dispatch($_SERVER['REQUEST_URI'], $_SERVER['REQUEST_METHOD']);
