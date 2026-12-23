<?php
if($op==='bulk'||$op==='send_code'){
    $ids=$op==='bulk'?($_POST['selected']??[]):[num('id')];
    $choice=post('choice');
    check(is_array($ids)&&$ids&&count($ids)<=50,'Select 1–50 accounts.');
    check(in_array($choice,['suspend','restore','invite','extend','reset','verify']));
    $targets=[];
    foreach(array_unique($ids) as $target){
        $row=$m->one("SELECT * FROM users WHERE id=? AND role<>'admin' FOR UPDATE",(int)$target);
        check($row);
        $pending=$row['status']==='pending';
        $valid=match($choice){
            'invite','extend'=>$pending && in_array($row['role'],['doctor','lab']),
            'verify'=>$pending && $row['role']==='patient',
            'restore'=>$row['email_verified']&&($row['status']==='suspended'||$row['failed_attempts']),
            default=>$row['status']==='active'
        };
        check($valid,'Selection contains an incompatible account. Choose accounts with the same eligible status.');
        $targets[]=$row;
    }
    foreach($targets as $row){
        $target=$row['id'];
        if(in_array($choice,['suspend','restore'])){
            $m->query('UPDATE users SET session_version=session_version+1,status=?,failed_attempts=0,locked_until=NULL WHERE id=?',$choice==='restore'?'active':'suspended',$target);
        }else{
            issueCode($m,$target,$row['email'],$choice,$cfg['invite_hours']*($choice==='extend'?2:1));
        }
        $m->audit($uid,'account_'.$choice,"Account $target");
    }
    $message=count($targets).' account(s) processed.';
}elseif($op==='edit_test'){
    $m->query('UPDATE lab_tests SET test_name=?,sample=? WHERE id=?',post('name',150),post('sample',80),num('id'));
}elseif($op==='parameter'){
    $sex=post('sex');check(in_array($sex,['all','male','female','other']));
    $lo=num('min_age',0,150);$hi=num('max_age',0,150);
    check($lo<=$hi,'Check the age interval.');
    $values=[];
    foreach(['normal_from','normal_to','critical_below','critical_above'] as $k){
        $v=post($k,14,str_starts_with($k,'normal'));
        check($v===''||preg_match('/^-?[0-9]{1,7}(\.[0-9]{1,3})?$/D',$v),'Use numbers with at most three decimal places.');
        $values[]=$v===''?null:$v;
    }
    [$low,$high,$below,$above]=$values;
    check($low<=$high&&($below===null||$below<=$low)&&($above===null||$above>=$high),'Check normal and critical limits.');
    $test=num('id');$label=post('label',120);
    $m->query('DELETE FROM test_parameters WHERE test_id=? AND parameter_name=? AND sex=? AND min_age=? AND max_age=?',$test,$label,$sex,$lo,$hi);
    $m->query('INSERT INTO test_parameters(test_id,parameter_name,sex,min_age,max_age,unit,normal_from,normal_to,critical_below,critical_above) VALUES(?,?,?,?,?,?,?,?,?,?)',
        $test,$label,$sex,$lo,$hi,post('unit',40,false),...$values);
}elseif($op==='remove_parameter'){
    $m->query('DELETE FROM test_parameters WHERE id=?',num('id'));
}elseif($op==='retry'){
    check($m->query("UPDATE sms_reminders s JOIN appointments a ON s.appointment_id=a.id SET s.status='scheduled',s.error=NULL,s.send_at=NOW() WHERE s.id=? AND s.status='failed' AND a.status='scheduled' AND TIMESTAMP(a.appointment_date,a.appointment_time)>NOW()",num('id'))->rowCount(),'Only failed reminders for upcoming visits can be retried.');
    $message='Queued for the next reminder run.';
}else check(false);
