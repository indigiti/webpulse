<?php
declare(strict_types=1);
require __DIR__.'/../src/Api.php';
function checkPlan(bool $v):void{if(!$v)throw new RuntimeException('Assertion failed');}
$now=1700000000;
$p=entity(['title'=>'Verified','verificationStatus'=>'verified','verifiedAt'=>gmdate(DATE_ATOM,$now-60)]);
$c=entity(['projectId'=>$p['id'],'mode'=>'LIVE','state'=>'draft','smartReports'=>true,'reviewCadence'=>'weekly','dailyVisitorGoal'=>200]);
$s=['projects'=>[$p],'campaigns'=>[$c],'logs'=>[],'reviews'=>[]];
$active=transitionPlan($s,$c['id'],'activate',['revision'=>1],$now);
checkPlan($active['state']==='active'&&$active['nextReviewAt']===$now+604800);
checkPlan(reviewTick($s,$now)['reviewsGenerated']===0);
checkPlan(reviewTick($s,$now+604800)['reviewsGenerated']===1);
checkPlan(reviewTick($s,$now+604800)['reviewsGenerated']===0);
checkPlan($s['reviews'][0]['measuredVisitors']===null&&$s['reviews'][0]['kind']==='planning-review');
try{transitionPlan($s,$c['id'],'pause',['revision'=>1],$now);throw new RuntimeException('Stale revision accepted');}catch(HttpError $e){checkPlan($e->status===409);}
$paused=transitionPlan($s,$c['id'],'pause',['revision'=>$s['campaigns'][0]['revision']],$now+604800);
checkPlan($paused['nextReviewAt']===null&&$paused['state']==='paused');
checkPlan(renameProject($s,$p['id'],['title'=>'New','revision'=>1])['title']==='New');
$s['projects'][0]['verificationStatus']='pending';
try{transitionPlan($s,$c['id'],'activate',['revision'=>$paused['revision']],$now);throw new RuntimeException('Unverified activation accepted');}catch(HttpError $e){checkPlan($e->status===409);}
echo "Planning lifecycle tests passed\n";
