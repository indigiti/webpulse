<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../src/Api.php';
require __DIR__.'/../src/GoogleReports.php';
try{
    if(count($argv)!==5||!in_array($argv[1],['ga4','search'],true))throw new InvalidArgumentException('Usage: google-sync.php ga4|search PROJECT_ID PROPERTY COMPLETED_DATE');
    configureRuntime();$store=new Store(runtimeStorage());$now=time();$date=evidenceDay($argv[4],$now);
    if($date>gmdate('Y-m-d',$now-3*86400))throw new InvalidArgumentException('Use a day at least three days old to reduce partial reports');
    $p=$store->transact(fn($s)=>owned($s['projects'],$argv[2]),false);
    if(!verifiedProject($p,$now))throw new RuntimeException('Current verification required');
    [$url,$payload]=googleRequest($p,$argv[1],$argv[3],$date);
    $token=getenv($argv[1]==='ga4'?'WEBPULSE_GA4_ACCESS_TOKEN':'WEBPULSE_GSC_ACCESS_TOKEN')?:'';
    $b=googleEvidence($p,$argv[1],$argv[3],$date,googleReport($url,$payload,$token));
    $r=$store->transact(fn(&$s)=>saveEvidence($s,$b,time(),'google-api'));
    echo json_encode(['id'=>$r['id'],'date'=>$r['date'],'kind'=>$r['kind']],JSON_THROW_ON_ERROR).PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,'Sync failed: '.$e->getMessage().PHP_EOL);exit(1);}
