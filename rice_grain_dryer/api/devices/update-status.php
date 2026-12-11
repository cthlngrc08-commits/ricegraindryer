<?php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../config/device-auth.php';
if ($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405); echo json_encode(['success'=>false,'message'=>'POST method required.']); exit; }
$input=json_decode(file_get_contents('php://input'),true);
if (!is_array($input)) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Invalid JSON input.']); exit; }
$required=['fan_status','fan_mode','roof_status','roof_mode','mixing_status'];
foreach($required as $f) if(!isset($input[$f])) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Missing field: '.$f]); exit; }
$fan=strtoupper((string)$input['fan_status']); $fanMode=strtoupper((string)$input['fan_mode']); $roof=strtoupper((string)$input['roof_status']); $roofMode=strtoupper((string)$input['roof_mode']); $mix=strtoupper((string)$input['mixing_status']);
if(!in_array($fan,['ON','OFF','UNKNOWN'],true)||!in_array($fanMode,['AUTO','MANUAL'],true)||!in_array($roof,['OPEN','CLOSED','MOVING','UNKNOWN'],true)||!in_array($roofMode,['AUTO','MANUAL'],true)||!in_array($mix,['START','STOP','IDLE','RUNNING','STOPPED','UNKNOWN'],true)) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Invalid device status values.']); exit; }
$mix=($mix==='START'||$mix==='RUNNING')?'RUNNING':(($mix==='STOP'||$mix==='IDLE')?'STOPPED':'UNKNOWN');
try {
 $pdo=(new Database())->connect(); $device=authenticate_device($pdo); $id=(int)$device['device_id'];
 $stmt=$pdo->prepare('INSERT INTO device_status (device_id,fan_status,fan_mode,roof_status,roof_mode,mixing_status) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE fan_status=VALUES(fan_status),fan_mode=VALUES(fan_mode),roof_status=VALUES(roof_status),roof_mode=VALUES(roof_mode),mixing_status=VALUES(mixing_status),updated_at=CURRENT_TIMESTAMP');
 $stmt->execute([$id,$fan,$fanMode,$roof,$roofMode,$mix]);
 $ackMap = [
  ['FAN_STATUS', $fan], ['FAN_MODE', $fanMode], ['ROOF_STATUS', $roof], ['ROOF_MODE', $roofMode],
  ['MIXING_STATUS', $mix === 'RUNNING' ? 'START' : ($mix === 'STOPPED' ? 'STOP' : 'UNKNOWN')]
];
$ack=$pdo->prepare("UPDATE device_commands SET command_state='ACKNOWLEDGED',completed_at=NOW() WHERE device_id=? AND command_type=? AND command_value=? AND command_state IN ('PENDING','SENT')");
foreach ($ackMap as [$commandType,$commandValue]) $ack->execute([$id,$commandType,$commandValue]);
 echo json_encode(['success'=>true,'message'=>'Device status updated.','status'=>['fan_status'=>$fan,'fan_mode'=>$fanMode,'roof_status'=>$roof,'roof_mode'=>$roofMode,'mixing_status'=>$mix]]);
} catch(Throwable $e) { error_log('Update status: '.$e->getMessage()); http_response_code(500); echo json_encode(['success'=>false,'message'=>'Failed to update device status.']); }
