<?php
class Clinic
{
    public function __construct(public PDO $db) {}
    public function query($sql, ...$args)
    {
        $s = $this->db->prepare($sql);
        $s->execute($args);
        return $s;
    }
    public function all($sql, ...$args)
    {
        return $this->query($sql, ...$args)->fetchAll();
    }
    public function one($sql, ...$args)
    {
        return $this->query($sql, ...$args)->fetch() ?: [];
    }
    public function value($sql, ...$args)
    {
        return $this->query($sql, ...$args)->fetchColumn();
    }
    public function id()
    {
        return (int) $this->db->lastInsertId();
    }
    public function notify($uid, $text)
    {
        $this->query('INSERT INTO notifications(user_id,title) VALUES(?,?)', $uid, $text);
    }
    public function audit($uid, $type, $detail = '')
    {
        $this->query(
            'INSERT INTO admin_activity(user_id,action_type,description,ip_address) VALUES(?,?,?,?)',
            $uid ?: null,
            $type,
            $detail,
            $_SERVER['REMOTE_ADDR'] ?? '',
        );
    }
    public function duration($doctor,$day)
    {
        return (int)$this->value('SELECT slot_minutes FROM doctor_weekly_hours WHERE doctor_id=? AND weekday=?',$doctor,date('w',strtotime($day)));
    }
    public function slots($doctor, $day, $patient, $skip = 0)
    {
        if (!validDateInput($day) || $day < date('Y-m-d') || $day > date('Y-m-d', strtotime('+30 days'))) {
            return [];
        }
        $h = $this->one(
            "SELECT h.*,s.cancel_hours FROM doctor_weekly_hours h JOIN doctors d ON h.doctor_id=d.id JOIN users u ON d.user_id=u.id CROSS JOIN settings s
            WHERE d.id=? AND d.registration_verified=1 AND u.status='active' AND h.is_working=1 AND h.weekday=?
            AND NOT EXISTS(SELECT 1 FROM doctor_days_off WHERE doctor_id=d.id AND ? BETWEEN date_from AND date_to)",
            $doctor,
            date('w', strtotime($day)),
            $day,
        );
        if (!$h) {
            return [];
        }
        $busy = $this->query(
            'SELECT active_slot, duration_minutes FROM appointments WHERE active_slot IS NOT NULL AND appointment_date=? AND (doctor_id=? OR patient_id=?) AND id<>?',
            $day,
            $doctor,
            $patient,
            $skip,
        )->fetchAll();
        $slots = [];
        $step = max(5, $h['slot_minutes']) * 60;
        for (
            $t = strtotime($day . ' ' . $h['start_time']);
            $t + $step <= strtotime($day . ' ' . $h['end_time']);
            $t += $step
        ) {
            $clock = date('H:i:s', $t);
            foreach ($busy as $other) {
                $start=strtotime($day.' '.$other['active_slot']);
                if ($t < $start+60*$other['duration_minutes'] && $start < $t+$step) continue 2;
            }
            if ($t <= time() + 3600 * $h['cancel_hours']) {
                continue;
            }
            if ($h['break_start'] && $clock < $h['break_end'] && date('H:i:s', $t + $step) > $h['break_start']) {
                continue;
            }
            $slots[] = substr($clock, 0, 5);
        }
        return $slots;
    }
    public function chartAllowed($doctor, $patient)
    {
        return $this->value(
            "SELECT COUNT(*) FROM appointments WHERE doctor_id=? AND patient_id=? AND revoked=0 AND status IN ('completed','scheduled') AND DATE_ADD(appointment_date, INTERVAL access_days_at_consent DAY)>=CURDATE()",
            $doctor,
            $patient,
        );
    }
    public function queue($did)
    {
        return $this->all(
            "SELECT serial_no,status FROM queue_entries WHERE doctor_id=? AND queue_date=CURDATE() AND status IN ('waiting','called') ORDER BY serial_no",
            $did,
        );
    }
}
