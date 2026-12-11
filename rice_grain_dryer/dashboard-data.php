<?php
require_once __DIR__ . '/includes/auth.php';
header('Content-Type: application/json; charset=UTF-8');
$user = current_user();
if (!$user) json_response(false, 'Please sign in again.', 401);
try {
    $pdo = db();
    $permittedDevices = authorized_devices($pdo, $user);
    if (!$permittedDevices) {
        json_response(true, 'No rice dryer has been assigned to this account yet.', 200, ['data'=>['device'=>null,'sensors'=>null,'device_status'=>null,'online'=>false,'last_seen_at'=>null], 'devices'=>[]]);
    }
    $deviceId = $_GET['device_id'] ?? ($permittedDevices[0]['device_id'] ?? null);
    $device = require_authorized_device($pdo, $user, $deviceId);
    $stmt = $pdo->prepare("SELECT reading_id, temperature_c AS temperature, rice_moisture_percent AS rice_moisture, light_level, rain_value, rain_detected, weather_condition, recorded_at FROM sensor_readings WHERE device_id=? ORDER BY reading_id DESC LIMIT 1");
    $stmt->execute([(int)$device['device_id']]);
    $sensor = $stmt->fetch() ?: null;
    if ($sensor) {
        $sensor['rain_detected'] = $sensor['rain_detected'] === null ? null : (bool)$sensor['rain_detected'];
        $sensor['weather_condition'] = strtoupper((string)$sensor['weather_condition']);
    }
    $stmt = $pdo->prepare('SELECT fan_status,fan_mode,roof_status,roof_mode,mixing_status,updated_at FROM device_status WHERE device_id=? LIMIT 1');
    $stmt->execute([(int)$device['device_id']]);
    $status = $stmt->fetch() ?: null;
    $lastSeen = $pdo->prepare('SELECT last_seen_at FROM devices WHERE device_id=?');
    $lastSeen->execute([(int)$device['device_id']]);
    $seen = $lastSeen->fetchColumn();
    $online = $seen ? (time() - strtotime($seen) <= 30) : false;
    json_response(true, 'Dashboard data retrieved.', 200, ['data'=>[
        'device'=>$device,
        'sensors'=>$sensor,
        'device_status'=>$status,
        'online'=>$online,
        'last_seen_at'=>$seen
    ], 'devices'=>$permittedDevices]);
} catch (InvalidArgumentException $e) { json_response(false,$e->getMessage(),400); }
catch (RuntimeException $e) { json_response(false,$e->getMessage(),403); }
catch (Throwable $e) { error_log('Dashboard data: '.$e->getMessage()); json_response(false,'Unable to retrieve dashboard data.',500); }
