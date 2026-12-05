<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../src/Api.php';
require __DIR__.'/../src/Inbox.php';
try{
    configureRuntime();
    $store=new Store(getenv('WEBPULSE_STORAGE')?:'');
    $root=realpath(getenv('WEBPULSE_STORAGE')?:'');
    $secret=getenv('WEBPULSE_INBOX_SECRET')?:'';
    $result=inboxTick($store,$root.'/inbox',$secret,time());
    echo json_encode($result,JSON_THROW_ON_ERROR).PHP_EOL;
    if($result['failed']||$result['rejected'])exit(1);
}catch(Throwable $e){fwrite(STDERR,'Inbox processing unavailable: '.$e->getMessage().PHP_EOL);exit(1);}
