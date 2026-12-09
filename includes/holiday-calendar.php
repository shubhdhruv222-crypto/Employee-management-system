<?php
$calendarDate=DateTimeImmutable::createFromFormat('!Y-n-j',$calendarYear.'-'.$calendarMonth.'-1')?:new DateTimeImmutable('first day of this month');
$calendarYear=(int)$calendarDate->format('Y');$calendarMonth=(int)$calendarDate->format('n');
$holidayByDate=[];foreach($holidayRows as $holiday)$holidayByDate[$holiday['holiday_date']]=$holiday;
$calendarStart=(int)$calendarDate->format('N')-1;$calendarDays=(int)$calendarDate->format('t');
$previousMonth=$calendarDate->modify('-1 month');$nextMonth=$calendarDate->modify('+1 month');
?>
<section class="card holiday-calendar">
    <div class="calendar-heading"><h2><?=h($calendarDate->format('F Y'))?></h2><div class="actions"><a class="btn btn-secondary" href="?year=<?=$previousMonth->format('Y')?>&amp;month=<?=$previousMonth->format('n')?>">Previous</a><a class="btn btn-secondary" href="?year=<?=$nextMonth->format('Y')?>&amp;month=<?=$nextMonth->format('n')?>">Next</a></div></div>
    <div class="calendar-grid" role="grid" aria-label="Holiday calendar for <?=h($calendarDate->format('F Y'))?>">
        <?php foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $weekday):?><div class="calendar-weekday" role="columnheader"><?=h($weekday)?></div><?php endforeach;?>
        <?php for($blank=0;$blank<$calendarStart;$blank++):?><div class="calendar-day calendar-empty" aria-hidden="true"></div><?php endfor;?>
        <?php for($day=1;$day<=$calendarDays;$day++):$date=$calendarDate->setDate($calendarYear,$calendarMonth,$day)->format('Y-m-d');$holiday=$holidayByDate[$date]??null;$typeLabel=$holiday&&$holiday['holiday_type']==='Mixed'?'Combined':($holiday['holiday_type']??'');?><div class="calendar-day<?=$holiday?' has-holiday':''?>" role="gridcell"><span class="calendar-date"><?=$day?></span><?php if($holiday):?><span class="calendar-holiday"><?=h($holiday['name'])?></span><span class="calendar-category"><?=h($typeLabel)?></span><?php endif;?></div><?php endfor;?>
    </div>
</section>
