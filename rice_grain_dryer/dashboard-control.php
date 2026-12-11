<?php
require_once __DIR__ . '/includes/auth.php';
header('Content-Type: application/json; charset=UTF-8');
$user = current_user();
if (!$user) json_response(false,'Please sign in again.',401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(false,'POST method required.',405);
if (!verify_csrf_request()) json_response(false,'Invalid security token. Refresh the dashboard.',403);
$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) json_response(false,'Invalid request.',400);
$device = strtoupper(trim((string)($input['device'] ?? '')));
$action = strtoupper(trim((string)($input['action'] ?? '')));
try {
    $pdo = db();
    $authorized = require_authorized_device($pdo,$user,$input['device_id'] ?? null);
    $deviceId = (int)$authorized['device_id'];
    $type = null; $value = null;
    if ($device === 'FAN') {
        if (in_array($action,['ON','OFF'],true)) { $type='FAN_STATUS'; $value=$action; }
        elseif ($action==='AUTO') { $type='FAN_MODE'; $value='AUTO'; }
        else json_response(false,'Invalid fan command.',400);
    } elseif ($device === 'ROOF') {
        if (in_array($action,['OPEN','CLOSED'],true)) {
            if ($action==='OPEN') {
                $stmt=$pdo->prepare('SELECT rain_detected FROM sensor_readings WHERE device_id=? ORDER BY reading_id DESC LIMIT 1');
                $stmt->execute([$deviceId]); $rain=$stmt->fetchColumn();
                if ((string)$rain==='1') json_response(false,'The roof cannot be opened while rain is detected.',409);
            }
            $type='ROOF_STATUS'; $value=$action;
        } elseif ($action==='AUTO') { $type='ROOF_MODE'; $value='AUTO'; }
        else json_response(false,'Invalid roof command.',400);
    } elseif ($device==='MIXER') {
        if (!in_array($action,['START','STOP'],true)) json_response(false,'Invalid mixer command.',400);
        $type='MIXING_STATUS'; $value=$action;
    } else json_response(false,'Unknown device.',400);

    $pdo->beginTransaction();
    $typesToQueue = [[$type, $value]];
    // Manual ON/OFF and OPEN/CLOSED actions must also switch the relevant
    // controller to MANUAL, matching the behavior of the previous firmware API.
    if ($device === 'FAN' && in_array($action, ['ON','OFF'], true)) $typesToQueue[] = ['FAN_MODE','MANUAL'];
    if ($device === 'ROOF' && in_array($action, ['OPEN','CLOSED'], true)) $typesToQueue[] = ['ROOF_MODE','MANUAL'];
    $commandIds = [];
    foreach ($typesToQueue as [$commandType, $commandValue]) {
        $cancel = $pdo->prepare("UPDATE device_commands SET command_state='CANCELLED' WHERE device_id=? AND command_type=? AND command_state IN ('PENDING','SENT')");
        $cancel->execute([$deviceId, $commandType]);
        $stmt=$pdo->prepare("INSERT INTO device_commands (device_id,created_by,command_type,command_value,command_state) VALUES (?,?,?,?,'PENDING')");
        $stmt->execute([$deviceId,(int)$user['user_id'],$commandType,$commandValue]);
        $commandIds[]=(int)$pdo->lastInsertId();
    }
    $pdo->commit();
    json_response(true,ucfirst(strtolower($device)).' command queued successfully.',200,['command_ids'=>$commandIds]);
} catch (InvalidArgumentException $e) { json_response(false,$e->getMessage(),400); }
catch (RuntimeException $e) { json_response(false,$e->getMessage(),403); }
catch (Throwable $e) { error_log('Dashboard control: '.$e->getMessage()); json_response(false,'Unable to queue the command.',500); }
