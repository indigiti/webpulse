<?php
declare(strict_types=1);
require __DIR__.'/../src/Api.php';
function bcheck(bool $v):void{if(!$v)throw new RuntimeException('Business report assertion failed');}
$f=businessMetrics(['stages'=>[['label'=>'Landing','count'=>100],['label'=>'Enquiry','count'=>20],['label'=>'Closed','count'=>5]]],'funnel');
bcheck($f['completionRate']===5.0&&$f['stages'][2]['stepRate']===25.0);
try{businessMetrics(['stages'=>[['label'=>'Landing','count'=>1],['label'=>'Enquiry','count'=>2]]],'funnel');throw new LogicException('Increasing counts accepted');}catch(HttpError $e){bcheck($e->status===422);}
$c=businessMetrics(['sessions'=>100,'convertedSessions'=>4,'orders'=>3,'spendMinor'=>10000,'revenueMinor'=>25000,'currency'=>'INR'],'campaign');bcheck($c['conversionRate']===4.0&&$c['roas']===2.5);
$c=businessMetrics(['sessions'=>0,'convertedSessions'=>0,'orders'=>0,'spendMinor'=>0,'revenueMinor'=>0,'currency'=>'INR'],'campaign');bcheck($c['conversionRate']===null&&$c['roas']===null);
$now=time();$p=entity(['verificationStatus'=>'verified','verifiedAt'=>gmdate(DATE_ATOM,$now-60)]);$s=['projects'=>[$p],'businessReports'=>[],'logs'=>[]];
$b=['projectId'=>$p['id'],'kind'=>'funnel','start'=>gmdate('Y-m-d',$now-7*86400),'end'=>gmdate('Y-m-d',$now-86400),'source'=>'fixture','scope'=>'example','method'=>'UTC closed cohort','attested'=>true,'metrics'=>['stages'=>[['label'=>'Landing','count'=>100],['label'=>'Goal','count'=>5]]]];
saveBusinessReport($s,$b,$now);bcheck(count(businessRows($s))===1);
$b['start']=gmdate('Y-m-d',$now-2*86400);try{saveBusinessReport($s,$b,$now);throw new LogicException('Overlap accepted');}catch(HttpError $e){bcheck($e->status===409);}
authorizeRoute('viewer','GET','business-reports');try{authorizeRoute('editor','POST','business-reports');throw new LogicException('Write permission bypass');}catch(HttpError $e){bcheck($e->status===403);}
echo "Business reporting tests passed\n";
