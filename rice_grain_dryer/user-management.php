<?php
require_once __DIR__ . '/includes/auth.php';
$admin = require_roles(['admin']);
$pdo = db();
$message = '';
$error = '';

function h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_request()) {
        $error = 'Invalid request. Refresh the page and try again.';
    } else {
        $action = $_POST['action'] ?? '';
        $targetId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        try {
            if (!$targetId || $targetId < 1) {
                throw new RuntimeException('Invalid user account.');
            }
            if ($targetId === (int)$admin['user_id'] && $action === 'toggle_status') {
                throw new RuntimeException('You cannot deactivate your own administrator account.');
            }
            $check = $pdo->prepare("SELECT user_id, role FROM users WHERE user_id = ? AND role IN ('farmer','cooperative_admin','operator') LIMIT 1");
            $check->execute([$targetId]);
            $target = $check->fetch();
            if (!$target) throw new RuntimeException('The selected account was not found or cannot be managed here.');

            if ($action === 'update_user') {
                $fullName = trim($_POST['full_name'] ?? '');
                $username = trim($_POST['username'] ?? '');
                $email = trim($_POST['email'] ?? '') ?: null;
                if ($fullName === '') throw new RuntimeException('Full name is required.');
                if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
                    throw new RuntimeException('Username must be 3–50 characters and contain only letters, numbers, dot, dash, or underscore.');
                }
                $stmt = $pdo->prepare('UPDATE users SET full_name = ?, username = ?, email = ? WHERE user_id = ?');
                $stmt->execute([$fullName, $username, $email, $targetId]);
                $message = 'User account information updated successfully.';
            } elseif ($action === 'reset_password') {
                $password = $_POST['new_password'] ?? '';
                if (strlen($password) < 10) throw new RuntimeException('New password must contain at least 10 characters.');
                $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
                $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $targetId]);
                $message = 'User password reset successfully. Give the new password to the account owner securely.';
            } elseif ($action === 'toggle_status') {
                $newStatus = isset($_POST['activate']) && $_POST['activate'] === '1' ? 1 : 0;
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('UPDATE users SET is_active = ? WHERE user_id = ?');
                $stmt->execute([$newStatus, $targetId]);
                $stmt = $pdo->prepare('UPDATE organization_members SET is_active = ? WHERE user_id = ?');
                $stmt->execute([$newStatus, $targetId]);
                $pdo->commit();
                $message = $newStatus ? 'User account activated successfully.' : 'User account deactivated successfully. Their historical sensor readings are preserved.';
            } else {
                throw new RuntimeException('Unknown action.');
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($e instanceof PDOException && (string)$e->getCode() === '23000') {
                $error = 'That username or email is already being used by another account.';
            } else {
                $error = $e instanceof RuntimeException ? $e->getMessage() : 'Unable to update the account. Check the server error log.';
                if ($e instanceof PDOException) error_log('User management DB: ' . $e->getMessage());
            }
        }
    }
}

