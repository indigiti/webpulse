<?php
declare(strict_types=1);
/** One-time initial owner enrollment, gated by a host-controlled private key.
 * Never permits replacement of an existing credential, including an env owner.
 */
function ownerSetupKey(int $now):?string{
    $root=realpath(runtimeStorage());if($root===false)return null;
    $path=$root.'/owner-setup.key';
    if(!file_exists($path)&&!is_link($path))return null;
    clearstatcache(true,$path);
    if(is_link($path)||!is_file($path)||!is_readable($path)||(fileperms($path)&0077)!==0||filesize($path)>128)throw new RuntimeFault('OWNER_SETUP_CONFIG','Private owner setup key is unsafe or invalid');
    $modified=filemtime($path);
    if($modified===false||$modified>$now||$modified<=$now-3600)return null;
    $key=trim((string)file_get_contents($path));
    if(!preg_match('/^[a-f0-9]{64}$/D',$key))throw new RuntimeFault('OWNER_SETUP_CONFIG','Private owner setup key must contain 64 random lowercase hexadecimal characters');
    return $key;
}
/** Staging-only activation digest from an explicitly authorized main-branch release.
 * The raw activation key never enters the artifact. Only explicitly time-limited activation grants enable this path.
 */
function releaseOwnerSetupDigest(int $now):?string{
    $root=registeredPrivateRoot();
    if($root===null||runtimeOrigin()!=='https://stage.digiti.in')return null;
    $dir=$root.'/build';
    if(is_link($dir)||!is_dir($dir)||realpath($dir)!==$dir)return null;
    $read=function(string $name)use($dir):?array{
        $path=$dir.'/'.$name;
        if(is_link($path)||!is_file($path)||!is_readable($path)||filesize($path)>8192)return null;
        $v=json_decode((string)file_get_contents($path),true,16,JSON_THROW_ON_ERROR);
        return is_array($v)?$v:null;
    };
    $activation=$read('owner-activation.json');$release=$read('release.json');
    if(!$activation||!$release||($activation['schema']??null)!=='WEBPULSE-OWNER-ACTIVATION/1'||($activation['enabled']??null)!==true)return null;
    if(($release['branch']??null)!=='main'||($release['releaseChannel']??null)!=='staging'||($release['candidateOnly']??null)!==false||($release['productionApproved']??null)!==false)return null;
    if(!is_string($release['sourceSha']??null)||!preg_match('/^[a-f0-9]{40}$/D',$release['sourceSha'])||($activation['sourceSha']??null)!==$release['sourceSha']||!is_string($release['ciRunId']??null)||$release['ciRunId']===''||($activation['ciRunId']??null)!==$release['ciRunId']||($activation['origin']??null)!==runtimeOrigin())return null;
    $issued=$activation['issuedAt']??null;$expires=$activation['expiresAt']??null;$digest=$activation['digest']??null;
    if(!is_int($issued)||!is_int($expires)||$issued>$now||$expires<=$now||$expires<=$issued||$expires-$issued>86400||!is_string($digest)||!preg_match('/^[a-f0-9]{64}$/D',$digest))return null;
    return $digest;
}
function ownerSetupDigest(int $now):?string{
    $key=ownerSetupKey($now);
    return $key!==null?hash('sha256',$key):releaseOwnerSetupDigest($now);
}
function ownerExists():bool{return (bool)getenv('WEBPULSE_OWNER_PASSWORD_HASH')||privateOwnerHash()!==null;}
function signInOptions(int $now):array{
    $configured=ownerExists();$setup='configured';
    if(!$configured){
        try{$setup=ownerSetupDigest($now)===null?'activation_required':'ready';}
        catch(Throwable){$setup='activation_required';}
    }
    try{$email=emailLinkConfig()!==null&&function_exists('mail');}catch(Throwable){$email=false;}
    return ['ownerConfigured'=>$configured,'ownerSetup'=>$setup,'emailAvailable'=>$email];
}
function createInitialOwner(Store $store,array $b,int $now):array{
    $username=$b['username']??null;
    if(!is_string($username)||!preg_match('/^[a-z][a-z0-9_.-]{2,39}$/D',$username))bad('Choose a username of 3–40 lowercase letters, numbers, dots, underscores or hyphens, starting with a letter');
    $password=$b['password']??null;$confirm=$b['confirmation']??null;
    if(!is_string($password)||strlen($password)<16||strlen($password)>72||str_contains($password,"\0")||preg_match('/[\r\n]/',$password))bad('Use a password of 16–72 bytes without line breaks');
    if(!is_string($confirm)||!hash_equals($password,$confirm))bad('Passwords do not match');
    $key=$b['activationKey']??null;
    $result=$store->transact(function(&$s)use($password,$key,$now,$username){
        if(ownerExists())return ['status'=>'configured'];
        $expected=ownerSetupDigest($now);if($expected===null)return ['status'=>'disabled'];
        $s['loginAttempts']=array_values(array_filter($s['loginAttempts'],fn($t)=>is_int($t)&&$t>$now-300));
        if(count($s['loginAttempts'])>=10)return ['status'=>'limited'];
        $s['loginAttempts'][]=$now;
        if(!is_string($key)||!preg_match('/^[a-f0-9]{64}$/D',$key)||!hash_equals($expected,hash('sha256',$key)))return ['status'=>'invalid'];
        if(isset(accounts()[$username]))return ['status'=>'username_taken'];
        $root=realpath(runtimeStorage());if($root===false)throw new RuntimeFault('OWNER_SETUP_CONFIG','Private storage unavailable');
        $target=$root.'/owner.hash';
        if(is_link($target)||file_exists($target))return ['status'=>'configured'];
        $hash=password_hash($password,PASSWORD_DEFAULT);$payload=ownerCredentialPayload($username,$hash);
        $tmp=tempnam($root,'credential-');if($tmp===false)throw new RuntimeFault('OWNER_SETUP_CONFIG','Private credential storage unavailable');
        try{
            if(!chmod($tmp,0600)||file_put_contents($tmp,$payload)!==strlen($payload)||!rename($tmp,$target))throw new RuntimeFault('OWNER_SETUP_CONFIG','Credential write failed');
        }finally{if(is_file($tmp))unlink($tmp);}
        // Owner existence is the permanent replay guard even if deleting the setup key fails.
        @unlink($root.'/owner-setup.key');
        audit($s,'owner.initial_setup','owner');
        return ['status'=>'ok','account'=>['hash'=>$hash,'role'=>'owner','username'=>$username]];
    });
    if($result['status']==='username_taken')throw new HttpError(422,'That username is already assigned. Choose another.');
    if($result['status']==='configured')throw new HttpError(409,'Owner already configured. Sign in or use authorized account recovery.');
    if($result['status']==='disabled')throw new HttpError(403,'Initial setup is not activated. Contact the hosting administrator.');
    if($result['status']==='limited')throw new HttpError(429,'Too many attempts. Try again later.');
    if($result['status']!=='ok')throw new HttpError(403,'Invalid activation key');
    return $result['account'];
}
