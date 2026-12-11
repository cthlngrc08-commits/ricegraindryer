<?php
require_once __DIR__ . '/includes/auth.php';
$count = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($count > 0) { http_response_code(403); exit('Initial administrator setup is already locked. Remove or rename setup-admin.php.'); }
$error = ''; $success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_request()) $error = 'Invalid request. Refresh and try again.';
    else {
        $username = trim($_POST['username'] ?? ''); $fullName = trim($_POST['full_name'] ?? ''); $password = $_POST['password'] ?? '';
        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) $error = 'Username must be 3–50 characters and use letters, numbers, dot, dash, or underscore.';
        elseif ($fullName === '') $error = 'Enter the administrator full name.';
        elseif (strlen($password) < 10) $error = 'Use a password with at least 10 characters.';
        else {
            try {
                $stmt = db()->prepare('INSERT INTO users (username,password_hash,full_name,role) VALUES (?,?,?,\'admin\')');
                $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullName]);
                $success = true;
            } catch (Throwable $e) { error_log('Admin setup: '.$e->getMessage()); $error = 'Could not create the administrator. Check that the username is unused.'; }
        }
    }
}
$token = csrf_token();
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Initial Admin Setup</title><style>body{font-family:Arial;background:#f1f5f2;display:grid;place-items:center;min-height:100vh;margin:0;padding:20px}.box{background:white;padding:30px;border-radius:12px;width:min(100%,440px)}label{display:block;margin:14px 0 6px}input{width:100%;padding:11px;border:1px solid #bbb;border-radius:6px;box-sizing:border-box}button{margin-top:18px;width:100%;padding:12px;background:#287a43;color:#fff;border:0;border-radius:6px}.error{color:#a21d17}.success{color:#176b35}</style></head><body><main class="box"><h2>First Administrator Setup</h2><?php if($success): ?><p class="success">Admin account created. Delete or rename <b>setup-admin.php</b> now, then sign in.</p><a href="login.php">Go to login</a><?php else: ?><?php if($error): ?><p class="error"><?=htmlspecialchars($error)?></p><?php endif; ?><form method="post"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($token)?>"><label>Full name</label><input name="full_name" required><label>Username</label><input name="username" required minlength="3" maxlength="50"><label>Password (minimum 10 characters)</label><input type="password" name="password" required minlength="10"><button>Create Admin</button></form><?php endif; ?></main></body></html>
