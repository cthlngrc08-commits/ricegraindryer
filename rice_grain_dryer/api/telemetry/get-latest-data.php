<?php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../config/device-auth.php';
if ($_SERVER['REQUEST_METHOD']!=='GET') { http_response_code(405); echo json_encode(['success'=>false,'message'=>'GET method required.']); exit; }
try { $pdo=(new Database())->connect(); $device=authenticate_device($pdo); $stmt=$pdo->prepare('SELECT reading_id,temperature_c AS temperature,rice_moisture_percent AS rice_moisture,light_level,rain_value,rain_detected,weather_condition,recorded_at FROM sensor_readings WHERE device_id=? ORDER BY reading_id DESC LIMIT 1'); $stmt->execute([(int)$device['device_id']]); echo json_encode(['success'=>true,'data'=>$stmt->fetch()?:null]); }
catch(Throwable $e) { error_log('Get latest telemetry: '.$e->getMessage()); http_response_code(500); echo json_encode(['success'=>false,'message'=>'Failed to retrieve sensor readings.']); }
