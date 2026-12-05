<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../src/Api.php';
try{
    if(count($argv)!==1)throw new InvalidArgumentException('Usage: issue-login-link.php');
    configureRuntime();$store=new Store(runtimeStorage());$origin=configuredOrigin();
    $mount=getenv('WEBPULSE_MOUNT')?:'/webpulse/';
    if(!preg_match('#^/(?:[A-Za-z0-9_-]+/)*$#D',$mount))throw new RuntimeException('Invalid workspace mount');
    $token=issueOwnerLink(time());
    // Fragment is not transmitted in HTTP URLs or access logs.
    echo $origin.$mount.'login/#token='.$token.PHP_EOL;
    fwrite(STDERR,"Private one-time owner sign-in link; expires in five minutes. Do not share or save in logs.\n");
}catch(Throwable $e){fwrite(STDERR,'Link issuance failed: '.$e->getMessage().PHP_EOL);exit(1);}
