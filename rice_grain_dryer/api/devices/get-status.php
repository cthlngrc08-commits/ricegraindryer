<?php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../config/device-auth.php';
if ($_SERVER['REQUEST_METHOD']!=='GET') { http_response_code(405); echo json_encode(['success'=>false,'message'=>'GET method required.']); exit; }
try { $pdo=(new Database())->connect(); $device=authenticate_device($pdo); $stmt=$pdo->prepare('SELECT status_id,fan_status,fan_mode,roof_status,roof_mode,mixing_status,updated_at FROM device_status WHERE device_id=? LIMIT 1'); $stmt->execute([(int)$device['device_id']]); echo json_encode(['success'=>true,'data'=>$stmt->fetch()?:null]); }
catch(Throwable $e) { error_log('Get status: '.$e->getMessage()); http_response_code(500); echo json_encode(['success'=>false,'message'=>'Failed to retrieve device status.']); }
