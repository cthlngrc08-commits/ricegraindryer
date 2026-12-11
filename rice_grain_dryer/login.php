<?php
require_once __DIR__ . '/includes/auth.php';
if (!empty($_SESSION['user_id']) && current_user()) { header('Location: dashboard.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_request()) {
        $error = 'Your session expired. Please refresh the page and try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($username === '' || $password === '') {
            $error = 'Please enter your username and password.';
        } else {
            try {
                $stmt = db()->prepare('SELECT user_id, username, password_hash, role, is_active FROM users WHERE username = ? LIMIT 1');
                $stmt->execute([$username]);
                $user = $stmt->fetch();
                if (!$user || !(int)$user['is_active'] || !password_verify($password, $user['password_hash'])) {
                    $error = 'Invalid username or password, or the account is inactive.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$user['user_id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    header('Location: dashboard.php'); exit;
                }
            } catch (Throwable $e) {
                error_log('Login error: ' . $e->getMessage());
                $error = 'Unable to sign in right now. Please check the server configuration.';
            }
        }
    }
}
$token = csrf_token();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Login | Rice Grain Dryer</title>
<style>*{box-sizing:border-box;font-family:Arial,sans-serif}body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f1f5f2;padding:20px}.panel{background:#fff;width:100%;max-width:410px;padding:34px;border-radius:14px;box-shadow:0 8px 30px #183b2818}h1{text-align:center;color:#245c37;font-size:25px;margin:0 0 8px}.sub{text-align:center;color:#68756d;margin:0 0 26px;font-size:14px}label{display:block;font-weight:600;margin:15px 0 7px}input{width:100%;padding:12px;border:1px solid #ccd6cf;border-radius:7px;font-size:15px}button{width:100%;padding:13px;margin-top:20px;border:0;border-radius:7px;background:#287a43;color:white;font-size:16px;cursor:pointer}.error{background:#ffe8e8;color:#a21d17;padding:11px;border-radius:7px;font-size:14px;margin-bottom:14px}</style></head><body><main class="panel"><h1>Rice Grain Dryer</h1><p class="sub">Sign in to your account</p><?php if($error): ?><div class="error"><?=htmlspecialchars($error, ENT_QUOTES, 'UTF-8')?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($token, ENT_QUOTES, 'UTF-8')?>"><label for="username">Username</label><input id="username" name="username" required autocomplete="username"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="current-password"><button type="submit">Login</button></form></main></body></html>
