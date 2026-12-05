<?php
declare(strict_types=1);
/** Short-lived bearer links, issued by a trusted CLI operator or to a privately configured mailbox.
 * State is deliberately separate from the application's backup/restore data.
 * No raw token is stored; issue and consume are serialized under a private lock.
 */
function loginLinkTransaction(callable $fn):mixed{
    $root=realpath(runtimeStorage());
    if($root===false)throw new RuntimeFault('LINK_STORAGE','Private link storage unavailable');
    $dir=$root.'/login-links';
    if(is_link($dir)||(!is_dir($dir)&&!@mkdir($dir,0700)&&!is_dir($dir))||realpath($dir)!==$dir||(fileperms($dir)&0077)!==0||!is_writable($dir))throw new RuntimeFault('LINK_STORAGE','Private link storage is unsafe or unavailable');
    $lockPath=$dir.'/state.lock';
    if(is_link($lockPath))throw new RuntimeFault('LINK_STORAGE','Unsafe login link lock');
    $lock=@fopen($lockPath,'c');if(!$lock)throw new RuntimeFault('LINK_STORAGE','Login link lock unavailable');
    try{
        if(!@chmod($lockPath,0600)||!flock($lock,LOCK_EX))throw new RuntimeFault('LINK_STORAGE','Login link lock unavailable');
        $path=$dir.'/state.json';$state=['link'=>null,'attempts'=>[]];
        if(is_link($path))throw new RuntimeFault('LINK_STORAGE','Unsafe login link state');
        if(file_exists($path)){
            if(!is_file($path)||!is_readable($path)||(fileperms($path)&0077)!==0||filesize($path)>16384)throw new RuntimeFault('LINK_STORAGE','Invalid private login link state');
            $state=json_decode((string)file_get_contents($path),true,16,JSON_THROW_ON_ERROR);
            if(!is_array($state)||!array_key_exists('link',$state)||!is_array($state['attempts']??null))throw new RuntimeFault('LINK_STORAGE','Invalid private login link state');
        }
        $result=$fn($state);
        $json=json_encode($state,JSON_THROW_ON_ERROR);
        $tmp=tempnam($dir,'link-');if($tmp===false)throw new RuntimeFault('LINK_STORAGE','Login link write unavailable');
        try{if(!chmod($tmp,0600)||file_put_contents($tmp,$json)!==strlen($json)||!rename($tmp,$path))throw new RuntimeFault('LINK_STORAGE','Login link write failed');}
        finally{if(is_file($tmp))unlink($tmp);}
        return $result;
    }finally{flock($lock,LOCK_UN);fclose($lock);}
}
/** Trusted CLI-only enrollment without a human-chosen password.
 * Never replace an existing account. Recovery remains with the host operator.
 */
function initializeLinkOwner(Store $store):void{
    if(PHP_SAPI!=='cli')throw new HttpError(403,'CLI operator required');
    provisionLinkOwner($store,false);
}
function provisionLinkOwner(Store $store,bool $allowExisting):void{
    $store->transact(function(&$s)use($allowExisting){
        if(getenv('WEBPULSE_OWNER_PASSWORD_HASH')||privateOwnerHash()!==null){if($allowExisting)return;throw new HttpError(409,'Owner already provisioned; omit --initialize-owner');}
        $root=realpath(runtimeStorage());if($root===false)throw new RuntimeFault('LINK_STORAGE','Private storage unavailable');
        $target=$root.'/owner.hash';
        if(is_link($target)||file_exists($target))throw new RuntimeFault('LINK_STORAGE','Existing owner credential preserved');
        $hash=password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT);
        $tmp=tempnam($root,'credential-');if($tmp===false)throw new RuntimeFault('LINK_STORAGE','Credential storage unavailable');
        try{if(!chmod($tmp,0600)||file_put_contents($tmp,$hash."\n")!==strlen($hash)+1||!rename($tmp,$target))throw new RuntimeFault('LINK_STORAGE','Credential write failed');}
        finally{if(is_file($tmp))unlink($tmp);}
    },false);
}
function issueOwnerLink(int $now):string{
    $owner=accounts()['owner']??null;
    if(!$owner||$owner['role']!=='owner')throw new HttpError(409,'Provision the owner account first');
    $token=bin2hex(random_bytes(32));
    loginLinkTransaction(function(&$state)use($token,$owner,$now){
        $state['link']=['digest'=>hash('sha256',$token),'credentialVersion'=>hash('sha256',$owner['hash']),'expires'=>$now+300];
        // Reissuing invalidates the previous link; it does not reset guessing limits.
        $state['attempts']=array_values(array_filter($state['attempts'],fn($t)=>is_int($t)&&$t>$now-300));
    });
    return $token;
}
function consumeOwnerLink(mixed $token,int $now):array{
    $result=loginLinkTransaction(function(&$state)use($token,$now){
        $state['attempts']=array_values(array_filter($state['attempts'],fn($t)=>is_int($t)&&$t>$now-300));
        if(count($state['attempts'])>=12)return ['status'=>'limited'];
        $state['attempts'][]=$now;
        $link=$state['link'];$owner=accounts()['owner']??null;
        if(!is_array($link)||!is_int($link['expires']??null)||$link['expires']<=$now){$state['link']=null;return ['status'=>'invalid'];}
        if(!$owner||$owner['role']!=='owner'||!is_string($link['credentialVersion']??null)||!hash_equals($link['credentialVersion'],hash('sha256',$owner['hash']))){$state['link']=null;return ['status'=>'invalid'];}
        if(!is_string($token)||!preg_match('/^[a-f0-9]{64}$/D',$token)||!is_string($link['digest']??null)||!hash_equals($link['digest'],hash('sha256',$token)))return ['status'=>'invalid'];
        if(isset($link['emailConfigDigest'])){
            $config=emailLinkConfig();
            if(!$config||!hash_equals($link['emailConfigDigest'],emailLinkConfigDigest($config))){$state['link']=null;return ['status'=>'invalid'];}
        }
        // Consume durably before returning a credential to the session issuer.
        $state['link']=null;
        return ['status'=>'ok','account'=>$owner];
    });
    if($result['status']==='limited')throw new HttpError(429,'Too many sign-in attempts; try again later');
    if($result['status']!=='ok')throw new HttpError(401,'This sign-in link is invalid, expired or already used');
    return $result['account'];
}

