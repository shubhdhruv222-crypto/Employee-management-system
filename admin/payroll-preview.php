<?php
require __DIR__.'/../includes/modules.php';
require_once __DIR__.'/../includes/payroll-functions.php';
$user=require_roles(['admin','hr']);
header('Content-Type: application/json; charset=utf-8');
try{$id=record_id($_GET['employee_id']??'');$month=is_string($_GET['month']??null)?$_GET['month']:'';$days=payroll_day_counts($id,$month);echo json_encode($days,JSON_THROW_ON_ERROR);}catch(Throwable $e){http_response_code(400);echo json_encode(['error'=>$e instanceof InvalidArgumentException?$e->getMessage():'Unable to calculate attendance preview.']);}
