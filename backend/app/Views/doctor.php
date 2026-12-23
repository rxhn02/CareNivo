<?php
if ($page === 'hours') {
    $week = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    card(
        'Weekly hours',
        'Use one row per weekday. Leave both break fields blank for continuous hours. Default slots are ' .
            $cfg['slot_minutes'] .
            ' minutes long.',
    );
    $hours = $m->all(
        'SELECT weekday,start_time,end_time,break_start,break_end,slot_minutes FROM doctor_weekly_hours WHERE doctor_id=? AND is_working=1 ORDER BY weekday',
        $did,
    );
    foreach ($hours as $key => $row) {
        $hours[$key]['weekday'] = $week[$row['weekday']];
    }
    gridTable($hours);
    form('hours');
    selectBox('weekday', 'Weekday', $week);
    field('start', 'From', 'time', '09:00');
    field('end', 'To', 'time', '13:00');
    field('break_from','Break starts','time','','');
    field('break_to','Break ends','time','','');
    field('minutes','Minutes per appointment','number',$cfg['slot_minutes'],'required min="5" max="120"');
    echo '<label class="chk"><input type="checkbox" name="closed">Closed on this weekday</label>';
    endform('Save hours');
    closeCard();
    card('Edit the full week','Check each working day. Leave both break fields empty for no break.');
    $saved=array_column($m->all('SELECT * FROM doctor_weekly_hours WHERE doctor_id=?',$did),null,'weekday');
    form('week');
    foreach($week as $i=>$label){
        $row=$saved[$i]??[];
        $prefix="d{$i}_";
        echo '<fieldset><legend>'.e($label).'</legend><label class="chk"><input type="checkbox" name="'.$prefix.'working" '.(!empty($row['is_working'])?'checked':'').'>Working</label><div class="acts">';
        foreach(['start'=>'start_time','end'=>'end_time','break_from'=>'break_start','break_to'=>'break_end'] as $key=>$column){
            $default=['start'=>'09:00','end'=>'13:00'][$key]??'';
            field($prefix.$key,ucfirst(str_replace('_',' ',$key)),'time',substr($row[$column]??$default,0,5),'');
        }
        field($prefix.'minutes','Slot minutes','number',$row['slot_minutes']??$cfg['slot_minutes'],'required min="5" max="120"');
        echo '</div></fieldset>';
    }
    endform('Save weekly hours');closeCard();
    card('Days off');
    form('off');
    field('day', 'Unavailable date', 'date');
    field('through','Through date (optional)','date','','');
    endform('Add day off');
    foreach ($m->all('SELECT * FROM doctor_days_off WHERE doctor_id=? AND date_to>=CURDATE()', $did) as $r) {
        button('restore', 'Restore ' . $r['date_from'].' – '.$r['date_to'], ['id' => $r['id']]);
    }
    closeCard();
    return;
}
if ($page === 'home') {
    foreach (
        $m->all(
            "SELECT DISTINCT r.id,r.request_id FROM lab_reports r JOIN lab_results v ON v.report_id=r.id JOIN lab_requests l ON l.id=r.request_id WHERE l.doctor_id=? AND r.status='released' AND v.flag='critical' AND r.ack_at IS NULL",
            $did,
        )
        as $r
    ) {
        card('Critical report · Request #' . $r['request_id']);
        button('ack', 'Acknowledge', ['id' => $r['id']]);
        closeCard();
    }
    card('Today’s queue');
    echo '<p data-live="' . $did . '"></p>';
    button('call', 'Call next patient');
    button('back','Go back one');
    form('reset_queue');
    echo '<label class="chk"><input type="checkbox" name="confirmed" required>Return today’s unfinished check-ins to waiting in serial order</label>';
    endform('Reset demo queue','o');
    echo ' <a href="?action=waiting" target="_blank" rel="noopener">Open waiting room</a>';
    closeCard();
}
if (!$id) {
    $visits = $m->all(
        "SELECT a.*,u.full_name,q.serial_no FROM appointments a JOIN patients p ON p.id=a.patient_id JOIN users u ON p.user_id=u.id LEFT JOIN queue_entries q ON q.appointment_id=a.id WHERE a.doctor_id=? AND a.status IN ('scheduled','completed') ORDER BY a.status='scheduled' DESC,a.appointment_date,a.appointment_time",
        $did,
    );
    [$q,$status]=filters('Patient name or appointment number',statusList(['scheduled','completed']));
    $visits=array_filter($visits,fn($v)=>(!$status||$v['status']===$status)&&matchesRow([$v['id'],$v['full_name'],$v['appointment_date']],$q));
    if (!$visits) {
        echo '<p>No visits yet. Book one from the patient account.</p>';
    }
    foreach ($visits as $a) {
        card(
            '#' . $a['id'] . ' · ' . $a['full_name'],
            $a['appointment_date'] .
                ' · ' .
                $a['appointment_time'] .
                ' · ' .
                $a['status'] .
                ($a['serial_no'] ? ' · Serial ' . $a['serial_no'] : ''),
        );
        if ($m->chartAllowed($did, $a['patient_id'])) {
            echo '<a class="btn" href="?action=' .
                $page .
                '&id=' .
                $a['id'] .
                '">' .
                ($page === 'home' ? 'Open visit' : 'View records') .
                '</a>';
        } else {
            echo '<p>Record access closed.</p>';
        }
        closeCard();
    }
    return;
}
$a = $m->one(
    'SELECT a.*,u.full_name FROM appointments a JOIN patients p ON a.patient_id=p.id JOIN users u ON u.id=p.user_id WHERE a.doctor_id=? AND a.id=?',
    $did,
    $id,
);
if (!$a || !in_array($a['status'], ['scheduled', 'completed']) || !$m->chartAllowed($did, $a['patient_id'])) {
    App\Core\Security::abort(404, 'Visit unavailable.');
}
$patient = $a['patient_id'];
$m->query(
    "INSERT INTO record_access(patient_id,doctor_id,accessed_by,record_type,record_id) VALUES(?,?,?,'visit',?)",
    $patient,
    $did,
    $uid,
    $id,
);
card($a['full_name'] . ' · #' . $id, $a['reason']);
gridTable(
    $m->all(
        'SELECT al.name AS allergy,pa.reaction,pa.severity FROM patient_allergies pa JOIN allergens al ON pa.allergen_id=al.id WHERE patient_id=? AND is_active=1',
        $patient,
    ),
);
closeCard();
if ($page === 'history') {
    require __DIR__ . '/records.php';
    return;
}
echo '<p><a href="?action=history&id=' . $id . '">View previous records and lab reports</a></p>';
if ($a['status'] === 'scheduled') {
    $draft = json_decode(
        $m->value('SELECT body FROM drafts WHERE user_id=? AND item=?', $uid, "visit-$id") ?: '{}',
        true,
    );
    card('Visit notes');
    form('visit', ['id' => $id], 'data-draft="visit-' . $id . '"');
    field('complaint','Complaint','text',$draft['complaint']??$a['reason'],'');
    foreach(['findings','follow_up','outcome'] as $k)field($k,ucfirst(str_replace('_',' ',$k)),'text',$draft[$k]??'','');
    field('diagnosis', 'Diagnosis', 'text', $draft['diagnosis'] ?? '');
    field('plan', 'Care plan', 'text', $draft['plan'] ?? '');
    endform('Sign and complete visit');
    closeCard();
}
card('Prescription', 'A new version replaces the previous prescription for this visit.');
form('rx', ['id' => $id]);
echo '<fieldset data-repeat><legend>Medicine</legend>';
selectBox('medicine', 'Medicine', array_column($m->all('SELECT * FROM medicines'), 'name', 'id'));
foreach (['dose', 'frequency', 'duration'] as $key) {
    field($key, ucfirst($key));
}
echo '</fieldset><button type="button" class="btn o" data-add>Add medicine</button>';
field('instructions','Instructions');
field('override', 'Allergy override reason, if needed', 'text', '', '');
echo '<label class="chk"><input type="checkbox" name="override_confirmed">I reviewed the allergy warning and confirm the override for this fictional case.</label>';
field('change', 'Reason for revision, if applicable', 'text', '', '');
endform('Save prescription');
closeCard();
card('Request a lab test');
form('test', ['id' => $id]);
selectBox('test', 'Test', array_column($m->all('SELECT * FROM lab_tests WHERE is_active=1'), 'test_name', 'id'));
field('note', 'Notes', 'text', '', '');
echo '<label class="chk"><input type="checkbox" name="urgent">Urgent</label>';
endform('Send to lab');
closeCard();

card('Schedule a follow-up','Scheduling does not extend record access.');
form('schedule',['id'=>$id],'id="followup"');
field('day','Date','date','','required min="'.date('Y-m-d').'" max="'.date('Y-m-d',strtotime('+30 days')).'"');
selectBox('slot','Available time',[''=>'Choose a date first']);
field('reason','Reason for follow-up');
echo '<label class="chk"><input type="checkbox" required name="permission">Patient agreed to this appointment</label>';
endform('Schedule appointment');closeCard();
card('Attach an external report','PDF or JPEG · 2 MB maximum');
form('attach',['id'=>$id],'enctype="multipart/form-data"');
field('title','Report title');field('report_date','Report date','date',date('Y-m-d'));
field('report_type','Report type');field('source','Received from');
field('notes','Notes','text','','');field('file','Choose file','file');
endform('Attach report');closeCard();
