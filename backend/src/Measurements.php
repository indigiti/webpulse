<?php
declare(strict_types=1);
/** Ingest only aggregate records exported by an authorized operator; never generate visits. */
function providerForHost(string $host):string{
    $host=strtolower(rtrim(trim($host),'.'));
    $map=['chatgpt.com'=>'ChatGPT','chat.openai.com'=>'ChatGPT','perplexity.ai'=>'Perplexity','gemini.google.com'=>'Gemini','claude.ai'=>'Claude','copilot.microsoft.com'=>'Copilot','grok.com'=>'Grok'];
    foreach($map as $domain=>$name)if($host===$domain||str_ends_with($host,'.'.$domain))return $name;
    return 'Other / unattributed';
}
function recordDay(array &$s,array $input,int $now):array{
    $p=owned($s['projects'],strField($input,'projectId',36));
    if(!verifiedProject($p,$now))throw new HttpError(409,'Current domain verification required');
    if(($input['mode']??null)!=='LIVE'||($input['attested']??null)!==true)bad('Only attested LIVE aggregate exports accepted');
    $day=strField($input,'date',10);$dt=DateTimeImmutable::createFromFormat('!Y-m-d',$day,new DateTimeZone('UTC'));
    if(!$dt||$dt->format('Y-m-d')!==$day||$day>=gmdate('Y-m-d',$now)||$day<gmdate('Y-m-d',$now-366*86400))bad('Date must be a completed UTC day within the last year');
    $views=intField($input,'views',0,1000000);$sessions=intField($input,'sessions',0,$views);$bounces=intField($input,'bounces',0,$sessions);
    $ref=$input['referrers']??[];if(!is_array($ref)||count($ref)>100)bad('Invalid referrer groups');
    $groups=[];$total=0;
    foreach($ref as $host=>$count){
        if(!is_string($host)||!filter_var($host,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME)||!is_int($count)||$count<0||$count>$sessions)bad('Invalid referrer group');
        $label=providerForHost($host);$groups[$label]=($groups[$label]??0)+$count;$total+=$count;
    }
    if($total>$sessions)bad('Referrer counts exceed sessions');
    $groups['Other / unattributed']=($groups['Other / unattributed']??0)+$sessions-$total;
    $source=strField($input,'source',100);
    foreach($s['measurements'] as $row)if($row['projectId']===$p['id']&&$row['date']===$day)throw new HttpError(409,'Daily record already exists');
    if(count($s['measurements'])>=1000)throw new HttpError(409,'Measurement capacity reached');
    $row=entity(['projectId'=>$p['id'],'date'=>$day,'mode'=>'LIVE','views'=>$views,'sessions'=>$sessions,'bounces'=>$bounces,'providers'=>$groups,'source'=>$source,'provenance'=>'operator-attested aggregate export']);
    $s['measurements'][]=$row;audit($s,'measurement.import',$row['id']);return $row;
}
function measurementRows(array $s):array{return array_values(array_filter($s['measurements'],fn($r)=>($r['tenantId']??'')==='pilot-owner'&&($r['mode']??'')==='LIVE'));}
function registerMonitoringRecord(array &$s,array $input,int $now):array{
    $p=owned($s['projects'],strField($input,'projectId',36));
    if(!verifiedProject($p,$now))throw new HttpError(409,'Current verification required');
    if(($input['mode']??null)!=='TEST'||($input['attested']??null)!==true)bad('Only attested TEST monitoring exports accepted');
    $region=strField($input,'region',80);$probe=strField($input,'probeName',80);
    $day=strField($input,'date',10);$dt=DateTimeImmutable::createFromFormat('!Y-m-d',$day,new DateTimeZone('UTC'));
    if(!$dt||$dt->format('Y-m-d')!==$day||$day>=gmdate('Y-m-d',$now)||$day<gmdate('Y-m-d',$now-366*86400))bad('Invalid completed UTC day');
    $checks=intField($input,'completedChecks',1,10000);$fail=intField($input,'failedChecks',0,$checks);
    $family=optionField($input,'ipFamily',['ipv4','ipv6'],'ipv4');
    foreach($s['monitoring'] as $r)if($r['projectId']===$p['id']&&$r['probeName']===$probe&&$r['date']===$day&&$r['ipFamily']===$family)throw new HttpError(409,'Duplicate probe-day');
    if(count($s['monitoring'])>=500)throw new HttpError(409,'Monitoring capacity reached');
    $extra=networkExtras($input,$checks);
    $probeId=monitoringProbeReference($s,$input,$p,$probe,$region,$family);
    $r=entity(['projectId'=>$p['id'],'mode'=>'TEST','date'=>$day,'region'=>$region,'probeName'=>$probe,'ipFamily'=>$family,'completedChecks'=>$checks,'failedChecks'=>$fail,'provenance'=>'operator-attested monitoring export','probeId'=>$probeId,'metrics'=>$extra]);
    $s['monitoring'][]=$r;audit($s,'monitoring.import',$r['id']);return $r;
}
function monitoringRows(array $s):array{return array_values(array_filter($s['monitoring'],fn($r)=>($r['tenantId']??'')==='pilot-owner'&&($r['mode']??'')==='TEST'));}
function analysisInput(array $s):array{
    $cut=gmdate('Y-m-d',time()-7*86400);
    $views=0;$completed=0;$failed=0;
    foreach(measurementRows($s) as $r)if($r['date']>=$cut)$views+=$r['views'];
    foreach(monitoringRows($s) as $r)if($r['date']>=$cut){$completed+=$r['completedChecks'];$failed+=$r['failedChecks'];}
    if($views>1000000||$completed>10000)throw new HttpError(422,'Analysis sample exceeds service limits');
    return ['views'=>$views,'completed_checks'=>$completed,'failed_checks'=>$failed];
}
function privateAnalysis(array $sample):array{
    $token=getenv('WEBPULSE_ANALYSIS_TOKEN');
    $port=getenv('WEBPULSE_ANALYSIS_PORT')?:'8765';
    if(!$token||strlen($token)<32||preg_match('/[\r\n]/',$token)||!ctype_digit($port)||(int)$port<1024||(int)$port>65535||!function_exists('curl_init'))throw new HttpError(503,'Private analysis service not configured');
    $c=curl_init('http://127.0.0.1:'.$port.'/v1/analyze');
    curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($sample,JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-Service-Token: '.$token],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>5,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'']);
    try{$raw=curl_exec($c);$code=curl_getinfo($c,CURLINFO_RESPONSE_CODE);}finally{curl_close($c);}
    if($code!==200||!is_string($raw)||strlen($raw)>65536)throw new HttpError(503,'Private analysis unavailable');
    $data=json_decode($raw,true);
    if(!is_array($data)||!is_array($data['recommendations']??null))throw new HttpError(503,'Invalid analysis response');
    return ['sample'=>$sample,'analysis'=>$data,'provenance'=>'7-day operator-attested aggregate exports; not independently verified'];
}
