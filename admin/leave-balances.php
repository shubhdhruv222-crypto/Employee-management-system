<?php
require __DIR__.'/../includes/leave-balance-functions.php';
$user=require_roles(['admin','hr']);$error='';
$year=filter_var($_GET['year']??$_POST['year']??date('Y'),FILTER_VALIDATE_INT,['options'=>['min_range'=>2000,'max_range'=>2200]]);$year=$year?: (int)date('Y');
ensure_leave_year($year);
$employees=$user['role']==='hr'
    ? query_rows("SELECT id,employee_code,full_name,gender,role FROM users WHERE role IN ('employee','hr') AND id<>? ORDER BY full_name",[(int)$user['id']])
    : query_rows("SELECT id,employee_code,full_name,gender,role FROM users WHERE role IN ('employee','hr') ORDER BY full_name");
$selectedId=filter_var($_GET['employee_id']??$_POST['employee_id']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);$selectedId=$selectedId?:0;
$selected=null;foreach($employees as $person)if((int)$person['id']===$selectedId&&($user['role']==='admin'||(int)$person['id']!==(int)$user['id'])){$selected=$person;break;}
if(!$selected)$selectedId=0;

if(post()){
    check_csrf();
    try{
        if(!$selected)throw new InvalidArgumentException('Select an employee first.');
        $action=choice('action',['save_balances']);
        $balances=is_array($_POST['balances']??null)?$_POST['balances']:[];
        $types=['Casual','Sick','Earned','Paternity','Maternity'];
        if($selected['gender']==='Female')$types=array_values(array_diff($types,['Paternity']));
        elseif($selected['gender']==='Male')$types=array_values(array_diff($types,['Maternity']));
        foreach($types as $type){
            $row=is_array($balances[$type]??null)?$balances[$type]:[];
            $entitlement=is_string($row['entitlement']??null)?trim($row['entitlement']):'';
            $opening=is_string($row['opening']??null)?trim($row['opening']):'';
            if(!preg_match('/^\d{1,3}(?:\.5)?$/D',$entitlement)||(float)$entitlement>366)throw new InvalidArgumentException('Enter allowed leave days from 0 to 366.');
            if(!preg_match('/^\d{1,2}(?:\.5)?$/D',$opening)||(float)$opening>63)throw new InvalidArgumentException('Carry-forward cannot exceed 63 days.');
            $prior=0;
            if($type==='Earned'){
                $raw=is_string($row['prior_workdays']??null)?trim($row['prior_workdays']):'';
                if(!preg_match('/^\d{1,3}(?:\.5)?$/D',$raw)||(float)$raw>366)throw new InvalidArgumentException('Enter prior-year workdays from 0 to 366.');
                $prior=(float)$raw;
            }
            execute_sql('UPDATE leave_balances SET opening_days=?,accrued_days=?,prior_workdays=?,updated_by=? WHERE employee_id=? AND leave_year=? AND leave_type=?',[(float)$opening,(float)$entitlement,$prior,$user['id'],$selectedId,$year,$type]);
        }
        flash('Leave balances saved for '.$selected['full_name'].'.');redirect('admin/leave-balances.php?year='.$year.'&employee_id='.$selectedId);
    }catch(InvalidArgumentException $e){$error=$e->getMessage();}
}

$policies=query_rows('SELECT * FROM leave_policies WHERE leave_year=? ORDER BY FIELD(leave_type,\'Casual\',\'Sick\',\'Earned\',\'Paternity\',\'Maternity\')',[$year]);
$balances=[];
if($selected){
    foreach($policies as $policy){$type=$policy['leave_type'];if($type==='Paternity'&&$selected['gender']==='Female')continue;if($type==='Maternity'&&$selected['gender']==='Male')continue;$balances[$type]=leave_balance((int)$selectedId,$year,$type);}
}
page_start('Leave Balances',$user);error_notice($error);
?><section class="card"><h2 class="card-title">Company leave settings · <?=h($year)?></h2><form method="get" class="actions"><label for="year">Year</label><select id="year" name="year" class="form-control" onchange="this.form.submit()"><?php foreach(range((int)date('Y')-1,(int)date('Y')+2) as $option):?><option value="<?=$option?>" <?=$option===$year?'selected':''?>><?=$option?></option><?php endforeach;?></select></form><div class="table-container"><table class="table"><thead><tr><th>Leave type</th><th>Company days</th></tr></thead><tbody><?php foreach($policies as $policy):?><tr><td><?=h($policy['leave_type'])?></td><td><?=number_format((float)$policy['entitlement_days'],1)?></td></tr><?php endforeach;?></tbody></table></div></section>
<section class="card"><h2 class="card-title">Edit employee leave</h2><form method="get" class="form-grid"><input type="hidden" name="year" value="<?=$year?>"><div class="form-group"><label for="employee_id">Select employee</label><select class="form-control" id="employee_id" name="employee_id" required><option value="">Choose employee</option><?php foreach($employees as $person):?><option value="<?=(int)$person['id']?>" <?=(int)$person['id']===$selectedId?'selected':''?>><?=h($person['employee_code'].' — '.$person['full_name'].($person['role']==='hr'?' (HR)':''))?></option><?php endforeach;?></select></div><div class="form-group"><label>&nbsp;</label><button class="btn btn-primary">Load leave</button></div></form>
<?php if(!$selected):?><p>Select an employee to view or adjust their leave.</p><?php else:?><p><?=h($selected['employee_code'].' — '.$selected['full_name'])?> · <?=h($year)?></p><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="save_balances"><input type="hidden" name="year" value="<?=$year?>"><input type="hidden" name="employee_id" value="<?=$selectedId?>"><div class="table-container"><table class="table"><thead><tr><th>Leave</th><th>Allowed days</th><th>Carry-forward</th><?php if(isset($balances['Earned'])):?><th>Prior-year workdays</th><?php endif;?></tr></thead><tbody><?php foreach($balances as $type=>$balance):?><tr><td><?=h($type)?></td><td><input class="form-control" aria-label="<?=h($type)?> allowed days" name="balances[<?=h($type)?>][entitlement]" type="number" min="0" max="366" step="0.5" value="<?=h($balance['accrued_days'])?>"></td><td><input class="form-control" aria-label="<?=h($type)?> carry-forward" name="balances[<?=h($type)?>][opening]" type="number" min="0" max="63" step="0.5" value="<?=h($balance['opening_days'])?>"></td><?php if($type==='Earned'):?><td><input class="form-control" aria-label="Earned leave prior-year workdays" name="balances[Earned][prior_workdays]" type="number" min="0" max="366" step="0.5" value="<?=h($balance['prior_workdays'])?>"></td><?php elseif(isset($balances['Earned'])):?><td>—</td><?php endif;?></tr><?php endforeach;?></tbody></table></div><button class="btn btn-primary">Save leave</button></form><?php endif;?></section><?php page_end();
