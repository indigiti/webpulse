<?php
declare(strict_types=1);
require __DIR__.'/../src/Api.php';
function test(bool $v):void{if(!$v)throw new RuntimeException('Assertion failed');}
$base=sys_get_temp_dir().'/wp-backup-'.bin2hex(random_bytes(6));mkdir($base,0700);mkdir($base.'/live',0700);mkdir($base.'/recover',0700);putenv('WEBPULSE_STORAGE='.$base.'/live');
function removeTree(string $dir):void{foreach(array_diff(scandir($dir),['.','..']) as $n){$p=$dir.'/'.$n;if(is_dir($p)&&!is_link($p))removeTree($p);else unlink($p);}rmdir($dir);}
try{
 $store=new Store($base.'/live');$store->transact(function(&$s){$s['projects'][]=entity(['title'=>'Original']);});
 $meta=$store->transact(fn($s)=>backupCreate($s),false);test(backupList()[0]['integrity']==='verified');
 $store->transact(function(&$s){$s['projects'][0]['title']='Updated';});
 restoreToEmpty($meta['id'],$base.'/recover');$copy=new Store($base.'/recover');test($copy->transact(fn($s)=>$s['projects'][0]['title'],false)==='Original');test($store->transact(fn($s)=>$s['projects'][0]['title'],false)==='Updated');
 try{restoreToEmpty($meta['id'],$base.'/recover');throw new LogicException('Nonempty restore accepted');}catch(RuntimeException $e){test($e->getMessage()==='Recovery directory must be empty');}
 file_put_contents($base.'/live/backups/'.$meta['id'].'.json','bad');test(backupList()[0]['integrity']==='failed');
 echo "Backup and isolated recovery tests passed\n";
}finally{removeTree($base);}
