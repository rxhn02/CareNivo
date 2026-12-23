<?php
// Old example IDs do not identify live records. Link to the signed-in user's list instead.
$legacy=[
    'patient-dashboard'=>'home','patient-doctors'=>'book','patient-book'=>'book','patient-reschedule'=>'appointments',
    'patient-appointment'=>'appointments','patient-appointments'=>'appointments','patient-appointments-completed'=>'appointments&filter=completed',
    'patient-appointments-cancelled'=>'appointments&filter=cancelled','patient-sharing'=>'sharing','patient-notifications'=>'alerts',
    'patient-prescription'=>'records&filter=rx','patient-prescription-2'=>'records&filter=rx',
    'patient-visit'=>'records&filter=visit','patient-visit-2'=>'records&filter=visit',
    'patient-prescriptions'=>'records&filter=rx','patient-report'=>'records&filter=report','patient-labtests'=>'records&filter=request',
    'doctor-availability'=>'hours','doctor-patients'=>'history','doctor-patient-history'=>'history',
    'admin-patients'=>'patients','admin-patient'=>'patients','admin-doctors'=>'doctors','admin-doctor'=>'doctors',
    'admin-lab'=>'labs','admin-lab-staff'=>'labs','admin-tests'=>'tests','admin-activity'=>'activity',
    'admin-settings'=>'settings','admin-messages'=>'messages','lab-reports'=>'reports'
];
$key=queryText('legacy');
if(!$uid||!str_starts_with($key,$role.'-'))go($uid?'home':'login');
if(str_ends_with($key,'-profile'))go('profile');
go($legacy[$key]??($pid?'records':'home'));
