<?php
declare(strict_types=1);
require __DIR__.'/../src/Api.php';
function ec(bool $v):void{if(!$v)throw new RuntimeException('Email link assertion failed');}
function er(callable $f,int $status):void{try{$f();throw new LogicException('Expected rejection');}catch(HttpError $e){ec($e->status===$status);}}
$root=sys_get_temp_dir().'/wp-email-'.bin2hex(random_bytes(8));mkdir($root,0700);
putenv('WEBPULSE_STORAGE='.$root);putenv('WEBPULSE_APP_ORIGIN=https://example.org');putenv('WEBPULSE_OWNER_PASSWORD_HASH');putenv('WEBPULSE_ACCOUNTS_JSON');
try{
    $store=new Store($root);$sent=[];$transport=function($to,$from,$body)use(&$sent){$sent[]=[$to,$from,$body];return true;};
    er(fn()=>requestEmailLink($store,1000,$transport),503);
    $cfg=['enabled'=>true,'recipient'=>'admin@example.org','sender'=>'login@example.org','initializeOwner'=>true];
    $path=$root.'/passwordless-email.json';file_put_contents($path,json_encode($cfg));chmod($path,0600);
    ec(requestEmailLink($store,1000,$transport)===['accepted'=>true]&&count($sent)===1&&isset(accounts()['owner']));
    ec($sent[0][0]===$cfg['recipient']&&$sent[0][1]===$cfg['sender']);
    preg_match('/#token=([a-f0-9]{64})/',$sent[0][2],$m);ec(isset($m[1]));
    ec(!str_contains(file_get_contents($root.'/login-links/state.json'),$m[1]));
    requestEmailLink($store,1001,$transport);ec(count($sent)===1);
    ec(consumeOwnerLink($m[1],1002)['role']==='owner');er(fn()=>consumeOwnerLink($m[1],1003),401);
    requestEmailLink($store,1301,$transport);ec(count($sent)===2);
    preg_match('/#token=([a-f0-9]{64})/',$sent[1][2],$m);$cfg['recipient']='other@example.org';file_put_contents($path,json_encode($cfg));er(fn()=>consumeOwnerLink($m[1],1302),401);
    er(fn()=>requestEmailLink($store,1602,fn()=>false),503);
    requestEmailLink($store,1903,$transport);ec(count($sent)===2);
    echo "Email link configuration, enrollment, fixed recipient, rate limit, delivery failure and revocation tests passed\n";
}finally{foreach(glob($root.'/login-links/*')?:[] as $p)unlink($p);if(is_dir($root.'/login-links'))rmdir($root.'/login-links');foreach(glob($root.'/*')?:[] as $p)unlink($p);rmdir($root);}
