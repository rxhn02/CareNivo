<?php
// Read the original HTML without editing any frontend source files.
function templateHtml($file){
    $html=file_get_contents(APP.'/../'.$file);
    $html=str_replace(['../../','src="shared/','href="shared/css/'],['../','src="../shared/','href="../shared/css/'],$html);
    $html=preg_replace('~<script [^>]*(demo-forms|queue)\.js[^>]*></script>~','',$html);
    return str_replace('</head>','<style>.scroll{overflow:auto;max-width:100%}.inline{display:inline-block;margin:4px 6px 4px 0}.acts{flex-wrap:wrap}details{margin:12px 0}summary{cursor:pointer;color:var(--teal);font-weight:600}section.card{overflow-wrap:anywhere}.card form{margin-block:10px}.card input[type=checkbox]{height:auto}fieldset{border:1px solid var(--bd);padding:14px;margin:12px 0;border-radius:10px}@media print{.noprint,.side,.top,button,form{display:none!important}.main{margin:0!important}.card{box-shadow:none}}</style></head>',$html);
}
require APP.'/Core/flash.php';
function publicLinks($html){
    return preg_replace_callback('~href="(?:\.\./|shared/html/)?([a-z-]+)\.html"~',function($match){
        $target=['index'=>'welcome','verify-email'=>'activate','reset'=>'activate'][$match[1]]??$match[1];
        return 'href="index.php?action='.$target.'"';
    },$html);
}
if($role==='guest'){
    $file=$page==='welcome'?'index.html':'shared/html/'.(in_array($page,['activate','forgot'])?'login':$page).'.html';
    $html=publicLinks(templateHtml($file));
    if(in_array($page,['welcome','help','terms','privacy'])){
        echo str_replace(['support@carenivo.test','<footer'],[e($cfg['support_email']),'<p class="alt"><a href="?action=waiting">Waiting room</a></p><footer'],$html);
        return;
    }
    if($page==='register'){
        $html=str_replace('1 day and 1 hour before',$cfg['reminder_first_hours'].' and '.$cfg['reminder_second_hours'].' hours before',$html);
    }
    echo strstr($html,'<form',true);
    messages();
    form($page);
    if(in_array($page,['login','register'])){
        $inner=explode('</form>',preg_split('/<form[^>]*>/',$html,2)[1])[0];
        echo preg_replace('/<input name="csrf_token"[^>]*>/','',$inner);
        echo '</form><p class="alt"><a href="?action=activate">Use an invitation or verification code</a></p>';
        if($page==='login'){
            echo '<details><summary>Demo accounts · Fill in email</summary>';
            foreach($m->all('SELECT role,full_name,email FROM users WHERE id BETWEEN 1 AND 11 ORDER BY role,id') as $demo){
                if(!str_ends_with($demo['email'],'@carenivo.test'))continue;
                echo '<p>'.e(ucfirst($demo['role']).' · '.$demo['full_name'].' · '.$demo['email']).' <button type="button" class="btn o" data-email="'.e($demo['email']).'" onclick="document.querySelector(&quot;[name=email]&quot;).value=this.dataset.email;document.querySelector(&quot;[name=password]&quot;).focus()">Fill in</button></p>';
            }
            echo '</details>';
        }
    }else{
        echo '<h1>'.e($menu[$page]).'</h1>';
        if($page==='activate'){
            field('code',getenv('CARENIVO_MAIL')==='php'?'Code from email':'Code from storage/logs/mail.log');
            field('password','Password · 10 characters minimum','password');
            field('password_confirm','Confirm password','password');
            endform('Activate or reset');
            form('resend');field('email','Pending account email','email');endform('Resend invitation or verification');
        }else{
            field('email','Account email','email');endform('Request code');
        }
        echo '<p><a href="?action=login">Back to sign in</a></p>';
    }
    echo '</div></div></div><script src="../shared/js/public.js"></script></body></html>';
    return;
}
$names=[
 'patient'=>['dashboard'=>'home','doctors'=>'book','appointments'=>'appointments','records'=>'records','sharing'=>'sharing','profile'=>'profile'],
 'doctor'=>['today'=>'home','patients'=>'history','availability'=>'hours','profile'=>'profile'],
 'lab'=>['requests'=>'home','reports'=>'reports','profile'=>'profile'],
 'admin'=>['home'=>'home','patients'=>'patients','doctors'=>'doctors','lab'=>'labs','tests'=>'tests','activity'=>'activity','messages'=>'messages','settings'=>'settings']
];
$links=$names[$role];
$file=array_search($page,$links,true)?:array_key_first($links);
$html=templateHtml("$role/html/$role-$file.html");
$head=strstr($html,'<header class="top">',true);
foreach($links as $key=>$route)$head=str_replace("$role-$key.html","?action=$route",$head);
$head=str_replace('../shared/html/help.html','?action=help',$head);
$head=preg_replace('~<form [^>]*logout-form[^>]*>.*?</form>~s','<form class="logout-form" method="post"><input type="hidden" name="csrf_token" value="'.App\Core\Security::csrf().'"><button name="op" value="logout">Sign out</button></form>',$head);
echo $head;
$unread=$m->value('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0',$uid);
?>
<header class="top"><span>CareNivo / <?=e($menu[$page])?></span>
<div class="rt"><a href="?action=alerts">Notifications (<?=$unread?>)</a>
<a class="user" href="?action=profile"><span class="av"><?=e(mb_substr($u['full_name'],0,1))?></span><?=e($u['full_name'])?></a></div></header>
<main class="wrap">
<?php
messages();
echo '<h1>'.e($menu[$page]).'</h1><p class="sub">'.date('l, j F Y').' · Dhaka</p>';
if($page==='alerts'){
    [$q,$status]=filters('Find a notification',statusList(['read','new']));
    button('read','Mark all read');
    $alerts=$m->all("SELECT IF(is_read,'Read','New') AS status,title,created_at FROM notifications WHERE user_id=? ORDER BY id DESC",$uid);
    gridTable(array_values(array_filter($alerts,fn($row)=>matchesRow($row,$q)&&(!$status||strtolower($row['status'])===$status))));
}elseif($page==='profile'){
    card('Personal details',$u['email']);form('profile');
    field('name','Full name','text',$u['full_name']);field('phone','Phone','tel',$u['phone']);
    if($role==='lab')echo '<p>Laboratory · '.e($m->value('SELECT l.name FROM laboratory_staff s JOIN laboratories l ON s.laboratory_id=l.id WHERE s.user_id=?',$uid)?:'CareNivo Lab').'</p>';
    if($did){
        $doc=$m->one('SELECT * FROM doctors WHERE id=?',$did);
        echo '<p>Registration · '.e($doc['registration_number']).'</p>';
        foreach(['qualification','specialty','chamber','room'] as $k)field($k,ucfirst($k),'text',$doc[$k],in_array($k,['room','specialty'])?'required':'');
        field('fee','Fee (BDT)','number',(int)$doc['fee_bdt'],'required min="0"');
    }
    if($pid){
        $p=$m->one('SELECT * FROM patients WHERE id=?',$pid);
        field('dob','Date of birth','date',$p['date_of_birth']);
        selectBox('gender','Gender',[''=>'Unspecified']+statusList(['male','female','other']),$p['gender']);
        field('national','Identity number (fictional demo only)','text',$p['national_id'],'');
        field('address','Address','text',$p['address'],'');
        echo '<h2>Health details</h2>';
        field('contact','Emergency contact','text',$p['emergency_contact'],'');
        field('blood','Blood group','text',$p['blood_group'],'maxlength="5"');
        field('emergency','Emergency phone','tel',$p['emergency_phone'],'');
        echo '<button class="btn o" name="section" value="health">Save health details</button> <a href="?action=records">Manage allergies</a><h2>Reminder settings</h2>';
        echo '<label class="chk"><input type="checkbox" data-reminder-master name="sms_reminders" '.($p['sms_reminders']?'checked':'').'> SMS reminders (local log)</label>';
    }
    if($pid){
        foreach(['first'=>'remind_1day','second'=>'remind_1hour'] as $key=>$column){
            echo '<label class="chk"><input type="checkbox" data-reminder-part name="'.$key.'" '.($p[$column]?'checked':'').'> '.$cfg['reminder_'.$key.'_hours'].($cfg['reminder_'.$key.'_hours']==1?' hour':' hours').' before the appointment</label>';
        }
    }
    if($pid)echo '<button class="btn o" name="section" value="reminders">Save reminder settings</button><p>Section buttons save only that section. Save profile saves all sections together.</p>';
    endform('Save profile');closeCard();
    card('Change email',$u['email']);form('change_email');field('new_email','New email','email');field('current','Verify password','password');endform('Send email code');
    if($u['pending_email']){form('confirm_email');field('code','Code for '.$u['pending_email']);endform('Confirm new email');}
    closeCard();
    card('Change password');form('password');field('current','Current password','password');
    field('password','New password','password');field('password_confirm','Repeat new password','password');endform('Update password');closeCard();
}elseif($page==='help'){
    card('Contact the clinic',$cfg['support_email']);closeCard();
}else require APP.'/Views/'.$role.'.php';
?>
</main></div>
<script src="../shared/js/offline.js"></script>
<script src="../<?=$role?>/js/<?=$role?>.js"></script>
<?php require APP.'/Views/ajax.php'; ?>
</body></html>
