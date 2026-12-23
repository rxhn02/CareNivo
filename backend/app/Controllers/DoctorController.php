<?php
check($did);
$m->value('SELECT id FROM doctors WHERE id=? FOR UPDATE', $did);
if (in_array($op,['hours','week'])) {
    $weekly=$op==='week';
    $days=$weekly?range(0,6):[num('weekday',0,6)];
    foreach($days as $weekday){
        $prefix=$weekly?"d{$weekday}_":'';
        $working=$weekly?isset($_POST[$prefix.'working']):!isset($_POST['closed']);
        $start=post($prefix.'start',5,$working)?:'09:00';
        $end=post($prefix.'end',5,$working)?:'13:00';
        $minutes=num($prefix.'minutes',5,120);
        $from=post($prefix.'break_from',5,false);
        $to=post($prefix.'break_to',5,false);
        $clock='/^([01]\d|2[0-3]):[0-5]\d$/D';
        check(preg_match($clock,$start)&&preg_match($clock,$end)&&$start<$end,'Check start and end times.');
        check((!$from&&!$to)||(preg_match($clock,$from)&&preg_match($clock,$to)&&$start<=$from&&$from<$to&&$to<=$end),'Check the break interval.');
        $values=[(int)$working,$start,$end,$minutes,$from?:null,$to?:null];
        $current=$m->one("SELECT is_working,LEFT(start_time,5),LEFT(end_time,5),slot_minutes,LEFT(break_start,5),LEFT(break_end,5) FROM doctor_weekly_hours WHERE doctor_id=? AND weekday=?",$did,$weekday);
        if($current && array_values($current)==$values)continue;
        check(!$m->value("SELECT COUNT(*) FROM appointments WHERE doctor_id=? AND DAYOFWEEK(appointment_date)=? AND appointment_date>=CURDATE() AND status='scheduled'",$did,$weekday+1),'Reschedule outstanding visits on this weekday first.');
        $m->query('INSERT INTO doctor_weekly_hours(doctor_id,weekday,is_working,start_time,end_time,slot_minutes,break_start,break_end) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE start_time=VALUES(start_time),end_time=VALUES(end_time),slot_minutes=VALUES(slot_minutes),break_start=VALUES(break_start),break_end=VALUES(break_end),is_working=VALUES(is_working)',
            $did,$weekday,...$values);
    }
    return;
}
if($op==='reset_queue'){
    check(isset($_POST['confirmed']),'Confirm the queue reset.');
    $m->query("UPDATE queue_entries q JOIN appointments a ON a.id=q.appointment_id SET q.status='waiting',q.called_at=NULL WHERE q.doctor_id=? AND q.queue_date=CURDATE() AND a.status='scheduled'",$did);
    $m->query('UPDATE queue_history SET undone=1 WHERE doctor_id=? AND queue_day=CURDATE()',$did);
    $message='Today’s unfinished visits are back in serial order.';
    return;
}
if ($op === 'off') {
    $day = post('day');
    check(validDateInput($day) && $day >= date('Y-m-d'));
    $through=post('through',10,false)?:$day;
    check(validDateInput($through)&&$through>=$day,'Check the end date.');
    $affected = $m->all(
        "SELECT a.id,p.user_id FROM appointments a JOIN patients p ON p.id=a.patient_id WHERE a.doctor_id=? AND appointment_date BETWEEN ? AND ? AND status='scheduled' FOR UPDATE",
        $did,
        $day,$through,
    );
    check(!$affected, 'There are ' . count($affected) . ' booked visits. Arrange changes first.');
    $m->query('INSERT INTO doctor_days_off(doctor_id,date_from,date_to) VALUES(?,?,?)', $did, $day, $through);
    return;
}
if ($op === 'restore') {
    $m->query('DELETE FROM doctor_days_off WHERE doctor_id=? AND id=?', $did, num('id'));
    return;
}
if ($op==='back'){
    $step=$m->one('SELECT * FROM queue_history WHERE doctor_id=? AND queue_day=CURDATE() AND undone=0 ORDER BY id DESC LIMIT 1 FOR UPDATE',$did);
    check($step,'No call to undo.');
    if($step['next_entry'])check($m->query("UPDATE queue_entries SET status='waiting',called_at=NULL WHERE id=? AND status='called'",$step['next_entry'])->rowCount(),'This visit has ended.');
    if($step['previous_entry'])check($m->query("UPDATE queue_entries q JOIN appointments a ON a.id=q.appointment_id SET q.status='called' WHERE q.id=? AND a.status='scheduled'",$step['previous_entry'])->rowCount(),'This visit has ended.');
    $m->query('UPDATE queue_history SET undone=1 WHERE id=?',$step['id']);
    return;
}
if ($op === 'call') {
    $previous=$m->value("SELECT id FROM queue_entries WHERE doctor_id=? AND queue_date=CURDATE() AND status='called' FOR UPDATE",$did);
    $upcoming=$m->value("SELECT id FROM queue_entries WHERE doctor_id=? AND queue_date=CURDATE() AND status='waiting' ORDER BY serial_no LIMIT 1 FOR UPDATE",$did);
    check($upcoming,'Nobody is waiting.');
    $m->query('INSERT INTO queue_history(doctor_id,queue_day,previous_entry,next_entry) VALUES(?,CURDATE(),?,?)',$did,$previous?:null,$upcoming);
    $m->query(
        "UPDATE queue_entries SET status='done' WHERE doctor_id=? AND queue_date=CURDATE() AND status='called'",
        $did,
    );
    $m->query(
        "UPDATE queue_entries SET status='called',called_at=NOW() WHERE doctor_id=? AND queue_date=CURDATE() AND status='waiting' ORDER BY serial_no LIMIT 1",
        $did,
    );
    return;
}
if ($op === 'ack') {
    check(
        $m
            ->query(
                "UPDATE lab_reports r JOIN lab_requests l ON l.id=r.request_id SET r.ack_at=NOW(),r.ack_by=? WHERE l.doctor_id=? AND r.id=? AND r.status='released' AND ack_at IS NULL",
                $uid,
                $did,
                num('id'),
            )
            ->rowCount(),
    );
    return;
}
$aid = num('id');
$a = $m->one(
    "SELECT a.*,p.user_id FROM appointments a JOIN patients p ON p.id=a.patient_id WHERE a.id=? AND doctor_id=? AND status IN ('scheduled','completed') FOR UPDATE",
    $aid,
    $did,
);
check($a && $m->chartAllowed($did, $a['patient_id']), 'No record access.');
$patient = $a['patient_id'];
$next = "home&id=$aid";
if($op==='schedule'){
    $m->value('SELECT id FROM patients WHERE id=? FOR UPDATE',$patient);
    $day=post('day');$time=post('slot');
    check(in_array($time,$m->slots($did,$day,$patient),true),'Choose a free slot.');
    check(isset($_POST['permission']),'Confirm patient permission.');
    $fee=$m->value('SELECT fee_bdt FROM doctors WHERE id=?',$did);
    $m->query('INSERT INTO appointments(duration_minutes,doctor_id,patient_id,appointment_date,appointment_time,reason,fee_bdt,access_days_at_consent,booked_by,revoked) VALUES(?,?,?,?,?,?,?,0,?,1)',$m->duration($did,$day),$did,$patient,$day,$time,post('reason',500),$fee,$uid);
    $new=$m->id();
    $m->query("INSERT INTO patient_consents(patient_id,appointment_id,consent_type,wording,access_days) VALUES(?,?,'scheduling','Doctor confirmed scheduling permission. No extension of record access.',0)",$patient,$new);
    foreach(['first','second'] as $kind){
        $when=strtotime("$day $time")-3600*$cfg["reminder_{$kind}_hours"];
        if($when>time())$m->query('INSERT INTO sms_reminders(appointment_id,reminder_type,send_at) VALUES(?,?,?)',$new,$kind,date('Y-m-d H:i:s',$when));
    }
    $m->notify($a['user_id'],"Follow-up #$new on $day at $time.");
    $message="Follow-up #$new scheduled.";
}elseif($op==='attach'){
    storeDocument($m,$patient,$uid,true);
    $m->notify($a['user_id'],"Document added for visit #$aid.");
} elseif ($op === 'visit') {
    check($a['status'] === 'scheduled');
    $m->query(
        'INSERT INTO visit_notes(appointment_id,doctor_id,complaint,diagnosis,plan,findings,follow_up,outcome) VALUES(?,?,?,?,?,?,?,?)',
        $aid,
        $did,
        post('complaint',500,false)?:$a['reason'],
        post('diagnosis', 500),
        post('plan', 1500),post('findings',1000,false),post('follow_up',80,false),post('outcome',80,false),
    );
    $m->query("UPDATE appointments SET status='completed' WHERE id=?", $aid);
    $m->query("UPDATE queue_entries SET status='done' WHERE appointment_id=?", $aid);
    $m->query("UPDATE sms_reminders SET status='cancelled' WHERE appointment_id=? AND status='scheduled'", $aid);
    $m->query('DELETE FROM drafts WHERE user_id=? AND item=?', $uid, "visit-$aid");
    $m->notify($a['user_id'], "Visit #$aid completed. Notes are available.");
} elseif ($op === 'rx') {
    $items=[];
    $why=post('override',200,false);
    foreach(array_keys($_POST) as $key){
        if(!preg_match('/^medicine(_[0-9]+)?$/D',$key,$match))continue;
        $suffix=$match[1]??'';
        $med=$m->one('SELECT * FROM medicines WHERE id=?',num($key));
        check($med&&!isset($items[$med['id']]),'Select a different medicine on each line.');
        if($m->value('SELECT COUNT(*) FROM patient_allergies pa JOIN allergens al ON pa.allergen_id=al.id WHERE pa.patient_id=? AND pa.is_active=1 AND al.allergen_group=?',$patient,$med['medicine_group'])){
            check($why&&isset($_POST['override_confirmed']),'Allergy conflict. Select a different medicine or explain and confirm the override.');
            $m->audit($uid,'allergy_override',"Visit $aid / ".$med['id']." / ".$why);
        }
        $items[$med['id']]=[$med['id'],$med['name'],post('dose'.$suffix,100),post('frequency'.$suffix,100),post('duration'.$suffix,100)];
    }
    check(count($items)>0&&count($items)<=20,'Provide 1 to 20 medicines.');
    $v = 1 + $m->value('SELECT MAX(version) FROM prescriptions WHERE appointment_id=?', $aid);
    $reason = post('change', 200, $v > 1);
    $m->query(
        "INSERT INTO prescriptions(patient_id,doctor_id,appointment_id,title,explanation,instructions,prescription_date,version,change_reason) VALUES(?,?,?,'Visit prescription',?,?,CURDATE(),?,?)",
        $patient,
        $did,
        $aid,
        $why,
        post('instructions', 500),
        $v,
        $reason,
    );
    $rx=$m->id();
    foreach($items as $item)$m->query('INSERT INTO prescription_items(prescription_id,medicine_id,medicine_name,dose,frequency,duration) VALUES(?,?,?,?,?,?)',$rx,...$item);
    $m->notify($a['user_id'], "Prescription v$v available for visit #$aid.");
} elseif ($op === 'test') {
    $test = num('test');
    check($m->value('SELECT is_active FROM lab_tests WHERE id=?', $test));
    check(
        !$m->value(
            "SELECT COUNT(*) FROM lab_requests WHERE appointment_id=? AND test_id=? AND status NOT IN ('released','cancelled')",
            $aid,
            $test,
        ),
        'Test already requested.',
    );
    $m->query(
        'INSERT INTO lab_requests(patient_id,doctor_id,test_id,appointment_id,priority,note) VALUES(?,?,?,?,?,?)',
        $patient,
        $did,
        $test,
        $aid,
        isset($_POST['urgent']) ? 'urgent' : 'normal',
        post('note', 500, false),
    );
    $m->notify($a['user_id'], "Lab request created for visit #$aid.");
} else {
    check(false);
}