$search = trim($_GET['q'] ?? '');
$roleFilter = $_GET['role'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$sql = "SELECT u.user_id, u.full_name, u.username, u.email, u.role, u.is_active, u.created_at,
               GROUP_CONCAT(DISTINCT o.organization_name ORDER BY o.organization_name SEPARATOR ', ') AS organizations
        FROM users u
        LEFT JOIN organization_members m ON m.user_id = u.user_id
        LEFT JOIN organizations o ON o.organization_id = m.organization_id
        WHERE u.role IN ('farmer','cooperative_admin','operator')";
$params = [];
if ($search !== '') {
    $sql .= ' AND (u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR o.organization_name LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
if (in_array($roleFilter, ['farmer','cooperative_admin','operator'], true)) {
    $sql .= ' AND u.role = ?';
    $params[] = $roleFilter;
}
if ($statusFilter === 'active' || $statusFilter === 'inactive') {
    $sql .= ' AND u.is_active = ?';
    $params[] = $statusFilter === 'active' ? 1 : 0;
}
$sql .= ' GROUP BY u.user_id ORDER BY u.created_at DESC, u.user_id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();
$token = csrf_token();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>User Management | Solar Rice Dryer</title>
<style>
*{box-sizing:border-box}body{margin:0;padding:28px;background:#eef2f1;color:#1c2b23;font:14px/1.5 "Segoe UI",Arial,sans-serif}.wrap{max-width:1250px;margin:auto}.head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}.head h1{margin:0;font-size:25px}.muted{color:#66756d}.panel{background:#fff;border:1px solid #dce4e0;border-radius:12px;padding:20px;margin:18px 0}.actions{display:flex;gap:8px;flex-wrap:wrap}.btn{display:inline-block;border:0;border-radius:7px;padding:9px 13px;background:#287a43;color:#fff;text-decoration:none;cursor:pointer;font-weight:600}.btn.secondary{background:#40574a}.btn.danger{background:#b83227}.btn.warning{background:#a8690f}.notice{padding:12px 14px;border-radius:8px;margin:16px 0}.success{background:#e3f1e8;color:#1d5a37}.error{background:#fbe7e4;color:#7d231a}.filters{display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:10px;align-items:end}.filters label,.user-form label{display:block;font-weight:600;margin-bottom:5px}input,select{width:100%;padding:9px 10px;border:1px solid #cbd6cf;border-radius:7px;background:#fff;color:#203329}.table-wrap{overflow-x:auto}table{width:100%;border-collapse:collapse;min-width:950px}th,td{text-align:left;padding:12px 10px;border-bottom:1px solid #e4eae6;vertical-align:top}th{background:#f6f8f6;color:#40574a;font-size:12px;text-transform:uppercase;letter-spacing:.04em}.role{display:inline-block;background:#e7f0ea;color:#285c3a;border-radius:20px;padding:3px 8px;font-size:12px}.status{font-weight:700}.status.active{color:#21834b}.status.inactive{color:#b83227}.user-form{display:grid;grid-template-columns:1.2fr 1fr 1.2fr auto;gap:8px;align-items:end;min-width:650px}.user-form .field{min-width:0}.row-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}.small-form{display:flex;gap:7px;align-items:end;flex-wrap:wrap;margin-top:10px}.small-form input{max-width:230px}.account{min-width:650px}.empty{padding:24px;text-align:center;color:#66756d}@media(max-width:700px){body{padding:14px}.filters{grid-template-columns:1fr}.panel{padding:14px}}
</style>
</head>
<body><main class="wrap">
<div class="head"><div><h1>User Management</h1><p class="muted">View, edit, activate, deactivate, and reset customer accounts.</p></div><div class="actions"><a class="btn secondary" href="manage-accounts.php">Account & Dryer Registration</a><a class="btn" href="dashboard.php">Back to Dashboard</a></div></div>
<?php if($message): ?><div class="notice success"><?=h($message)?></div><?php endif; ?>
<?php if($error): ?><div class="notice error"><?=h($error)?></div><?php endif; ?>
<section class="panel"><form class="filters" method="get">
<div><label for="q">Search users</label><input id="q" name="q" value="<?=h($search)?>" placeholder="Name, username, email, or organization"></div>
<div><label for="role">Role</label><select id="role" name="role"><option value="">All roles</option><option value="farmer" <?=$roleFilter==='farmer'?'selected':''?>>Farmer</option><option value="cooperative_admin" <?=$roleFilter==='cooperative_admin'?'selected':''?>>Cooperative Admin</option><option value="operator" <?=$roleFilter==='operator'?'selected':''?>>Operator</option></select></div>
<div><label for="status">Account status</label><select id="status" name="status"><option value="">All statuses</option><option value="active" <?=$statusFilter==='active'?'selected':''?>>Active</option><option value="inactive" <?=$statusFilter==='inactive'?'selected':''?>>Inactive</option></select></div>
<div class="actions"><button class="btn" type="submit">Filter</button><a class="btn secondary" href="user-management.php">Clear</a></div>
</form></section>
<section class="panel"><h2>Registered users (<?=count($users)?>)</h2>
<?php if(!$users): ?><div class="empty">No matching user accounts found.</div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Account</th><th>Role</th><th>Organization</th><th>Status</th><th>Manage account</th></tr></thead><tbody>
<?php foreach($users as $u): ?><tr><td><strong><?=h($u['full_name'])?></strong><br><span class="muted">@<?=h($u['username'])?></span><br><span class="muted"><?=h($u['email'] ?: 'No email')?></span></td><td><span class="role"><?=h(ucwords(str_replace('_',' ',$u['role'])))?></span></td><td><?=h($u['organizations'] ?: 'No organization')?></td><td><span class="status <?=$u['is_active']?'active':'inactive'?>"><?=$u['is_active']?'Active':'Inactive'?></span></td><td><div class="account">
<form class="user-form" method="post"><input type="hidden" name="csrf_token" value="<?=h($token)?>"><input type="hidden" name="action" value="update_user"><input type="hidden" name="user_id" value="<?=h($u['user_id'])?>"><div class="field"><label>Full name</label><input name="full_name" required value="<?=h($u['full_name'])?>"></div><div class="field"><label>Username</label><input name="username" required minlength="3" maxlength="50" value="<?=h($u['username'])?>"></div><div class="field"><label>Email</label><input name="email" type="email" value="<?=h($u['email'])?>"></div><button class="btn" type="submit">Save</button></form>
<div class="row-actions"><form method="post"><input type="hidden" name="csrf_token" value="<?=h($token)?>"><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="user_id" value="<?=h($u['user_id'])?>"><input type="hidden" name="activate" value="<?=$u['is_active']?0:1?>"><button class="btn <?=$u['is_active']?'danger':'warning'?>" type="submit" onclick="return confirm('<?=$u['is_active']?'Deactivate':'Activate'?> this account?')"><?=$u['is_active']?'Deactivate':'Activate'?></button></form></div>
<details><summary>Reset password</summary><form class="small-form" method="post"><input type="hidden" name="csrf_token" value="<?=h($token)?>"><input type="hidden" name="action" value="reset_password"><input type="hidden" name="user_id" value="<?=h($u['user_id'])?>"><div><label>New password (minimum 10 characters)</label><input type="password" name="new_password" minlength="10" required autocomplete="new-password"></div><button class="btn secondary" type="submit" onclick="return confirm('Reset this user password?')">Set new password</button></form></details>
</div></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<p class="muted">Deactivating an account blocks login and disables its organization memberships. Historical sensor readings and dryer records are not deleted.</p>
</main></body></html>
