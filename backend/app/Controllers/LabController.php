<?php
$rid = num('id');
$r = $m->one(
    'SELECT l.*,p.user_id AS patient_user,d.user_id AS doctor_user FROM lab_requests l JOIN doctors d ON d.id=l.doctor_id JOIN patients p ON p.id=l.patient_id WHERE l.id=? FOR UPDATE',
    $rid,
);
check($r, 'Unknown request.');
$last = $m->one('SELECT * FROM lab_reports WHERE request_id=? ORDER BY version DESC LIMIT 1', $rid);
check(num('report_version',0)==($last['version']??0),'The sample changed. Refresh before working on the current version.');
$state = $r['status'];
$report = $last['id'] ?? 0;
$next = 'home';
if($op==='lab_note'){
    check($state!=='released','This request has already been released.');
    $m->query('UPDATE lab_requests SET lab_note=?,lab_note_by=? WHERE id=?',post('lab_note',1000,false),$uid,$rid);
    $next='home&id='.$rid;
    return;
}
if($op==='reject' && in_array($state,['sample_taken','processing'])){
    $reason=post('reason');
    $m->query('UPDATE lab_reports SET rejected_reason=? WHERE id=?',$reason,$report);
    $m->query('DELETE FROM drafts WHERE item=?',"result-$rid");
    $m->audit($uid,'sample_rejected',"Request $rid / $reason");
    foreach([$r['patient_user'],$r['doctor_user']] as $who)$m->notify($who,"Sample rejected for request #$rid. A new sample is needed.");
    $state='requested';
}elseif (($state === 'requested' && $op === 'sample') || ($state === 'released' && $op === 'correct')) {
    $version = 1 + ($last['version'] ?? 0);
    $m->query(
        'INSERT INTO lab_reports(request_id,version,sample_id,taken_at,taken_by) VALUES(?,?,?,NOW(),?)',
        $rid,
        $version,
        post('sample', 80),
        $uid,
    );
    if ($op==='correct') {
        $m->query(
            'INSERT INTO report_versions(report_id,version,reason,created_by) VALUES(?,?,?,?)',
            $m->id(),
            $version,
            post('reason'),
            $uid,
        );
    }
    $state = 'sample_taken';
} elseif ($state === 'sample_taken' && $op === 'result') {
    $ranges=rangesFor($m,$rid);
    $lines=[];
    if($ranges){
        foreach($ranges as $range){
            $value=post('reading_'.$range['id'],100);
            $lines[]=[$range['parameter_name'],$value,$range['unit'],resultFlag($range,$value),
                $range['normal_from'].' – '.$range['normal_to']];
        }
    }else{
        check(!$m->value('SELECT COUNT(*) FROM test_parameters WHERE test_id=?',$r['test_id']),'No reference range matches this patient. Ask the administrator to check the catalog.');
        foreach(array_keys($_POST) as $key){
            if(!preg_match('/^parameter(_[0-9]+)?$/D',$key,$match))continue;
            $suffix=$match[1]??'';
            $flag=post('flag'.$suffix);
            check(in_array($flag,['normal','low','high','critical']));
            $name=post($key,120);
            check(!isset($lines[mb_strtolower($name)]),'Duplicate parameter.');
            $lines[mb_strtolower($name)]=[$name,post('result'.$suffix,100),post('unit'.$suffix,40,false),$flag,null];
        }
    }
    check($lines&&count($lines)<=100,'Provide at least one result.');
    foreach($lines as $line)$m->query('INSERT INTO lab_results(report_id,parameter_name,result_value,unit,flag,reference_text) VALUES(?,?,?,?,?,?)',$report,...$line);
    $m->query(
        "UPDATE lab_reports SET status='processing',taken_by=?,notes=? WHERE id=?",
        $uid,
        post('notes', 1500, false),
        $report,
    );
    $m->query('DELETE FROM drafts WHERE item=?', "result-$rid");
    $state = 'processing';
} elseif ($state === 'processing' && $op === 'verify') {
    check($last['taken_by'] != $uid, 'Another technician must verify.');
    $m->query("UPDATE lab_reports SET verified_by=?,verified_at=NOW(),status='verified' WHERE id=?", $uid, $report);
    $state = 'verified';
} elseif (in_array($state, ['processing', 'verified']) && $op === 'call_log') {
    check(isset($_POST['called']), 'Confirm the call.');
    $m->query(
        'UPDATE lab_reports SET doctor_informed_id=?,time_informed=NOW() WHERE id=?',
        $r['doctor_id'],
        $report,
    );
} elseif (($state === 'verified' && $op === 'release') || ($state === 'processing' && $op === 'emergency')) {
    if ($op === 'emergency') {
        check(
            $m->value('SELECT head_technician FROM laboratory_staff WHERE user_id=?', $uid),
            'Head technician only.',
        );
        $m->audit($uid, 'emergency_release', "Report $report / " . post('reason'));
    } else {
        check($last['verified_by'] && $last['verified_by'] != $uid, 'A different technician must release.');
    }
    $flag = $m->value('SELECT flag FROM lab_results WHERE report_id=? ORDER BY FIELD(flag,\'critical\',\'high\',\'low\',\'normal\') LIMIT 1', $report);
    check(
        $flag && ($flag !== 'critical' || $last['time_informed']),
        'Record the critical result call before releasing.',
    );
    $m->query("UPDATE lab_reports SET status='released',released_by=?,released_at=NOW() WHERE id=?", $uid, $report);
    foreach ([$r['patient_user'], $r['doctor_user']] as $who) {
        $m->notify($who, "Report #$rid v" . $last['version'] . " released ($flag).");
    }
    $state = 'released';
} else {
    check(false, 'This request has changed. Refresh and check the workflow.');
}
$m->query('UPDATE lab_requests SET status=? WHERE id=?', $state, $rid);
