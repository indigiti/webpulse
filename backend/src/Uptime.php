<?php
declare(strict_types=1);
/** Private, low-rate HEAD monitoring of the verified project homepage only. */
function uptimePublicIPv4(string $ip):bool{
    return defined('FILTER_FLAG_GLOBAL_RANGE')&&filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_GLOBAL_RANGE)!==false;
}
function uptimeRows(array $s):array{return array_values(array_filter($s['uptimeChecks']??[],fn($r)=>($r['tenantId']??null)==='pilot-owner'));}
function claimUptime(array &$s,string $projectId,int $now):array{
    $p=owned($s['projects'],$projectId);if(!verifiedProject($p,$now))throw new HttpError(409,'Current domain verification required');
    foreach(uptimeRows($s) as $r)if($r['projectId']===$projectId&&$r['claimedAt']>$now-3600)throw new HttpError(429,'One check per project per hour');
    $r=entity(['projectId'=>$projectId,'mode'=>'TEST','claimedAt'=>$now,'observedAt'=>null,'state'=>'pending','statusCode'=>null,'durationMs'=>null,'outcome'=>null,'provenance'=>'Authorized fixed-host HTTPS HEAD check; single location']);
    $s['uptimeChecks'][]=$r;$s['uptimeChecks']=array_slice($s['uptimeChecks'],-1000);audit($s,'uptime.claim',$r['id']);
    return ['record'=>$r,'origin'=>$p['canonicalOrigin']];
}
function fixedHostHead(string $origin):array{
    if(canonicalOrigin($origin)!==$origin||!function_exists('curl_init')||!defined('FILTER_FLAG_GLOBAL_RANGE'))throw new RuntimeException('Monitoring requires canonical HTTPS, PHP cURL and PHP global IP range validation');
    $host=parse_url($origin,PHP_URL_HOST);$ips=gethostbynamel($host);
    if(!$ips||count($ips)>32)throw new RuntimeException('No bounded IPv4 DNS answer');
    foreach($ips as $ip)if(!uptimePublicIPv4($ip))throw new RuntimeException('Non-global IPv4 address rejected');
    $c=curl_init($origin.'/');
    curl_setopt_array($c,[CURLOPT_NOBODY=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>8,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,CURLOPT_RESOLVE=>[$host.':443:'.$ips[0]],CURLOPT_USERAGENT=>'WebPulse-Authorized-Monitor/1.0',CURLOPT_FRESH_CONNECT=>true,CURLOPT_FORBID_REUSE=>true]);
    try{$ok=curl_exec($c);$status=curl_getinfo($c,CURLINFO_RESPONSE_CODE);$ms=(int)round(1000*curl_getinfo($c,CURLINFO_TOTAL_TIME));}finally{curl_close($c);}
    return ['statusCode'=>$status>=100&&$status<=599?$status:null,'durationMs'=>$ms,'outcome'=>$ok!==false&&$status>=200&&$status<400?'http-response':($ok!==false&&$status>=400?'http-error':'transport-error')];
}
function finishUptime(array &$s,string $id,array $result,int $now):array{
    $r=owned($s['uptimeChecks'],$id);if($r['state']!=='pending')throw new HttpError(409,'Check already recorded');
    $r=revise($r,['state'=>'complete','observedAt'=>gmdate(DATE_ATOM,$now),'statusCode'=>$result['statusCode'],'durationMs'=>$result['durationMs'],'outcome'=>$result['outcome']]);
    replaceOwned($s['uptimeChecks'],$r);audit($s,'uptime.finish',$id);return $r;
}
