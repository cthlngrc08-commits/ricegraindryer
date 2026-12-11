<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_roles(['admin','cooperative_admin']);
$pdo = db();
$message = ''; $error = ''; $newApiKey = '';

$myOrgStmt = $pdo->prepare("SELECT o.organization_id,o.organization_name,o.organization_type FROM organizations o JOIN organization_members m ON m.organization_id=o.organization_id WHERE m.user_id=? AND m.is_active=1 AND o.is_active=1 ORDER BY o.organization_name");
$myOrgStmt->execute([(int)$user['user_id']]);
$myOrgs = $myOrgStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_request()) {
        $error = 'Invalid request. Refresh the page and try again.';
    } else {
        $action = $_POST['action'] ?? '';
        try {
            if ($action === 'create_account') {
                $username = trim($_POST['username'] ?? '');
                $fullName = trim($_POST['full_name'] ?? '');
                $email = trim($_POST['email'] ?? '') ?: null;
                $password = $_POST['password'] ?? '';
                $organizationName = trim($_POST['organization_name'] ?? '');
                $targetRole = $_POST['new_role'] ?? '';

                if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) throw new RuntimeException('Username must be 3–50 characters and contain only letters, numbers, dot, dash, or underscore.');
                if ($fullName === '' || $organizationName === '') throw new RuntimeException('Full name and organization name are required.');
                if (strlen($password) < 10) throw new RuntimeException('Password must contain at least 10 characters.');

                if ($user['role'] === 'admin') {
                    if (!in_array($targetRole, ['farmer','cooperative_admin'], true)) throw new RuntimeException('Choose a farmer or cooperative admin account.');
                    $orgType = $targetRole === 'farmer' ? 'farmer' : 'cooperative';
                    $memberRole = $targetRole;
                } else {
                    if ($targetRole !== 'operator' || count($myOrgs) !== 1 || $myOrgs[0]['organization_type'] !== 'cooperative') throw new RuntimeException('You can create operator accounts only for your cooperative.');
                    $orgType = 'cooperative'; $memberRole = 'operator';
                }

                $pdo->beginTransaction();
                $stmt = $pdo->prepare('INSERT INTO users (username,password_hash,full_name,email,role) VALUES (?,?,?,?,?)');
                $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullName, $email, $targetRole]);
                $newUserId = (int)$pdo->lastInsertId();

                if ($user['role'] === 'admin') {
                    $stmt = $pdo->prepare('INSERT INTO organizations (organization_name,organization_type,created_by) VALUES (?,?,?)');
                    $stmt->execute([$organizationName, $orgType, (int)$user['user_id']]);
                    $organizationId = (int)$pdo->lastInsertId();
                } else {
                    $organizationId = (int)$myOrgs[0]['organization_id'];
                }

                $stmt = $pdo->prepare('INSERT INTO organization_members (organization_id,user_id,membership_role) VALUES (?,?,?)');
                $stmt->execute([$organizationId, $newUserId, $memberRole]);
                $pdo->commit();
                $message = ucfirst(str_replace('_',' ',$targetRole)) . ' account created successfully.';
            } elseif ($action === 'create_device') {
                $organizationId = filter_var($_POST['organization_id'] ?? null, FILTER_VALIDATE_INT);
                $deviceUid = trim($_POST['device_uid'] ?? '');
                $deviceName = trim($_POST['device_name'] ?? '');
                if (!$organizationId || $deviceUid === '' || $deviceName === '') throw new RuntimeException('Complete all dryer details.');
                if (!preg_match('/^[A-Za-z0-9_-]{3,80}$/', $deviceUid)) throw new RuntimeException('Device ID must be 3–80 letters, numbers, dashes, or underscores.');
                $org = null;
                foreach ($myOrgs as $o) if ((int)$o['organization_id'] === (int)$organizationId) $org = $o;
                if ($user['role'] !== 'admin' && !$org) throw new RuntimeException('You cannot register a dryer for another organization.');
                if ($user['role'] === 'admin' && !$org) {
                    $check = $pdo->prepare('SELECT organization_id,organization_name FROM organizations WHERE organization_id=? AND is_active=1');
                    $check->execute([$organizationId]); $org = $check->fetch();
                    if (!$org) throw new RuntimeException('Organization not found.');
                }
                $rawKey = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('INSERT INTO devices (organization_id,device_uid,device_name,api_key_hash) VALUES (?,?,?,?)');
                $stmt->execute([$organizationId, $deviceUid, $deviceName, hash('sha256', $rawKey)]);
                $deviceId = (int)$pdo->lastInsertId();
                $stmt = $pdo->prepare("INSERT INTO device_status (device_id,fan_status,fan_mode,roof_status,roof_mode,mixing_status) VALUES (?,'UNKNOWN','AUTO','UNKNOWN','AUTO','UNKNOWN')");
                $stmt->execute([$deviceId]);
                $pdo->commit();
                $newApiKey = $rawKey;
                $message = 'Dryer registered. Copy its API key now; it will not be displayed again.';
            } else {
                throw new RuntimeException('Unknown action.');
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($e instanceof PDOException && (string)$e->getCode() === '23000') $error = 'That username, email, or device ID is already registered.';
            else $error = $e instanceof RuntimeException ? $e->getMessage() : 'Unable to complete the request. Check the server error log.';
            if (!($e instanceof RuntimeException) && !($e instanceof PDOException)) error_log('Account management: '.$e->getMessage());
            elseif ($e instanceof PDOException) error_log('Account management DB: '.$e->getMessage());
        }
        $myOrgStmt->execute([(int)$user['user_id']]); $myOrgs = $myOrgStmt->fetchAll();
    }
}
$allOrgs = $user['role'] === 'admin' ? $pdo->query('SELECT organization_id,organization_name,organization_type FROM organizations WHERE is_active=1 ORDER BY organization_name')->fetchAll() : $myOrgs;
$token = csrf_token();
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Account & Dryer Management</title><style>
*{box-sizing:border-box}body{font-family:Arial,sans-serif;background:#f1f5f2;color:#203329;margin:0;padding:28px}.wrap{max-width:1050px;margin:auto}.head{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}.panel{background:#fff;border:1px solid #dce5df;border-radius:12px;padding:22px;margin:18px 0}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px}label{display:block;font-weight:600;margin:12px 0 6px}input,select{width:100%;padding:11px;border:1px solid #cbd6cf;border-radius:7px}button,.link{display:inline-block;background:#287a43;color:#fff;padding:11px 16px;border:0;border-radius:7px;text-decoration:none;cursor:pointer;margin-top:15px}.muted{color:#66756d;font-size:14px}.success{background:#e5f5e9;color:#176b35;padding:12px;border-radius:7px}.error{background:#ffe8e8;color:#a21d17;padding:12px;border-radius:7px}.key{word-break:break-all;background:#f4f6f5;padding:12px;border:1px dashed #78877e;border-radius:7px;font-family:monospace}
</style></head><body><main class="wrap"><div class="head"><div><h1>Account & Dryer Management</h1><p class="muted">Signed in as <?=h($user['full_name'])?> (<?=h($user['role'])?>)</p></div><div><a class="link" href="dashboard.php">Back to dashboard</a><?php if($user['role']==='admin'): ?> <a class="link" href="user-management.php">Manage users</a><?php endif; ?></div></div>
<?php if($message): ?><p class="success"><?=h($message)?></p><?php endif; ?><?php if($error): ?><p class="error"><?=h($error)?></p><?php endif; ?>
<?php if($newApiKey): ?><section class="panel"><h2>New dryer API key</h2><p>Copy this key and configure it in the ESP32 firmware. This is the only time it will be shown.</p><div class="key" id="newKey"><?=h($newApiKey)?></div><button type="button" onclick="navigator.clipboard.writeText(document.getElementById('newKey').textContent)">Copy API key</button></section><?php endif; ?>
<div class="grid"><section class="panel"><h2>Create account</h2><p class="muted"><?php if($user['role']==='admin'): ?>Create an individual farmer or a cooperative administrator.<?php else: ?>Create a personal operator login for your cooperative.<?php endif; ?></p><form method="post"><input type="hidden" name="csrf_token" value="<?=h($token)?>"><input type="hidden" name="action" value="create_account">
<label>Account role</label><select name="new_role" required><?php if($user['role']==='admin'): ?><option value="farmer">Farmer</option><option value="cooperative_admin">Cooperative Admin</option><?php else: ?><option value="operator">Operator</option><?php endif; ?></select>
<label>Full name</label><input name="full_name" required><label>Username</label><input name="username" required minlength="3" maxlength="50"><label>Email (optional)</label><input name="email" type="email"><label>Temporary password (minimum 10 characters)</label><input name="password" type="password" required minlength="10">
<?php if($user['role']==='admin'): ?><label>Farmer / Cooperative name</label><input name="organization_name" required placeholder="e.g. Juan Dela Cruz Farm or ABC Cooperative"><?php else: ?><input type="hidden" name="organization_name" value="Operator"><?php endif; ?><button type="submit">Create account</button></form></section>
<section class="panel"><h2>Register a rice dryer</h2><p class="muted">Each dryer receives a unique device ID and API key.</p><form method="post"><input type="hidden" name="csrf_token" value="<?=h($token)?>"><input type="hidden" name="action" value="create_device"><label>Organization</label><select name="organization_id" required><option value="">Select organization</option><?php foreach($allOrgs as $o): ?><option value="<?=h($o['organization_id'])?>"><?=h($o['organization_name'])?> (<?=h($o['organization_type'])?>)</option><?php endforeach; ?></select><label>Device ID</label><input name="device_uid" required placeholder="RGD-DEVICE-001"><label>Dryer name</label><input name="device_name" required placeholder="Main Rice Dryer"><button type="submit">Register dryer</button></form></section></div>
<section class="panel"><h2>Organizations you can access</h2><?php if(!$allOrgs): ?><p class="muted">No organizations are assigned to this account yet.</p><?php else: ?><ul><?php foreach($allOrgs as $o): ?><li><?=h($o['organization_name'])?> — <?=h($o['organization_type'])?></li><?php endforeach; ?></ul><?php endif; ?></section></main></body></html>
