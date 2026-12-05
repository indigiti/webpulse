<?php
declare(strict_types=1);
final class RuntimeFault extends RuntimeException {
    public function __construct(public string $faultCode,string $message){parent::__construct($message);}
}
final class Store {
    private string $dir;
    public function __construct(string $dir) {
        if ($dir==='' || !str_starts_with($dir,'/')) throw new RuntimeFault('STORAGE_NOT_CONFIGURED','Private storage is not configured.');
        if(is_link($dir))throw new RuntimeFault('STORAGE_UNSAFE','Private storage path is not safe.');
        if(!is_dir($dir) && !@mkdir($dir,0700,true) && !is_dir($dir)) throw new RuntimeFault('STORAGE_CREATE_FAILED','Private storage directory could not be created. Check Cloudways application permissions.');
        $real=realpath($dir); $doc=realpath($_SERVER['DOCUMENT_ROOT']??'') ?: null;
        if(!$real || ($doc && ($real===$doc || str_starts_with($real,$doc.'/')))) throw new RuntimeFault('STORAGE_UNSAFE','Private storage must be outside the web document root.');
        if(!is_readable($real)||!is_writable($real))throw new RuntimeFault('STORAGE_PERMISSION','Private storage is not readable and writable by PHP. Check Cloudways application permissions.');
        $this->dir=$real;
    }
    public function transact(callable $fn, bool $write=true): mixed {
        $lockPath=$this->dir.'/state.lock';
        if(is_link($lockPath))throw new RuntimeFault('STORAGE_UNSAFE','Private state lock is not safe.');
        $lock=@fopen($lockPath,'c'); if(!$lock)throw new RuntimeFault('STORAGE_LOCK_FAILED','PHP could not open the private storage lock. Check application permissions.');
        if(!flock($lock,LOCK_EX)){fclose($lock);throw new RuntimeFault('STORAGE_LOCK_FAILED','Private storage lock is unavailable.');}
        try {
            $file=$this->dir.'/state.json';
            if(is_link($file))throw new RuntimeFault('STORAGE_UNSAFE','Private state file is not safe.');
            if(file_exists($file)&&(!is_file($file)||!is_readable($file)))throw new RuntimeFault('STORAGE_READ_FAILED','Private state file is not readable.');
            if(is_file($file)) {
                if(filesize($file)>4000000)throw new RuntimeFault('STORAGE_LIMIT','Private JSON storage capacity reached.');
                $state=json_decode((string)file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
                if(!is_array($state)||($state['schemaVersion']??null)!==1)throw new RuntimeFault('STORAGE_INVALID','Private state schema is invalid. Restore a verified recovery copy; existing data has been preserved.');
                foreach(['projects','campaigns','logs','loginAttempts'] as $k)if(!isset($state[$k])||!is_array($state[$k]))throw new RuntimeFault('STORAGE_INVALID','Private state schema is invalid. Existing data has been preserved.');
            } else $state=['schemaVersion'=>1,'projects'=>[],'campaigns'=>[],'logs'=>[],'loginAttempts'=>[]];
            if(!array_key_exists('reviews',$state))$state['reviews']=[];
            if(!is_array($state['reviews']))throw new RuntimeException('Invalid reviews state');
            foreach(['measurements','monitoring','networkProbes','siteAudits','evidence','dailyReviews','siteDiagnostics','uptimeChecks','businessReports','syntheticPlans','syntheticRuns'] as $k){if(!array_key_exists($k,$state))$state[$k]=[];if(!is_array($state[$k]))throw new RuntimeException('Invalid '.$k.' state');}
            $result=$fn($state);
            if($write){
                $json=json_encode($state,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
                if(strlen($json)>4000000)throw new RuntimeException('Storage limit');
                $tmp=tempnam($this->dir,'state-');if($tmp===false)throw new RuntimeException('Write failed');
                try{chmod($tmp,0600);$h=fopen($tmp,'wb');if(!$h)throw new RuntimeException('Write failed');try{if(fwrite($h,$json)!==strlen($json)||!fflush($h))throw new RuntimeException('Write failed');if(function_exists('fsync')&&!fsync($h))throw new RuntimeException('Sync failed');}finally{fclose($h);}if(!rename($tmp,$file))throw new RuntimeException('Commit failed');}finally{if(is_file($tmp))unlink($tmp);}
            }
            return $result;
        } finally {flock($lock,LOCK_UN);fclose($lock);}
    }
}
function uuid():string{$b=random_bytes(16);$b[6]=chr((ord($b[6])&15)|64);$b[8]=chr((ord($b[8])&63)|128);return vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($b),4));}
function canonicalOrigin(string $value):string{
    $p=parse_url($value);
    if(!$p||($p['scheme']??'')!=='https'||empty($p['host'])||isset($p['user'])||isset($p['pass'])||isset($p['port'])||isset($p['query'])||isset($p['fragment'])||!in_array($p['path']??'',['','/'],true))throw new InvalidArgumentException('Canonical HTTPS origin required');
    $host=strtolower($p['host']);
    if(!filter_var($host,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME)||!str_contains($host,'.')||filter_var($host,FILTER_VALIDATE_IP)||preg_match('/\.(local|localhost|internal|test|invalid|example)$/',$host))throw new InvalidArgumentException('Public domain name required');
    return 'https://'.$host;
}
