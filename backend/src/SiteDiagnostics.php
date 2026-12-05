<?php
declare(strict_types=1);
/** Offline diagnostics; XML external resources, remote link fetching and script execution are prohibited. */
function diagnosticPayload(mixed $v):string{
    if(!is_string($v)||strlen($v)>32000||trim($v)===''||!preg_match('//u',$v))bad('Supply a UTF-8 snapshot of 1–32000 bytes');
    return $v;
}
function sitemapSummary(string $xml,string $origin):array{
    if(!class_exists('DOMDocument'))throw new HttpError(503,'PHP DOM extension required');
    if(preg_match('/<!\s*(?:DOCTYPE|ENTITY)\b/i',$xml))bad('DTD and entity declarations are not permitted');
    $doc=new DOMDocument();$old=libxml_use_internal_errors(true);
    try{$ok=$doc->loadXML($xml,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);}
    finally{libxml_clear_errors();libxml_use_internal_errors($old);}
    if(!$ok||$doc->doctype||!$doc->documentElement)bad('Invalid sitemap XML');
    $root=$doc->documentElement;$ns='http://www.sitemaps.org/schemas/sitemap/0.9';
    if($root->namespaceURI!==$ns||!in_array($root->localName,['urlset','sitemapindex'],true))bad('Expected a standard sitemap or sitemap index');
    $type=$root->localName;$entries=0;$invalid=0;$outside=0;$duplicates=0;$seen=[];$missingDates=0;
    foreach($root->childNodes as $node){
        if(!$node instanceof DOMElement||$node->namespaceURI!==$ns||$node->localName!==($type==='urlset'?'url':'sitemap'))continue;
        if(++$entries>1000)bad('Snapshot exceeds 1000 entries');
        $locs=[];$hasDate=false;foreach($node->childNodes as $child)if($child instanceof DOMElement&&$child->namespaceURI===$ns){if($child->localName==='loc')$locs[]=trim($child->textContent);if($child->localName==='lastmod'&&trim($child->textContent)!=='')$hasDate=true;}
        if(!$hasDate)$missingDates++;
        if(count($locs)!==1||strlen($locs[0])>2048||preg_match('/[\x00-\x20\\\\]/',$locs[0])){$invalid++;continue;}
        $url=$locs[0];$p=parse_url($url);
        if(!$p||!in_array($p['scheme']??'',['https','http'],true)||!isset($p['host'])||isset($p['user'])||isset($p['pass'])||isset($p['fragment'])||!filter_var($url,FILTER_VALIDATE_URL)){$invalid++;continue;}
        if(strtolower($p['scheme'].'://'.$p['host'].(isset($p['port'])?':'.$p['port']:''))!==$origin)$outside++;
        if(isset($seen[$url]))$duplicates++;$seen[$url]=true;
    }
    return ['documentType'=>$type,'entries'=>$entries,'invalidLocations'=>$invalid,'outsideVerifiedOrigin'=>$outside,'duplicateLocations'=>$duplicates,'missingLastmod'=>$missingDates,'note'=>'Snapshot syntax and location inventory only. Child sitemaps are not fetched; lastmod truth and indexing are not verified.'];
}
function robotsSummary(string $txt):array{
    $counts=['userAgents'=>0,'allowRules'=>0,'disallowRules'=>0,'rootDisallowRules'=>0,'sitemapDeclarations'=>0,'unrecognizedLines'=>0];
    foreach(preg_split('/\r\n|\r|\n/',$txt) as $line){
        $line=trim(explode('#',$line,2)[0]);if($line==='')continue;
        $pair=explode(':',$line,2);if(count($pair)!==2){$counts['unrecognizedLines']++;continue;}
        [$k,$v]=array_map('trim',$pair);switch(strtolower($k)){
            case 'user-agent':if($v!=='')$counts['userAgents']++;else $counts['unrecognizedLines']++;break;
            case 'allow':if($v!=='')$counts['allowRules']++;break;
            case 'disallow':if($v!=='')$counts['disallowRules']++;if($v==='/')$counts['rootDisallowRules']++;break;
            case 'sitemap':if($v!=='')$counts['sitemapDeclarations']++;else $counts['unrecognizedLines']++;break;
            default:$counts['unrecognizedLines']++;
        }
    }
    return $counts+['note'=>'Directive inventory only. A root disallow may target a specific agent or be overridden by a more specific rule. This is not an RFC 9309 access decision.'];
}
function safeDiagnosticPath(string $path):string{
    if(!str_starts_with($path,'/')||str_starts_with($path,'//')||strlen($path)>250||preg_match('/[\\\\?#\x00-\x20]/',$path))bad('Use a relative page path without query or fragment');
    return $path;
}
function linkStatusSummary(array $rows):array{
    if(!array_is_list($rows)||count($rows)<1||count($rows)>100)bad('Provide 1–100 link status observations');
    $seen=[];$broken=[];$counts=['observations'=>0,'broken'=>0,'redirects'=>0,'otherErrors'=>0,'success'=>0];
    foreach($rows as $r){
        if(!is_array($r))bad('Invalid link observation');
        $path=safeDiagnosticPath(strField($r,'path',250));$status=intField($r,'status',100,599);
        if(isset($seen[$path]))bad('Duplicate link path');$seen[$path]=true;$counts['observations']++;
        if(in_array($status,[404,410],true)){$counts['broken']++;$broken[]=['path'=>$path,'status'=>$status];}
        elseif($status>=300&&$status<400)$counts['redirects']++;
        elseif($status>=200&&$status<300)$counts['success']++;
        else $counts['otherErrors']++;
    }
    return $counts+['brokenPaths'=>array_slice($broken,0,30),'note'=>'Operator-supplied HTTP status observations, not independently checked. 404 and 410 are classified as broken.'];
}
function diagnosticRows(array $s):array{return array_values(array_filter($s['siteDiagnostics']??[],fn($r)=>($r['tenantId']??null)==='pilot-owner'));}
function saveDiagnostic(array &$s,array $b,int $now):array{
    $p=owned($s['projects'],strField($b,'projectId',36));if(!verifiedProject($p,$now))throw new HttpError(409,'Current domain verification required');
    if(($b['attested']??null)!==true)bad('Confirm authorized snapshot or observation');
    $kind=optionField($b,'kind',['sitemap','robots','links'],'');
    $summary=match($kind){
       'sitemap'=>sitemapSummary(diagnosticPayload($b['snapshot']??null),$p['canonicalOrigin']),
       'robots'=>robotsSummary(diagnosticPayload($b['snapshot']??null)),
       'links'=>is_array($b['links']??null)?linkStatusSummary($b['links']):bad('Link observations array required'),
       default=>bad('Unsupported diagnostic')
    };
    if(count($s['siteDiagnostics']??[])>=250)throw new HttpError(409,'Diagnostic capacity reached; archive before importing more');
    $r=entity(['projectId'=>$p['id'],'kind'=>$kind,'observedAt'=>gmdate(DATE_ATOM,$now),'source'=>strField($b,'source',100),'provenance'=>'Operator-attested snapshot / observation','summary'=>$summary]);
    $s['siteDiagnostics'][]=$r;audit($s,'site.diagnostic',$r['id']);return $r;
}
