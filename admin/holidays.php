<?php
require __DIR__.'/../includes/leave-balance-functions.php';
$user=require_roles(['admin','hr']);$error='';
$year=filter_var($_GET['year']??$_POST['year']??date('Y'),FILTER_VALIDATE_INT,['options'=>['min_range'=>2000,'max_range'=>2200]]);$year=$year?: (int)date('Y');
$month=filter_var($_GET['month']??date('n'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>12]]);$month=$month?: (int)date('n');
ensure_public_holidays($year);
if(post()){
    check_csrf();
    try{
        $action=choice('action',['save','delete']);
        if($action==='delete'){$id=record_id($_POST['id']??'');execute_sql("DELETE FROM public_holidays WHERE id=? AND YEAR(holiday_date)=? AND holiday_type='Company'",[$id,$year]);flash('Company holiday removed.');redirect('admin/holidays.php?year='.$year.'&month='.$month);}
        $date=date_value('holiday_date');$name=text_value('name',120);
        if((int)substr($date,0,4)!==$year)throw new InvalidArgumentException('Holiday date must be in the selected year.');
        $fixed=[$year.'-01-26'=>'Republic Day',$year.'-08-15'=>'Independence Day',$year.'-10-02'=>'Gandhi Jayanti'];
        if(isset($fixed[$date]))throw new InvalidArgumentException('Those fixed dates are protected; choose another date.');
        $existing=query_rows('SELECT holiday_type FROM public_holidays WHERE holiday_date=?',[$date]);if($existing&&$existing[0]['holiday_type']!=='Company')throw new InvalidArgumentException('Government calendar entries are protected.');
        execute_sql("INSERT INTO public_holidays (holiday_date,name,holiday_type,created_by) VALUES (?,?,'Company',?) ON DUPLICATE KEY UPDATE name=VALUES(name),created_by=VALUES(created_by)",[$date,$name,$user['id']]);
        flash('Company holiday saved.');redirect('admin/holidays.php?year='.$year.'&month='.$month);
    }catch(InvalidArgumentException $e){$error=$e->getMessage();}
}
$holidayRows=query_rows('SELECT id,holiday_date,name,holiday_type FROM public_holidays WHERE holiday_date>=? AND holiday_date<? ORDER BY holiday_date',[sprintf('%04d-01-01',$year),sprintf('%04d-01-01',$year+1)]);
$counts=array_count_values(array_column($holidayRows,'holiday_type'));$calendarYear=$year;$calendarMonth=$month;
page_start('Holiday Calendar',$user);error_notice($error);
?><section class="card"><div class="calendar-heading"><div><h2 class="card-title">Company holiday calendar · <?=h($year)?></h2><p>Government <?=h($counts['Government']??0)?> · Optional <?=h($counts['Optional']??0)?> · Company <?=h($counts['Company']??0)?> · Tentative <?=h($counts['Tentative']??0)?> · Combined <?=h($counts['Mixed']??0)?></p></div><form method="get" class="actions"><label for="year">Calendar year</label><select id="year" name="year" class="form-control" onchange="this.form.submit()"><?php foreach(range((int)date('Y')-1,(int)date('Y')+2) as $option):?><option value="<?=$option?>" <?=$option===$year?'selected':''?>><?=$option?></option><?php endforeach;?></select><input type="hidden" name="month" value="<?=$month?>"></form></div></section>
<?php require __DIR__.'/../includes/holiday-calendar.php';?>
<section class="card"><h2 class="card-title">Add a company holiday</h2><form method="post"><?=csrf_field()?><input type="hidden" name="year" value="<?=$year?>"><input type="hidden" name="month" value="<?=$month?>"><input type="hidden" name="action" value="save"><div class="form-grid"><?php input_field('holiday_date','Date','', 'date');input_field('name','Holiday name');?></div><button class="btn btn-primary">Save Holiday</button></form></section>
<section class="card"><h2 class="card-title">Holiday list</h2><div class="table-container"><table class="table"><thead><tr><th>Date</th><th>Holiday</th><th>Type</th><th>Actions</th></tr></thead><tbody><?php foreach($holidayRows as $holiday):?><tr><td><?=h($holiday['holiday_date'])?></td><td><?=h($holiday['name'])?></td><td><?=h($holiday['holiday_type']==='Mixed'?'Combined':$holiday['holiday_type'])?></td><td><?php if($holiday['holiday_type']==='Company'):?><form method="post" data-confirm="Remove this company holiday?"><?=csrf_field()?><input type="hidden" name="year" value="<?=$year?>"><input type="hidden" name="month" value="<?=$month?>"><input type="hidden" name="id" value="<?=(int)$holiday['id']?>"><button class="btn btn-danger" name="action" value="delete">Delete</button></form><?php else:?>Protected<?php endif;?></td></tr><?php endforeach;if(!$holidayRows):?><tr><td colspan="4">No holidays scheduled for this year.</td></tr><?php endif;?></tbody></table></div></section><?php page_end();
