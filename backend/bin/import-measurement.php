<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../src/Api.php';
try{
    configureRuntime();
    if(count($argv)!==3||!in_array($argv[1],['analytics','monitoring'],true)||!is_file($argv[2])||filesize($argv[2])>65536)throw new InvalidArgumentException('Use analytics|monitoring PRIVATE_AGGREGATE_JSON_FILE');
    $b=json_decode((string)file_get_contents($argv[2]),true,32,JSON_THROW_ON_ERROR);
    if(!is_array($b))throw new InvalidArgumentException('JSON object required');
    $store=new Store(getenv('WEBPULSE_STORAGE')?:'');
    $row=$store->transact(fn(&$s)=>$argv[1]==='analytics'?recordDay($s,$b,time()):registerMonitoringRecord($s,$b,time()));
    echo json_encode(['id'=>$row['id'],'status'=>'imported','provenance'=>$row['provenance']],JSON_THROW_ON_ERROR).PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,'Import failed: '.$e->getMessage().PHP_EOL);exit(1);}
