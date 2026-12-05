<?php
declare(strict_types=1);
/** Registry and validated aggregate monitoring metadata only. No outbound requests. */
function networkProbes(array $s):array{
    return array_values(array_filter($s['networkProbes']??[],fn($p)=>($p['tenantId']??'')==='pilot-owner'));
}
function registerNetworkProbe(array &$s,array $b,int $now):array{
    $p=owned($s['projects'],strField($b,'projectId',36));
    if(!verifiedProject($p,$now))throw new HttpError(409,'Current domain verification required');
    if(($b['authorized']??null)!==true)bad('Confirm authorization for the external monitoring source');
    $name=strField($b,'name',80);$region=strField($b,'region',80);
    if(count($s['networkProbes']??[])>=100)throw new HttpError(409,'Probe registry capacity reached');
    foreach(networkProbes($s) as $old)if($old['projectId']===$p['id']&&strcasecmp($old['name'],$name)===0)throw new HttpError(409,'Probe name already registered');
    $probe=entity(['projectId'=>$p['id'],'name'=>$name,'region'=>$region,'ipFamily'=>optionField($b,'ipFamily',['ipv4','ipv6'],'ipv4'),'status'=>'registered','execution'=>'external only']);
    $s['networkProbes'][]=$probe;audit($s,'network.probe.register',$probe['id']);return $probe;
}
function networkExtras(array $b,int $checks):array{
    $out=[];
    foreach(['latency','dns','ttfb','response'] as $key){
        if(!array_key_exists($key,$b))continue;
        $metric=$b[$key];if(!is_array($metric))bad('Invalid '.$key);
        $samples=intField($metric,'samples',1,$checks);
        $sum=intField($metric,'totalMs',0,$samples*120000);
        $out[$key]=['samples'=>$samples,'totalMs'=>$sum];
    }
    if(array_key_exists('dnsFailures',$b))$out['dnsFailures']=intField($b,'dnsFailures',0,$checks);
    if(array_key_exists('tlsDaysRemaining',$b))$out['tlsDaysRemaining']=intField($b,'tlsDaysRemaining',-3650,3650);
    if(array_key_exists('httpStatuses',$b)){
        if(!is_array($b['httpStatuses'])||count($b['httpStatuses'])>5)bad('Invalid HTTP status groups');
        $total=0;$groups=[];
        foreach($b['httpStatuses'] as $key=>$v){
            if(!in_array((string)$key,['1xx','2xx','3xx','4xx','5xx'],true)||!is_int($v)||$v<0||$v>$checks)bad('Invalid HTTP status group');
            $total+=$v;$groups[$key]=$v;
        }
        if($total>$checks)bad('HTTP status groups exceed checks');$out['httpStatuses']=$groups;
    }
    if(array_key_exists('asn',$b))$out['asn']=intField($b,'asn',1,4294967295);
    if(array_key_exists('isp',$b))$out['isp']=strField($b,'isp',100);
    return $out;
}
function monitoringProbeReference(array $s,array $b,array $project,string $name,string $region,string $family):?string{
    if(!isset($b['probeId']))return null;
    $probe=owned(networkProbes($s),strField($b,'probeId',36));
    if($probe['projectId']!==$project['id']||$probe['name']!==$name||$probe['region']!==$region||$probe['ipFamily']!==$family)bad('Probe metadata does not match registry');
    return $probe['id'];
}
