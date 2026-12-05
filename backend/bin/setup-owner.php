<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../src/Api.php';
try{
    $rotate=count($argv)===2&&$argv[1]==='--rotate';
    if(count($argv)!==1&&!$rotate)throw new InvalidArgumentException('Usage: setup-owner.php [--rotate]');
    configureRuntime();
    $root=runtimeStorage();
    $store=new Store($root);
    if(getenv('WEBPULSE_OWNER_PASSWORD_HASH'))throw new RuntimeException('Owner is provisioned by environment; change credentials there');
    $password=fgets(STDIN,1025);
    if($password===false||strlen($password)>1024||!str_ends_with($password,"\n"))throw new RuntimeException('Provide one password line on standard input');
    $password=rtrim($password,"\r\n");
    if(strlen($password)<16||strlen($password)>72||str_contains($password,"\0"))throw new RuntimeException('Use a password of 16–72 bytes');
    $hash=password_hash($password,PASSWORD_DEFAULT);
    unset($password);
    $store->transact(function(&$s)use($root,$hash,$rotate){
        $target=$root.'/owner.hash';
        $username='owner';
        if($rotate){$existing=privateOwnerCredential();if($existing===null)throw new RuntimeException('No existing owner credential; run initial setup');$username=$existing['username'];}
        elseif(is_link($target)||file_exists($target))throw new RuntimeException('Owner already provisioned; existing credentials are preserved');
        $payload=ownerCredentialPayload($username,$hash);
        $tmp=tempnam($root,'credential-');
        if($tmp===false)throw new RuntimeException('Credential storage unavailable');
        try{
            if(!chmod($tmp,0600)||file_put_contents($tmp,$payload)!==strlen($payload)||!rename($tmp,$target))throw new RuntimeException('Credential write failed');
        }finally{if(is_file($tmp))unlink($tmp);}
    },false);
    echo ($rotate?"Owner credential rotated; existing sessions invalidated on next authenticated request.":"Owner configured. No password or hash printed.").PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,'Owner setup failed: '.$e->getMessage().PHP_EOL);exit(1);}
