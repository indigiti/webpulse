<?php
declare(strict_types=1);
require __DIR__.'/../src/Api.php';
function pcheck(bool $v):void{if(!$v)throw new RuntimeException('Passwordless assertion failed');}
function rejectLink(callable $fn,int $status):void{try{$fn();throw new LogicException('Expected rejection');}catch(HttpError $e){pcheck($e->status===$status);}}
$root=sys_get_temp_dir().'/webpulse-link-'.bin2hex(random_bytes(8));mkdir($root,0700);
putenv('WEBPULSE_STORAGE='.$root);putenv('WEBPULSE_OWNER_PASSWORD_HASH');putenv('WEBPULSE_ACCOUNTS_JSON');
try{
    rejectLink(fn()=>issueOwnerLink(1000),409);
    $store=new Store($root);initializeLinkOwner($store);$hash=privateOwnerHash();pcheck(is_string($hash)&&($hash!=='')&&(fileperms($root.'/owner.hash')&0077)===0);
    rejectLink(fn()=>initializeLinkOwner($store),409);pcheck(privateOwnerHash()===$hash);
    $a=issueOwnerLink(1000);$b=issueOwnerLink(1001);pcheck($a!==$b&&strlen($b)===64);
    $raw=file_get_contents($root.'/login-links/state.json');pcheck(!str_contains($raw,$b)&&str_contains($raw,hash('sha256',$b)));
    rejectLink(fn()=>consumeOwnerLink($a,1002),401);
    pcheck(consumeOwnerLink($b,1002)['role']==='owner');rejectLink(fn()=>consumeOwnerLink($b,1002),401);
    $a=issueOwnerLink(2000);rejectLink(fn()=>consumeOwnerLink($a,2300),401);
    $a=issueOwnerLink(3000);file_put_contents($root.'/owner.hash',password_hash('fixture-rotated-password',PASSWORD_DEFAULT)."\n");
    rejectLink(fn()=>consumeOwnerLink($a,3001),401);
    $a=issueOwnerLink(4000);for($i=0;$i<12;$i++)rejectLink(fn()=>consumeOwnerLink(str_repeat('0',64),4001),401);
    rejectLink(fn()=>consumeOwnerLink($a,4001),429);
    $a=issueOwnerLink(4002);rejectLink(fn()=>consumeOwnerLink($a,4002),429);
    $a=issueOwnerLink(4303);pcheck(consumeOwnerLink($a,4304)['role']==='owner');
    echo "Passwordless issuance, replay, expiry, rotation and rate limit tests passed\n";
}finally{foreach(glob($root.'/login-links/*')?:[] as $p)unlink($p);if(is_dir($root.'/login-links'))rmdir($root.'/login-links');if(is_file($root.'/owner.hash'))unlink($root.'/owner.hash');if(is_file($root.'/state.lock'))unlink($root.'/state.lock');rmdir($root);putenv('WEBPULSE_STORAGE');}
