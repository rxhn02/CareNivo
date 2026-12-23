<?php
if ($page === 'home' || $page === 'appointments') {
    if ($page === 'home') {
        $number = $m->value('SELECT health_card_no FROM patients WHERE id=?', $pid);
        $masked = 'CN-••••-' . substr($number, -4);
        $hero = explode('<section class="card">', explode('<div class="hero">', $html)[1])[0];
        echo '<div class="hero">' .
            str_replace(
                ['CN-4821-7390', 'CN-••••-7390', 'Rahim Uddin'],
                [e($number), e($masked), e($u['full_name'])],
                $hero,
            );
        $recent=$m->all('SELECT title,created_at FROM notifications WHERE user_id=? AND is_read=0 ORDER BY id DESC LIMIT 3',$uid);
        if($recent){
            card('Recent notifications');
            foreach($recent as $notice)echo '<p>'.e($notice['title']).'</p>';
            echo '<a href="?action=alerts">All notifications</a>';closeCard();
        }
        echo '<div class="grid g3">';
        foreach (
            [
                'Upcoming visits' => "SELECT COUNT(*) FROM appointments WHERE patient_id=? AND status='scheduled'",
                'Prescriptions' => 'SELECT COUNT(*) FROM prescriptions WHERE patient_id=?',
                'Lab requests' => 'SELECT COUNT(*) FROM lab_requests WHERE patient_id=?',
            ]
            as $label => $sql
        ) {
            echo '<div class="card stat"><b>' . $m->value($sql, $pid) . '</b><span>' . $label . '</span></div>';
        }
        echo '</div>';
    }
    echo '<div class="acts"><a class="btn" href="?action=book">Book a visit</a><a class="btn o" href="?action=records">View records</a></div>';
    [$q,$status]=filters('Search appointments',statusList(['scheduled','completed','cancelled','needs_reschedule']));
    $list = $m->all(
        "SELECT a.*,u.full_name,d.room,q.serial_no FROM appointments a JOIN doctors d ON d.id=a.doctor_id JOIN users u ON u.id=d.user_id LEFT JOIN queue_entries q ON q.appointment_id=a.id WHERE a.patient_id=? ORDER BY a.status='scheduled' DESC,a.appointment_date,a.appointment_time",
        $pid,
    );
    $list=array_filter($list,fn($a)=>(!$id||$a['id']==$id)&&(!$status||$a['status']===$status)&&matchesRow($a,$q));
    if($id&&!$list)App\Core\Security::abort(404,'Appointment unavailable.');
    if (!$list) {
        echo '<p>No appointments yet.</p>';
    }
    foreach ($list as $a) {
        $aid = $a['id'];
        card(
            "#$aid · " . $a['full_name'],
            $a['appointment_date'] .
                ' · ' .
                substr($a['appointment_time'], 0, 5) .
                ' · Room ' .
                $a['room'] .
                ' · ৳' .
                $a['fee_bdt'] .
                ' · ' .
                $a['status'],
        );
        echo '<p>' . e($a['reason']) . '</p>';
        if(!$id)echo '<p><a href="?action=appointments&id='.$aid.'">Appointment details</a></p>';
        else{
            echo '<p>Record sharing · '.($a['revoked']?'Removed':$a['access_days_at_consent'].' days after visit').'</p>';
            echo '<p><a href="?action=appointments">All appointments</a></p>';
            printButton();
        }
        if($a['revoked']&&in_array($a['status'],['scheduled','completed'])&&$a['appointment_date']>=date('Y-m-d')){
            button('grant','Allow access through '.$cfg['access_days'].' days after this visit',['id'=>$aid,'days'=>$cfg['access_days']]);
        }
        if ($a['status'] === 'scheduled') {
            if ($a['appointment_date'] === date('Y-m-d')) {
                if (!$a['serial_no']) {
                    button('checkin', 'Check in', ['id' => $aid]);
                } else {
                    echo '<p>Your serial #' .
                        $a['serial_no'] .
                        ' · <span data-live="' .
                        $a['doctor_id'] .
                        '" data-mine="'.$a['serial_no'].'" data-average="'.$cfg['queue_avg_minutes'].'">Checking queue…</span></p>';
                }
            }
            if (
                !$a['serial_no'] &&
                strtotime($a['appointment_date'] . ' ' . $a['appointment_time']) >=
                    time() + 3600 * $cfg['cancel_hours']
            ) {
                echo '<div class="acts"><a class="btn o" href="?action=book&id=' . $aid . '">Reschedule</a>';
                button('cancel', 'Cancel appointment', ['id' => $aid], 'd');
                echo '</div>';
            } else {
                echo '<p>Changes are closed for this visit.</p>';
            }
        }
        closeCard();
    }
} elseif ($page === 'book') {
    $old = $m->one("SELECT * FROM appointments WHERE patient_id=? AND id=? AND status='scheduled'", $pid, $id);
    if ($id && !$old) {
        App\Core\Security::abort(404, 'Appointment not found.');
    }
    $doctors = $m->all(
        "SELECT d.id,u.full_name,d.specialty,d.qualification,d.fee_bdt,d.room FROM doctors d JOIN users u ON d.user_id=u.id WHERE u.status='active' AND d.registration_verified=1 AND EXISTS(SELECT 1 FROM doctor_weekly_hours WHERE doctor_id=d.id AND is_working=1) ORDER BY d.id",
    );
    if(!$id){
        $specialties=array_unique(array_column($doctors,'specialty'));
        [$q,$specialty]=filters('Doctor name or specialty',array_combine($specialties,$specialties),[],'Specialty');
        $doctors=array_filter($doctors,fn($d)=>matchesRow($d,$q)&&(!$specialty||$d['specialty']===$specialty));
    }
    $options = [];
    foreach ($doctors as $d) {
        if (!$id || $old['doctor_id'] == $d['id']) {
            $options[$d['id']] = $d['full_name'] . ' · ' . $d['specialty'] . ' · ৳' . $d['fee_bdt'];
        }
    }
    if (!$options) {
        echo '<p>No matching doctors with published hours. Try clearing the filters.</p>';
        return;
    }
    $days = ($old['access_days_at_consent']??0) ?: $cfg['access_days'];
    $date = date('Y-m-d', strtotime('+1 day'));
    if (date('w', strtotime($date)) == 5) {
        $date = date('Y-m-d', strtotime('+2 days'));
    }
    require __DIR__ . '/booking.php';
} elseif ($page === 'sharing') {
    $rows = $m->all(
        "SELECT d.id,u.full_name,MAX(DATE_ADD(a.appointment_date,INTERVAL a.access_days_at_consent DAY)) AS expires FROM appointments a JOIN doctors d ON d.id=a.doctor_id JOIN users u ON u.id=d.user_id WHERE a.patient_id=? AND a.revoked=0 AND a.status IN ('scheduled','completed') GROUP BY d.id,u.full_name HAVING expires>=CURDATE()",
        $pid,
    );
    if (!$rows) {
        echo '<p>No current doctor access.</p>';
    }
    foreach ($rows as $r) {
        card($r['full_name'], 'Access through ' . $r['expires']);
        button('revoke', 'Remove access', ['id' => $r['id']], 'd');
        closeCard();
    }
    card('Record access history');
    gridTable(
        $m->all(
            'SELECT u.full_name,record_type,accessed_at FROM record_access r JOIN users u ON u.id=r.accessed_by WHERE patient_id=? ORDER BY r.id DESC',
            $pid,
        ),
    );
    closeCard();
} else {
    $patient = $pid;
    if(queryText('detail')!==''){require __DIR__.'/records.php';return;}
    card('Allergies');
    foreach (
        $m->all(
            'SELECT pa.id,al.name,pa.reaction,pa.severity FROM patient_allergies pa JOIN allergens al ON pa.allergen_id=al.id WHERE patient_id=? AND is_active=1',
            $pid,
        )
        as $row
    ) {
        echo '<p>' . e($row['name'] . ' · ' . $row['reaction'].' · '.$row['severity']) . '</p>';
        button('remove', 'Remove', ['id' => $row['id']]);
    }
    form('allergy');
    selectBox('allergen', 'Allergen', array_column($m->all('SELECT * FROM allergens'), 'name', 'id'));
    field('reaction', 'Reaction');
    selectBox('severity','Severity',statusList(['mild','moderate','severe']),'moderate');
    endform('Save allergy');
    closeCard();
    require __DIR__ . '/records.php';
    card('Upload a record', 'PDF or JPEG · 2 MB maximum');
    form('upload', [], 'enctype="multipart/form-data"');
    field('title', 'Document title');
    field('file', 'Choose a file', 'file');
    endform('Upload');
    closeCard();
}
