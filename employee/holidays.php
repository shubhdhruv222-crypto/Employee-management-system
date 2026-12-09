<?php
require __DIR__.'/../includes/leave-balance-functions.php';
$user=require_roles(['employee','hr']);
$year=filter_var($_GET['year']??date('Y'),FILTER_VALIDATE_INT,['options'=>['min_range'=>2000,'max_range'=>2200]]);$year=$year?: (int)date('Y');
$month=filter_var($_GET['month']??date('n'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>12]]);$month=$month?: (int)date('n');
ensure_public_holidays($year);
$holidayRows=query_rows('SELECT holiday_date,name,holiday_type FROM public_holidays WHERE holiday_date>=? AND holiday_date<? ORDER BY holiday_date',[sprintf('%04d-01-01',$year),sprintf('%04d-01-01',$year+1)]);
$calendarYear=$year;$calendarMonth=$month;
page_start('Company Holidays',$user);
?><section class="card"><div class="calendar-heading"><div><h2 class="card-title">Company holidays · <?=h($year)?></h2><p>View the holidays added by your company.</p></div><form method="get" class="actions"><label for="year">Year</label><select id="year" name="year" class="form-control" onchange="this.form.submit()"><?php foreach(range((int)date('Y')-1,(int)date('Y')+2) as $option):?><option value="<?=$option?>" <?=$option===$year?'selected':''?>><?=$option?></option><?php endforeach;?></select><input type="hidden" name="month" value="<?=$month?>"></form></div></section>
<?php require __DIR__.'/../includes/holiday-calendar.php';?>
<?php page_end();
