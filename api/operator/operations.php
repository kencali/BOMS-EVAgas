<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth_check.php';
require_once __DIR__ . '/../helpers/operations_audit.php';

setJsonHeaders();
$user = requireAuth(BOMS_ROLE_BRANCH_OPERATOR);
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'status';
function operatorTableExists(PDO $db, string $table): bool { $stmt=$db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?'); $stmt->execute([$table]); return (bool)$stmt->fetchColumn(); }
function operatorBody(): array { return json_decode(file_get_contents('php://input'), true) ?: []; }
function branchPoint(PDO $db, int $branchId): array { $stmt=$db->prepare('SELECT location_name,latitude,longitude FROM branch_locations WHERE branch_id=?'); $stmt->execute([$branchId]); $point=$stmt->fetch(); if(!$point) sendError('This branch does not have a verified attendance location yet.',503); return $point; }
function metersBetween(float $latA,float $lonA,float $latB,float $lonB): float { $earth=6371000;$lat=deg2rad($latB-$latA);$lon=deg2rad($lonB-$lonA);$a=sin($lat/2)**2+cos(deg2rad($latA))*cos(deg2rad($latB))*sin($lon/2)**2;return $earth*2*atan2(sqrt($a),sqrt(1-$a)); }
function operatorName(PDO $db, array $user): string { $stmt=$db->prepare('SELECT full_name FROM users WHERE id=?');$stmt->execute([(int)$user['user_id']]);return (string)$stmt->fetchColumn(); }
function operatorEmployee(PDO $db,array $user): array { $name=operatorName($db,$user);$stmt=$db->prepare("SELECT id,daily_rate FROM employees WHERE branch_id=? AND full_name=? AND position='Branch Operator' AND status='Active' LIMIT 1");$stmt->execute([(int)$user['branch_id'],$name]);$employee=$stmt->fetch();if(!$employee)sendError('Your Branch Operator payroll profile is missing. Ask the Super Admin to synchronize it.',503);return $employee; }

if($method==='GET'&&$action==='status'){
    if(!operatorTableExists($db,'operator_attendance'))sendError('Attendance setup is incomplete. Apply database/migrations/20261211_operator_attendance.sql.',503);
    $today=date('Y-m-d');$attendance=$db->prepare('SELECT checked_in_at,distance_meters,accuracy_meters FROM operator_attendance WHERE operator_user_id=? AND attendance_date=?');$attendance->execute([(int)$user['user_id'],$today]);$payroll=$db->prepare("SELECT p.id,p.net_pay,p.status FROM payroll p JOIN employees e ON e.id=p.employee_id WHERE p.branch_id=? AND e.full_name=? AND p.period_start=? AND p.period_end=? LIMIT 1");$payroll->execute([(int)$user['branch_id'],operatorName($db,$user),$today,$today]);sendSuccess(['today'=>$today,'attendance'=>$attendance->fetch()?:null,'payroll'=>$payroll->fetch()?:null,'branch'=>branchPoint($db,(int)$user['branch_id'])]);
}
if($method==='POST'&&$action==='attendance'){
    if(!operatorTableExists($db,'operator_attendance'))sendError('Attendance setup is incomplete. Apply database/migrations/20261211_operator_attendance.sql.',503);
    $body=operatorBody();$lat=filter_var($body['latitude']??null,FILTER_VALIDATE_FLOAT);$lon=filter_var($body['longitude']??null,FILTER_VALIDATE_FLOAT);$accuracy=filter_var($body['accuracy_meters']??null,FILTER_VALIDATE_FLOAT);if($lat===false||$lon===false||$lat < -90||$lat>90||$lon < -180||$lon>180)sendError('A valid device location is required.',422);if($accuracy!==false&&($accuracy<0||$accuracy>100))sendError('Location accuracy is too low. Move outside or enable precise location, then try again.',422);
    $branchId=(int)$user['branch_id'];$point=branchPoint($db,$branchId);$distance=metersBetween((float)$lat,(float)$lon,(float)$point['latitude'],(float)$point['longitude']);if($distance>250)sendError('You must be within 250 meters of the assigned branch to check in.',403);$stmt=$db->prepare('INSERT INTO operator_attendance (operator_user_id,branch_id,attendance_date,latitude,longitude,accuracy_meters,distance_meters) VALUES (?, ?, CURDATE(), ?, ?, ?, ?)');try{$stmt->execute([(int)$user['user_id'],$branchId,$lat,$lon,$accuracy===false?null:$accuracy,round($distance,2)]);}catch(PDOException $error){sendError('Attendance was already recorded for today.',409);}recordOperationsActivity($db,(int)$user['user_id'],$branchId,'Attendance','checked_in','attendance',(int)$db->lastInsertId(),['distance_meters'=>round($distance,2),'accuracy_meters'=>$accuracy===false?null:$accuracy]);sendSuccess(['checked_in'=>true,'distance_meters'=>round($distance,2),'location_name'=>$point['location_name']],201);
}
if($method==='POST'&&$action==='record_daily_payroll'){
    if(!operatorTableExists($db,'operator_attendance'))sendError('Attendance setup is incomplete. Apply database/migrations/20261211_operator_attendance.sql.',503);$today=date('Y-m-d');$branchId=(int)$user['branch_id'];$attendance=$db->prepare('SELECT id FROM operator_attendance WHERE operator_user_id=? AND branch_id=? AND attendance_date=?');$attendance->execute([(int)$user['user_id'],$branchId,$today]);if(!$attendance->fetch())sendError('Check in at your assigned branch before recording today’s payroll.',403);$employee=operatorEmployee($db,$user);$rate=(float)$employee['daily_rate'];$check=$db->prepare('SELECT id FROM payroll WHERE employee_id=? AND period_start=? AND period_end=?');$check->execute([(int)$employee['id'],$today,$today]);if($check->fetch())sendError('Today’s payroll record already exists.',409);$stmt=$db->prepare("INSERT INTO payroll (branch_id,employee_id,period_start,period_end,days_worked,daily_rate,gross_pay,deductions,net_pay,status,created_by) VALUES (?,?,?,?,1,?,?,0,?,'Draft',?)");$stmt->execute([$branchId,(int)$employee['id'],$today,$today,$rate,$rate,$rate,(int)$user['user_id']]);$id=(int)$db->lastInsertId();recordOperationsActivity($db,(int)$user['user_id'],$branchId,'Payroll','daily_recorded','payroll',$id,['attendance_date'=>$today,'daily_rate'=>$rate]);sendSuccess(['recorded'=>true,'id'=>$id,'daily_rate'=>$rate],201);
}
sendError('Method not allowed.',405);
