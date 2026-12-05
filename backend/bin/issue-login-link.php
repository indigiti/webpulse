<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../src/Api.php';
try{
    $initialize=count($argv)===2&&$argv[1]==='--initialize-owner';
    if(count($argv)!==1&&!$initialize)throw new InvalidArgumentException('Usage: issue-login-link.php [--initialize-owner]');
    configureRuntime();$store=new Store(runtimeStorage());$origin=configuredOrigin();
    $mount=getenv('WEBPULSE_MOUNT')?:'/webpulse/';
    if(!preg_match('#^/(?:[A-Za-z0-9_-]+/)*$#D',$mount))throw new RuntimeException('Invalid workspace mount');
    if($initialize)initializeLinkOwner($store);
    $token=issueOwnerLink(time());
    // Fragment is not transmitted in HTTP URLs or access logs.
    echo $origin.$mount.'login/#token='.$token.PHP_EOL;
    fwrite(STDERR,"Private one-time owner sign-in link; expires in five minutes. Do not share or save in logs.\n");
}catch(Throwable $e){fwrite(STDERR,'Link issuance failed: '.$e->getMessage().PHP_EOL);exit(1);}
