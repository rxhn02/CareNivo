<?php
// Only called with the signed-in patient or after the doctor's chart access check.
$sections=['visit'=>'Visit history','rx'=>'Prescriptions','request'=>'Lab requests','report'=>'Released reports','file'=>'Documents'];
$base=['action'=>$page]+($did?['id'=>$id]:[]);
$detail=queryText('detail');
$record=(int)queryText('record');
if($detail!==''){
    if(!isset($sections[$detail])||!$record)App\Core\Security::abort(404,'Unknown record.');
    echo '<div class="acts noprint"><a href="?'.e(http_build_query($base)).'">Back to records</a>';
    printButton();echo '</div>';
}else{
    [$q,$category]=filters('Search records, tests or medicines',$sections,$did?['id'=>$id]:[]);
}
$queries=[
'visit'=>"SELECT n.id,a.appointment_date,u.full_name AS doctor,n.complaint,n.findings,n.diagnosis,n.plan,n.follow_up,n.outcome FROM visit_notes n JOIN appointments a ON a.id=n.appointment_id JOIN doctors d ON d.id=a.doctor_id JOIN users u ON u.id=d.user_id WHERE a.patient_id=? AND n.draft=0",
'rx'=>"SELECT p.id,p.appointment_id,p.version,p.prescription_date,u.full_name AS doctor,i.medicine_name,i.dose,i.frequency,i.duration,p.instructions,p.change_reason FROM prescriptions p JOIN prescription_items i ON i.prescription_id=p.id JOIN doctors d ON d.id=p.doctor_id JOIN users u ON u.id=d.user_id WHERE p.patient_id=?",
'request'=>"SELECT l.id,t.test_name,l.status,l.created_at,l.note FROM lab_requests l JOIN lab_tests t ON l.test_id=t.id WHERE l.patient_id=?",
'report'=>"SELECT r.id,r.request_id,r.version,t.test_name,v.parameter_name,v.result_value,v.unit,v.reference_text,v.flag,r.notes,r.released_at FROM lab_reports r JOIN lab_results v ON r.id=v.report_id JOIN lab_requests l ON l.id=r.request_id JOIN lab_tests t ON t.id=l.test_id WHERE l.patient_id=? AND r.status='released'",
'file'=>"SELECT id,title,report_date,report_type,received_from,notes FROM documents WHERE patient_id=?"
];
foreach($sections as $type=>$title){
    if(($detail?:$category)!==''&&($detail?:$category)!==$type)continue;
    $groups=[];
    foreach($m->all($queries[$type].' ORDER BY 1 DESC',$patient) as $row)$groups[$row['id']][]=$row;
    if($detail){
        if(!isset($groups[$record]))App\Core\Security::abort(404,'Record not found.');
        $groups=[$record=>$groups[$record]];
        $owner=$m->one('SELECT u.full_name,p.health_card_no FROM patients p JOIN users u ON p.user_id=u.id WHERE p.id=?',$patient);
        card($title.' #'.$record,$owner['full_name'].' · '.$owner['health_card_no']);
    }else card($title,in_array($type,['rx','report'])?'The latest released version appears first.':'');
    $count=0;
    foreach($groups as $key=>$items){
        if(!$detail&&!array_filter($items,fn($r)=>matchesRow($r,$q)))continue;
        ++$count;
        if(!$detail)echo '<p><a href="?'.e(http_build_query($base+['detail'=>$type,'record'=>$key])).'">View '.$title.' #'.$key.' / Print</a></p>';
        foreach($items as $row){
            if($detail){
                foreach($row as $label=>$value)if($value!==null&&$value!=='')echo '<p><b>'.e(ucfirst(str_replace('_',' ',$label))).'</b> · '.e($value).'</p>';
                echo '<hr>';
            }else{
                unset($row['id'],$row['change_reason']);
                echo '<p>'.e(implode(' · ',array_filter($row,fn($v)=>$v!==null&&$v!==''))).'</p>';
            }
        }
        if($type==='file')echo '<p><a href="?action=download&id='.$key.'">'.e($items[0]['title']).'</a></p>';
    }
    if(!$count)echo '<p>No matching records.</p>';
    closeCard();
}
