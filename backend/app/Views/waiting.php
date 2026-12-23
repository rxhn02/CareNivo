<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>CareNivo · Waiting room</title>
<link rel="stylesheet" href="../shared/css/public.css"></head>
<body><main class="wrap"><h1>CareNivo · Waiting room</h1>
<p class="sub">Today · <?=date('j F Y')?> · Serial numbers refresh every five seconds</p>
<?php messages(); ?>
<div class="grid g2">
<?php foreach($m->all("SELECT d.id,d.room,u.full_name FROM doctors d JOIN users u ON d.user_id=u.id WHERE u.status='active' AND registration_verified=1") as $doctor){
    card($doctor['full_name'],'Room '.$doctor['room']);
    echo '<h2 data-live="'.$doctor['id'].'">Checking queue…</h2>';
    if($role==='doctor'&&$doctor['id']==$m->value('SELECT id FROM doctors WHERE user_id=?',$uid)){
        foreach(['call'=>'Call next patient','back'=>'Go back one','reset_queue'=>'Reset demo queue'] as $command=>$caption){
            form($command,['board'=>1],'class="inline" action="?action=home"');
            if($command==='reset_queue')echo '<label><input name="confirmed" type="checkbox" required>Return unfinished visits to waiting</label>';
            endform($caption,'o');
        }
    }
    closeCard();
} ?>
</div><a href="index.php">Return to CareNivo</a></main>
<?php require __DIR__.'/ajax.php';?></body></html>
