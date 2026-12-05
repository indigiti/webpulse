<?php
declare(strict_types=1);
/** Aggregate-only business reporting. No customer records, billing actions or attribution inference. */
function businessRows(array $s):array{
    return array_values(array_filter($s['businessReports']??[],fn($r)=>($r['tenantId']??null)==='pilot-owner'));
}
function businessRate(int $part,int $whole):?float{return $whole===0?null:round(100*$part/$whole,2);}
function businessMetrics(array $b,string $kind):array{
    if($kind==='funnel'){
        $stages=$b['stages']??null;
        if(!is_array($stages)||!array_is_list($stages)||count($stages)<2||count($stages)>8)bad('Provide 2–8 ordered funnel stages');
        $result=[];$previous=null;$seen=[];
        foreach($stages as $stage){
            if(!is_array($stage))bad('Invalid funnel stage');
            $label=strField($stage,'label',60);$count=intField($stage,'count',0,100000000);
            if(isset($seen[strtolower($label)]))bad('Funnel stage labels must be unique');
            if($previous!==null&&$count>$previous)bad('Closed funnel counts must not increase');
            $seen[strtolower($label)]=true;
            $result[]=['label'=>$label,'count'=>$count,'stepRate'=>$previous===null?null:businessRate($count,$previous)];
            $previous=$count;
        }
        return ['stages'=>$result,'completionRate'=>businessRate($result[count($result)-1]['count'],$result[0]['count'])];
    }
    if($kind==='campaign'){
        $sessions=intField($b,'sessions',0,100000000);$converted=intField($b,'convertedSessions',0,$sessions);
        $orders=intField($b,'orders',0,100000000);
        $spend=intField($b,'spendMinor',0,1000000000000);
        $revenue=intField($b,'revenueMinor',0,1000000000000);
        // Explicit supported two-decimal currencies; integer amounts avoid rounding on ingest.
        $currency=optionField($b,'currency',['INR','USD','EUR','GBP','AUD','CAD','SGD','AED'],'');
        return ['sessions'=>$sessions,'convertedSessions'=>$converted,'orders'=>$orders,'spendMinor'=>$spend,'revenueMinor'=>$revenue,'currency'=>$currency,'conversionRate'=>businessRate($converted,$sessions),'roas'=>$spend===0?null:round($revenue/$spend,4),'costPerConvertedSessionMinor'=>$converted===0?null:round($spend/$converted,2),'averageOrderValueMinor'=>$orders===0?null:round($revenue/$orders,2)];
    }
    bad('Unsupported business report type');
}
function saveBusinessReport(array &$s,array $b,int $now):array{
    $p=owned($s['projects'],strField($b,'projectId',36));if(!verifiedProject($p,$now))throw new HttpError(409,'Current domain verification required');
    if(($b['attested']??null)!==true)bad('Confirm authorized aggregate source');
    $kind=optionField($b,'kind',['funnel','campaign'],'');
    $start=evidenceDay(strField($b,'start',10),$now);$end=evidenceDay(strField($b,'end',10),$now);
    if($start>$end||strtotime($end.'T00:00:00Z')-strtotime($start.'T00:00:00Z')>30*86400)bad('Use an inclusive reporting window of 1–31 completed days');
    $source=strField($b,'source',100);$scope=strField($b,'scope',120);$method=strField($b,'method',120);
    $metrics=$b['metrics']??null;if(!is_array($metrics))bad('Metrics object required');
    $metrics=businessMetrics($metrics,$kind);
    // Prohibit overlapping windows for the same stream, not just exact duplicates.
    foreach(businessRows($s) as $r)if($r['projectId']===$p['id']&&$r['kind']===$kind&&$r['source']===$source&&$r['scope']===$scope&&$r['method']===$method&&$start<=$r['end']&&$end>=$r['start'])throw new HttpError(409,'Overlapping report for this source, scope and method');
    if(count($s['businessReports']??[])>=300)throw new HttpError(409,'Business report capacity reached');
    $r=entity(['projectId'=>$p['id'],'kind'=>$kind,'start'=>$start,'end'=>$end,'source'=>$source,'scope'=>$scope,'method'=>$method,'metrics'=>$metrics,'provenance'=>'Operator-attested aggregate export; not independently verified']);
    $s['businessReports'][]=$r;audit($s,'business.report.import',$r['id']);return $r;
}
