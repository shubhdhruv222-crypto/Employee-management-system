<?php
require_once __DIR__.'/leave-balance-functions.php';

function payroll_day_counts(int $employeeId,string $month): array {
    if(!preg_match('/^(?:19|20|21)\d{2}-(?:0[1-9]|1[0-2])$/D',$month))throw new InvalidArgumentException('Choose a valid salary month.');
    $employee=query_rows("SELECT join_date FROM users WHERE id=? AND role IN ('employee','hr')",[$employeeId]);
    if(!$employee)throw new InvalidArgumentException('Choose an active employee or HR account.');
    $first=new DateTimeImmutable($month.'-01');$last=$first->modify('last day of this month');
    $joinDate=$employee[0]['join_date']?new DateTimeImmutable($employee[0]['join_date']):$first;
    $start=$joinDate>$first?$joinDate:$first;
    if($start>$last)return ['scheduled_days'=>0.0,'payable_days'=>0.0];
    ensure_public_holidays((int)$first->format('Y'));
    $holidayQuery=db()->prepare("SELECT holiday_date FROM public_holidays WHERE holiday_date BETWEEN ? AND ? AND holiday_type IN ('Government','Company','Mixed')");
    $holidayQuery->execute([$start->format('Y-m-d'),$last->format('Y-m-d')]);$holidays=array_fill_keys($holidayQuery->fetchAll(PDO::FETCH_COLUMN),true);
    $attendanceQuery=db()->prepare('SELECT attendance_date,status FROM attendance WHERE employee_id=? AND attendance_date BETWEEN ? AND ?');
    $attendanceQuery->execute([$employeeId,$start->format('Y-m-d'),$last->format('Y-m-d')]);$attendance=[];foreach($attendanceQuery->fetchAll() as $row)$attendance[$row['attendance_date']]=$row['status'];
    $leaveQuery=db()->prepare("SELECT start_date,end_date FROM leave_requests WHERE employee_id=? AND status='Approved' AND start_date<=? AND end_date>=?");
    $leaveQuery->execute([$employeeId,$last->format('Y-m-d'),$start->format('Y-m-d')]);$approved=[];
    foreach($leaveQuery->fetchAll() as $leave){$leaveStart=new DateTimeImmutable($leave['start_date']);$leaveEnd=new DateTimeImmutable($leave['end_date']);for($day=$leaveStart>$start?$leaveStart:$start;$day<=$last&&$day<=$leaveEnd;$day=$day->modify('+1 day'))$approved[$day->format('Y-m-d')]=true;}
    $scheduled=0.0;$payable=0.0;
    for($day=$start;$day<=$last;$day=$day->modify('+1 day')){
        $date=$day->format('Y-m-d');if((int)$day->format('N')===7||isset($holidays[$date])||($attendance[$date]??'')==='Week Off')continue;
        $scheduled+=1;
        if(isset($approved[$date])||($attendance[$date]??'')==='Leave'){$payable+=1;continue;}
        $payable+=match($attendance[$date]??'Absent'){'Present','Late'=>1.0,'Half Day'=>0.5,default=>0.0};
    }
    return ['scheduled_days'=>$scheduled,'payable_days'=>$payable];
}
