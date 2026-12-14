<?php
declare(strict_types=1);

function current_user(): ?array
{
    start_session();
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    $stmt = database()->prepare('SELECT id, username, role FROM cms_users WHERE id = ? AND role = ?');
    $stmt->execute([$_SESSION['user_id'], 'administrator']);
    return $stmt->fetch() ?: null;
}

function login(string $username, string $password): bool
{
    start_session();
    $stmt = database()->prepare('SELECT id, password_hash FROM cms_users WHERE username = ? AND role = ?');
    $stmt->execute([$username, 'administrator']);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }
    session_regenerate_id(true);
    $_SESSION = ['user_id' => (int) $user['id']];
    return true;
}

function logout(): void
{
    start_session();
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600, 'path' => $p['path'],
        'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_destroy();
}

function require_admin(): array
{
    $user = current_user();
    if (!$user) {
        redirect('admin/login.php');
    }
    return $user;
}
