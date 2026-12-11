<?php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../config/device-auth.php';
if ($_SERVER['REQUEST_METHOD']!=='GET') { http_response_code(405); echo json_encode(['success'=>false,'message'=>'GET method required.']); exit; }
try {
    $pdo=(new Database())->connect(); $device=authenticate_device($pdo); $id=(int)$device['device_id'];
    $stmt=$pdo->prepare('SELECT fan_status,fan_mode,roof_status,roof_mode,mixing_status FROM device_status WHERE device_id=? LIMIT 1');
    $stmt->execute([$id]); $actual=$stmt->fetch() ?: ['fan_status'=>'OFF','fan_mode'=>'AUTO','roof_status'=>'CLOSED','roof_mode'=>'AUTO','mixing_status'=>'STOPPED'];
    $commands=['command_fan_status'=>$actual['fan_status']==='UNKNOWN'?'OFF':$actual['fan_status'],'command_fan_mode'=>$actual['fan_mode'],'command_roof_status'=>$actual['roof_status']==='UNKNOWN'?'CLOSED':$actual['roof_status'],'command_roof_mode'=>$actual['roof_mode'],'command_mixing_status'=>$actual['mixing_status']==='RUNNING'?'START':'STOP'];
    $stmt=$pdo->prepare("SELECT command_id,command_type,command_value FROM device_commands WHERE device_id=? AND command_state='PENDING' ORDER BY command_id ASC LIMIT 25");
    $stmt->execute([$id]); $pending=$stmt->fetchAll();
    foreach($pending as $cmd) {
        switch($cmd['command_type']) {
            case 'FAN_STATUS': $commands['command_fan_status']=$cmd['command_value']; break;
            case 'FAN_MODE': $commands['command_fan_mode']=$cmd['command_value']; break;
            case 'ROOF_STATUS': $commands['command_roof_status']=$cmd['command_value']; break;
            case 'ROOF_MODE': $commands['command_roof_mode']=$cmd['command_value']; break;
            case 'MIXING_STATUS': $commands['command_mixing_status']=$cmd['command_value']; break;
        }
    }
    if ($pending) {
        $ids=array_map('intval',array_column($pending,'command_id'));
        $marks=implode(',',array_fill(0,count($ids),'?'));
        $upd=$pdo->prepare("UPDATE device_commands SET command_state='SENT',sent_at=NOW() WHERE command_id IN ($marks) AND command_state='PENDING'");
        $upd->execute($ids);
    }
    echo json_encode(['success'=>true,'message'=>'Device commands retrieved.','commands'=>$commands]);
} catch(Throwable $e) { error_log('Get command: '.$e->getMessage()); http_response_code(500); echo json_encode(['success'=>false,'message'=>'Failed to retrieve commands.']); }
