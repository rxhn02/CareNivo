<?php
if (PHP_SAPI !== 'cli') {
    exit();
}
date_default_timezone_set('Asia/Dhaka');
// Local no-cost SMS simulation: records reminder text in storage/logs/sms.log.
// A real SMS gateway requires a provider account, API key and explicit configuration.
require dirname(__DIR__) . '/app/Core/Database.php';
require dirname(__DIR__).'/app/Core/Delivery.php';
use App\Core\Database;
$db = Database::connection();
$due = $db
    ->query(
        "SELECT sr.id,sr.appointment_id,sr.reminder_type,a.appointment_date,a.appointment_time,u.full_name AS doctor_name,d.room,p.sms_reminders,p.remind_1day,p.remind_1hour,u2.phone AS patient_phone FROM sms_reminders sr JOIN appointments a ON a.id=sr.appointment_id JOIN doctors d ON d.id=a.doctor_id JOIN users u ON u.id=d.user_id JOIN patients p ON p.id=a.patient_id JOIN users u2 ON u2.id=p.user_id WHERE sr.status='scheduled' AND sr.send_at<=NOW() AND a.status='scheduled' AND TIMESTAMP(a.appointment_date,a.appointment_time)>NOW()",
    )
    ->fetchAll();
$log = dirname(__DIR__) . '/storage/logs/sms.log';
foreach ($due as $r) {
    $enabled =
        $r['sms_reminders'] &&
        ($r['reminder_type'] === 'first' ? $r['remind_1day'] : $r['remind_1hour']) &&
        preg_match('/^[0-9+ -]{8,20}$/', $r['patient_phone'] ?? '');
    $claim = $db->prepare(
        "UPDATE sms_reminders SET status='sending',attempts=attempts+1 WHERE id=? AND status='scheduled'",
    );
    $claim->execute([$r['id']]);
    if ($claim->rowCount() !== 1) {
        continue;
    }
    if (!$enabled) {
        $db->prepare(
            "UPDATE sms_reminders SET status='cancelled',error='Reminder preference or phone validation failed' WHERE id=?",
        )->execute([$r['id']]);
        continue;
    }
    $date = date('D j M', strtotime($r['appointment_date']));
    $time = date('H:i', strtotime($r['appointment_time']));
    $msg =
        'CareNivo: Appointment with ' .
        $r['doctor_name'] .
        ' on ' .
        $date .
        ' at ' .
        $time .
        ', Room ' .
        ($r['room'] ?: 'clinic') .
        '. Please arrive 10 minutes early.';
    if(!deliver('sms',$r['patient_phone'],$msg)){
        $db->prepare("UPDATE sms_reminders SET status='failed',error='Delivery failed' WHERE id=?")->execute([$r['id']]);
        continue;
    }
    $db->prepare("UPDATE sms_reminders SET status='sent',sent_at=NOW(),provider_msg_id=? WHERE id=?")->execute([
        (getenv('CARENIVO_SMS_URL')?'API-':'LOCAL-') . (int) $r['id'],
        $r['id'],
    ]);
}
echo count($due)." due reminder(s) checked. See the admin reminder log for status.\n";
