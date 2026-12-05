<?php
declare(strict_types=1);
require __DIR__.'/../src/Api.php';
function osc(bool $v):void{if(!$v)throw new RuntimeException('Owner setup assertion failed');}
function osr(callable $fn,int $status):void{try{$fn();throw new LogicException('Expected rejection');}catch(HttpError $e){osc($e->status===$status);}}
$root=sys_get_temp_dir().'/wp-owner-'.bin2hex(random_bytes(8));mkdir($root,0700);putenv('WEBPULSE_STORAGE='.$root);putenv('WEBPULSE_OWNER_PASSWORD_HASH');putenv('WEBPULSE_ACCOUNTS_JSON');
try{
 $store=new Store($root);$now=time();$key=bin2hex(random_bytes(32));$b=['username'=>'owner','activationKey'=>$key,'password'=>'fixture-long-password','confirmation'=>'fixture-long-password'];
 osc(signInOptions($now)['ownerSetup']==='activation_required');osr(fn()=>createInitialOwner($store,$b,$now),403);
 $path=$root.'/owner-setup.key';file_put_contents($path,$key);chmod($path,0600);touch($path,$now-3601);osc(signInOptions($now)['ownerSetup']==='activation_required');
 touch($path,$now);osc(signInOptions($now)['ownerSetup']==='ready');
 osr(fn()=>createInitialOwner($store,array_replace($b,['activationKey'=>str_repeat('0',64)]),$now),403);
 osr(fn()=>createInitialOwner($store,array_replace($b,['confirmation'=>'wrong']),$now),422);
 osc(!ownerExists());
 $account=createInitialOwner($store,$b,$now);
 osc(password_verify($b['password'],$account['hash'])&&ownerExists()&&!file_exists($path));
 osc((fileperms($root.'/owner.hash')&0077)===0&&signInOptions($now)['ownerSetup']==='configured');
 file_put_contents($path,$key);chmod($path,0600);
 osr(fn()=>createInitialOwner($store,$b,$now),409);osc(password_verify($b['password'],privateOwnerHash()));
 echo "Owner setup activation, expiry, password verification and replay tests passed\n";
}finally{foreach(glob($root.'/*')?:[] as $p)unlink($p);rmdir($root);}
