<?php
function messages(){
    foreach(['error'=>'rd','message'=>'ok'] as $k=>$class){
        if(isset($_SESSION[$k]))echo '<div role="alert" class="alert '.$class.'">'.e($_SESSION[$k]).'</div>';
        unset($_SESSION[$k]);
    }
}
