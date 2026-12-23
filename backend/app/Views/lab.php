<?php
$released = $page === 'reports' ? 1 : 0;
$headTech = $m->value('SELECT head_technician FROM laboratory_staff WHERE user_id=?', $uid);
[$q,$filter]=filters('Test, request, patient card or sample',$released?statusList(['urgent','normal']):statusList(['requested','sample_taken','processing','verified','urgent','normal']));
$requests = $m->all(
    "SELECT l.*,t.test_name,t.sample,u.full_name AS doctor,p.health_card_no,pu.full_name AS patient_name,(SELECT sample_id FROM lab_reports WHERE request_id=l.id ORDER BY version DESC LIMIT 1) AS sample_no FROM lab_requests l JOIN lab_tests t ON t.id=l.test_id JOIN patients p ON p.id=l.patient_id JOIN users pu ON pu.id=p.user_id JOIN doctors d ON d.id=l.doctor_id JOIN users u ON u.id=d.user_id WHERE (l.status='released')=? ORDER BY l.priority DESC,l.id DESC",
    $released,
);
$requests=array_filter($requests,fn($r)=>matchesRow($r,$q)&&(!$filter||in_array($filter,[$r['priority'],$r['status']]))&&(!$id||$id==$r['id']));
if (!$requests) {
    echo '<p>No matching requests.</p>';
}
foreach ($requests as $r) {
    $rid = $r['id'];
    $ids = ['id' => $rid];
    $state = $r['status'];
    card(
        '#' . $rid . ' · ' . $r['test_name'] . ' · ' . $r['priority'],
        $r['health_card_no'] . ' · ' . $r['doctor'] . ' · ' . $state . ' · ' . $r['sample'] . ' · ' . $r['note'],
    );
    if(!$id)echo '<p><a href="?action='.$page.'&id='.$rid.'">Request details</a></p>';
    else printButton();
    $rep = $m->one('SELECT * FROM lab_reports WHERE request_id=? ORDER BY version DESC LIMIT 1', $rid);
    $ids['report_version']=$rep['version']??0;
    if(!$released){
        form('lab_note',$ids);
        field('lab_note','Note for this request (lab only)','text',$r['lab_note']??'','maxlength="1000"');
        endform('Save note');
    }else echo '<p>Lab note · '.e($r['lab_note']).'</p>';
    if ($rep) {
        echo '<p>Sample ' . e($rep['sample_id']) . ' · Version ' . $rep['version'] . '</p>';
    }
    if(!empty($rep['rejected_reason']))echo '<p>Rejected · '.e($rep['rejected_reason']).'. Collect a replacement sample.</p>';
    if(in_array($state,['sample_taken','processing'])){
        echo '<details><summary>Reject sample</summary>';
        form('reject',$ids);field('reason','Reason for rejection');endform('Confirm rejection','d');echo '</details>';
    }
    $result = $m->all(
        'SELECT parameter_name,result_value,unit,reference_text,flag FROM lab_results WHERE report_id=?',
        $rep['id'] ?? 0,
    );
    if ($result&&empty($rep['rejected_reason'])) {
        gridTable($result);
        echo '<p>' . e($rep['notes']) . '</p>';
        if (!$released && in_array('critical',array_column($result,'flag')) && !$rep['time_informed']) {
            form('call_log', $ids);
            echo '<label class="chk"><input name="called" type="checkbox" required>I called ' .
                e($r['doctor']) .
                '</label>';
            endform('Record call');
        }
    }
    if ($state === 'requested' || $released) {
        form($released ? 'correct' : 'sample', $ids);
        field('sample', 'Sample identifier');
        if ($released) {
            field('reason', 'Correction reason');
        }
        endform($released ? 'Begin corrected version' : 'Record sample');
    } elseif ($state === 'sample_taken') {
        $draft = json_decode(
            $m->value('SELECT body FROM drafts WHERE user_id=? AND item=?', $uid, "result-$rid") ?: '{}',
            true,
        );
        form('result', $ids, 'data-draft="result-' . $rid . '"');
        $ranges=rangesFor($m,$rid);
        if($ranges){
            foreach($ranges as $range){
                $key='reading_'.$range['id'];
                field($key,$range['parameter_name'].' · '.$range['unit'].' ('.$range['normal_from'].' – '.$range['normal_to'].')','number',$draft[$key]??'','required step="any"');
            }
        }else{
            $suffixes=[''];
            foreach(array_keys($draft??[]) as $key)if(preg_match('/^parameter(_[0-9]+)$/D',$key,$match))$suffixes[]=$match[1];
            foreach($suffixes as $suffix){
                echo '<fieldset data-repeat><legend>Result</legend>';
                foreach(['parameter','result','unit'] as $name)field($name.$suffix,ucfirst($name),'text',$draft[$name.$suffix]??'',$name==='unit'?'':'required');
                selectBox('flag'.$suffix,'Flag',statusList(['normal','low','high','critical']),$draft['flag'.$suffix]??'normal');
                if($suffix)echo '<button type="button" class="btn o" onclick="const f=this.form;this.parentElement.remove();f.dispatchEvent(new Event(&quot;input&quot;))" >Remove line</button>';
                echo '</fieldset>';
            }
            echo '<button type="button" class="btn o" data-add>Add result</button>';
        }
        field('notes', 'Other findings', 'text', $draft['notes'] ?? '', '');
        endform('Submit for verification');
    } elseif ($state === 'processing') {
        if ($rep['taken_by'] != $uid) {
            button('verify', 'Verify report', $ids);
        } else {
            echo '<p>Waiting for another technician to verify.</p>';
        }
        if ($headTech) {
            echo '<details><summary>Emergency release</summary>';
            form('emergency', $ids);
            field('reason', 'Override reason');
            endform('Release without second check', 'd');
            echo '</details>';
        }
    } elseif ($state === 'verified') {
        if ($rep['verified_by'] != $uid) {
            button('release', 'Release report', $ids);
        } else {
            echo '<p>Verified. Another technician can now release.</p>';
        }
    }
    closeCard();
}
