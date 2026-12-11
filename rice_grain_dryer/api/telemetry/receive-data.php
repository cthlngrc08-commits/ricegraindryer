<?php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../config/device-auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['success'=>false,'message'=>'POST method required.']); exit; }
$data=json_decode(file_get_contents('php://input'),true);
if (!is_array($data)) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Invalid JSON data.']); exit; }
foreach (['temperature','rice_moisture','light_level','rain_detected','weather_condition'] as $field) {
    if (!array_key_exists($field,$data)) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Missing field: '.$field]); exit; }
}
if (!is_numeric($data['temperature']) || !is_numeric($data['rice_moisture']) || !is_numeric($data['light_level'])) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Sensor values must be numeric.']); exit; }
$rain=$data['rain_detected'];
if (is_bool($rain)) $rain=$rain?1:0; elseif ($rain==='true') $rain=1; elseif ($rain==='false') $rain=0;
if (!in_array((string)$rain,['0','1'],true)) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'rain_detected must be 0 or 1.']); exit; }
$weather=strtoupper(trim((string)$data['weather_condition']));
$weatherMap=['SUNNY'=>'SUNNY','CLOUDY'=>'CLOUDY','DARK'=>'DARK','RAIN'=>'RAIN','RAINY'=>'RAIN','RAINING'=>'RAIN','UNKNOWN'=>'UNKNOWN'];
if (!isset($weatherMap[$weather])) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Invalid weather condition.']); exit; }
try {
    $pdo=(new Database())->connect(); $device=authenticate_device($pdo);
    $stmt=$pdo->prepare('INSERT INTO sensor_readings (device_id,temperature_c,rice_moisture_percent,light_level,rain_value,rain_detected,weather_condition) VALUES (?,?,?,?,?,?,?)');
    $stmt->execute([(int)$device['device_id'],(float)$data['temperature'],(float)$data['rice_moisture'],(int)$data['light_level'],isset($data['rain_value'])?(int)$data['rain_value']:null,(int)$rain,$weatherMap[$weather]]);
    echo json_encode(['success'=>true,'message'=>'Sensor readings saved.','reading_id'=>(int)$pdo->lastInsertId(),'device_uid'=>$device['device_uid']]);
} catch(Throwable $e) { error_log('Telemetry receive: '.$e->getMessage()); http_response_code(500); echo json_encode(['success'=>false,'message'=>'Failed to save sensor readings.']); }
