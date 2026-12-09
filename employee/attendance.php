<?php
require __DIR__.'/../includes/modules.php';
$user=require_roles(['employee','hr']); $error='';
$attendancePath=$user['role']==='hr'?'hr/my-attendance.php':'employee/attendance.php';
$today=(new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
if(post()) { check_csrf(); try {
    $action=choice('action',['check_in','break_start','break_end','check_out']); $now=(new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata')))->format('H:i:s');
    $pdo=db(); $pdo->beginTransaction();
    try {
        $q=$pdo->prepare('SELECT * FROM attendance WHERE employee_id=? AND attendance_date=? FOR UPDATE'); $q->execute([$user['id'],$today]); $row=$q->fetch();
        if($action==='check_in') {
            if($row && $row['check_in']) throw new InvalidArgumentException('You have already checked in today.');
            if($row && in_array($row['status'],['Absent','Week Off','Leave'],true)) throw new InvalidArgumentException('Your attendance status does not allow check-in. Contact HR.');
            if($row) { $q=$pdo->prepare('UPDATE attendance SET check_in=?,status=\'Present\' WHERE id=? AND check_in IS NULL'); $q->execute([$now,$row['id']]); }
            else { $q=$pdo->prepare("INSERT INTO attendance(employee_id,attendance_date,status,check_in) VALUES (?,?,'Present',?)"); $q->execute([$user['id'],$today,$now]); }
        } else {
            if(!$row || !$row['check_in']) throw new InvalidArgumentException('Check in before starting a break or checking out.');
            if($row['check_out']) throw new InvalidArgumentException('Your workday is already checked out.');
            if($action==='break_start') { if($row['break_start']) throw new InvalidArgumentException('Break has already started today.'); $q=$pdo->prepare('UPDATE attendance SET break_start=? WHERE id=? AND break_start IS NULL'); $q->execute([$now,$row['id']]); }
            if($action==='break_end') { if(!$row['break_start'] || $row['break_end']) throw new InvalidArgumentException('Start a break before ending it.'); if($now<substr($row['break_start'],0,8)) throw new InvalidArgumentException('Break end must follow break start.'); $q=$pdo->prepare('UPDATE attendance SET break_end=? WHERE id=? AND break_end IS NULL'); $q->execute([$now,$row['id']]); }
            if($action==='check_out') { if($row['break_start'] && !$row['break_end']) throw new InvalidArgumentException('End your break before checking out.'); if($now<substr($row['check_in'],0,8)) throw new InvalidArgumentException('Check-out must follow check-in.'); $q=$pdo->prepare('UPDATE attendance SET check_out=? WHERE id=? AND check_out IS NULL'); $q->execute([$now,$row['id']]); }
        }
        $pdo->commit();
    } catch(Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    flash('Attendance updated.'); redirect($attendancePath);
} catch(InvalidArgumentException|PDOException $e) { if($e instanceof PDOException && $e->getCode()!=='23000') throw $e; $error=$e instanceof PDOException?'Attendance could not be updated. Contact HR.':$e->getMessage(); } }
$q=db()->prepare('SELECT * FROM attendance WHERE employee_id=? AND attendance_date=?');$q->execute([$user['id'],$today]);$todayRow=$q->fetch();
page_start('My Attendance',$user);error_notice($error);
?><section class="card"><h2>Today · <?=h($today)?></h2><p>Check in when you start, record your break, then check out at the end of your workday.</p><div class="actions"><?php foreach(['check_in'=>'Check in','break_start'=>'Start break','break_end'=>'End break','check_out'=>'Check out'] as $action=>$label): $enabled=!$todayRow?($action==='check_in'):false; if($todayRow && !$todayRow['check_out']) { if($action==='check_in')$enabled=!$todayRow['check_in']&&!in_array($todayRow['status'],['Absent','Week Off','Leave'],true); if($action==='break_start')$enabled=(bool)$todayRow['check_in']&&!$todayRow['break_start']; if($action==='break_end')$enabled=(bool)$todayRow['break_start']&&!$todayRow['break_end']; if($action==='check_out')$enabled=(bool)$todayRow['check_in']&&(!$todayRow['break_start']||$todayRow['break_end']); } ?><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="<?=h($action)?>"><button class="btn <?=$action==='check_out'?'btn-secondary':'btn-primary'?>" <?=$enabled?'':'disabled'?>><?=h($label)?></button></form><?php endforeach;?></div><dl class="payslip-employee"><div><dt>Status</dt><dd><?=h($todayRow['status']??'Not checked in')?></dd></div><div><dt>Check-in</dt><dd><?=h($todayRow['check_in']??'—')?></dd></div><div><dt>Break</dt><dd><?=h(($todayRow['break_start']??'—').' → '.($todayRow['break_end']??'—'))?></dd></div><div><dt>Check-out</dt><dd><?=h($todayRow['check_out']??'—')?></dd></div></dl></section><?php require __DIR__.'/../includes/attendance-list.php';page_end();
