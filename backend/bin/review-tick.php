<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../src/Api.php';
try{
    configureRuntime();
    $dir=getenv('WEBPULSE_STORAGE')?:'';
    if($dir==='')throw new RuntimeException('Private storage required');
    $store=new Store($dir);
    $result=$store->transact(fn(&$s)=>reviewTick($s,time()));
    echo json_encode($result,JSON_THROW_ON_ERROR).PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,'Review tick failed: '.get_class($e).PHP_EOL);exit(1);}
