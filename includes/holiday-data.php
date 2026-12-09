<?php
// Gujarat 2025 and 2026 dates are from the General Administration Department notifications.
// Gujarat's 2027 state list is not yet published; those dates are provisional calendar estimates.
function published_holidays(int $year): array {
    $public=[];$optional=[];$tentative=[];
    if($year===2025){
        $public=[
            ['01-26','Republic Day (Sunday observance)'],
            ['01-14','Makar Sankranti'],['02-26','Maha Shivratri'],['03-14','Holi / Dhuleti'],['03-31','Ramjan Eid'],['04-10','Mahavir Janma Kalyanak'],['04-14','Dr. Ambedkar Jayanti'],['04-18','Good Friday'],['04-29','Parshuram Jayanti'],['06-07','Eid-Ul-Adha / Bakri Eid'],['08-15','Independence Day / Parsi New Year'],['08-16','Janmashtami'],['08-27','Samvatsari'],['09-05','Eid-e-Meeladunnabi'],['10-02','Gandhi Jayanti / Dussehra'],['10-20','Diwali'],['10-22','Vikram Samvat New Year'],['10-23','Bhai Bij'],['10-31','Sardar Vallabhbhai Patel Jayanti'],['11-05','Guru Nanak Jayanti'],['12-25','Christmas']
        ];
        $optional=[
            ['01-01','Christian New Year'],['01-06','Guru Gobind Singh Jayanti'],['01-15','Vassi Uttarayan'],['02-10','Vishvakarma Jayanti'],['02-12','Ravidas Jayanti'],['02-14','Shab-e-Barat'],['02-15','Dhani Matang Dev Jayanti'],['03-13','Holi'],['03-21','Jamshedi Navroz'],['04-01','Ramjan Eid (optional)'],['04-11','Hatkeshvar Jayanti'],['04-22','Zarthost-no-Disho (Kadmi)'],['04-24','Vallabhacharya Jayanti'],['05-02','Shankaracharya Jayanti'],['05-12','Buddha Purnima'],['05-22','Zarthost-no-Disho (Shahenshahi)'],['05-30','Guru Arjundev Martyrdom Day'],['06-02','Shavuoth'],['06-27','Rathayatra'],['07-05','9th Muharram'],['07-15','Parsi New Year Eve (Kadmi)'],['07-16','Parsi New Year (Kadmi)'],['07-21','Khordad Sal (Kadmi)'],['08-12','Gatha Ganamber (Shahenshahi)'],['08-14','Parsi New Year Eve (Shahenshahi)'],['08-20','Khordad Sal / Paryushan'],['08-21','Paryushan'],['08-27','Ganesh Chaturthi (optional)'],['08-28','Samvatsari (optional)'],['09-05','Onam (optional)'],['09-10','Id-e-Maulud (optional)'],['09-23','Rosh Hashanah'],['10-01','Eve of Kippur'],['10-02','Yom Kippur (optional)'],['10-07','Succoth'],['10-18','Dhan Terash'],['11-05','Dev-Diwali'],['12-01','Bhagwad Gita Jayanti'],['12-26','Boxing Day']
        ];
    }elseif($year===2026){
        $public=[
            ['01-14','Makar Sankranti'],['01-26','Republic Day'],['03-04','Holi / Dhuleti'],['03-19','Chetichand'],['03-21','Ramjan Eid'],['03-26','Ram Navami'],['03-31','Mahavir Janma Kalyanak'],['04-03','Good Friday'],['04-14','Dr. Ambedkar Jayanti'],['05-27','Eid-Ul-Adha / Bakri Eid'],['06-26','Muharram'],['08-15','Independence Day / Parsi New Year'],['08-26','Eid-e-Meeladunnabi'],['08-28','Raksha Bandhan'],['09-04','Janmashtami'],['09-15','Samvatsari'],['10-02','Gandhi Jayanti'],['10-20','Dussehra'],['10-31','Sardar Vallabhbhai Patel Jayanti'],['11-10','Vikram Samvat New Year'],['11-11','Bhai Bij'],['11-24','Guru Nanak Jayanti'],['12-25','Christmas']
        ];
        $optional=[
            ['01-01','Christian New Year'],['01-15','Vassi Uttarayan'],['01-31','Vishvakarma Jayanti'],['02-04','Shab-e-Barat / Dhani Matang Dev Jayanti'],['03-03','Holi'],['03-11','Shahadat-e-Hazrat Ali'],['03-19','Gudi Padvo'],['03-21','Jamshedi Navroz'],['04-01','Hatkeshvar Jayanti'],['04-02','Pesah / Hanuman Jayanti'],['04-13','Vallabhacharya Jayanti'],['04-21','Shankaracharya Jayanti'],['04-22','Zarthost-no-Disho (Kadmi)'],['05-01','Buddha Purnima'],['05-22','Shavuoth / Zarthost-no-Disho (Shahenshahi)'],['06-18','Guru Arjundev Martyrdom Day'],['06-25','9th Muharram'],['07-13','Gatha Gahamber (Kadmi)'],['07-15','Parsi New Year Eve (Kadmi)'],['07-16','Rathayatra / Parsi New Year (Kadmi)'],['07-21','Khordad Sal (Kadmi)'],['07-23','Tisha-be-aav'],['08-12','Gatha Gahamber / Shahadat-e-Imam Hasan'],['08-14','Parsi New Year Eve (Shahenshahi)'],['08-20','Khordad Sal (Shahenshahi)'],['08-26','Onam'],['08-31','Id-e-Maulud'],['09-05','Nand Utsav'],['09-08','Paryushan (Chaturthi Paksha)'],['09-09','Paryushan (Panchami Paksha)'],['09-14','Ganesh Chaturthi'],['09-16','Samvatsari (Panchami Paksha)'],['09-21','Yom Kippur'],['11-07','Dhan Terash'],['11-24','Dev-Diwali']
        ];
    }elseif($year===2027){
        $tentative=[
            ['01-14','Makar Sankranti'],['01-26','Republic Day'],['02-19','Shivaji Jayanti'],['03-06','Maha Shivratri'],['03-10','Id-ul-Fitr'],['03-22','Holi / Dhuleti'],['03-26','Good Friday'],['04-14','Dr. Ambedkar Jayanti'],['04-15','Ram Navami'],['04-19','Mahavir Jayanti'],['05-01','Gujarat Foundation Day'],['05-17','Eid-Ul-Adha / Bakri Eid'],['06-15','Muharram'],['08-15','Independence Day / Parsi New Year'],['08-17','Raksha Bandhan'],['08-25','Janmashtami'],['10-02','Gandhi Jayanti'],['10-09','Dussehra'],['10-29','Diwali'],['10-30','Gujarati New Year'],['10-31','Bhai Bij / Sardar Patel Jayanti'],['11-14','Guru Nanak Jayanti'],['12-25','Christmas']
        ];
    }
    $events=[];
    $add=function(string $date,string $name,string $type)use(&$events):void{
        if(isset($events[$date])){$events[$date]['name'].=' / '.$name;$events[$date]['types'][$type]=true;}
        else $events[$date]=['name'=>$name,'types'=>[$type=>true]];
    };
    foreach($public as [$md,$name])$add($year.'-'.$md,$name,'Government');
    foreach($optional as [$md,$name])$add($year.'-'.$md,$name,'Optional');
    foreach($tentative as [$md,$name])$add($year.'-'.$md,$name,'Tentative');
    foreach([['01-26','Republic Day'],['08-15','Independence Day'],['10-02','Gandhi Jayanti']] as [$md,$name]){
        $date=$year.'-'.$md;if(!isset($events[$date]))$add($date,$name,'Government');
    }
    $diwali=['2025'=>'2025-10-20','2026'=>'2026-11-08','2027'=>'2027-10-29'][(string)$year]??null;
    if($diwali){$start=new DateTimeImmutable($diwali);for($offset=0;$offset<4;$offset++){$date=$start->modify('+'.$offset.' days')->format('Y-m-d');$add($date,'Diwali Vacation (day '.($offset+1).' of 4)','Company');}}
    $out=[];
    foreach($events as $date=>$event){$types=array_keys($event['types']);sort($types);$type=count($types)>1?'Mixed':$types[0];$out[]=[$date,$event['name'],$type];}
    return $out;
}
