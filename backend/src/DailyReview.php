<?php
declare(strict_types=1);
/** Local evidence-driven reports; no external alerts or traffic generation. */
function dailyReviewRows(array $s):array{return array_values(array_filter($s['dailyReviews']??[],fn($r)=>($r['tenantId']??null)==='pilot-owner'));}
function projectReview(array $s,array $p,int $now):array{
    $id=$p['id'];$findings=[];$coverage=['audit'=>0,'traffic'=>0,'network'=>0];
    $latest=[];
    foreach(intelligenceRows($s) as $r)if($r['projectId']===$id){
        $at=strtotime($r['observedAt']??'');if($at===false||$at>$now||$at<$now-30*86400)continue;
        $path=$r['path'];if(!isset($latest[$path])||$r['observedAt']>$latest[$path]['observedAt'])$latest[$path]=$r;
    }
    $coverage['audit']=count($latest);
    foreach($latest as $r)foreach($r['report']['checks'] as $c)if($c['pass']===false)$findings[]=['kind'=>'snapshot','sourceId'=>$r['id'],'label'=>$c['label'],'detail'=>$r['path'].' · '.$c['detail'],'asOf'=>$r['observedAt']];
    foreach(evidenceBriefing($s,$now) as $r)if($r['projectId']===$id&&$r['status']==='baseline'){
        $coverage['traffic']++;
        if($r['flag']==='review change')$findings[]=['kind'=>'traffic','sourceId'=>null,'label'=>'Traffic baseline changed','detail'=>$r['source'].' · '.$r['scope'].' · '.$r['changePercent'].'% change from prior seven days','asOf'=>$r['asOf']];
    }
    $cut=gmdate('Y-m-d',$now-7*86400);
    foreach(monitoringRows($s) as $r)if($r['projectId']===$id&&$r['date']>=$cut&&$r['date']<gmdate('Y-m-d',$now)){
        $coverage['network']++;
        if($r['failedChecks']>0||($r['metrics']['dnsFailures']??0)>0||isset($r['metrics']['tlsDaysRemaining'])&&$r['metrics']['tlsDaysRemaining']<=14)
            $findings[]=['kind'=>'network TEST','sourceId'=>$r['id'],'label'=>'Reported monitoring warning','detail'=>$r['region'].' · '.$r['probeName'].' · '.$r['failedChecks'].' failed checks; review DNS/TLS record','asOf'=>$r['date']];
    }
    return ['coverage'=>$coverage,'findingCount'=>count($findings),'findings'=>array_slice($findings,0,30),'note'=>'Evidence review, not a live outage detector. Missing coverage does not indicate healthy operation. Network observations remain TEST.'];
}
function createDailyReviews(array &$s,int $now):array{
    $date=gmdate('Y-m-d',$now);$made=0;$skipped=0;
    // Bounded shared workspace pilot, preserve existing reports, no implicit deletion.
    $existing=[];foreach(dailyReviewRows($s) as $r)$existing[$r['projectId'].'/'.$r['date']]=true;
    foreach($s['projects'] as $p){
        if(($p['tenantId']??null)!=='pilot-owner'||!verifiedProject($p,$now)||isset($existing[$p['id'].'/'.$date])){$skipped++;continue;}
        if(count($s['dailyReviews']??[])>=300)throw new HttpError(409,'Daily review capacity reached; archive before continuing');
        $r=entity(['projectId'=>$p['id'],'date'=>$date,'generatedAt'=>gmdate(DATE_ATOM,$now),'report'=>projectReview($s,$p,$now)]);
        $s['dailyReviews'][]=$r;audit($s,'daily.review',$r['id']);$made++;
    }
    return ['generated'=>$made,'skipped'=>$skipped,'date'=>$date];
}
