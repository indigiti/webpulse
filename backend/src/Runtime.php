<?php
declare(strict_types=1);
/** Compute registered staging defaults in PHP without mutating process environment.
 * Shared hosting may disable putenv(). Explicit operator settings still take precedence.
 * Never use request Host, Origin, query parameters or client headers as configuration.
 */
function runtimeStorage():string {
    $explicit=getenv('WEBPULSE_STORAGE');
    if(is_string($explicit)&&$explicit!=='')return $explicit;
    $private=registeredPrivateRoot();
    return $private===null?'':$private.'/storage';
}
function registeredPrivateRoot():?string {
    $private=dirname(__DIR__,3);
    return basename($private)==='webpulse'&&basename(dirname($private))==='private_html'
        &&__DIR__===$private.'/app/backend/src'?$private:null;
}
function runtimeOrigin():string {
    $explicit=getenv('WEBPULSE_APP_ORIGIN');
    if(is_string($explicit)&&$explicit!=='')return $explicit;
    return registeredPrivateRoot()!==null?'https://stage.digiti.in':'';
}
function configureRuntime():void {
    $storage=runtimeStorage();
    if($storage!==''&&is_link($storage))throw new RuntimeFault('STORAGE_UNSAFE','Private storage symlink rejected.');
}
function configuredOrigin():string {
    $origin=runtimeOrigin();
    if(!$origin)throw new HttpError(503,'Application origin is not configured');
    try{$canonical=canonicalOrigin($origin);}catch(InvalidArgumentException){throw new HttpError(503,'Application origin configuration is invalid');}
    if($canonical!==$origin)throw new HttpError(503,'Application origin must be a canonical HTTPS origin');
    return $canonical;
}
function privateOwnerHash():?string{
    $storage=runtimeStorage();
    if(!$storage)return null;
    $path=$storage.'/owner.hash';
    if(!file_exists($path)&&!is_link($path))return null;
    if(is_link($path)||!is_file($path)||!is_readable($path)||filesize($path)>1024||(fileperms($path)&0077)!==0)throw new RuntimeFault('OWNER_CREDENTIAL_INVALID','Owner credential file is unreadable or has unsafe permissions. Contact the hosting administrator.');
    $hash=trim((string)file_get_contents($path));
    if(password_get_info($hash)['algo']===null)throw new RuntimeFault('OWNER_CREDENTIAL_INVALID','Owner credential configuration is invalid. Contact the hosting administrator.');
    return $hash;
}

/** Sessions stay in a nonpublic per-application directory, outside releases. */
function startWorkspaceSession():void {
    $root=realpath(runtimeStorage());
    if(!$root)throw new RuntimeFault('SESSION_STORAGE','Private session storage is unavailable.');
    $dir=$root.'/sessions';
    if(is_link($dir)||(!is_dir($dir)&&!@mkdir($dir,0700)&&!is_dir($dir))||realpath($dir)!==$dir||!is_writable($dir)||!is_readable($dir))
        throw new RuntimeFault('SESSION_STORAGE','PHP cannot initialize private session storage. Check Cloudways application permissions.');
    if((fileperms($dir)&0077)!==0)throw new RuntimeFault('SESSION_STORAGE','Private session directory permissions are unsafe.');
    if(session_status()!==PHP_SESSION_NONE)throw new RuntimeFault('SESSION_START','Unexpected PHP session state.');
    if(ini_set('session.save_handler','files')===false||ini_set('session.save_path',$dir)===false||ini_set('session.use_strict_mode','1')===false)
        throw new RuntimeFault('SESSION_CONFIGURATION','PHP session settings cannot be configured.');
    session_name('webpulse_session');
    if(!session_set_cookie_params(['lifetime'=>0,'path'=>getenv('WEBPULSE_MOUNT')?:'/webpulse/','secure'=>true,'httponly'=>true,'samesite'=>'Strict'])||!@session_start())
        throw new RuntimeFault('SESSION_START','PHP could not start a secure workspace session.');
}
