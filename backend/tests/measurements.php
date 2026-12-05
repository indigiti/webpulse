<?php
declare(strict_types=1);
require __DIR__.'/../src/Api.php';
function ok(bool $v):void{if(!$v)throw new RuntimeException('Assertion failed');}
$now=time();$p=entity(['verificationStatus'=>'verified','verifiedAt'=>gmdate(DATE_ATOM,$now-60)]);
$s=['projects'=>[$p],'measurements'=>[],'monitoring'=>[],'logs'=>[]];
$b=['projectId'=>$p['id'],'date'=>gmdate('Y-m-d',$now-86400),'mode'=>'LIVE','attested'=>true,'views'=>100,'sessions'=>80,'bounces'=>30,'referrers'=>['chatgpt.com'=>10,'chatgpt.com.evil.test'=>3,'www.perplexity.ai'=>2],'source'=>'first-party report'];
$r=recordDay($s,$b,$now);ok($r['providers']['ChatGPT']===10&&$r['providers']['Perplexity']===2&&$r['providers']['Other / unattributed']===68);
try{recordDay($s,$b,$now);throw new RuntimeException('duplicate');}catch(HttpError $e){ok($e->status===409);}
$m=['projectId'=>$p['id'],'date'=>$b['date'],'mode'=>'TEST','attested'=>true,'region'=>'India','probeName'=>'owned probe','ipFamily'=>'ipv6','completedChecks'=>20,'failedChecks'=>2];
registerMonitoringRecord($s,$m,$now);ok(count(measurementRows($s))===1&&count(monitoringRows($s))===1&&analysisInput($s)===['views'=>100,'completed_checks'=>20,'failed_checks'=>2]);
foreach(['viewer','editor'] as $role){try{authorizeRoute($role,'POST','backups');throw new RuntimeException('Forbidden route accepted');}catch(HttpError $e){ok($e->status===403);}}
authorizeRoute('editor','PATCH','projects/'.$p['id']);authorizeRoute('viewer','GET','analytics');
$account=['role'=>'viewer','hash'=>password_hash('sample-long-password',PASSWORD_DEFAULT)];$session=accountSession('reader',$account);ok(authenticatedAccount($session,['reader'=>$account],$now)['role']==='viewer');
try{authenticatedAccount($session,[],$now);throw new RuntimeException('Revoked user accepted');}catch(HttpError $e){ok($e->status===401);}
echo "Measurement and access-control tests passed\n";
