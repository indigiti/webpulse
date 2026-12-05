<?php
declare(strict_types=1);
require __DIR__.'/../src/Api.php';require __DIR__.'/../src/GoogleReports.php';
function checkEvidence(bool $v):void{if(!$v)throw new RuntimeException('Evidence assertion failed');}
$now=1796515200;$p=entity(['canonicalOrigin'=>'https://example.org','verificationStatus'=>'verified','verifiedAt'=>gmdate(DATE_ATOM,$now-60)]);
$s=['projects'=>[$p],'evidence'=>[],'logs'=>[]];
for($i=1;$i<=14;$i++){$b=['projectId'=>$p['id'],'kind'=>'ga4','date'=>gmdate('Y-m-d',$now-$i*86400),'source'=>'fixture','scope'=>'hostname','period'=>'UTC','attested'=>true,'metrics'=>['views'=>$i<=7?150:100,'sessions'=>80,'engagedSessions'=>60]];saveEvidence($s,$b,$now);}
$r=evidenceBriefing($s,$now)[0];checkEvidence($r['status']==='baseline'&&$r['changePercent']===50.0&&$r['nextSevenDayViews']===1050.0);
checkEvidence(trafficBaseline(array_slice($s['evidence'],0,13),$now)['status']==='insufficient');
checkEvidence(trafficBaseline($s['evidence'],$now+3*86400)['status']==='baseline');
checkEvidence(trafficBaseline($s['evidence'],$now+8*86400)['status']==='insufficient');
checkEvidence(googleCount(20.0)===20);
try{saveEvidence($s,$b,$now);throw new LogicException('Duplicate accepted');}catch(HttpError $e){checkEvidence($e->status===409);}
[$url,$query]=googleRequest($p,'ga4','12345','2026-12-01');checkEvidence(str_contains($url,'properties/12345:runReport')&&$query['dimensionFilter']['filter']['stringFilter']['value']==='example.org');
$g=googleEvidence($p,'ga4','12345','2026-12-01',['metricHeaders'=>array_map(fn($name)=>['name'=>$name],['screenPageViews','sessions','engagedSessions']),'rows'=>[['metricValues'=>[['value'=>'100'],['value'=>'90'],['value'=>'70']]]],'metadata'=>['timeZone'=>'UTC']]);checkEvidence($g['metrics']['views']===100);
[$url,$query]=googleRequest($p,'search','https://example.org/','2026-12-01');checkEvidence($query['dataState']==='final'&&str_contains($url,'https%3A%2F%2Fexample.org%2F'));
try{googleRequest($p,'search','https://other.org/','2026-12-01');throw new LogicException('Unbound property');}catch(InvalidArgumentException){}
authorizeRoute('viewer','GET','evidence');try{authorizeRoute('editor','POST','evidence');throw new LogicException('Unauthorized write');}catch(HttpError $e){checkEvidence($e->status===403);}
echo "Evidence and Google report mapping tests passed\n";
