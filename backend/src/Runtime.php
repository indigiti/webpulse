<?php
declare(strict_types=1);
/** Resolve only the registered staging layout; never derive trust from request headers. */
function configureRuntime():void {
    $private=dirname(__DIR__,3);
    $packaged=basename($private)==='webpulse'&&basename(dirname($private))==='private_html'
        &&__DIR__===$private.'/app/backend/src';
    if(!getenv('WEBPULSE_APP_ORIGIN')&&$packaged)putenv('WEBPULSE_APP_ORIGIN=https://stage.digiti.in');
    if(!getenv('WEBPULSE_STORAGE')&&$packaged){
        $storage=$private.'/storage';
        if(is_link($storage))throw new RuntimeException('Private storage symlink rejected');
        putenv('WEBPULSE_STORAGE='.$storage);
    }
}
function configuredOrigin():string {
    $origin=getenv('WEBPULSE_APP_ORIGIN');
    if(!$origin)throw new HttpError(503,'Application origin is not configured');
    try{$canonical=canonicalOrigin($origin);}catch(InvalidArgumentException){throw new HttpError(503,'Application origin configuration is invalid');}
    if($canonical!==$origin)throw new HttpError(503,'Application origin must be a canonical HTTPS origin');
    return $canonical;
}
function privateOwnerHash():?string{
    $storage=getenv('WEBPULSE_STORAGE');
    if(!$storage)return null;
    $path=$storage.'/owner.hash';
    if(!file_exists($path)&&!is_link($path))return null;
    if(is_link($path)||!is_file($path)||!is_readable($path)||filesize($path)>1024||(fileperms($path)&0077)!==0)throw new RuntimeException('Owner credential file is invalid');
    $hash=trim((string)file_get_contents($path));
    if(password_get_info($hash)['algo']===null)throw new RuntimeException('Owner credential hash is invalid');
    return $hash;
}