/** Explicit host-side opt-in. Never accept recipient/sender from an HTTP request. */
function emailLinkConfig():?array{
    $root=realpath(runtimeStorage());if($root===false)return null;
    $path=$root.'/passwordless-email.json';
    if(!file_exists($path)&&!is_link($path))return null;
    if(is_link($path)||!is_file($path)||!is_readable($path)||(fileperms($path)&0077)!==0||filesize($path)>4096)throw new RuntimeFault('EMAIL_LINK_CONFIG','Email sign-in configuration is unsafe or invalid');
    $c=json_decode((string)file_get_contents($path),true,8,JSON_THROW_ON_ERROR);
    if(!is_array($c)||($c['enabled']??null)!==true)return null;
    foreach(['recipient','sender'] as $key){
        $v=$c[$key]??null;
        if(!is_string($v)||strlen($v)>254||!preg_match('/^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.-]+$/D',$v)||!filter_var($v,FILTER_VALIDATE_EMAIL))throw new RuntimeFault('EMAIL_LINK_CONFIG','Email sign-in configuration is invalid');
    }
    return ['recipient'=>$c['recipient'],'sender'=>$c['sender'],'initializeOwner'=>($c['initializeOwner']??false)===true];
}
function emailLinkConfigDigest(array $c):string{return hash('sha256',json_encode($c,JSON_THROW_ON_ERROR));}
function requestEmailLink(Store $store,int $now,?callable $transport=null):array{
    $c=emailLinkConfig();
    if(!$c)throw new HttpError(503,'Email sign-in is not configured. Contact the hosting administrator.');
    $origin=configuredOrigin();$mount=getenv('WEBPULSE_MOUNT')?:'/webpulse/';
    if(!preg_match('#^/(?:[A-Za-z0-9_-]+/)*$#D',$mount))throw new RuntimeFault('EMAIL_LINK_CONFIG','Invalid workspace mount');
    if($transport===null&&!function_exists('mail'))throw new HttpError(503,'Email delivery is unavailable. Contact the hosting administrator.');
    // Only the private host config may authorize creation of an unprovisioned owner.
    if($c['initializeOwner']&&!isset(accounts()['owner']))provisionLinkOwner($store,true);
    $owner=accounts()['owner']??null;
    if(!$owner||$owner['role']!=='owner')throw new HttpError(503,'Owner setup is required. Contact the hosting administrator.');
    $token=bin2hex(random_bytes(32));$digest=hash('sha256',$token);
    $reserved=loginLinkTransaction(function(&$s)use($now,$owner,$digest,$c){
        $s['emailRequests']=array_values(array_filter($s['emailRequests']??[],fn($t)=>is_int($t)&&$t>$now-3600));
        // Do not invalidate an outstanding CLI or email link merely because someone requests email.
        if(count($s['emailRequests'])>=3||($s['emailRequests']&&max($s['emailRequests'])>$now-300)||is_array($s['link'])&&($s['link']['expires']??0)>$now)return false;
        $s['emailRequests'][]=$now;
        $s['link']=['digest'=>$digest,'credentialVersion'=>hash('sha256',$owner['hash']),'expires'=>$now+300,'emailConfigDigest'=>emailLinkConfigDigest($c)];
        return true;
    });
    if(!$reserved)return ['accepted'=>true];
    $url=$origin.$mount.'login/#token='.$token;
    $body="Open this one-time WebPulse owner sign-in link:\n\n".$url."\n\nIt expires in five minutes and can be used only once. If you did not request it, ignore this email.";
    $ok=false;
    try{$ok=$transport!==null?$transport($c['recipient'],$c['sender'],$body):@mail($c['recipient'],'WebPulse secure sign-in link',$body,['From'=>$c['sender'],'Content-Type'=>'text/plain; charset=UTF-8']);}
    catch(Throwable){$ok=false;}
    if($ok!==true){
        loginLinkTransaction(function(&$s)use($digest){if(is_array($s['link'])&&hash_equals((string)($s['link']['digest']??''),$digest))$s['link']=null;});
        throw new HttpError(503,'Email delivery could not be accepted by the server. Contact the hosting administrator.');
    }
    return ['accepted'=>true];
}
