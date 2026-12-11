<?php
require_once __DIR__ . '/database.php';
function authenticate_device(PDO $pdo): array {
    $key = trim($_SERVER['HTTP_X_API_KEY'] ?? '');
    if ($key === '') { http_response_code(401); echo json_encode(['success'=>false,'message'=>'Device API key required.']); exit; }
    $hash = hash('sha256', $key);
    $stmt = $pdo->prepare('SELECT device_id,device_uid,device_name FROM devices WHERE api_key_hash=? AND is_active=1 LIMIT 1');
    $stmt->execute([$hash]);
    $device = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$device) { http_response_code(401); echo json_encode(['success'=>false,'message'=>'Invalid device credentials.']); exit; }
    $touch = $pdo->prepare('UPDATE devices SET last_seen_at=NOW() WHERE device_id=?');
    $touch->execute([(int)$device['device_id']]);
    return $device;
}
