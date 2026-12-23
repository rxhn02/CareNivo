<?php
use App\Core\Security;
function e($v)
{
    return Security::e((string) $v);
}
function check($ok, $error = 'Invalid selection.')
{
    if (!$ok) {
        throw new DomainException($error);
    }
}
function post($key, $max = 200, $required = true)
{
    $v = $_POST[$key] ?? '';
    check(is_string($v));
    $v = trim($v);
    check(
        (!$required || $v !== '') && mb_strlen($v) <= $max,
        'Check the field “' . str_replace('_', ' ', $key) . '” and its length.',
    );
    return $v;
}
function num($key, $min = 1, $max = 2147483647)
{
    $n = filter_var(post($key), FILTER_VALIDATE_INT);
    check($n !== false && $n >= $min && $n <= $max, "Enter $key between $min and $max.");
    return $n;
}
function validDateInput($s)
{
    return is_string($s) && preg_match('/^\d{4}-\d\d-\d\d$/D', $s) && date('Y-m-d', strtotime($s)) === $s;
}
function go($page, $message = '')
{
    if ($message) {
        $_SESSION['message'] = $message;
    }
    header('Location: index.php?action=' . $page, true, 303);
    exit();
}
function form($op, $ids = [], $extra = '')
{
    echo '<form method="post" ' .
        $extra .
        '><input type="hidden" name="csrf_token" value="' .
        Security::csrf() .
        '"><input type="hidden" name="op" value="' .
        e($op) .
        '">';
    foreach ($ids as $k => $v) {
        echo '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
}
function endform($label, $style = '')
{
    echo '<button class="btn ' . e($style) . '">' . e($label) . '</button></form>';
}
function button($op, $label, $ids = [], $style = 'o')
{
    form($op, $ids, 'class="inline"');
    endform($label, $style);
}
function field($key, $label, $type = 'text', $value = '', $attrs = 'required')
{
    echo '<label>' .
        e($label) .
        '<input name="' .
        e($key) .
        '" type="' .
        $type .
        '" value="' .
        e($value) .
        '" ' .
        $attrs .
        '></label>';
}
function selectBox($key, $label, $options, $current = null)
{
    echo '<label>' . e($label) . '<select name="' . $key . '" '.(in_array($key,['gender','filter'])?'':'required').'>';
    foreach ($options as $id => $title) {
        echo '<option value="' .
            e($id) .
            '" ' .
            ((string) $id === (string) $current ? 'selected' : '') .
            '>' .
            e($title) .
            '</option>';
    }
    echo '</select></label>';
}
function card($title, $subtitle = '')
{
    echo '<section class="card"><h2>' . e($title) . '</h2>';
    if ($subtitle !== '') {
        echo '<p>' . e($subtitle) . '</p>';
    }
}
function closeCard()
{
    echo '</section>';
}
function gridTable($rows)
{
    if (!$rows) {
        echo '<p>No entries yet.</p>';
        return;
    }
    echo '<div class="scroll"><table><thead><tr>';
    foreach (array_keys($rows[0]) as $key) {
        echo '<th>' . e(ucfirst(str_replace('_', ' ', $key))) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($row as $v) {
            echo '<td>' . e($v) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}

function queryText($key){
    $s=$_GET[$key]??'';
    return is_string($s)?trim(mb_substr($s,0,150)):'';
}
function filters($label,$options=[],$keep=[],$filterLabel='Filter'){
    global $page;
    $q=queryText('q');
    $status=queryText('filter');
    $args=['action'=>$page]+$keep;
    echo '<form method="get" class="card noprint"><div class="acts">';
    foreach($args as $k=>$v)echo '<input type="hidden" name="'.e($k).'" value="'.e($v).'">';
    field('q',$label,'search',$q,'maxlength="150"');
    if($options)selectBox('filter',$filterLabel,[''=>'All']+$options,$status);
    echo '<button class="btn">Search</button><a href="?'.e(http_build_query($args)).'">Clear</a></div></form>';
    return [$q,$status];
}
function matchesRow($row,$q){
    return $q===''||mb_stripos(implode(' ',array_values($row)),$q)!==false;
}
function printButton(){
    echo '<button type="button" class="btn o noprint" onclick="window.print()">Print</button>';
}
function statusList($a){return array_combine($a,array_map(fn($v)=>ucfirst(str_replace('_',' ',$v)),$a));}
function storeDocument($m,$patient,$uid,$external=false){
    $f=$_FILES['file']??[];
    check($f && $f['error']===0 && $f['size']<=2097152 && is_uploaded_file($f['tmp_name']),'Choose a PDF or JPEG up to 2 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    check(in_array($mime,['application/pdf','image/jpeg']),'Only PDF and JPEG are supported.');
    $date=$external?post('report_date'):date('Y-m-d');
    check(validDateInput($date)&&$date<=date('Y-m-d'),'Invalid report date.');
    $m->query('INSERT INTO documents(patient_id,title,mime,contents,report_date,report_type,received_from,notes,uploaded_by) VALUES(?,?,?,?,?,?,?,?,?)',
        $patient,post('title',100),$mime,file_get_contents($f['tmp_name']),$date,
        $external?post('report_type',70):'Patient upload',$external?post('source',120):null,
        $external?post('notes',1000,false):null,$uid);
}
