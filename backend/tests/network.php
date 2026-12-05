<?php
declare(strict_types=1);
require __DIR__.'/../src/Api.php';
function netCheck(bool $v):void{if(!$v)throw new RuntimeException('Network assertion failed');}
$now=time();$p=entity(['verificationStatus'=>'verified','verifiedAt'=>gmdate(DATE_ATOM,$now-60)]);
$s=['projects'=>[$p],'monitoring'=>[],'networkProbes'=>[],'logs'=>[]];
$probe=registerNetworkProbe($s,['projectId'=>$p['id'],'name'=>'Authorized fixture','region'=>'India','ipFamily'=>'ipv6','authorized'=>true],$now);
$b=['projectId'=>$p['id'],'probeId'=>$probe['id'],'probeName'=>$probe['name'],'region'=>'India','ipFamily'=>'ipv6','mode'=>'TEST','attested'=>true,'date'=>gmdate('Y-m-d',$now-86400),'completedChecks'=>20,'failedChecks'=>2,'latency'=>['samples'=>18,'totalMs'=>900],'dnsFailures'=>1,'tlsDaysRemaining'=>12,'httpStatuses'=>['2xx'=>18,'5xx'=>2],'asn'=>64500];
$r=registerMonitoringRecord($s,$b,$now);netCheck($r['probeId']===$probe['id']&&$r['metrics']['latency']['totalMs']===900&&$r['metrics']['tlsDaysRemaining']===12);
foreach([['samples'=>21,'totalMs'=>5],['samples'=>1,'totalMs'=>120001]] as $v){try{networkExtras(['latency'=>$v],20);throw new LogicException('Invalid metrics accepted');}catch(HttpError $e){netCheck($e->status===422);}}
try{networkExtras(['httpStatuses'=>['2xx'=>19,'5xx'=>2]],20);throw new LogicException('Invalid statuses accepted');}catch(HttpError $e){netCheck($e->status===422);}
try{monitoringProbeReference($s,$b,$p,'Wrong','India','ipv6');throw new LogicException('Mismatched registry accepted');}catch(HttpError $e){netCheck($e->status===422);}
authorizeRoute('viewer','GET','network-probes');
try{authorizeRoute('editor','POST','network-probes');throw new LogicException('Nonowner registration accepted');}catch(HttpError $e){netCheck($e->status===403);}
netCheck(networkExtras([],20)===[]);
echo "Network registry and measurement tests passed\n";
