<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../src/Api.php';
try{
    if(count($argv)!==2)throw new InvalidArgumentException('Usage: uptime-check.php VERIFIED_PROJECT_ID');
    if(getenv('WEBPULSE_UPTIME_ENABLED')!=='1')throw new RuntimeException('Host operator must explicitly enable uptime checks');
    configureRuntime();$store=new Store(runtimeStorage());$claim=$store->transact(fn(&$s)=>claimUptime($s,$argv[1],time()));
    try{$result=fixedHostHead($claim['origin']);}
    catch(Throwable $e){$result=['statusCode'=>null,'durationMs'=>null,'outcome'=>'not-executed'];fwrite(STDERR,'Check not executed: '.$e->getMessage().PHP_EOL);}
    $r=$store->transact(fn(&$s)=>finishUptime($s,$claim['record']['id'],$result,time()));
    echo json_encode(['id'=>$r['id'],'outcome'=>$r['outcome'],'statusCode'=>$r['statusCode']],JSON_THROW_ON_ERROR).PHP_EOL;
    if($r['outcome']==='not-executed')exit(1);
}catch(Throwable $e){fwrite(STDERR,'Uptime check failed: '.$e->getMessage().PHP_EOL);exit(1);}
