<?php
require __DIR__.'/../includes/leave-balance-functions.php';
$user=require_roles(['employee','hr']);$selfPath=$user['role']==='hr'?'hr/my-leave.php':'employee/leave.php';$error='';$edit=[];
$leaveYear=(int)date('Y');ensure_leave_year($leaveYear);ensure_public_holidays($leaveYear);
$leaveTypes=['Casual'=>'Casual Leave (7 days)','Sick'=>'Medical Leave (7 days)','Earned'=>'Earned / Privilege Leave'];
if(($user['gender']??'Prefer not to say')==='Female')$leaveTypes['Maternity']='Maternity Leave (subject to eligibility)';
elseif(($user['gender']??'Prefer not to say')==='Male')$leaveTypes['Paternity']='Paternity Leave (company policy)';
else{$leaveTypes['Maternity']='Maternity Leave (subject to eligibility)';$leaveTypes['Paternity']='Paternity Leave (company policy)';}
if(isset($_GET['edit'])){$edit=query_rows("SELECT * FROM leave_requests WHERE id=? AND employee_id=? AND status='Pending'",[record_id($_GET['edit']),$user['id']])[0]??null;if(!$edit)missing();}
if($edit&&!isset($leaveTypes[$edit['leave_type']]))$leaveTypes[$edit['leave_type']]=$edit['leave_type'].' (existing request)';
if(post()){
    check_csrf();
    try{
        $id=empty($_POST['id'])?null:record_id($_POST['id']);$action=$_POST['action']??'';db()->beginTransaction();
        if($id&&!query_rows("SELECT id FROM leave_requests WHERE id=? AND employee_id=? AND status='Pending' FOR UPDATE",[$id,$user['id']])){db()->rollBack();missing();}
        if($action==='delete'){
            if(!$id)throw new InvalidArgumentException('Choose a leave request.');
            execute_sql("DELETE FROM leave_requests WHERE id=? AND employee_id=? AND status='Pending'",[$id,$user['id']]);
        }elseif($action==='save'){
            $type=choice('leave_type',array_keys($leaveTypes));$start=date_value('start_date');$end=date_value('end_date');$reason=text_value('reason',2000);
            if($end<$start)throw new InvalidArgumentException('End date must be on or after start date.');
            if(substr($start,0,4)!==substr($end,0,4))throw new InvalidArgumentException('Submit separate leave requests for each calendar year.');
            $days=leave_day_count($start,$end,$type);
            if($days<=0)throw new InvalidArgumentException('The selected dates contain no scheduled working days.');
if(in_array($type,['Casual','Sick','Earned','Paternity','Maternity'],true)){
                $balance=leave_balance((int)$user['id'],(int)substr($start,0,4),$type);
                $used=leave_days_used((int)$user['id'],(int)substr($start,0,4),$type,true,$id);
                $available=max(0,(float)$balance['opening_days']+(float)$balance['accrued_days']-$used);
                if($days>$available)throw new InvalidArgumentException('This request exceeds the available '.$type.' leave balance of '.number_format($available,1).' day(s).');
            }
            $overlap=query_rows("SELECT id FROM leave_requests WHERE employee_id=? AND status IN ('Pending','Approved') AND start_date<=? AND end_date>=? AND id<>?",[$user['id'],$end,$start,$id??0]);
            if($overlap)throw new InvalidArgumentException('Dates overlap an existing pending or approved request.');
            if($id)execute_sql("UPDATE leave_requests SET leave_type=?,start_date=?,end_date=?,leave_days=?,reason=? WHERE id=? AND employee_id=? AND status='Pending'",[$type,$start,$end,$days,$reason,$id,$user['id']]);
            else execute_sql('INSERT INTO leave_requests (employee_id,leave_type,start_date,end_date,leave_days,reason) VALUES (?,?,?,?,?,?)',[$user['id'],$type,$start,$end,$days,$reason]);
        }else throw new InvalidArgumentException('Invalid action.');
        db()->commit();flash('Leave request saved.');redirect($selfPath);
    }catch(InvalidArgumentException $e){if(db()->inTransaction())db()->rollBack();$error=$e->getMessage();$edit=$_POST;}
}
page_start('My Leave',$user);error_notice($error);
$balanceTypes=['Casual','Sick','Earned','Paternity'];if(($user['gender']??'')!=='Male')$balanceTypes[]='Maternity';$balanceRows=[];foreach($balanceTypes as $type){if($type==='Paternity'&&($user['gender']??'')==='Female')continue;$b=leave_balance((int)$user['id'],$leaveYear,$type);$q=db()->prepare('SELECT entitlement_days,paid FROM leave_policies WHERE leave_year=? AND leave_type=?');$q->execute([$leaveYear,$type]);$policy=$q->fetch();$used=leave_days_used((int)$user['id'],$leaveYear,$type);$pending=leave_days_used((int)$user['id'],$leaveYear,$type,true)-$used;$total=(float)$b['opening_days']+(float)$b['accrued_days'];$balanceRows[]=['type'=>$type,'total'=>$total,'used'=>$used,'pending'=>$pending,'available'=>max(0,$total-$used-$pending),'paid'=>(int)($policy['paid']??1)];}

?><section class="card"><h2>My <?=h($leaveYear)?> Leave Balances</h2><div class="table-container"><table class="table"><thead><tr><th>Leave type</th><th>Entitlement + carry-forward</th><th>Approved</th><th>Pending</th><th>Available</th></tr></thead><tbody><?php foreach($balanceRows as $b):?><tr><td><?=h($b['type'])?><?=!$b['paid']?' (unpaid)':''?></td><td><?=number_format($b['total'],1)?></td><td><?=number_format($b['used'],1)?></td><td><?=number_format($b['pending'],1)?></td><td><strong><?=number_format($b['available'],1)?></strong></td></tr><?php endforeach;?></tbody></table></div></section>
<section class="card"><h2>Apply / Edit Leave</h2><form method="post"><?=csrf_field()?><input type="hidden" name="id" value="<?=h($edit['id']??'')?>"><div class="form-grid"><?php select_field('leave_type','Leave type',$leaveTypes,$edit['leave_type']??'Casual');input_field('start_date','Start date',$edit['start_date']??'','date');input_field('end_date','End date',$edit['end_date']??'','date');input_field('reason','Reason',$edit['reason']??'');?></div><div class="actions"><button class="btn btn-primary" name="action" value="save">Submit Request</button><a class="btn btn-secondary" href="<?=$selfPath?>">Cancel</a></div></form></section>
<section class="card"><h2>Company holidays</h2><a class="btn btn-primary" href="<?=h(url('employee/holidays.php'))?>">Open Holiday Calendar</a></section><?php require __DIR__.'/../includes/leave-list.php';page_end();
