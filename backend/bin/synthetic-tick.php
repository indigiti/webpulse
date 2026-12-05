<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../src/Api.php';
try{
    if(count($argv)!==1)throw new InvalidArgumentException('Usage: synthetic-tick.php');
    configureRuntime();$r=syntheticTick(new Store(runtimeStorage()));
    echo json_encode($r?['id'=>$r['id'],'outcome'=>$r['outcome'],'statusCode'=>$r['statusCode']]:['state'=>'no-due-test'],JSON_THROW_ON_ERROR).PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,'Synthetic tick unavailable: '.$e->getMessage().PHP_EOL);exit(1);}
