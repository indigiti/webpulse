<?php
declare(strict_types=1);
require __DIR__.'/../src/Api.php';
function check(bool $v):void{if(!$v)throw new RuntimeException('Assertion failed');}
$dir=sys_get_temp_dir().'/webpulse-'.bin2hex(random_bytes(8));$_SERVER['DOCUMENT_ROOT']=__DIR__;
try{$s=new Store($dir);$s->transact(function(&$x){$x['projects'][]=entity(['title'=>'Test']);return true;});check(count($s->transact(fn($x)=>$x['projects'],false))===1);check(canonicalOrigin('https://example.com/')==='https://example.com');foreach(['http://example.com','https://127.0.0.1','https://example.com/x','https://user@example.com','https://example.com:444'] as $url){try{canonicalOrigin($url);throw new RuntimeException('Invalid accepted');}catch(InvalidArgumentException){}}try{owned([['id'=>'x','tenantId'=>'other']],'x');throw new RuntimeException('Cross tenant allowed');}catch(HttpError $e){check($e->status===404);}file_put_contents($dir.'/state.json','broken');try{$s->transact(fn($x)=>true);throw new RuntimeException('Corruption reset');}catch(JsonException){}check(file_get_contents($dir.'/state.json')==='broken');echo "Storage tests passed\n";}finally{foreach(glob($dir.'/*')?:[] as $f)unlink($f);rmdir($dir);}
