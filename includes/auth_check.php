<?php
/**
 * AccessForm — Auth Guard
 * Include at the top of every protected page.
 * Usage: require_role('admin') | require_role('creator') | require_role('respondent')
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function current_user(): array {
    return [
        'id'   => $_SESSION['user_id']   ?? null,
        'name' => $_SESSION['user_name'] ?? 'Guest',
        'role' => $_SESSION['user_role'] ?? 'respondent',
    ];
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: /accessform/auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function require_role(string ...$roles): void {
    require_login();
    $user = current_user();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        include __DIR__ . '/../includes/header.php';
        echo '<main id="main-content" class="container" style="padding:4rem 1rem;text-align:center">';
        echo '<h1>Access Denied</h1>';
        echo '<p>You do not have permission to view this page.</p>';
        echo '<a href="/accessform/" class="btn btn-primary">Go Home</a>';
        echo '</main>';
        include __DIR__ . '/../includes/footer.php';
        exit;
    }
}

function logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
