<?php
// Offline by default. For optional external delivery set environment variables on the server.
function deliver($kind,$to,$text){
    if($kind==='mail' && getenv('CARENIVO_MAIL')==='php'){
        return filter_var($to,FILTER_VALIDATE_EMAIL) && mail($to,'CareNivo account code',$text);
    }
    if($kind==='sms' && ($url=getenv('CARENIVO_SMS_URL'))){
        $key=getenv('CARENIVO_SMS_TOKEN');
        if(!$key||!str_starts_with($url,'https://')||!function_exists('curl_init'))return false;
        $ch=curl_init($url);
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10,
            CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$key],
            CURLOPT_POSTFIELDS=>json_encode(['to'=>$to,'message'=>$text])]);
        $result=curl_exec($ch);
        $code=curl_getinfo($ch,CURLINFO_HTTP_CODE);
        return $result!==false && $code>=200 && $code<300;
    }
    return file_put_contents(dirname(__DIR__,2)."/storage/logs/$kind.log",date('c')." $to $text\n",FILE_APPEND|LOCK_EX)!==false;
}
