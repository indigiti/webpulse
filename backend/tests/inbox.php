<?php
declare(strict_types=1);
require __DIR__.'/../src/Api.php';
require __DIR__.'/../src/Inbox.php';
function checkInbox(bool $v):void{if(!$v)throw new RuntimeException('Assertion failed');}
$root=sys_get_temp_dir().'/wp-inbox-'.bin2hex(random_bytes(6));mkdir($root,0700);mkdir($root.'/inbox',0700);putenv('WEBPULSE_STORAGE='.$root);
$now=time();$secret=str_repeat('s',40);
function envelope(array $data,string $secret):string{$payload=json_encode($data,JSON_THROW_ON_ERROR);return json_encode(['payload'=>base64_encode($payload),'signature'=>hash_hmac('sha256',$payload,$secret)],JSON_THROW_ON_ERROR);}
try{
 $store=new Store($root);$p=entity(['verificationStatus'=>'verified','verifiedAt'=>gmdate(DATE_ATOM,$now-60)]);
 $store->transact(function(&$s)use($p){$s['projects'][]=$p;});
 $b=['issuedAt'=>$now,'kind'=>'analytics','record'=>['projectId'=>$p['id'],'date'=>gmdate('Y-m-d',$now-86400),'mode'=>'LIVE','attested'=>true,'views'=>12,'sessions'=>10,'bounces'=>2,'referrers'=>[],'source'=>'CI fixture']];
 $raw=envelope($b,$secret);
 $file=$root.'/inbox/'.uuid().'.ready.json';file_put_contents($file,$raw);
 checkInbox(inboxTick($store,$root.'/inbox',$secret,$now)['accepted']===1);
 file_put_contents($file,$raw);checkInbox(inboxTick($store,$root.'/inbox',$secret,$now)['rejected']===1);
 $bad=$root.'/inbox/'.uuid().'.ready.json';file_put_contents($bad,envelope($b,str_repeat('x',40)));checkInbox(inboxTick($store,$root.'/inbox',$secret,$now)['rejected']===1);
 checkInbox(count($store->transact(fn($s)=>measurementRows($s),false))===1);
 echo "Signed aggregate inbox tests passed\n";
}finally{foreach(glob($root.'/inbox/*')?:[] as $f)unlink($f);@unlink($root.'/inbox/.inbox.lock');rmdir($root.'/inbox');foreach(glob($root.'/*')?:[] as $f)unlink($f);rmdir($root);}
