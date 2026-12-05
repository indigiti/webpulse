<?php
declare(strict_types=1);
/** Local planning only. This module cannot issue network requests or create events. */
function replaceOwned(array &$list,array $row):void {
    foreach($list as &$v)if($v['id']===$row['id']&&$v['tenantId']===$row['tenantId']){$v=$row;return;}
    throw new HttpError(404,'Record not found');
}
function requireRevision(array $row,array $input):void {
    if(($input['revision']??null)!==$row['revision'])throw new HttpError(409,'Record changed; reload before saving');
}
function revise(array $row,array $changes):array {
    return array_merge($row,$changes,['revision'=>$row['revision']+1,'updatedAt'=>gmdate(DATE_ATOM)]);
}
function verifiedProject(array $p,int $now):bool {
    $verified=strtotime($p['verifiedAt']??'');
    return ($p['verificationStatus']??'')==='verified'&&$verified!==false&&$verified<=$now&&$verified>$now-30*86400;
}
function nextReview(string $cadence,int $now):int {
    $days=match($cadence){'weekly'=>7,'monthly'=>30,'quarterly'=>90,default=>throw new HttpError(422,'Invalid review cadence')};
    return $now+$days*86400;
}
function transitionPlan(array &$s,string $id,string $action,array $input,int $now):array {
    $p=owned($s['campaigns'],$id);requireRevision($p,$input);
    $project=owned($s['projects'],$p['projectId']);
    $state=$p['state']??'draft';
    if($action==='activate'){
        if(!in_array($state,['draft','paused'],true))throw new HttpError(409,'Only draft or paused plans may be activated');
        if(($p['mode']??'')!=='LIVE'||!verifiedProject($project,$now))throw new HttpError(409,'Current domain verification is required');
        $changes=['state'=>'active','nextReviewAt'=>($p['smartReports']??false)?nextReview($p['reviewCadence']??'weekly',$now):null];
    } elseif($action==='pause'){
        if($state!=='active')throw new HttpError(409,'Only active plans may be paused');
        $changes=['state'=>'paused','nextReviewAt'=>null];
    } else throw new HttpError(422,'Invalid action');
    $p=revise($p,$changes);replaceOwned($s['campaigns'],$p);audit($s,'campaign.'.$action,$id);return $p;
}
function reviewTick(array &$s,int $now):array {
    $made=0;$paused=0;
    foreach($s['campaigns'] as &$p){
        if(($p['tenantId']??'')!=='pilot-owner'||($p['state']??'')!=='active')continue;
        $project=owned($s['projects'],$p['projectId']);
        if(!verifiedProject($project,$now)){
            $p=revise($p,['state'=>'paused','nextReviewAt'=>null]);audit($s,'campaign.verification_expired',$p['id']);$paused++;continue;
        }
        $due=$p['nextReviewAt']??null;
        if(!($p['smartReports']??false)||!is_int($due)||$due>$now)continue;
        $s['reviews'][]=entity(['projectId'=>$p['projectId'],'campaignId'=>$p['id'],'scheduledAt'=>gmdate(DATE_ATOM,$due),'generatedAt'=>gmdate(DATE_ATOM,$now),'mode'=>'LIVE','kind'=>'planning-review','measurementStatus'=>'unavailable','measuredVisitors'=>null,'goal'=>$p['dailyVisitorGoal'],'note'=>'Planning review only. No measured visitor data available.']);
        $s['reviews']=array_slice($s['reviews'],-200);
        $p=revise($p,['nextReviewAt'=>nextReview($p['reviewCadence']??'weekly',$now)]);
        audit($s,'campaign.review',$p['id']);$made++;
    }
    unset($p);return ['reviewsGenerated'=>$made,'plansPaused'=>$paused];
}
function reviewSchedule(array $s):array{
    $rows=[];foreach($s['campaigns'] as $p)if(($p['tenantId']??'')==='pilot-owner'&&($p['smartReports']??false))$rows[]=['campaignId'=>$p['id'],'projectId'=>$p['projectId'],'state'=>$p['state'],'cadence'=>$p['reviewCadence']??'weekly','nextReviewAt'=>isset($p['nextReviewAt'])?gmdate(DATE_ATOM,$p['nextReviewAt']):null,'kind'=>'local planning review'];
    return $rows;
}
function renameProject(array &$s,string $id,array $input):array {
    $p=owned($s['projects'],$id);requireRevision($p,$input);
    $p=revise($p,['title'=>strField($input,'title',100)]);replaceOwned($s['projects'],$p);audit($s,'project.rename',$id);return $p;
}
