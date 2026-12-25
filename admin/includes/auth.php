<?php
declare(strict_types=1);

function is_logged_in(): bool
{
    if (empty($_SESSION['admin_user'])) {
        return false;
    }
    $last = (int) ($_SESSION['last_activity'] ?? 0);
    if ($last > 0 && (time() - $last) > 7200) {
        logout();
        return false;
    }
    $_SESSION['last_activity'] = time();
    return true;
}

function current_admin(): ?string
{
    return is_logged_in() ? (string) $_SESSION['admin_user'] : null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash('error', 'Inicia sesión para continuar.');
        redirect('login.php');
    }
}

function login_attempts_file(): string
{
    ensure_dir(DATA_DIR);
    return DATA_DIR . '/login_attempts.json';
}

function client_key(): string
{
    return hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli'));
}

function read_attempts(): array
{
    $file = login_attempts_file();
    if (!is_file($file)) {
        return [];
    }
    $decoded = json_decode((string) file_get_contents($file), true);
    return is_array($decoded) ? $decoded : [];
}

function write_attempts(array $attempts): void
{
    @file_put_contents(login_attempts_file(), json_encode($attempts, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
}

function too_many_attempts(): bool
{
    $attempts = read_attempts();
    $key = client_key();
    if (!isset($attempts[$key])) {
        return false;
    }
    $entry = $attempts[$key];
    $first = (int) ($entry['first'] ?? 0);
    $count = (int) ($entry['count'] ?? 0);
    if ((time() - $first) > 900) {
        unset($attempts[$key]);
        write_attempts($attempts);
        return false;
    }
    return $count >= 5;
}

function register_failed_attempt(): void
{
    $attempts = read_attempts();
    $key = client_key();
    $now = time();
    if (!isset($attempts[$key]) || ($now - (int) ($attempts[$key]['first'] ?? 0)) > 900) {
        $attempts[$key] = ['count' => 1, 'first' => $now, 'last' => $now];
    } else {
        $attempts[$key]['count'] = (int) ($attempts[$key]['count'] ?? 0) + 1;
        $attempts[$key]['last'] = $now;
    }
    write_attempts($attempts);
}

function clear_attempts(): void
{
    $attempts = read_attempts();
    unset($attempts[client_key()]);
    write_attempts($attempts);
}

function attempt_login(string $username, string $password): bool
{
    if (too_many_attempts()) {
        flash('error', 'Demasiados intentos fallidos. Espera 15 minutos e intenta de nuevo.');
        return false;
    }

    $expectedUser = (string) config('admin_user', 'admin');
    $hash = (string) config('admin_pass_hash', '');
    $userOk = hash_equals($expectedUser, $username);
    $passOk = $hash !== '' && password_verify($password, $hash);

    if ($userOk && $passOk) {
        session_regenerate_id(true);
        $_SESSION['admin_user'] = $username;
        $_SESSION['login_at'] = time();
        $_SESSION['last_activity'] = time();
        clear_attempts();
        return true;
    }

    register_failed_attempt();
    flash('error', 'Usuario o contraseña incorrectos.');
    return false;
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => 'Lax',
        ]);
    }
    session_destroy();
}
