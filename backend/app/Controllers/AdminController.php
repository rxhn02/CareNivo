<?php
switch ($op) {
    case 'staff':
        $kind = post('role');
        $email = post('email', 190);
        check(
            in_array($kind, ['doctor', 'lab']) && filter_var($email, FILTER_VALIDATE_EMAIL),
            'Check role and email.',
        );
        $m->query(
            "INSERT INTO users(role,full_name,email,password_hash,status) VALUES(?,?,?,?,'pending')",
            $kind,
            post('name', 120),
            $email,
            password_hash(bin2hex(random_bytes(18)), PASSWORD_DEFAULT),
        );
        $who = $m->id();
        $phone=post('phone',30,false);
        if($phone!==''){
            check(preg_match('/^[+0-9 -]{8,20}$/D',$phone),'Check phone number.');
            $m->query('UPDATE users SET phone=? WHERE id=?',$phone,$who);
        }
        if ($kind === 'doctor') {
            $m->query(
                'INSERT INTO doctors(user_id,specialty,registration_number,room,fee_bdt) VALUES(?,?,?,?,?)',
                $who,
                post('specialty', 100),
                post('registration', 80),
                post('room', 40),
                num('fee', 0, 999999),
            );
        } else {
            $m->query('INSERT INTO laboratory_staff(user_id) VALUES(?)', $who);
        }
        issueCode($m, $who, $email, 'invite', $cfg['invite_hours']);
        $message = 'Invitation issued. Check the configured mailbox.';
        $next = 'home';
        break;
    case 'verify':
        check($m->query('UPDATE doctors SET registration_verified=1 WHERE user_id=?', num('id'))->rowCount());
        break;
    case 'suspend':
    case 'restore':
        check(
            $m
                ->query(
                    "UPDATE users SET session_version=session_version+1,status=?,failed_attempts=0,locked_until=NULL WHERE id=? AND role<>'admin' AND email_verified=1",
                    $op === 'suspend' ? 'suspended' : 'active',
                    num('id'),
                )
                ->rowCount(),
            'Account unavailable.',
        );
        break;
    case 'test':
        $m->query(
            'INSERT INTO lab_tests(test_name,sample) VALUES(?,?) ON DUPLICATE KEY UPDATE sample=VALUES(sample),is_active=1',
            post('name', 150),
            post('sample', 80),
        );
        break;
    case 'toggle':
        $m->query('UPDATE lab_tests SET is_active=1-is_active WHERE id=?', num('id'));
        break;
    case 'settings':
        $email = post('support_email', 190);
        check(filter_var($email, FILTER_VALIDATE_EMAIL), 'Invalid email.');
        $m->query(
            'UPDATE settings SET slot_minutes=?,cancel_hours=?,access_days=?,session_minutes=?,invite_hours=?,reminder_first_hours=?,reminder_second_hours=?,queue_avg_minutes=?,support_email=? WHERE id=1',
            num('slot_minutes', 5, 120),
            num('cancel_hours', 0, 72),
            num('access_days', 1, 365),
            num('session_minutes', 1, 240),
            num('invite_hours', 1, 168),
            num('reminder_first_hours', 1, 168),
            num('reminder_second_hours', 1, 168),num('queue_avg_minutes',1,120),
            $email,
        );
        break;
    default:
        require __DIR__ . '/Management.php';
}
