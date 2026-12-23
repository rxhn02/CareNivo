<?php
check($pid);
$aid = (int) ($_POST['id'] ?? 0);
if($op==='grant'){
    $days=num('days');
    check($days==$cfg['access_days']);
    check($m->query("UPDATE appointments SET revoked=0,access_days_at_consent=? WHERE patient_id=? AND id=? AND revoked=1 AND status IN ('scheduled','completed') AND appointment_date>=CURDATE()",$days,$pid,$aid)->rowCount(),'Appointment unavailable.');
    $m->query("INSERT INTO patient_consents(patient_id,appointment_id,consent_type,wording,access_days) VALUES(?,?,'records',?,?)",$pid,$aid,"Doctor access granted through $days days after this visit.",$days);
    return;
}
if (in_array($op, ['cancel', 'book', 'checkin'])) {
    $old = $m->one(
        "SELECT * FROM appointments WHERE id=? AND patient_id=? AND status IN ('scheduled','needs_reschedule') FOR UPDATE",
        $aid,
        $pid,
    );
    check(!$aid || $old, 'Appointment unavailable.');
    $next = 'home';
    if ($op === 'checkin') {
        check(
            $old && $old['appointment_date'] === date('Y-m-d') && $old['status'] === 'scheduled',
            'Check in on the appointment day.',
        );
        $doctor = $old['doctor_id'];
        $m->value('SELECT id FROM doctors WHERE id=? FOR UPDATE', $doctor);
        check(!$m->value('SELECT COUNT(*) FROM queue_entries WHERE appointment_id=?', $aid), 'Already checked in.');
        $serial =
            1 +
            $m->value(
                'SELECT MAX(serial_no) FROM queue_entries WHERE doctor_id=? AND queue_date=CURDATE() FOR UPDATE',
                $doctor,
            );
        $m->query(
            'INSERT INTO queue_entries(doctor_id,queue_date,serial_no,appointment_id,patient_id) VALUES(?,CURDATE(),?,?,?)',
            $doctor,
            $serial,
            $aid,
            $pid,
        );
        $message = "Checked in. Your serial is $serial.";
        return;
    }
    if ($aid) {
        check(
            $old['status'] === 'needs_reschedule' ||
                strtotime($old['appointment_date'] . ' ' . $old['appointment_time']) >=
                    time() + 3600 * $cfg['cancel_hours'],
            'The change window has closed.',
        );
        check(!$m->value('SELECT COUNT(*) FROM queue_entries WHERE appointment_id=?', $aid), 'Already checked in.');
        $m->query("UPDATE sms_reminders SET status='cancelled' WHERE appointment_id=?", $aid);
    }
    if ($op === 'cancel') {
        check($aid);
        $m->query("UPDATE appointments SET status='cancelled',revoked=1 WHERE id=?", $aid);
        $m->notify($uid, "Appointment #$aid cancelled.");
        $m->notify($m->value('SELECT user_id FROM doctors WHERE id=?',$old['doctor_id']),"Appointment #$aid cancelled.");
        return;
    }
    $doctor = num('doctor_id');
    $m->value('SELECT id FROM patients WHERE id=? FOR UPDATE',$pid);
    $day = post('day');
    $slot = post('appointment_time');
    $d = $m->one('SELECT * FROM doctors WHERE id=? FOR UPDATE', $doctor);
    check(
        $d && in_array($slot, $m->slots($doctor, $day, $pid, $aid), true),
        'This slot is unavailable. Choose another time.',
    );
    $days = ($old['access_days_at_consent']??0) ?: $cfg['access_days'];
    check(isset($_POST['agree']) && num('days') == $days, 'Review the latest sharing terms and agree.');
    check(!$aid || $doctor == $old['doctor_id'], 'Cancel first to change doctors.');
    $args = [$m->duration($doctor,$day),$doctor, $day, $slot, post('reason', 500), $d['fee_bdt'], $days, $pid];
    if ($aid) {
        $m->query(
            "UPDATE appointments SET duration_minutes=?,doctor_id=?,appointment_date=?,appointment_time=?,reason=?,fee_bdt=?,access_days_at_consent=?,patient_id=?,status='scheduled',revoked=0 WHERE id=?",
            ...array_merge($args, [$aid]),
        );
    } else {
        $m->query(
            'INSERT INTO appointments(duration_minutes,doctor_id,appointment_date,appointment_time,reason,fee_bdt,access_days_at_consent,patient_id) VALUES(?,?,?,?,?,?,?,?)',
            ...$args,
        );
        $aid = $m->id();
    }
    $m->query(
        "INSERT INTO patient_consents(patient_id,appointment_id,consent_type,wording,access_days) VALUES(?,?,'records',?,?)",
        $pid,
        $aid,
        "Allow this doctor to see my records until $days days after this visit.",
        $days,
    );
    foreach (['first', 'second'] as $kind) {
        $when = strtotime("$day $slot") - 3600 * $cfg["reminder_{$kind}_hours"];
        if ($when > time()) {
            $m->query(
                "INSERT INTO sms_reminders(appointment_id,reminder_type,send_at) VALUES(?,?,?) ON DUPLICATE KEY UPDATE send_at=VALUES(send_at),status='scheduled',attempts=0,sent_at=NULL",
                $aid,
                $kind,
                date('Y-m-d H:i:s', $when),
            );
        }
    }
    foreach ([$uid, $d['user_id']] as $who) {
        $m->notify($who, "Appointment #$aid scheduled for $day at $slot.");
    }
    $message = "Appointment #$aid saved.";
} elseif ($op === 'revoke') {
    $m->query('UPDATE appointments SET revoked=1 WHERE patient_id=? AND doctor_id=?', $pid, num('id'));
} elseif ($op === 'allergy') {
    check(in_array(post('severity'),['mild','moderate','severe']));
    $m->query(
        'INSERT INTO patient_allergies(patient_id,allergen_id,reaction,severity) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE severity=VALUES(severity),reaction=VALUES(reaction),is_active=1',
        $pid,
        num('allergen'),
        post('reaction'),post('severity'),
    );
} elseif ($op === 'remove') {
    $m->query('UPDATE patient_allergies SET is_active=0 WHERE patient_id=? AND id=?', $pid, num('id'));
} elseif ($op === 'upload') {
    storeDocument($m,$pid,$uid);
} else {check(false);}
