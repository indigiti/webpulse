<?php
declare(strict_types=1);
/** Private local snapshots. No web restore or downloads. */
function backupDirectory():string{
    $root=runtimeStorage();
    if($root===''||!is_dir($root))throw new RuntimeException('Storage unavailable');
    $root=realpath($root);
    if(!$root)throw new RuntimeException('Storage unavailable');
    $dir=$root.'/backups';
    if(is_link($dir))throw new RuntimeException('Invalid backup directory');
    if(!is_dir($dir)&&!mkdir($dir,0700))throw new RuntimeException('Backup unavailable');
    if(realpath($dir)!==$dir)throw new RuntimeException('Invalid backup directory');
    return $dir;
}
function backupCreate(array $state):array{
    $dir=backupDirectory();$existing=glob($dir.'/*.json')?:[];
    if(count($existing)>=20)throw new HttpError(409,'Backup capacity reached; operator must archive older snapshots');
    $id=uuid();$payload=json_encode($state,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
    if(strlen($payload)>4000000)throw new RuntimeException('Snapshot too large');
    $meta=['id'=>$id,'createdAt'=>gmdate(DATE_ATOM),'bytes'=>strlen($payload),'sha256'=>hash('sha256',$payload),'schemaVersion'=>1];
    $data=json_encode(['meta'=>$meta,'payload'=>$payload],JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
    $tmp=tempnam($dir,'snapshot-');if(!$tmp)throw new RuntimeException('Backup unavailable');
    try{chmod($tmp,0600);if(file_put_contents($tmp,$data)!==strlen($data))throw new RuntimeException('Backup write failed');if(!rename($tmp,$dir.'/'.$id.'.json'))throw new RuntimeException('Backup publish failed');}finally{if(is_file($tmp))unlink($tmp);}
    return $meta;
}
function backupRead(string $id):array{
    if(!preg_match('/^[a-f0-9-]{36}$/D',$id))throw new InvalidArgumentException('Invalid snapshot identifier');
    $file=backupDirectory().'/'.$id.'.json';
    if(!is_file($file)||is_link($file)||filesize($file)>9000000)throw new RuntimeException('Snapshot unavailable');
    $row=json_decode((string)file_get_contents($file),true,64,JSON_THROW_ON_ERROR);
    $payload=$row['payload']??null;$meta=$row['meta']??null;
    if(!is_array($meta)||($meta['id']??null)!==$id||($meta['schemaVersion']??null)!==1||!is_string($payload)||strlen($payload)>4000000||strlen($payload)!==($meta['bytes']??null)||!is_string($meta['sha256']??null)||!hash_equals($meta['sha256'],hash('sha256',$payload)))throw new RuntimeException('Snapshot integrity failed');
    $state=json_decode($payload,true,512,JSON_THROW_ON_ERROR);
    if(!is_array($state)||($state['schemaVersion']??null)!==1)throw new RuntimeException('Snapshot schema invalid');
    foreach(['projects','campaigns','logs','loginAttempts','reviews'] as $key)if(!isset($state[$key])||!is_array($state[$key]))throw new RuntimeException('Snapshot state invalid');
    return ['meta'=>$meta,'state'=>$state];
}
function backupList():array{
    $rows=[];foreach(glob(backupDirectory().'/*.json')?:[] as $file){
        $id=basename($file,'.json');
        try{$rows[]=backupRead($id)['meta']+['integrity'=>'verified'];}catch(Throwable){$rows[]=['id'=>$id,'integrity'=>'failed'];}
    }
    usort($rows,fn($a,$b)=>strcmp($b['createdAt']??'',$a['createdAt']??''));return $rows;
}
function restoreToEmpty(string $id,string $target):array{
    if($target===''||!str_starts_with($target,'/')||!is_dir($target)||is_link($target))throw new RuntimeException('Existing private empty recovery directory required');
    $target=realpath($target);$source=realpath(runtimeStorage());
    if(!$target||!$source||$target===$source||str_starts_with($target,$source.'/')||str_starts_with($source,$target.'/'))throw new RuntimeException('Recovery must be separate from live storage');
    if(count(array_diff(scandir($target)?:[],['.','..']))!==0)throw new RuntimeException('Recovery directory must be empty');
    $snapshot=backupRead($id);$recovery=new Store($target);
    $recovery->transact(function(&$s)use($snapshot){$s=$snapshot['state'];$s['loginAttempts']=[];foreach($s['campaigns'] as &$p){if(($p['state']??'')==='active'){$p=revise($p,['state'=>'paused','nextReviewAt'=>null]);}}unset($p);foreach(($s['syntheticPlans']??[]) as $i=>$test)if($test['state']==='active')$s['syntheticPlans'][$i]=revise($test,['state'=>'paused','nextAt'=>null]);audit($s,'backup.recovery_copy',$snapshot['meta']['id']);});
    return ['id'=>$id,'status'=>'recovered_to_separate_directory','activePlansPaused'=>true];
}
