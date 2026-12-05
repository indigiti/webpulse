<?php
declare(strict_types=1);
require __DIR__.'/../src/Api.php';
function checkDaily(bool $v):void{if(!$v)throw new RuntimeException('Daily review assertion failed');}
$now=time();$p=entity(['verificationStatus'=>'verified','verifiedAt'=>gmdate(DATE_ATOM,$now-60)]);
$s=['projects'=>[$p],'siteAudits'=>[],'evidence'=>[],'monitoring'=>[],'dailyReviews'=>[],'logs'=>[]];
$s['siteAudits'][]=entity(['projectId'=>$p['id'],'path'=>'/','observedAt'=>gmdate(DATE_ATOM,$now-60),'report'=>['checks'=>[['label'=>'Title','pass'=>false,'detail'=>'Missing']]]]);
$s['monitoring'][]=entity(['projectId'=>$p['id'],'mode'=>'TEST','date'=>gmdate('Y-m-d',$now-86400),'region'=>'India','probeName'=>'fixture','failedChecks'=>1]);
checkDaily(createDailyReviews($s,$now)['generated']===1);
checkDaily(createDailyReviews($s,$now)['generated']===0);
$r=dailyReviewRows($s)[0]['report'];checkDaily($r['findingCount']===2&&$r['coverage']['traffic']===0&&$r['coverage']['network']===1);
authorizeRoute('viewer','GET','daily-reviews');try{authorizeRoute('editor','POST','daily-reviews');throw new LogicException('Unauthorized review');}catch(HttpError $e){checkDaily($e->status===403);}
echo "Daily review tests passed\n";
