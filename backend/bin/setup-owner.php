<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../src/Api.php';
try{
    configureRuntime();
    $root=getenv('WEBPULSE_STORAGE')?:'';
    $store=new Store($root);
    if(getenv('WEBPULSE_OWNER_PASSWORD_HASH'))throw new RuntimeException('Owner is provisioned by environment; change credentials there');
    $password=fgets(STDIN,1025);
    if($password===false||strlen($password)>1024||!str_ends_with($password,"\n"))throw new RuntimeException('Provide one password line on standard input');
    $password=rtrim($password,"\r\n");
    if(strlen($password)<16||strlen($password)>72||str_contains($password,"\0"))throw new RuntimeException('Use a password of 16–72 bytes');
    $hash=password_hash($password,PASSWORD_DEFAULT);
    unset($password);
    $store->transact(function(&$s)use($root,$hash){
        $target=$root.'/owner.hash';
        if(is_link($target)||file_exists($target))throw new RuntimeException('Owner already provisioned; existing credentials are preserved');
        $tmp=tempnam($root,'credential-');
        if($tmp===false)throw new RuntimeException('Credential storage unavailable');
        try{
            if(!chmod($tmp,0600)||file_put_contents($tmp,$hash."\n")!==strlen($hash)+1||!rename($tmp,$target))throw new RuntimeException('Credential write failed');
        }finally{if(is_file($tmp))unlink($tmp);}
    },false);
    echo "Owner configured. No password or hash printed.\n";
}catch(Throwable $e){fwrite(STDERR,'Owner setup failed: '.$e->getMessage().PHP_EOL);exit(1);}
