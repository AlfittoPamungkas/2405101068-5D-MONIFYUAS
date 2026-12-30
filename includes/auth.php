<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
}

function current_user(): ?array
{
    static $u = null;
    if (empty($_SESSION['uid'])) return null;
    if ($u === null || $u['id'] != $_SESSION['uid']) {
        $st = db()->prepare('SELECT id, name, email, theme_preference FROM users WHERE id = ?');
        $st->execute([$_SESSION['uid']]);
        $u = $st->fetch() ?: null;
    }
    return $u;
}

function login_user(int $id, bool $remember = false): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
    if ($remember) {
        $selector = bin2hex(random_bytes(12));
        $token = bin2hex(random_bytes(32));
        $exp = date('Y-m-d H:i:s', time() + 60 * 60 * 24 * 30);
        db()->prepare('INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?,?,?,?)')
            ->execute([$id, $selector, hash('sha256', $token), $exp]);
        setcookie('monify_remember', $selector . ':' . $token, ['expires' => time() + 60 * 60 * 24 * 30, 'path' => '/',
            'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    }
}

function try_remember_login(): void
{
    if (empty($_COOKIE['monify_remember']) || strpos($_COOKIE['monify_remember'], ':') === false) return;
    [$selector, $token] = explode(':', $_COOKIE['monify_remember'], 2);
    $st = db()->prepare('SELECT * FROM remember_tokens WHERE selector = ? AND expires_at > NOW()');
    $st->execute([$selector]);
    $row = $st->fetch();
    if ($row && hash_equals($row['token_hash'], hash('sha256', $token))) {
        db()->prepare('DELETE FROM remember_tokens WHERE id = ?')->execute([$row['id']]);
        login_user((int)$row['user_id'], true); // token dirotasi setiap dipakai
    } else {
        setcookie('monify_remember', '', time() - 3600, '/');
    }
}

function require_login(): void
{
    if (!current_user()) try_remember_login();
    if (!current_user()) redirect('login.php');
}

function logout_user(): void
{
    if (!empty($_COOKIE['monify_remember'])) {
        $selector = explode(':', $_COOKIE['monify_remember'])[0];
        db()->prepare('DELETE FROM remember_tokens WHERE selector = ?')->execute([$selector]);
        setcookie('monify_remember', '', time() - 3600, '/');
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
