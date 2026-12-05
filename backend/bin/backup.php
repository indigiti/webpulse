<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../src/Api.php';
try{
    configureRuntime();
    $store=new Store(getenv('WEBPULSE_STORAGE')?:'');$command=$argv[1]??'';
    if($command==='create')$result=$store->transact(function(&$s){$r=backupCreate($s);audit($s,'backup.create',$r['id']);return $r;});
    elseif($command==='list')$result=$store->transact(fn($s)=>backupList(),false);
    elseif($command==='recover'&&count($argv)===4)$result=$store->transact(fn($s)=>restoreToEmpty($argv[2],$argv[3]),false);
    else throw new InvalidArgumentException('Use create, list, or recover SNAPSHOT_ID EMPTY_PRIVATE_DIRECTORY');
    echo json_encode($result,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT).PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,'Backup operation failed: '.$e->getMessage().PHP_EOL);exit(1);}
