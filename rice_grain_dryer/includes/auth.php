<?php
// Shared authentication, CSRF, and device authorization helpers.
if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $secure,
        'samesite' => 'Lax'
    ]);
    session_start();
}

require_once __DIR__ . '/../api/config/database.php';

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = (new Database())->connect();
    }
    return $pdo;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_request(): bool {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    return !empty($_SESSION['csrf_token']) && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

function current_user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $stmt = db()->prepare('SELECT user_id, username, full_name, role, is_active FROM users WHERE user_id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user || !(int)$user['is_active']) {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
        return null;
    }
    $_SESSION['role'] = $user['role'];
    $_SESSION['username'] = $user['username'];
    return $user;
}

function require_login(): array {
    $user = current_user();
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    return $user;
}

function require_roles(array $roles): array {
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
    return $user;
}

function authorized_devices(PDO $pdo, array $user): array {
    if ($user['role'] === 'admin') {
        $stmt = $pdo->query("SELECT d.device_id, d.device_uid, d.device_name, o.organization_name FROM devices d JOIN organizations o ON o.organization_id=d.organization_id WHERE d.is_active=1 AND o.is_active=1 ORDER BY d.device_name");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    $sql = "SELECT DISTINCT d.device_id, d.device_uid, d.device_name, o.organization_name
            FROM devices d
            JOIN organizations o ON o.organization_id=d.organization_id
            JOIN organization_members m ON m.organization_id=o.organization_id
            WHERE m.user_id=? AND m.is_active=1 AND d.is_active=1 AND o.is_active=1
            ORDER BY d.device_name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([(int)$user['user_id']]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function require_authorized_device(PDO $pdo, array $user, $deviceId): array {
    $deviceId = filter_var($deviceId, FILTER_VALIDATE_INT);
    if (!$deviceId || $deviceId < 1) {
        throw new InvalidArgumentException('Please select a valid dryer.');
    }
    $devices = authorized_devices($pdo, $user);
    foreach ($devices as $device) {
        if ((int)$device['device_id'] === (int)$deviceId) return $device;
    }
    throw new RuntimeException('You are not authorized to access this dryer.');
}

function json_response(bool $success, string $message, int $status = 200, array $extra = []): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
    exit;
}
