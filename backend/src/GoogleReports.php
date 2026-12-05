<?php
declare(strict_types=1);
/** Read-only Google reporting. No arbitrary URL or browser-supplied token. */
function googleReport(string $url,array $payload,string $token):array{
    if(!function_exists('curl_init')||strlen($token)<20||strlen($token)>4096||preg_match('/[\x00-\x20\x7f]/',$token))throw new RuntimeException('Google access token or PHP cURL unavailable');
    if(!preg_match('#^https://(?:analyticsdata\.googleapis\.com/v1beta/properties/[0-9]+:runReport|www\.googleapis\.com/webmasters/v3/sites/[^/]+/searchAnalytics/query)$#D',$url))throw new RuntimeException('Invalid Google API route');
    $c=curl_init($url);$raw='';
    curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload,JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$token],CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_WRITEFUNCTION=>function($c,$chunk)use(&$raw){if(strlen($raw)+strlen($chunk)>262144)return 0;$raw.=$chunk;return strlen($chunk);}]);
    try{$ok=curl_exec($c);$code=curl_getinfo($c,CURLINFO_RESPONSE_CODE);}finally{curl_close($c);}
    if($ok!==true||$code!==200)throw new RuntimeException('Google reporting request failed (HTTP '.$code.')');
    $data=json_decode($raw,true,32,JSON_THROW_ON_ERROR);if(!is_array($data))throw new RuntimeException('Invalid Google response');return $data;
}
function googleCount(mixed $v):int{
    if(is_string($v)&&preg_match('/^\d{1,9}$/D',$v))$v=(int)$v;
    if(is_float($v)&&is_finite($v)&&floor($v)===$v&&$v>=0&&$v<=100000000)$v=(int)$v;
    if(!is_int($v)||$v<0||$v>100000000)throw new RuntimeException('Invalid Google count');return $v;
}
function googleRequest(array $project,string $kind,string $property,string $date):array{
    $origin=$project['canonicalOrigin'];$host=parse_url($origin,PHP_URL_HOST);
    if($kind==='ga4'){
        if(!preg_match('/^[0-9]{1,20}$/D',$property))throw new InvalidArgumentException('GA4 numeric property ID required');
        return ['https://analyticsdata.googleapis.com/v1beta/properties/'.$property.':runReport',['dateRanges'=>[['startDate'=>$date,'endDate'=>$date]],'metrics'=>array_map(fn($n)=>['name'=>$n],['screenPageViews','sessions','engagedSessions']),'dimensionFilter'=>['filter'=>['fieldName'=>'hostName','stringFilter'=>['matchType'=>'EXACT','value'=>$host,'caseSensitive'=>false]]],'limit'=>1]];
    }
    if($kind!=='search'||$property!==$origin.'/')throw new InvalidArgumentException('Search Console URL-prefix property must match the verified HTTPS origin with trailing slash');
    return ['https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode($property).'/searchAnalytics/query',['startDate'=>$date,'endDate'=>$date,'dimensions'=>['date'],'type'=>'web','dataState'=>'final','rowLimit'=>1]];
}
function googleEvidence(array $project,string $kind,string $property,string $date,array $data):array{
    $rows=$data['rows']??[];if(!is_array($rows)||count($rows)!==1)throw new RuntimeException('No single report row; absent data is not zero');
    $row=$rows[0];
    if($kind==='ga4'){
        $headers=array_column($data['metricHeaders']??[],'name');
        if($headers!==['screenPageViews','sessions','engagedSessions']||($data['metadata']['subjectToThresholding']??false)||($data['metadata']['dataLossFromOtherRow']??false)||!empty($data['metadata']['samplingMetadatas']))throw new RuntimeException('Incomplete or unexpected GA4 report');
        $v=array_column($row['metricValues']??[],'value');if(count($v)!==3)throw new RuntimeException('Unexpected GA4 metrics');
        $metrics=['views'=>googleCount($v[0]),'sessions'=>googleCount($v[1]),'engagedSessions'=>googleCount($v[2])];
        $period='GA4 property day: '.($data['metadata']['timeZone']??'unspecified');
        $source='Google Analytics 4 / '.$property;$scope='Hostname: '.parse_url($project['canonicalOrigin'],PHP_URL_HOST);
    }else{
        if(($row['keys']??null)!==[$date])throw new RuntimeException('Search Console date mismatch');
        $metrics=['clicks'=>googleCount($row['clicks']??null),'impressions'=>googleCount($row['impressions']??null),'position'=>$row['position']??null];
        $source='Google Search Console';$scope=$property;$period='Pacific time / final web results';
    }
    return ['projectId'=>$project['id'],'kind'=>$kind,'date'=>$date,'source'=>$source,'scope'=>$scope,'period'=>$period,'metrics'=>$metrics,'attested'=>true];
}
