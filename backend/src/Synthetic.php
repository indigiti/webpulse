<?php
declare(strict_types=1);
/** Low-rate, explicitly identified service tests with optional offline snapshots.
 * No live browser navigation, cookies, analytics, external assets, redirects or audience simulation.
 */
function syntheticEnabled():bool{
    $flag=getenv('WEBPULSE_SYNTHETIC_ENABLED');
    // Known staging installation may use owner-initiated, verified low-rate checks
    // without SSH configuration. Any explicit host override takes precedence.
    $allowed=$flag===false?(registeredPrivateRoot()!==null&&runtimeOrigin()==='https://stage.digiti.in'):$flag==='1';
    return $allowed&&function_exists('curl_init')&&defined('FILTER_FLAG_GLOBAL_RANGE');
}
function syntheticRows(array $s,string $key):array{return array_values(array_filter($s[$key]??[],fn($r)=>($r['tenantId']??null)==='pilot-owner'));}
function syntheticPath(mixed $path):string{
    // Public content only; no query, percent-encoding, fragments or traversal.
    if(!is_string($path)||strlen($path)>180||!preg_match('#^/(?:[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)?/)*(?:[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)?)?$#D',$path))bad('Use a simple same-origin public page path without query or fragment');
    foreach(explode('/',strtolower($path)) as $segment)if(preg_match('/^(?:api|admin|wp-admin|wp-login|login|logout|account|checkout|cart|delete|remove|payment|auth|register|subscribe|unsubscribe|cgi-bin)(?:[.-]|$)/',$segment))bad('Only public read-only content pages are allowed');
    return $path;
}
function syntheticCreate(array &$s,array $b,int $now):array{
    $p=owned($s['projects'],strField($b,'projectId',36));
    if(!verifiedProject($p,$now))throw new HttpError(409,'Current DNS domain verification required');
    if(($b['authorized']??null)!==true)bad('Confirm authorization for synthetic service tests');
    $path=syntheticPath($b['path']??null);
    $engine=optionField($b,'engine',['http','snapshot'],'http');
    $paths=[$path];$viewport='desktop';$renderTimeoutMs=5000;
    if($engine==='snapshot'){
        $extra=$b['additionalPaths']??[];if(!is_array($extra)||!array_is_list($extra)||count($extra)>2)bad('Select up to two additional public paths');
        foreach($extra as $value)$paths[]=syntheticPath($value);$paths=array_values(array_unique($paths));
        $viewport=optionField($b,'viewport',['desktop','tablet','mobile'],'desktop');
        $renderTimeoutMs=intField($b,'renderTimeoutMs',5000,8000);if(!in_array($renderTimeoutMs,[5000,8000],true))bad('Select a supported render timeout');
    }
    $interval=intField($b,'intervalMinutes',15,60);if(!in_array($interval,[15,30,60],true))bad('Choose a 15, 30 or 60 minute interval');
    $hours=intField($b,'durationHours',1,24);if(!in_array($hours,[1,6,24],true))bad('Choose a 1, 6 or 24 hour duration');
    if(count(syntheticRows($s,'syntheticPlans'))>=40)throw new HttpError(409,'Test plan capacity reached; ask the operator to archive completed plans');
    foreach(syntheticRows($s,'syntheticPlans') as $r)if($r['projectId']===$p['id']&&$r['state']==='active'&&$r['expiresAt']>$now)throw new HttpError(409,'Only one active test plan per project');
    $r=entity(['projectId'=>$p['id'],'origin'=>$p['canonicalOrigin'],'path'=>$path,'paths'=>$paths,'engine'=>$engine,'viewport'=>$viewport,'renderTimeoutMs'=>$renderTimeoutMs,'nextIndex'=>0,'mode'=>'TEST','state'=>'active','intervalMinutes'=>$interval,'expiresAt'=>$now+$hours*3600,'nextAt'=>$now,'lastClaimAt'=>null,'lastOutcome'=>null]);
    $s['syntheticPlans'][]=$r;audit($s,'synthetic.create',$r['id']);return $r;
}
function syntheticPause(array &$s,string $id,string $state='paused'):array{
    $r=owned($s['syntheticPlans'],$id);if(in_array($r['state'],['stopped','completed'],true))return $r;$r=revise($r,['state'=>$state,'nextAt'=>null]);replaceOwned($s['syntheticPlans'],$r);audit($s,'synthetic.'.$state,$id);return $r;
}
function syntheticClaim(array &$s,int $now,?string $requested=null):?array{
    // A single global request per 60s, at most 12 per rolling hour and
    // one per canonical origin per 15min, even across duplicate projects.
    $recent=0;$last=0;$origins=[];
    foreach(syntheticRows($s,'syntheticRuns') as $run){
        $t=$run['claimedAt'];$last=max($last,$t);
        if($t>$now-3600)$recent++;
        $origins[$run['origin']]=max($origins[$run['origin']]??0,$t);
    }
    if($last>$now-60||$recent>=12)return null;
    foreach(syntheticRows($s,'syntheticPlans') as $r){
        if($r['state']!=='active')continue;
        if($r['expiresAt']<=$now){replaceOwned($s['syntheticPlans'],revise($r,['state'=>'completed','nextAt'=>null]));continue;}
        try{$p=owned($s['projects'],$r['projectId']);$valid=verifiedProject($p,$now)&&$p['canonicalOrigin']===$r['origin'];}catch(HttpError){$valid=false;}
        if(!$valid){replaceOwned($s['syntheticPlans'],revise($r,['state'=>'paused','nextAt'=>null,'lastOutcome'=>'verification-expired']));continue;}
        if($requested!==null&&$requested!==$r['id'])continue;
        if($r['nextAt']>$now||($origins[$r['origin']]??0)>$now-900)continue;
        $paths=$r['paths']??[$r['path']];$index=($r['nextIndex']??0)%count($paths);$path=syntheticPath($paths[$index]);
        $run=entity(['planId'=>$r['id'],'projectId'=>$r['projectId'],'origin'=>$r['origin'],'path'=>$path,'engine'=>$r['engine']??'http','viewport'=>$r['viewport']??'desktop','renderTimeoutMs'=>$r['renderTimeoutMs']??5000,'mode'=>'TEST','claimedAt'=>$now,'observedAt'=>null,'state'=>'pending','statusCode'=>null,'durationMs'=>null,'bytes'=>null,'outcome'=>null,'reason'=>null]);
        $s['syntheticRuns'][]=$run;$s['syntheticRuns']=array_slice($s['syntheticRuns'],-500);
        replaceOwned($s['syntheticPlans'],revise($r,['lastClaimAt'=>$now,'nextIndex'=>($index+1)%count($paths),'nextAt'=>$now+$r['intervalMinutes']*60]));
        audit($s,'synthetic.claim',$run['id']);return $run;
    }
    return null;
}
function syntheticHttp(string $origin,string $path,bool $capture=false):array{
    if(!syntheticEnabled()||canonicalOrigin($origin)!==$origin)throw new RuntimeException('Synthetic HTTP worker is unavailable');
    $path=syntheticPath($path);$host=parse_url($origin,PHP_URL_HOST);$ips=gethostbynamel($host);
    if(!$ips||count($ips)>32)throw new RuntimeFault('TEST_DNS_UNAVAILABLE','No usable public IPv4 DNS answer');
    foreach($ips as $ip)if(!uptimePublicIPv4($ip))throw new RuntimeFault('TEST_DNS_UNSAFE','DNS returned a non-public address; request blocked');
    $bytes=0;$limited=false;$html='';$c=curl_init($origin.$path);
    if($c===false)throw new RuntimeFault('TEST_HTTP_INIT','HTTP initialization failed');
    try{
        curl_setopt_array($c,[CURLOPT_HTTPGET=>true,CURLOPT_RETURNTRANSFER=>false,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>8,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,CURLOPT_RESOLVE=>[$host.':443:'.$ips[0]],CURLOPT_USERAGENT=>'WebPulse-Synthetic-Test/1.0',CURLOPT_HTTPHEADER=>['X-WebPulse-Synthetic: 1','Accept: text/html, text/plain;q=0.9','Cache-Control: no-cache'],CURLOPT_FRESH_CONNECT=>true,CURLOPT_FORBID_REUSE=>true,CURLOPT_WRITEFUNCTION=>function($ch,string $chunk)use(&$bytes,&$limited,&$html,$capture){$n=strlen($chunk);if($bytes+$n>262144){$limited=true;return 0;}$bytes+=$n;if($capture)$html.=$chunk;return $n;}]);
        $ok=curl_exec($c);$errno=curl_errno($c);$contentType=(string)curl_getinfo($c,CURLINFO_CONTENT_TYPE);$status=curl_getinfo($c,CURLINFO_RESPONSE_CODE);$ms=(int)round(1000*curl_getinfo($c,CURLINFO_TOTAL_TIME));
    }finally{curl_close($c);}
    $reason=$limited?'Response exceeded the permitted body size':($ok===false?match($errno){6=>'DNS resolution failed',7=>'Connection failed',28=>'Request timed out',35,51,60=>'TLS verification or negotiation failed',default=>'HTTP transport error (code '.$errno.')'}:($status>=300&&$status<400?'Redirect was not followed':($status>=400?'Target returned HTTP '.$status:null)));
    return ['snapshotHtml'=>$capture&&preg_match('#^text/html(?:;|$)#i',$contentType)?$html:null,'reason'=>$reason,'statusCode'=>$status>=100&&$status<=599?$status:null,'durationMs'=>$ms,'bytes'=>$bytes,'outcome'=>$limited?'body-limit':($ok===false?'transport-error':($status>=200&&$status<300?'http-success':($status>=300&&$status<400?'redirect-not-followed':'http-error')))];
}
function syntheticFinish(array &$s,string $id,array $result,int $now):array{
    $r=owned($s['syntheticRuns'],$id);if($r['state']!=='pending')throw new HttpError(409,'Result already recorded');
    $r=revise($r,['state'=>'complete','observedAt'=>gmdate(DATE_ATOM,$now)]+$result);
    replaceOwned($s['syntheticRuns'],$r);
    $p=owned($s['syntheticPlans'],$r['planId']);$changes=['lastOutcome'=>$r['outcome']];
    // Stop on any unexpected response or transport failure. Explicit new plan required.
    if($r['outcome']!=='http-success'&&$p['state']==='active')$changes+=['state'=>'paused','nextAt'=>null];
    replaceOwned($s['syntheticPlans'],revise($p,$changes));audit($s,'synthetic.finish',$id);return $r;
}
function syntheticTick(Store $store,?string $id=null):?array{
    if(!syntheticEnabled())throw new HttpError(503,'Synthetic HTTP testing is disabled or PHP cURL/global IP validation is unavailable');
    $run=$store->transact(fn(&$s)=>syntheticClaim($s,time(),$id));
    if(!$run)return null;
    // Recheck pause/verification immediately before I/O. One in-flight request may finish.
    $allowed=$store->transact(function($s)use($run){
        $p=owned($s['syntheticPlans'],$run['planId']);$project=owned($s['projects'],$run['projectId']);
        return $p['state']==='active'&&$p['expiresAt']>time()&&verifiedProject($project,time())&&$project['canonicalOrigin']===$run['origin'];
    },false);
    $result=['statusCode'=>null,'durationMs'=>null,'bytes'=>null,'outcome'=>'not-executed','reason'=>'Plan paused, expired or verification changed before execution'];
    if($allowed){try{
        $snapshot=($run['engine']??'http')==='snapshot';
        if($snapshot&&renderConfig()===null)throw new RuntimeFault('RENDER_DISABLED','Private offline Chromium renderer not configured; no target request sent');
        $result=syntheticHttp($run['origin'],$run['path'],$snapshot);
        $html=$result['snapshotHtml'];unset($result['snapshotHtml']);
        if($snapshot&&$result['outcome']==='http-success'){
            try{
                if(!is_string($html)||$html==='')throw new RuntimeFault('RENDER_HTML','Target did not return HTML');
                $result+=renderCapture($html,$run);
            }catch(RuntimeFault $e){$result['outcome']='render-failed';$result['reason']=$e->getMessage();}
            catch(Throwable){$result['outcome']='render-failed';$result['reason']='Offline renderer or screenshot storage failed';}
        }
    }catch(RuntimeFault $e){$result['reason']=$e->getMessage();}catch(Throwable){$result['reason']='HTTP worker failed before a result was available';}}
    return $store->transact(fn(&$s)=>syntheticFinish($s,$run['id'],$result,time()));
}
function syntheticDashboard(array $s):array{
    return ['enabled'=>syntheticEnabled(),'renderConfigured'=>renderConfig()!==null,'plans'=>syntheticRows($s,'syntheticPlans'),'runs'=>syntheticRows($s,'syntheticRuns'),'limits'=>['minimumIntervalMinutes'=>15,'globalChecksPerHour'=>12,'maxDurationHours'=>24,'bodyLimitBytes'=>262144]];
}
