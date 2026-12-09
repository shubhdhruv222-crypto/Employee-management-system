<?php
require_once __DIR__.'/modules.php';
require_once __DIR__.'/holiday-data.php';

function ensure_leave_year(int $year): void {
    if ($year < 2000 || $year > 2200) throw new InvalidArgumentException('Choose a valid leave year.');
    $policy = db()->prepare('INSERT IGNORE INTO leave_policies (leave_year,leave_type,entitlement_days,carry_forward_limit,paid) VALUES (?,?,?,?,1)');
    foreach ([['Casual',7,0],['Sick',7,0],['Earned',0,63],['Paternity',5,0],['Maternity',0,0]] as [$type,$days,$carry]) $policy->execute([$year,$type,$days,$carry]);
    $policies=query_rows('SELECT * FROM leave_policies WHERE leave_year=? ORDER BY FIELD(leave_type,\'Casual\',\'Sick\',\'Earned\',\'Paternity\',\'Maternity\')',[$year]);
    $people=query_rows("SELECT id,gender FROM users WHERE role IN ('employee','hr')");
    $find=db()->prepare('SELECT employee_id FROM leave_balances WHERE employee_id=? AND leave_year=? AND leave_type=?');
    $insert=db()->prepare('INSERT IGNORE INTO leave_balances (employee_id,leave_year,leave_type,opening_days,accrued_days,prior_workdays) VALUES (?,?,?,?,?,0)');
    foreach($people as $person){
        foreach($policies as $rule){
            if($rule['leave_type']==='Paternity'&&$person['gender']==='Female')continue;
            if($rule['leave_type']==='Maternity'&&$person['gender']==='Male')continue;
            $find->execute([$person['id'],$year,$rule['leave_type']]);
            if($find->fetchColumn()) continue;
            $opening=0.0;
            if($rule['leave_type']==='Earned'){
                $prior=query_rows('SELECT opening_days,accrued_days FROM leave_balances WHERE employee_id=? AND leave_year=? AND leave_type=\'Earned\'',[$person['id'],$year-1]);
                if($prior){$used=leave_days_used((int)$person['id'],$year-1,'Earned');$opening=min(63,max(0,(float)$prior[0]['opening_days']+(float)$prior[0]['accrued_days']-$used));}
            }
            $accrued=$rule['leave_type']==='Earned'?0:(float)$rule['entitlement_days'];
            $insert->execute([$person['id'],$year,$rule['leave_type'],$opening,$accrued]);
        }
    }
}

function leave_days_used(int $employeeId,int $year,string $type,bool $includePending=false,?int $excludeId=null): float {
    $states=$includePending?"('Approved','Pending')":"('Approved')";
    $sql="SELECT COALESCE(SUM(leave_days),0) FROM leave_requests WHERE employee_id=? AND leave_type=? AND status IN $states AND start_date>=? AND start_date<?";
    $args=[$employeeId,$type,sprintf('%04d-01-01',$year),sprintf('%04d-01-01',$year+1)];
    if($excludeId!==null){$sql.=' AND id<>?';$args[]=$excludeId;}
    $q=db()->prepare($sql);$q->execute($args);return (float)$q->fetchColumn();
}

function leave_balance(int $employeeId,int $year,string $type): array {
    ensure_leave_year($year);
    $q=db()->prepare('SELECT * FROM leave_balances WHERE employee_id=? AND leave_year=? AND leave_type=?');$q->execute([$employeeId,$year,$type]);$row=$q->fetch();
    if(!$row)return ['opening_days'=>0,'accrued_days'=>0,'prior_workdays'=>0];
    return $row;
}

function leave_day_count(string $start,string $end,string $type): float {
    $from=new DateTimeImmutable($start);$to=new DateTimeImmutable($end);
    if($type==='Maternity')return (float)$from->diff($to)->days+1;
    ensure_public_holidays((int)$from->format('Y'));
    $q=db()->prepare("SELECT holiday_date FROM public_holidays WHERE holiday_date BETWEEN ? AND ? AND holiday_type IN ('Government','Company','Mixed')");$q->execute([$start,$end]);$holidays=array_fill_keys($q->fetchAll(PDO::FETCH_COLUMN),true);
    $days=0.0;
    for($day=$from;$day<=$to;$day=$day->modify('+1 day')){
        if((int)$day->format('N')===7||isset($holidays[$day->format('Y-m-d')]))continue;
        $days+=1;
    }
    return $days;
}

function ensure_public_holidays(int $year): void {
    static $done=[];if(isset($done[$year]))return;
    $q=db()->prepare('INSERT INTO public_holidays (holiday_date,name,holiday_type) VALUES (?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name),holiday_type=VALUES(holiday_type)');
    foreach(published_holidays($year) as [$date,$name,$type])$q->execute([$date,$name,$type]);
    $done[$year]=true;
}
