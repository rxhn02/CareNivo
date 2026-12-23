<?php
use App\Core\Database;
use App\Core\Security;
define('APP', dirname(__DIR__) . '/app');
require APP . '/Core/Database.php';
require APP . '/Core/Security.php';
require APP . '/Core/forms.php';
require APP . '/Core/Delivery.php';
require APP . '/Models/Clinic.php';
require APP . '/Models/Parameters.php';
require APP . '/Controllers/AuthController.php';
date_default_timezone_set('Asia/Dhaka');
session_name('CareNivoV3');
Security::startSession();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
try {
    $db = Database::connection();
    $m = new Clinic($db);
    $cfg = $m->one('SELECT * FROM settings WHERE id=1');
    $uid = $_SESSION['uid'] ?? 0;
    $u = $uid ? $m->one("SELECT * FROM users WHERE id=? AND status='active'", $uid) : [];
    $role = $u['role'] ?? 'guest';
    $page = $_GET['action'] ?? ($uid ? 'home' : 'welcome');
    if ($uid && (!$u || ($_SESSION['version']??-1)!=$u['session_version'] || time() - $_SESSION['active'] > $cfg['session_minutes'] * 60)) {
        $_SESSION = [];
        session_regenerate_id(true);
        go('login', 'Session ended. Sign in again.');
    }
    if ($uid && $page !== 'queue') {
        $_SESSION['active'] = time();
    }
    if($_SERVER['REQUEST_METHOD']==='GET' && $page==='waiting'){
        require APP.'/Core/flash.php';
        require APP.'/Views/waiting.php';exit;
    }
    if($_SERVER['REQUEST_METHOD']==='GET' && $page==='queue'){
        header('Content-Type: application/json');
        echo json_encode($m->queue((int)($_GET['id']??0)));exit;
    }
    if($uid && in_array($page,['login','welcome','register','activate','forgot'],true))go('home');
    $menus = [
        'guest' => [
            'welcome' => 'Home',
            'login' => 'Sign in',
            'register' => 'Register',
            'forgot' => 'Reset password',
            'activate' => 'Use code',
            'help' => 'Help',
            'terms' => 'Terms',
            'privacy' => 'Privacy',
        ],
        'patient' => [
            'home' => 'Your health overview',
            'appointments' => 'Appointments',
            'book' => 'Book a visit',
            'records' => 'My records',
            'sharing' => 'Record access',
        ],
        'doctor' => ['home' => 'Visits & queue', 'hours' => 'Availability', 'history' => 'Patient records'],
        'admin' => [
            'home' => 'Accounts',
            'patients' => 'Patients',
            'doctors' => 'Doctors',
            'labs' => 'Lab staff',
            'messages' => 'Reminder log',
            'staff' => 'Add staff',
            'tests' => 'Lab tests',
            'settings' => 'Settings',
            'activity' => 'Activity',
        ],
        'lab' => ['home' => 'Requests', 'reports' => 'Released reports'],
    ];
    $menu = $menus[$role];
    if ($uid) {
        $menu += ['help' => 'Help'] + ['profile' => 'My profile', 'alerts' => 'Notifications'];
    }
    $extra = match ($role) {
        'patient' => ['slots', 'queue', 'download'],
        'doctor' => ['queue','slots','download'],
        default => [],
    };
    if (!is_string($page) || (!isset($menu[$page]) && !in_array($page, $extra, true))) {
        Security::abort(403, 'Sign in with the appropriate account.');
    }
    $pid = $role === 'patient' ? (int) $m->value('SELECT id FROM patients WHERE user_id=?', $uid) : 0;
    $did = $role === 'doctor' ? (int) $m->value('SELECT id FROM doctors WHERE user_id=?', $uid) : 0;
    $id = (int) ($_GET['id'] ?? 0);
    if(isset($_GET['legacy']))require APP.'/Core/legacy.php';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        Security::verifyCsrf();
        $op = post('op', 40);
        $next = $page . ($id ? '&id=' . $id : '');
        $message = 'Saved successfully.';
        $db->beginTransaction();
        if ($role === 'guest') {
            [$next, $message] = auth($m, $op, $cfg);
        } elseif ($op === 'logout') {
            $_SESSION = [];
            session_regenerate_id(true);
            $next = 'login';
            $message = 'Signed out.';
        } elseif ($op === 'profile' && $pid && isset($_POST['section'])) {
            if(post('section')==='health'){
                $m->query('UPDATE patients SET blood_group=?,emergency_contact=?,emergency_phone=? WHERE id=?',post('blood',5,false),post('contact',120,false),post('emergency',30,false),$pid);
                $message='Health details saved.';
            }else{
                check(post('section')==='reminders');
                check(!isset($_POST['sms_reminders'])||isset($_POST['first'])||isset($_POST['second']),'Choose at least one reminder time.');
                $m->query('UPDATE patients SET sms_reminders=?,remind_1day=?,remind_1hour=? WHERE id=?',isset($_POST['sms_reminders'])?1:0,isset($_POST['first'])?1:0,isset($_POST['second'])?1:0,$pid);
                $message='Reminder settings saved.';
            }
        } elseif ($op === 'profile') {
            $phone = post('phone', 30);
            check(preg_match('/^[+0-9 -]{8,20}$/D', $phone), 'Enter a valid phone number.');
            $m->query('UPDATE users SET full_name=?,phone=? WHERE id=?', post('name', 120), $phone, $uid);
            if($did){
                $m->query('UPDATE doctors SET qualification=?,specialty=?,chamber=?,room=?,fee_bdt=? WHERE id=?',
                    post('qualification',160,false),post('specialty',100),post('chamber',160,false),post('room',40),num('fee',0,999999),$did);
            }
            if ($pid) {
                check(!isset($_POST['sms_reminders'])||isset($_POST['first'])||isset($_POST['second']),'Choose at least one reminder time.');
                $dob=post('dob');
                check(validDateInput($dob)&&$dob>='1900-01-01'&&$dob<=date('Y-m-d',strtotime('-18 years')),'Enter an adult date of birth.');
                $gender=post('gender',10,false);
                check(in_array($gender,['','male','female','other']));
                $m->query('UPDATE patients SET date_of_birth=?,gender=?,emergency_contact=?,national_id=? WHERE id=?',$dob,$gender?:null,post('contact',120,false),post('national',40,false),$pid);
                $m->query(
                    'UPDATE patients SET address=?,blood_group=?,emergency_phone=?,sms_reminders=?,remind_1day=?,remind_1hour=? WHERE id=?',
                    post('address', 255, false),
                    post('blood', 5, false),
                    post('emergency', 30, false),
                    isset($_POST['sms_reminders']) ? 1 : 0,
                    isset($_POST['first']) ? 1 : 0,
                    isset($_POST['second']) ? 1 : 0,
                    $pid,
                );
            }
        } elseif($op==='change_email'){
            check(password_verify(post('current'),$u['password_hash']),'Incorrect password.');
            $email=strtolower(post('new_email',190));
            check(filter_var($email,FILTER_VALIDATE_EMAIL)&&!$m->value('SELECT id FROM users WHERE email=?',$email),'Choose an available email.');
            $m->query('UPDATE users SET pending_email=? WHERE id=?',$email,$uid);
            issueCode($m,$uid,$email,'change',$cfg['invite_hours']);
            $message='Confirm the new address with the account code.';
        } elseif($op==='confirm_email'){
            check($u['pending_email']&&$m->query("UPDATE password_tokens SET used_at=NOW() WHERE token_hash=? AND user_id=? AND purpose='change' AND used_at IS NULL AND expires_at>NOW()",hash('sha256',post('code')),$uid)->rowCount(),'Invalid or expired code.');
            $m->query('UPDATE users SET email=pending_email,pending_email=NULL WHERE id=?',$uid);
        } elseif ($op === 'password') {
            check(password_verify(post('current'), $u['password_hash']), 'Incorrect current password.');
            $m->query('UPDATE users SET password_hash=?,session_version=session_version+1 WHERE id=?', newHash(), $uid);
            $m->query('UPDATE password_tokens SET used_at=NOW() WHERE user_id=? AND used_at IS NULL',$uid);
            $_SESSION['version']++;
        } elseif ($op === 'read') {
            $m->query('UPDATE notifications SET is_read=1 WHERE user_id=?', $uid);
        } elseif ($op === 'draft' && in_array($role, ['doctor', 'lab'])) {
            $key = post('item', 70);
            check(preg_match('/^(visit|result)-([0-9]+)$/D', $key,$match));
            if ($role==='doctor') {
                $owner=$m->value("SELECT patient_id FROM appointments WHERE id=? AND doctor_id=? AND status='scheduled' FOR UPDATE",$match[2],$did);
                check($match[1]==='visit'&&$owner&&$m->chartAllowed($did,$owner),'Visit unavailable.');
            } else {
                check($match[1]==='result'&&$m->value("SELECT id FROM lab_requests WHERE id=? AND status='sample_taken' FOR UPDATE",$match[2]),'Sample unavailable.');
                $draft=json_decode(post('body',8000),true);
                check(is_array($draft)&&($draft['report_version']??null)==$m->value('SELECT MAX(version) FROM lab_reports WHERE request_id=?',$match[2]),'Sample changed.');
            }
            $m->query(
                'REPLACE INTO drafts(user_id,item,body) VALUES(?,?,?)',
                $uid,
                $key,
                post('body', 8000, false),
            );
            $db->commit();
            header('Content-Type: application/json');
            echo '{"ok":true}';
            exit();
        } else {
            require APP . '/Controllers/' . ucfirst($role) . 'Controller.php';
        }
        if ($uid) {
            $m->audit($uid, $op, 'Record ' . (int) ($_POST['id'] ?? 0));
        }
        $db->commit();
        if($role==='doctor'&&isset($_POST['board'])&&in_array($op,['call','back','reset_queue']))$next='waiting';
        go($next, $message);
    }
    if($page==='slots' && $did){
        $owner=$m->value('SELECT patient_id FROM appointments WHERE id=? AND doctor_id=?',(int)($_GET['visit']??0),$did);
        if(!$owner||!$m->chartAllowed($did,$owner))Security::abort(404,'Visit unavailable.');
        header('Content-Type: application/json');echo json_encode($m->slots($did,$_GET['day']??'',$owner));exit;
    }
    if ($page === 'slots' || $page === 'queue') {
        header('Content-Type: application/json');
        echo json_encode(
            $page === 'slots'
                ? $m->slots($id, $_GET['day'] ?? '', $pid, (int) ($_GET['skip'] ?? 0))
                : $m->queue($did ?: $id),
        );
        exit();
    }
    if ($page === 'download') {
        $doc = $m->one('SELECT * FROM documents WHERE id=?', $id);
        if (!$doc || !($pid == $doc['patient_id'] || ($did && $m->chartAllowed($did, $doc['patient_id'])))) {
            Security::abort(404, 'File not found.');
        }
        if ($did) {
            $m->query(
                "INSERT INTO record_access(patient_id,doctor_id,accessed_by,record_type,record_id) VALUES(?,?,?,'file',?)",
                $doc['patient_id'],
                $did,
                $uid,
                $id,
            );
        }
        header('Content-Type: ' . $doc['mime']);
        header(
            'Content-Disposition: attachment; filename="record-' .
                $id .
                '.' .
                ($doc['mime'] === 'application/pdf' ? 'pdf' : 'jpg') .
                '"',
        );
        echo $doc['contents'];
        exit();
    }
    ob_start();
    require APP . '/Views/layout.php';
    ob_end_flush();
} catch (Throwable $ex) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    if (ob_get_level()) {
        ob_end_clean();
    }
    error_log($ex->getMessage());
    if (isset($menu[$page]) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $_SESSION['error'] =
            $ex instanceof DomainException
                ? $ex->getMessage()
                : ($ex->getCode() == '23000'
                    ? 'Duplicate or unavailable entry. Refresh and try again.'
                    : 'Could not save. Check the server log.');
        go($page . ($id ? '&id=' . $id : ''));
    }
    Security::abort(500, 'Check MySQL, database/schema.sql and the PHP error log. See XAMPP.md.');
}
