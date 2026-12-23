<?php
// Read-only classroom installation check. Run from a command prompt.
if (PHP_SAPI !== 'cli') {
    exit();
}
require dirname(__DIR__) . '/app/Core/Database.php';
require dirname(__DIR__) . '/app/Models/Clinic.php';
require dirname(__DIR__) . '/app/Core/forms.php';
date_default_timezone_set('Asia/Dhaka');
$m = new Clinic(App\Core\Database::connection());
foreach (['pdo_mysql', 'mbstring', 'fileinfo'] as $ext) {
    check(extension_loaded($ext), "Enable $ext");
}
foreach (
    [
        'users',
        'appointments',
        'lab_requests',
        'lab_reports',
        'notifications',
        'admin_activity',
        'documents',
        'drafts',
    ]
    as $table
) {
    echo "$table rows: " . $m->value("SELECT COUNT(*) FROM $table") . PHP_EOL;
}
check($m->value('SELECT COUNT(DISTINCT role) FROM users') == 4, 'Import the demo accounts.');
check($m->value("SELECT COUNT(*) FROM users WHERE role='lab'") >= 2, 'Need a second technician.');
check(is_writable(dirname(__DIR__) . '/storage/logs'), 'Allow local log writes.');
check(!$m->slots(1, '2000-01-01', 1), 'Past dates should not be available.');
echo "Setup checks passed.\n";
