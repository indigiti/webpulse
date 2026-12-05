<?php
declare(strict_types=1);
require __DIR__.'/../src/Api.php';
function sc(bool $v):void{if(!$v)throw new RuntimeException('Synthetic assertion failed');}
function sr(callable $fn,int $status):void{try{$fn();throw new LogicException('Expected rejection');}catch(HttpError $e){sc($e->status===$status);}}
putenv('WEBPULSE_SYNTHETIC_ENABLED=0');sc(!syntheticEnabled());putenv('WEBPULSE_SYNTHETIC_ENABLED');sc(!syntheticEnabled());
$now=time();$p=entity(['canonicalOrigin'=>'https://example.org','verificationStatus'=>'verified','verifiedAt'=>gmdate(DATE_ATOM,$now-1)]);
$s=['projects'=>[$p],'syntheticPlans'=>[],'syntheticRuns'=>[],'logs'=>[]];
$b=['projectId'=>$p['id'],'path'=>'/about/','intervalMinutes'=>15,'durationHours'=>1,'authorized'=>true];
foreach(['//evil.org','/../foo','/api/x','/a?b=1','/a%2fb','/logout','/wp-admin/'] as $path)sr(fn()=>syntheticPath($path),422);
sr(function()use(&$s,$b,$now){syntheticCreate($s,array_replace($b,['authorized'=>false]),$now);},422);
$r=syntheticCreate($s,$b,$now);sc($r['mode']==='TEST'&&$r['state']==='active');
$run=syntheticClaim($s,$now);sc($run!==null&&$run['state']==='pending'&&$run['mode']==='TEST');
sc(syntheticClaim($s,$now+60)===null);
syntheticFinish($s,$run['id'],['statusCode'=>200,'durationMs'=>20,'bytes'=>100,'outcome'=>'http-success'],$now+1);
$run=syntheticClaim($s,$now+900);sc($run!==null);
syntheticFinish($s,$run['id'],['statusCode'=>429,'durationMs'=>20,'bytes'=>50,'outcome'=>'http-error'],$now+901);
sc($s['syntheticPlans'][0]['state']==='paused'&&syntheticClaim($s,$now+1800)===null);
$r=syntheticCreate($s,$b,$now+1800);syntheticPause($s,$r['id']);sc(syntheticClaim($s,$now+1800)===null);
$r=syntheticCreate($s,$b,$now+1800);$s['projects'][0]['verificationStatus']='pending';sc(syntheticClaim($s,$now+1800)===null&&$s['syntheticPlans'][2]['state']==='paused');
authorizeRoute('viewer','GET','synthetic');sr(fn()=>authorizeRoute('editor','POST','synthetic'),403);
sc(!uptimePublicIPv4('127.0.0.1')&&!uptimePublicIPv4('169.254.169.254'));
$s=['projects'=>[$p],'syntheticPlans'=>[],'syntheticRuns'=>[],'logs'=>[]];
$r=syntheticCreate($s,$b+['engine'=>'snapshot','additionalPaths'=>['/contact/'],'viewport'=>'mobile','renderTimeoutMs'=>5000],$now);
sc($r['engine']==='snapshot'&&$r['paths']===['/about/','/contact/']);
$first=syntheticClaim($s,$now);sc($first['path']==='/about/'&&$first['viewport']==='mobile');
syntheticFinish($s,$first['id'],['outcome'=>'http-success','statusCode'=>200,'durationMs'=>10,'bytes'=>20],$now+1);
$second=syntheticClaim($s,$now+900);sc($second['path']==='/contact/');
syntheticPause($s,$r['id'],'stopped');sc(syntheticClaim($s,$now+1800)===null);
syntheticFinish($s,$second['id'],['outcome'=>'render-failed','statusCode'=>200,'durationMs'=>10,'bytes'=>20],$now+901);
sc($s['syntheticPlans'][0]['state']==='stopped');sc(syntheticPause($s,$r['id'])['state']==='stopped');
sc(renderConfig()===null);
echo "Synthetic safety, schedule, pause and measurement tests passed (no outbound requests)\n";
