<?php
declare(strict_types=1);
require_once __DIR__.'/Store.php';
require_once __DIR__.'/Runtime.php';
require_once __DIR__.'/Planning.php';
require_once __DIR__.'/Backup.php';
require_once __DIR__.'/Access.php';
require_once __DIR__.'/Network.php';
require_once __DIR__.'/Measurements.php';
require_once __DIR__.'/SiteIntelligence.php';
require_once __DIR__.'/Evidence.php';
require_once __DIR__.'/DailyReview.php';
require_once __DIR__.'/SiteDiagnostics.php';
require_once __DIR__.'/Uptime.php';
require_once __DIR__.'/BusinessReports.php';
require_once __DIR__.'/Passwordless.php';
require_once __DIR__.'/OwnerSetup.php';
require_once __DIR__.'/Render.php';
require_once __DIR__.'/Synthetic.php';
final class HttpError extends RuntimeException {public function __construct(public int $status,string $message){parent::__construct($message);}}
function bad(string $m):never{throw new HttpError(422,$m);}
function body():array{
    $raw=file_get_contents('php://input',false,null,0,65537);
    if(strlen((string)$raw)>65536)throw new HttpError(413,'Payload too large');
    try{$v=json_decode((string)$raw,true,32,JSON_THROW_ON_ERROR);}catch(JsonException){throw new HttpError(400,'Invalid JSON');}
    if(!is_array($v))throw new HttpError(400,'JSON object required');return $v;
}
function strField(array $b,string $key,int $max,bool $required=true):string{
    $v=$b[$key]??'';if(!is_string($v)||strlen($v)>$max||($required&&trim($v)===''))bad('Invalid '.$key);return trim($v);
}
function intField(array $b,string $key,int $min,int $max):int{
    $v=$b[$key]??null;if(!is_int($v)||$v<$min||$v>$max)bad('Invalid '.$key);return $v;
}
function entity(array $v):array{return array_merge($v,['id'=>uuid(),'tenantId'=>'pilot-owner','schemaVersion'=>1,'revision'=>1,'createdAt'=>gmdate(DATE_ATOM),'updatedAt'=>gmdate(DATE_ATOM)]);}
function owned(array $list,string $id):array{foreach($list as $v)if(($v['id']??null)===$id&&($v['tenantId']??null)==='pilot-owner')return $v;throw new HttpError(404,'Record not found');}
function audit(array &$s,string $action,string $id):void{$s['logs'][]=['id'=>uuid(),'actor'=>$_SESSION['account']??'local-operator','action'=>$action,'target'=>$id,'at'=>gmdate(DATE_ATOM)];$s['logs']=array_slice($s['logs'],-500);}
function optionField(array $b,string $key,array $allowed,string $default):string{
    $v=$b[$key]??$default;if(!is_string($v)||!in_array($v,$allowed,true))bad('Invalid '.$key);return $v;
}
function boolField(array $b,string $key):bool{$v=$b[$key]??false;if(!is_bool($v))bad('Invalid '.$key);return $v;}
function sourceReferences(array $b,string $key):string{
    $raw=strField($b,$key,2000,false);
    if($raw==='')return '';
    $lines=array_values(array_filter(array_map('trim',preg_split('/\R/',$raw)),fn($x)=>$x!==''));
    if(count($lines)>20)bad('Maximum 20 reference URLs');
    $result=[];
    foreach($lines as $url){
        if(strlen($url)>300||preg_match('/[\x00-\x20\\\\]/',$url))bad('Invalid reference URL');
        $p=parse_url($url);
        if(!$p||!in_array($p['scheme']??'',['http','https'],true)||!isset($p['host'])||!filter_var($p['host'],FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME)||!str_contains($p['host'],'.')||isset($p['user'])||isset($p['pass'])||isset($p['port'])||isset($p['query'])||isset($p['fragment']))bad('Reference URL must be HTTP(S) without credentials, port, query or fragment');
        $result[]=$p['scheme'].'://'.strtolower($p['host']).($p['path']??'/');
    }
    return implode("\n",array_unique($result));
}
function planData(array $b):array{
    $source=strField($b,'sourceGroup',32);if(!in_array($source,['organic','referral','social','direct','ai-referral'],true))bad('Invalid source');
    if(($b['mode']??'LIVE')!=='LIVE')bad('Only LIVE planning drafts supported');
    $device=strField($b,'device',20);if(!in_array($device,['All','Mobile','Desktop','Tablet'],true))bad('Invalid device filter');
    $paths=strField($b,'entryPaths',2000);foreach(preg_split('/\R/',$paths) as $p){if(!str_starts_with($p,'/')||str_starts_with($p,'//')||preg_match('/[\\\\?#\x00-\x20]/',$p))bad('Entry paths must be relative, without query or fragment');}
    if(count(preg_split('/\R/',$paths))>20||str_contains($paths,'%'))bad('Maximum 20 unencoded entry paths');
    $countries=strField($b,'targetCountries',300,false);$countryList=array_filter(array_map('trim',explode(',',$countries)),fn($v)=>$v!=='');if(count($countryList)>20)bad('Maximum 20 country targets');
    $cityList=array_filter(array_map('trim',explode(',',strField($b,'targetCities',600,false))),fn($v)=>$v!=='');if(count($cityList)>10)bad('Maximum 10 city labels');foreach($cityList as $city)if(strlen($city)>180||preg_match('/[\x00-\x1f]/',$city))bad('Invalid city label');
    $providers=$b['providerFocus']??[];if(!is_array($providers)||!array_is_list($providers)||count($providers)>6||count(array_filter($providers,'is_string'))!==count($providers)||array_diff($providers,['ChatGPT','Perplexity','Gemini','Claude','Copilot','Grok']))bad('Invalid provider focus');
    return ['projectId'=>strField($b,'projectId',36),'mode'=>'LIVE','sourceGroup'=>$source,'dailyVisitorGoal'=>intField($b,'dailyVisitorGoal',0,1000000),'bounceRateImprovementGoal'=>intField($b,'bounceRateImprovementGoal',0,100),'averageEngagementSecondsGoal'=>intField($b,'averageEngagementSecondsGoal',0,3600),'pageDepthGoal'=>intField($b,'pageDepthGoal',1,100),'topics'=>strField($b,'topics',2000,false),'referrerUrls'=>sourceReferences($b,'referrerUrls'),'socialUrls'=>sourceReferences($b,'socialUrls'),'targetCountries'=>strField($b,'targetCountries',300,false),'device'=>$device,'entryPaths'=>$paths,'providerFocus'=>array_values($providers),'growthGoal'=>intField($b+['growthGoal'=>0],'growthGoal',0,100),'reviewCadence'=>optionField($b,'reviewCadence',['weekly','monthly','quarterly'],'weekly'),'targetCities'=>strField($b,'targetCities',600,false),'journeyMeasurement'=>boolField($b,'journeyMeasurement'),'smartReports'=>boolField($b,'smartReports'),'reportIpFamily'=>optionField($b,'reportIpFamily',['all','ipv4','ipv6'],'all'),'state'=>'draft'];
}
function dispatch(Store $store,string $method,string $path):array{
    if($method==='GET'&&$path==='health'){$store->transact(fn($s)=>true,false);return ['php'=>'reachable','storage'=>'configured','authentication'=>accounts()?'configured':'setup_required','collector'=>'disabled','scheduler'=>'local review CLI available; cron unverified','python'=>'not configured','asOf'=>gmdate(DATE_ATOM)];}
    if($method==='GET'&&$path==='auth/options')return signInOptions(time());
    if($method==='POST'&&$path==='auth/setup-owner'){
        $account=createInitialOwner($store,body(),time());
        if(!session_regenerate_id(true))throw new RuntimeFault('SESSION_ROTATION','Owner created; sign in with your new password.');
        $_SESSION=accountSession('owner',$account);return ['name'=>accountDisplayName('owner',$account),'role'=>'owner','csrf'=>$_SESSION['csrf']];
    }
    if($method==='POST'&&$path==='auth/request-link')return requestEmailLink($store,time());
    if($method==='POST'&&$path==='auth/link'){
        $b=body();$account=consumeOwnerLink($b['token']??null,time());
        if(!session_regenerate_id(true))throw new RuntimeFault('SESSION_ROTATION','Secure session could not be established.');
        $_SESSION=accountSession('owner',$account);return ['name'=>accountDisplayName('owner',$account),'role'=>'owner','csrf'=>$_SESSION['csrf']];
    }
    if($method==='POST'&&$path==='auth/login'){
        $b=body();$all=accounts();if(!$all)throw new HttpError(503,'Authentication is not configured');
        $name=loginAccountName($b['username']??'owner',$all);$account=$name!==null?($all[$name]??null):null;
        $ok=$store->transact(function(&$s)use($b,$account){$now=time();$s['loginAttempts']=array_values(array_filter($s['loginAttempts'],fn($t)=>is_int($t)&&$t>$now-300));if(count($s['loginAttempts'])>=10)return 'limited';$s['loginAttempts'][]=$now;$pass=$b['password']??null;return $account&&is_string($pass)&&strlen($pass)<=1024&&password_verify($pass,$account['hash'])?'ok':'invalid';});
        if($ok==='limited')throw new HttpError(429,'Try again later');if($ok!=='ok')throw new HttpError(401,'Invalid credentials');
        if(!session_regenerate_id(true))throw new RuntimeFault('SESSION_ROTATION','Secure session could not be established.');$_SESSION=accountSession($name,$account);return ['name'=>accountDisplayName($name,$account),'role'=>$account['role'],'csrf'=>$_SESSION['csrf']];
    }
    $actor=authenticatedAccount($_SESSION??[],accounts(),time());
    $_SESSION['expires']=time()+1800;
    if($method!=='GET'&&!hash_equals($_SESSION['csrf'],$_SERVER['HTTP_X_CSRF_TOKEN']??''))throw new HttpError(403,'Invalid CSRF token');
    authorizeRoute($actor['role'],$method,$path);
    if($path==='auth/me'&&$method==='GET')return $actor+['csrf'=>$_SESSION['csrf']];
    if($path==='auth/logout'&&$method==='POST'){$_SESSION=[];session_destroy();return ['signedOut'=>true];}
    if($method==='GET'&&$path==='synthetic')return $store->transact(fn($s)=>syntheticDashboard($s),false);
    if($method==='POST'&&$path==='synthetic'){$b=body();return $store->transact(fn(&$s)=>syntheticCreate($s,$b,time()));}
    if($method==='GET'&&preg_match('#^synthetic/([a-f0-9-]{36})/screenshot$#D',$path,$m))return renderScreenshot($store,$m[1]);
    if($method==='POST'&&preg_match('#^synthetic/([a-f0-9-]{36})/(pause|stop|run)$#D',$path,$m)){
        if(in_array($m[2],['pause','stop'],true))return $store->transact(fn(&$s)=>syntheticPause($s,$m[1],$m[2]==='stop'?'stopped':'paused'));
        // Release the session lock so pause requests are not blocked by network I/O.
        session_write_close();
        $run=syntheticTick($store,$m[1]);
        return ['run'=>$run,'message'=>$run?('Test result: '.$run['outcome']):'No due authorized test; interval, verification or global limit applies'];
    }
    if($method==='GET'&&$path==='business-reports')return $store->transact(fn($s)=>businessRows($s),false);
    if($method==='POST'&&$path==='business-reports'){$b=body();return $store->transact(fn(&$s)=>saveBusinessReport($s,$b,time()));}
    if($method==='GET'&&$path==='evidence')return $store->transact(fn($s)=>evidenceRows($s),false);
    if($method==='POST'&&$path==='evidence'){$b=body();return $store->transact(fn(&$s)=>saveEvidence($s,$b,time()));}
    if($method==='GET'&&$path==='daily-reviews')return $store->transact(fn($s)=>dailyReviewRows($s),false);
    if($method==='POST'&&$path==='daily-reviews')return $store->transact(fn(&$s)=>createDailyReviews($s,time()));
    if($method==='GET'&&$path==='briefings')return $store->transact(fn($s)=>evidenceBriefing($s,time()),false);
    if($method==='GET'&&$path==='site-diagnostics')return $store->transact(fn($s)=>diagnosticRows($s),false);
    if($method==='POST'&&$path==='site-diagnostics'){$b=body();return $store->transact(fn(&$s)=>saveDiagnostic($s,$b,time()));}
    if($method==='GET'&&$path==='uptime-checks')return $store->transact(fn($s)=>uptimeRows($s),false);
    if($method==='GET'&&$path==='site-audits')return $store->transact(fn($s)=>intelligenceRows($s),false);
    if($method==='POST'&&$path==='site-audits'){$b=body();return $store->transact(fn(&$s)=>saveHtmlAudit($s,$b,time()));}
    if($method==='GET'&&$path==='analytics')return $store->transact(fn($s)=>measurementRows($s),false);
    if($method==='GET'&&$path==='network-probes')return $store->transact(fn($s)=>networkProbes($s),false);
    if($method==='POST'&&$path==='network-probes'){
        $b=body();return $store->transact(fn(&$s)=>registerNetworkProbe($s,$b,time()));
    }
    if($method==='GET'&&$path==='monitoring')return $store->transact(fn($s)=>monitoringRows($s),false);
    if($method==='GET'&&$path==='insights')return privateAnalysis($store->transact(fn($s)=>analysisInput($s),false));
    if($method==='GET'&&in_array($path,['workers','jobs','api-keys','events'],true))return [];
    if($method==='GET'&&in_array($path,['projects','campaigns','logs'],true))return $store->transact(fn($s)=>$path==='logs'?$s[$path]:array_values(array_filter($s[$path],fn($v)=>($v['tenantId']??null)==='pilot-owner')),false);
    if($method==='GET'&&$path==='backups')return $store->transact(fn($s)=>backupList(),false);
    if($method==='POST'&&$path==='backups')return $store->transact(function(&$s){$r=backupCreate($s);audit($s,'backup.create',$r['id']);return $r;});
    if($method==='GET'&&$path==='schedules')return $store->transact(fn($s)=>reviewSchedule($s),false);
    if($method==='GET'&&$path==='reports')return $store->transact(fn($s)=>array_values(array_filter($s['reviews'],fn($r)=>($r['tenantId']??'')==='pilot-owner')),false);
    if($method==='PATCH'&&preg_match('#^projects/([a-f0-9-]{36})$#D',$path,$m)){
        $b=body();return $store->transact(fn(&$s)=>renameProject($s,$m[1],$b));
    }
    if($method==='POST'&&preg_match('#^campaigns/([a-f0-9-]{36})/(activate|pause)$#D',$path,$m)){
        $b=body();return $store->transact(fn(&$s)=>transitionPlan($s,$m[1],$m[2],$b,time()));
    }
    if($method==='POST'&&$path==='projects'){
        $b=body();$p=entity(['title'=>strField($b,'title',100),'canonicalOrigin'=>canonicalOrigin(strField($b,'canonicalOrigin',255)),'timezone'=>'Asia/Kolkata','environment'=>'staging','verificationStatus'=>'pending']);
        return $store->transact(function(&$s)use($p){if(count($s['projects'])>=100)bad('Project capacity reached');$s['projects'][]=$p;audit($s,'project.create',$p['id']);return $p;});
    }
    if($method==='POST'&&preg_match('#^projects/([a-f0-9-]{36})/(verification-challenge|verify)$#D',$path,$m)){
        if($m[2]==='verification-challenge')return $store->transact(function(&$s)use($m){$p=owned($s['projects'],$m[1]);$p['challenge']=bin2hex(random_bytes(24));$p['challengeExpires']=time()+3600;$p['verificationStatus']='pending';$p['revision']++;foreach($s['campaigns'] as &$c)if($c['projectId']===$p['id']&&$c['state']==='active'){$c=revise($c,['state'=>'paused','nextReviewAt'=>null]);audit($s,'campaign.verification_reset',$c['id']);}unset($c);foreach($s['syntheticPlans'] as &$test)if($test['projectId']===$p['id']&&$test['state']==='active')$test=revise($test,['state'=>'paused','nextAt'=>null]);unset($test);foreach($s['projects'] as &$x)if($x['id']===$p['id'])$x=$p;audit($s,'project.challenge',$p['id']);return ['record'=>'_webpulse.'.parse_url($p['canonicalOrigin'],PHP_URL_HOST),'value'=>$p['challenge']];});
        $p=$store->transact(fn($s)=>owned($s['projects'],$m[1]),false);if(empty($p['challenge'])||($p['challengeExpires']??0)<time())bad('Request a new challenge');
        $records=dns_get_record('_webpulse.'.parse_url($p['canonicalOrigin'],PHP_URL_HOST),DNS_TXT)?:[];$valid=false;foreach($records as $r)if(hash_equals($p['challenge'],$r['txt']??''))$valid=true;if(!$valid)bad('DNS proof not found');
        return $store->transact(function(&$s)use($p){$latest=owned($s['projects'],$p['id']);if($latest['revision']!==$p['revision']||($latest['challengeExpires']??0)<time())throw new HttpError(409,'Challenge changed or expired');$latest['verificationStatus']='verified';$latest['verifiedAt']=gmdate(DATE_ATOM);$latest['revision']++;unset($latest['challenge'],$latest['challengeExpires']);foreach($s['projects'] as &$x)if($x['id']===$latest['id'])$x=$latest;audit($s,'project.verify',$p['id']);return $latest;});
    }
    if(($method==='POST'&&$path==='campaigns')||($method==='PATCH'&&preg_match('#^campaigns/([a-f0-9-]{36})$#D',$path,$m))){
        $b=body();$v=planData($b);return $store->transact(function(&$s)use($v,$b,$method,$m){owned($s['projects'],$v['projectId']);if($method==='POST'){if(count($s['campaigns'])>=500)bad('Draft capacity reached');$p=entity($v);$s['campaigns'][]=$p;}else{$p=owned($s['campaigns'],$m[1]);if(($b['revision']??null)!==$p['revision'])throw new HttpError(409,'Draft changed; reload');if(($p['state']??'draft')==='active')throw new HttpError(409,'Pause the plan before editing');$p=array_merge($p,$v,['nextReviewAt'=>null,'revision'=>$p['revision']+1,'updatedAt'=>gmdate(DATE_ATOM)]);foreach($s['campaigns'] as &$x)if($x['id']===$p['id'])$x=$p;}audit($s,'campaign.save',$p['id']);return $p;});
    }
    if($path==='telemetry/events'||str_starts_with($path,'internal/')||str_contains($path,'/activate'))throw new HttpError(503,'Feature disabled until authorization and production gates pass');
    throw new HttpError(404,'Endpoint unavailable');
}
