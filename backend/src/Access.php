<?php
declare(strict_types=1);
/** Accounts are provisioned outside deployable source and JSON backups. Shared workspace only. */
function accounts():array {
    $all=[];$envHash=getenv('WEBPULSE_OWNER_PASSWORD_HASH');
    $credential=$envHash?['username'=>'owner','hash'=>$envHash]:privateOwnerCredential();
    if($credential)$all['owner']=['hash'=>$credential['hash'],'role'=>'owner','username'=>$credential['username']];
    $raw=getenv('WEBPULSE_ACCOUNTS_JSON');
    if($raw!==false&&$raw!==''){
        $rows=json_decode($raw,true,16,JSON_THROW_ON_ERROR);
        if(!is_array($rows)||count($rows)>50)throw new RuntimeException('Invalid accounts configuration');
        foreach($rows as $name=>$row){
            if(!is_string($name)||!preg_match('/^[a-z][a-z0-9_.-]{2,39}$/D',$name)||$name==='owner'||$name===($all['owner']['username']??null)||!is_array($row)||!in_array($row['role']??null,['editor','viewer'],true)||!is_string($row['hash']??null)||password_get_info($row['hash'])['algo']===null)throw new RuntimeException('Invalid account');
            $all[$name]=['hash'=>$row['hash'],'role'=>$row['role']];
        }
    }
    return $all;
}
/** Owner is a stable internal identifier, independent of its selected login username. */
function loginAccountName(mixed $username,array $all):?string{
    if(!is_string($username))return null;
    if(isset($all['owner'])&&hash_equals($all['owner']['username']??'owner',$username))return 'owner';
    return $username!=='owner'&&isset($all[$username])?$username:null;
}
function accountDisplayName(string $name,array $account):string{return $account['username']??$name;}
function accountSession(string $name,array $account):array{
    return ['account'=>$name,'role'=>$account['role'],'credentialVersion'=>hash('sha256',$account['hash']),'csrf'=>bin2hex(random_bytes(32)),'expires'=>time()+1800];
}
function authenticatedAccount(array $session,array $all,int $now):array{
    $name=$session['account']??'';
    if(!is_string($name)||!isset($all[$name])||($session['expires']??0)<$now||($session['role']??null)!==$all[$name]['role']||!hash_equals(hash('sha256',$all[$name]['hash']),(string)($session['credentialVersion']??'')))throw new HttpError(401,'Sign in required');
    return ['name'=>accountDisplayName($name,$all[$name]),'role'=>$all[$name]['role']];
}
function authorizeRoute(string $role,string $method,string $path):void{
    if($role==='owner'||$path==='auth/logout'||($method==='GET'&&$path==='auth/me'))return;
    $read=['projects','campaigns','schedules','reports','analytics','site-audits','evidence','briefings','daily-reviews','business-reports','site-diagnostics','uptime-checks','synthetic','monitoring','network-probes','workers','insights','events'];
    if($method==='GET'&&in_array($path,$read,true))return;
    if($role==='editor'&&(($method==='POST'&&in_array($path,['projects','campaigns'],true))||($method==='PATCH'&&preg_match('#^(projects|campaigns)/[a-f0-9-]{36}$#D',$path))))return;
    throw new HttpError(403,'Insufficient permissions');
}
