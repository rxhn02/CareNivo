<?php
if (in_array($page, ['home', 'patients', 'doctors', 'labs'])) {
    echo '<p><a class="btn" href="?action=staff">Add staff</a></p>';
    $filter = ['patients' => 'patient', 'doctors' => 'doctor', 'labs' => 'lab'][$page] ?? '';
    [$q,$status]=filters('Search name, email, phone or registration',statusList(['active','pending','suspended','inactive']));
    form('bulk',[],'id="batch" class="card"');
    selectBox('choice','Selected accounts',[''=>'Choose an action','invite'=>'Resend invitations','extend'=>'Extend invitations','verify'=>'Send verification emails','reset'=>'Send password resets','restore'=>'Restore or unlock','suspend'=>'Suspend']);
    endform('Apply to selected');
    $found=0;
    foreach (
        $m->all(
            "SELECT u.*,d.registration_verified,d.registration_number FROM users u LEFT JOIN doctors d ON d.user_id=u.id WHERE u.role=? OR ?='' ORDER BY u.id DESC",
            $filter,
            $filter,
        )
        as $row
    ) {
        if(($status&&$row['status']!==$status)||!matchesRow([$row['full_name'],$row['email'],$row['phone'],$row['registration_number']],$q)||($id&&$id!=$row['id']))continue;
        $found++;
        $ids = ['id' => $row['id']];
        card(
            $row['full_name'] . ' · ' . $row['role'],
            $row['email'] . ' · ' . $row['status'] . ' · ' . $row['registration_number'],
        );
        if(!$id)echo '<p><a href="?action='.$page.'&id='.$row['id'].'">Account details</a></p>';
        else gridTable([array_intersect_key($row,array_flip(['id','role','phone','last_login','failed_attempts','locked_until','created_at']))]);
        if($row['role']!=='admin'){
            echo '<label class="chk"><input form="batch" type="checkbox" name="selected[]" value="'.$row['id'].'">Select account</label>';
            if($row['status']==='pending'){
                if($row['role']==='patient')button('send_code','Send verification email',$ids+['choice'=>'verify']);
                else{
                    button('send_code','Resend invitation',$ids+['choice'=>'invite']);
                    button('send_code','Extend invitation',$ids+['choice'=>'extend']);
                }
            }elseif($row['status']==='active')button('send_code','Send password reset',$ids+['choice'=>'reset']);
        }
        if ($row['role'] === 'doctor' && !$row['registration_verified']) {
            button('verify', 'Confirm registration', $ids);
        }
        if ($row['role'] !== 'admin' && $row['email_verified']) {
            if ($row['status'] === 'active') {
                button('suspend', 'Suspend', $ids, 'd');
            }
            if ($row['status'] !== 'active' || $row['failed_attempts']) {
                button('restore', 'Activate and unlock', $ids);
            }
        }
        closeCard();
    }
    if(!$found)echo '<p>No matching accounts.</p>';
} elseif ($page === 'staff') {
    card('Invite a staff member', 'Doctor fields are only required for doctors.');
    form('staff');
    selectBox('role', 'Role', ['doctor' => 'Doctor', 'lab' => 'Lab technician']);
    field('name', 'Full name');
    field('email', 'Email', 'email');
    field('phone','Phone (optional)','tel','','');
    foreach (['specialty', 'registration', 'room', 'fee'] as $k) {
        field($k, ucfirst($k), 'text', '', '');
    }
    endform('Create invitation');
    closeCard();
} elseif ($page === 'tests') {
    card('Add or update a test');
    form('test');
    field('name', 'Test name');
    field('sample', 'Sample type');
    endform('Save test');
    closeCard();
    foreach ($m->all('SELECT * FROM lab_tests ORDER BY test_name') as $t) {
        card($t['test_name'], $t['sample']);
        require __DIR__.'/catalog.php';
        button('toggle', $t['is_active'] ? 'Deactivate' : 'Activate', ['id' => $t['id']]);
        closeCard();
    }
} elseif ($page === 'settings') {
    card('Clinic settings', 'Slot length applies when a doctor saves their weekly hours.');
    form('settings');
    foreach (
        [
            'slot_minutes',
            'cancel_hours',
            'access_days',
            'session_minutes',
            'invite_hours',
            'reminder_first_hours',
            'reminder_second_hours',
            'queue_avg_minutes',
            'support_email',
        ]
        as $key
    ) {
        field(
            $key,
            ucfirst(str_replace('_', ' ', $key)),
            $key === 'support_email' ? 'email' : 'number',
            $cfg[$key],
        );
    }
    endform('Update settings');
    closeCard();
} elseif ($page === 'messages') {
    [$q,$status]=filters('Reminder or appointment ID',statusList(['scheduled','sending','sent','failed','cancelled']));
    $rows=$m->all('SELECT id,appointment_id,reminder_type,send_at,status,sent_at,error FROM sms_reminders ORDER BY send_at DESC');
    $rows=array_values(array_filter($rows,fn($r)=>(!$status||$status===$r['status'])&&matchesRow($r,$q)));
    gridTable($rows);
    foreach($rows as $r)if($r['status']==='failed')button('retry','Retry #'.$r['id'],['id'=>$r['id']]);
} else {
    [$q,$kind]=filters('Search activity, account or date',statusList($m->query('SELECT DISTINCT action_type FROM admin_activity ORDER BY action_type')->fetchAll(PDO::FETCH_COLUMN)));
    $rows=$m->all('SELECT user_id,action_type,description,created_at FROM admin_activity ORDER BY id DESC');
    gridTable(array_values(array_filter($rows,fn($r)=>(!$kind||$kind===$r['action_type'])&&matchesRow($r,$q))));
}
