<?php
declare(strict_types=1);
/** Separate daily evidence streams; no cross-source summation or fabricated measurements. */
function evidenceDay(string $date,int $now):string{
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$date,new DateTimeZone('UTC'));
    if(!$d||$d->format('Y-m-d')!==$date||$date>=gmdate('Y-m-d',$now)||$date<gmdate('Y-m-d',$now-366*86400))bad('Use a completed day in the last year');return $date;
}
function evidenceNumber(array $b,string $key,float $max):float{
    $v=$b[$key]??null;if((!is_int($v)&&!is_float($v))||!is_finite((float)$v)||$v<0||$v>$max)bad('Invalid '.$key);return (float)$v;
}
function evidenceRows(array $s):array{return array_values(array_filter($s['evidence']??[],fn($r)=>($r['tenantId']??null)==='pilot-owner'));}
function saveEvidence(array &$s,array $b,int $now,string $channel='operator'):array{
    $p=owned($s['projects'],strField($b,'projectId',36));
    if(!verifiedProject($p,$now))throw new HttpError(409,'Current domain verification required');
    if(($b['attested']??null)!==true)bad('Confirm authorized data source');
    $kind=optionField($b,'kind',['ga4','search','vitals','geo','keyword','competitor'],'');
    $date=evidenceDay(strField($b,'date',10),$now);
    $source=strField($b,'source',100);$scope=strField($b,'scope',120);
    $v=$b['metrics']??null;if(!is_array($v))bad('Metrics object required');
    $metrics=match($kind){
      'ga4'=>['views'=>intField($v,'views',0,100000000),'sessions'=>intField($v,'sessions',0,100000000),'engagedSessions'=>intField($v,'engagedSessions',0,100000000)],
      'search'=>['clicks'=>intField($v,'clicks',0,100000000),'impressions'=>intField($v,'impressions',0,100000000),'position'=>evidenceNumber($v,'position',100000)],
      'vitals'=>['lcpMs'=>evidenceNumber($v,'lcpMs',120000),'inpMs'=>evidenceNumber($v,'inpMs',120000),'cls'=>evidenceNumber($v,'cls',100)],
      'geo'=>['observations'=>intField($v,'observations',1,10000),'citations'=>intField($v,'citations',0,10000),'mentions'=>intField($v,'mentions',0,10000)],
      'keyword'=>['position'=>evidenceNumber($v,'position',100000),'impressions'=>intField($v,'impressions',1,100000000)],
      'competitor'=>['score'=>evidenceNumber($v,'score',100)],
      default=>bad('Unsupported kind')
    };
    if($kind==='ga4'&&$metrics['engagedSessions']>$metrics['sessions'])bad('Engaged sessions exceed sessions');
    if($kind==='search'&&($metrics['clicks']>$metrics['impressions']||($metrics['impressions']>0&&$metrics['position']<1)))bad('Search metrics inconsistent');
    if($kind==='keyword'&&$metrics['position']<1)bad('Position must be at least one');
    if($kind==='geo'&&max($metrics['citations'],$metrics['mentions'])>$metrics['observations'])bad('Counts exceed observations');
    if($kind==='geo'&&!in_array($scope,['ChatGPT','Perplexity','Gemini','Claude','Copilot','Grok','Other'],true))bad('Choose a provider as scope');
    if($kind==='vitals'&&!in_array($scope,['mobile-p75','desktop-p75','all-p75'],true))bad('Scope must describe device and p75');
    $period=strField($b,'period',80);
    $key=hash('sha256',json_encode([$p['id'],$kind,$date,$source,$scope,$period,$channel],JSON_THROW_ON_ERROR));
    foreach(evidenceRows($s) as $old)if($old['key']===$key)throw new HttpError(409,'Evidence record already exists');
    if(count($s['evidence']??[])>=1500)throw new HttpError(409,'Evidence capacity reached; archive before importing more');
    $r=entity(['key'=>$key,'projectId'=>$p['id'],'kind'=>$kind,'date'=>$date,'source'=>$source,'scope'=>$scope,'period'=>$period,'metrics'=>$metrics,'provenance'=>$channel==='google-api'?'Google API response; operator-selected authorized property':'Operator-attested observation; not independently verified']);
    $s['evidence'][]=$r;audit($s,'evidence.import',$r['id']);return $r;
}
/** Baseline only: 14 contiguous completed days ending at a report no more than seven days old. */
function trafficBaseline(array $rows,int $now):array{
    $days=[];foreach($rows as $r)$days[$r['date']]=$r['metrics']['views'];
    $today=gmdate('Y-m-d',$now);$recent=[];$prior=[];
    if(!$days)return ['status'=>'insufficient','requiredDays'=>14,'note'=>'No daily evidence'];
    $latest=max(array_keys($days));
    if($latest>=$today||$latest<gmdate('Y-m-d',$now-7*86400))return ['status'=>'insufficient','requiredDays'=>14,'note'=>'Latest evidence must be within the last seven completed days'];
    $end=strtotime($latest.'T00:00:00Z');
    for($i=1;$i<=14;$i++){
        $d=gmdate('Y-m-d',$end-($i-1)*86400);
        if(!array_key_exists($d,$days))return ['status'=>'insufficient','requiredDays'=>14,'note'=>'Requires 14 contiguous days ending at the latest report; no missing-day imputation.'];
        if($i<=7)$recent[]=$days[$d];else $prior[]=$days[$d];
    }
    $a=array_sum($recent)/7;$b=array_sum($prior)/7;$change=$b>0?100*($a-$b)/$b:null;
    return ['status'=>'baseline','asOf'=>$latest,'generatedDate'=>$today,'recentAverage'=>round($a,1),'previousAverage'=>round($b,1),'changePercent'=>$change===null?null:round($change,1),'nextSevenDayViews'=>round($a*7),'flag'=>$change!==null&&abs($change)>=30?'review change':'no threshold flag','note'=>'Seven-day baseline following the last observed date, not a predictive model or statistical anomaly test. Threshold: absolute 30% change.'];
}
function evidenceBriefing(array $s,int $now):array{
    $groups=[];foreach(evidenceRows($s) as $r)if($r['kind']==='ga4'){
      $key=hash('sha256',json_encode([$r['projectId'],$r['source'],$r['scope'],$r['period'],$r['provenance']]));
      $groups[$key][]=$r;
    }
    $out=[];foreach($groups as $g){$r=$g[0];$out[]=['projectId'=>$r['projectId'],'source'=>$r['source'],'scope'=>$r['scope'],'period'=>$r['period'],'provenance'=>$r['provenance']]+trafficBaseline($g,$now);}return $out;
}
