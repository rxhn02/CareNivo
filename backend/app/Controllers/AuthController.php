<?php
function newHash()
{
    $p = post('password', 72);
    check(
        strlen($p) >= 10 && $p === post('password_confirm', 72),
        'Passwords must match and contain at least 10 characters.',
    );
    return password_hash($p, PASSWORD_DEFAULT);
}
// Classroom mail delivery. Only the local operator reads the codes.
function issueCode($m, $uid, $email, $purpose, $hours)
{
    $token = bin2hex(random_bytes(20));
    $m->query('UPDATE password_tokens SET used_at=NOW() WHERE user_id=? AND used_at IS NULL', $uid);
    $m->query(
        'INSERT INTO password_tokens(user_id,purpose,token_hash,expires_at) VALUES(?,?,?,DATE_ADD(NOW(),INTERVAL ? HOUR))',
        $uid,
        $purpose,
        hash('sha256', $token),
        $hours,
    );
    check(deliver('mail',$email,"$purpose $token"),'Delivery failed. Check mail configuration or local log permissions.');
}
function auth($m, $op, $cfg)
{
    if ($op === 'activate') {
        $t = $m->one(
            'SELECT * FROM password_tokens WHERE token_hash=? AND used_at IS NULL AND expires_at>NOW() FOR UPDATE',
            hash('sha256', post('code')),
        );
        check($t && $t['purpose']!=='change', 'Invalid or expired code.');
        $m->query(
            "UPDATE users SET session_version=session_version+1,status=IF(status='pending','active',status),email_verified=1,password_hash=?,failed_attempts=0,locked_until=NULL WHERE id=?",
            newHash(),
            $t['user_id'],
        );
        $m->query('UPDATE password_tokens SET used_at=NOW() WHERE user_id=? AND used_at IS NULL', $t['user_id']);
        return ['login', 'Password saved. You can sign in.'];
    }
    $email = strtolower(post('email', 190));
    check(filter_var($email, FILTER_VALIDATE_EMAIL), 'Enter a valid email.');
    $a = $m->one('SELECT * FROM users WHERE email=? FOR UPDATE', $email);
    if (in_array($op,['forgot','resend'])) {
        if (
            $a && ($op==='forgot'||$a['status']==='pending') &&
            !$m->value(
                'SELECT COUNT(*) FROM password_tokens WHERE user_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 MINUTE)',
                $a['id'],
            )
        ) {
            issueCode($m, $a['id'], $email, $op==='forgot'?'reset':'resend', $cfg['invite_hours']);
        }
        return ['activate', 'If eligible, check your account code delivery.'];
    }
    if ($op === 'register') {
        check(!$a, 'This email is already registered.');
        $dob = post('date_of_birth');
        check(
            validDateInput($dob) &&
                $dob <= date('Y-m-d', strtotime('-18 years')) &&
                $dob >= '1900-01-01' &&
                isset($_POST['agree_terms']),
            'This teaching demo accepts adult registrations with consent.',
        );
        $m->query(
            "INSERT INTO users(full_name,email,password_hash,role,status) VALUES(?,?,?,'patient','pending')",
            post('full_name', 120),
            $email,
            newHash(),
        );
        $user = $m->id();
        $m->query(
            'INSERT INTO patients(user_id,date_of_birth,health_card_no) VALUES(?,?,?)',
            $user,
            $dob,
            'CN-' . str_pad($user, 6, '0', STR_PAD_LEFT),
        );
        $phone = post('phone', 11);
        $gender = post('gender', 8, false);
        check(
            preg_match('/^01[0-9]{9}$/D', $phone) && in_array($gender, ['', 'male', 'female', 'other']),
            'Check phone and gender.',
        );
        $m->query('UPDATE users SET phone=? WHERE id=?', $phone, $user);
        $m->query(
            'UPDATE patients SET gender=?,address=?,national_id=?,sms_reminders=? WHERE user_id=?',
            $gender ?: null,
            post('address', 200, false),
            post('national_id', 40, false),
            isset($_POST['sms_reminders']) ? 1 : 0,
            $user,
        );
        issueCode($m, $user, $email, 'verify', $cfg['invite_hours']);
        return [
            'activate',
            getenv('CARENIVO_MAIL')==='php'?'Registration saved. Check your email.':'Registration saved. Copy the code from storage/logs/mail.log and confirm your password.',
        ];
    }
    check($op === 'login');
    $locked = $a && strtotime($a['locked_until'] ?? '') > time();
    $ok = $a && !$locked && $a['status'] === 'active' && password_verify(post('password'), $a['password_hash']);
    $m->query(
        'INSERT INTO login_attempts(email,ip_address,attempted_at,success) VALUES(?,?,NOW(),?)',
        $email,
        $_SERVER['REMOTE_ADDR'] ?? '',
        (int) $ok,
    );
    if (!$ok) {
        if ($a && !$locked) {
            $tries = 1 + ($a['locked_until'] ? 0 : $a['failed_attempts']);
            $m->query(
                'UPDATE users SET failed_attempts=?,locked_until=IF(? >= 5,DATE_ADD(NOW(),INTERVAL 10 MINUTE),NULL) WHERE id=?',
                $tries,
                $tries,
                $a['id'],
            );
        }
        return ['login', 'Sign-in failed. Check your details or try again later.'];
    }
    $m->query('UPDATE users SET failed_attempts=0,locked_until=NULL,last_login=NOW() WHERE id=?', $a['id']);
    session_regenerate_id(true);
    $_SESSION = ['uid' => $a['id'], 'version'=>$a['session_version'], 'active' => time(), 'csrf_token' => bin2hex(random_bytes(32))];
    return ['home', ''];
}
