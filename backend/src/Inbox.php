<?php
declare(strict_types=1);
/** Consume signed, pre-existing aggregate reports from a private operator-managed inbox.
 * This job never contacts websites, creates browser sessions or synthesizes measurements. */
function parseSignedAggregate(string $raw,string $secret,int $now):array{
    if(strlen($secret)<32||strlen($raw)>90000)throw new InvalidArgumentException('Invalid inbox configuration or envelope');
    $env=json_decode($raw,true,16,JSON_THROW_ON_ERROR);
    if(!is_array($env)||!is_string($env['payload']??null)||!is_string($env['signature']??null)||!preg_match('/^[a-f0-9]{64}$/D',$env['signature']))throw new InvalidArgumentException('Invalid envelope');
    $payload=base64_decode($env['payload'],true);
    if($payload===false||strlen($payload)>65536||!hash_equals(hash_hmac('sha256',$payload,$secret),$env['signature']))throw new InvalidArgumentException('Invalid signature');
    $b=json_decode($payload,true,32,JSON_THROW_ON_ERROR);
    if(!is_array($b)||!is_int($b['issuedAt']??null)||abs($now-$b['issuedAt'])>86400||!in_array($b['kind']??null,['analytics','monitoring'],true)||!is_array($b['record']??null))throw new InvalidArgumentException('Invalid or expired signed payload');
    return $b;
}
function consumeAggregate(Store $store,array $envelope,int $now):array{
    return $store->transact(function(&$s)use($envelope,$now){
        return $envelope['kind']==='analytics'?recordDay($s,$envelope['record'],$now):registerMonitoringRecord($s,$envelope['record'],$now);
    });
}
function inboxTick(Store $store,string $dir,string $secret,int $now):array{
    if(!is_dir($dir)||is_link($dir)||realpath($dir)!==$dir||strlen($secret)<32)throw new InvalidArgumentException('Private inbox not configured');
    $root=realpath(getenv('WEBPULSE_STORAGE')?:'');
    if(!$root||$dir!==$root.'/inbox')throw new InvalidArgumentException('Inbox must be inside private storage');
    $lock=fopen($dir.'/.inbox.lock','c');
    if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('Inbox busy');
    $count=['accepted'=>0,'rejected'=>0,'failed'=>0];
    try{
        $files=glob($dir.'/*.ready.json')?:[];sort($files);
        foreach(array_slice($files,0,20) as $file){
            if(is_link($file)||!is_file($file)||!preg_match('/^[a-f0-9-]{36}\.ready\.json$/D',basename($file))||filesize($file)>90000){$count['rejected']++;continue;}
            try{$b=parseSignedAggregate((string)file_get_contents($file),$secret,$now);consumeAggregate($store,$b,$now);}
            catch(InvalidArgumentException|JsonException|HttpError $e){
                if($e instanceof HttpError&&$e->status>=500){$count['failed']++;continue;}
                if(!rename($file,$file.'.rejected')){$count['failed']++;continue;}$count['rejected']++;continue;
            }catch(Throwable){$count['failed']++;continue;}
            if(!unlink($file)){$count['failed']++;continue;}$count['accepted']++;
        }
    }finally{flock($lock,LOCK_UN);fclose($lock);}
    return $count;
}
