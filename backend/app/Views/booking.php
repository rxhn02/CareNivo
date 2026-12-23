<?php
// Reuse the booking template and its existing summary script.
echo '<div class="grid g21">';
form('book', ['id' => $id, 'days' => $days], 'class="card" id="booking" data-booking');
echo '<h2>Choose a slot</h2><label>Doctor<select name="doctor_id" required>';
foreach ($doctors as $d) {
    if (!isset($options[$d['id']])) {
        continue;
    }
    echo '<option value="' .
        $d['id'] .
        '" data-degree="' .
        e($d['qualification']) .
        '" data-fee="' .
        e($d['fee_bdt']) .
        '" data-room="Room ' .
        e($d['room']) .
        '">' .
        e($options[$d['id']]) .
        '</option>';
}
echo '</select></label>';
field(
    'day',
    'Visit date',
    'date',
    $date,
    'required min="' . date('Y-m-d') . '" max="' . date('Y-m-d', strtotime('+30 days')) . '"',
);
echo '<p class="label">Available times</p><div id="times" class="slots" role="radiogroup">';
foreach ($m->slots(array_key_first($options), $date, $pid, $id) as $clock) {
    echo '<label><input type="radio" required name="appointment_time" value="' .
        $clock .
        '"><span>' .
        $clock .
        '</span></label>';
}
echo '</div><p class="hint">Changes close ' . $cfg['cancel_hours'] . ' hours before your appointment.</p>';
echo '<label>Reason for visit<textarea required maxlength="500" name="reason">' .
    e($old['reason'] ?? '') .
    '</textarea></label>';
$template = templateHtml('patient/html/patient-book.html');
$tail = explode('</main>', strstr($template, '<label class="chk"><input name="agree_terms"'))[0];
$tail = str_replace(
    [
        'name="agree_terms"',
        'patient-profile.html',
        'data-setting="access_days">90',
        'Sun 1 Nov 2026',
        'Confirm booking',
    ],
    [
        'name="agree"',
        '?action=profile',
        'data-setting="access_days">' . $days,
        $date,
        $id ? 'Save new time' : 'Confirm booking',
    ],
    $tail,
);
echo preg_replace(
    '~<p class="hint">If SMS.*?</p>~',
    '<p class="hint">Optional reminders use the local demo log.</p>',
    $tail,
);
