<?php
declare(strict_types=1);
/** Inspect user-supplied HTML offline. Never fetch URLs, execute scripts or retain markup. */
function inspectHtml(string $html):array{
    if(strlen($html)>48000||trim($html)===''||!preg_match('//u',$html))bad('Provide valid UTF-8 HTML up to 48 KB');
    if(!class_exists('DOMDocument'))throw new HttpError(503,'PHP DOM extension is required for HTML inspection');
    $doc=new DOMDocument();
    $previous=libxml_use_internal_errors(true);
    try{$ok=$doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);}
    finally{libxml_clear_errors();libxml_use_internal_errors($previous);}
    if(!$ok)bad('HTML could not be parsed');
    $xp=new DOMXPath($doc);
    $meta=fn($name)=>$xp->query('//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="'.$name.'"]/@content');
    $title=trim($doc->getElementsByTagName('title')->item(0)?->textContent??'');
    $description=trim($meta('description')->item(0)?->nodeValue??'');
    $canonical=$xp->query('//link[contains(concat(" ",normalize-space(translate(@rel,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz"))," ")," canonical ")]/@href');
    $robots=strtolower($meta('robots')->item(0)?->nodeValue??'');
    $images=$doc->getElementsByTagName('img');$missing=0;
    foreach($images as $img)if(!$img->hasAttribute('alt'))$missing++;
    $h1=$doc->getElementsByTagName('h1')->length;
    $jsonld=$xp->query('//script[translate(@type,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="application/ld+json"]');
    $invalid=0;foreach($jsonld as $script){try{$v=json_decode($script->textContent,true,64,JSON_THROW_ON_ERROR);if(!is_array($v))$invalid++;}catch(JsonException){$invalid++;}}
    $check=fn($id,$label,$pass,$detail)=>['id'=>$id,'label'=>$label,'pass'=>$pass,'detail'=>$detail];
    $checks=[
        $check('title','Document title',$title!=='',$title!==''?'Present':'Missing or empty'),
        $check('description','Meta description',$description!=='',$description!==''?'Present':'Missing or empty'),
        $check('h1','Primary heading',$h1===1,$h1.' H1 elements; one is the project convention'),
        $check('canonical','Canonical declaration',$canonical->length===1&&trim($canonical->item(0)?->nodeValue??'')!=='',$canonical->length.' canonical declarations; destination not verified'),
        $check('viewport','Mobile viewport',trim($meta('viewport')->item(0)?->nodeValue??'')!=='','Presence only; rendering not tested'),
        $check('language','Document language',trim($doc->documentElement?->getAttribute('lang')??'')!=='','Presence only'),
        $check('alt','Image alt attributes',$images->length===0?null:$missing===0,$missing.' missing out of '.$images->length.' images; quality not assessed'),
        $check('robots','Robots meta indexability hint',!preg_match('/(?:^|[\s,])(?:noindex|none)(?:$|[\s,])/',$robots),'HTML meta only; HTTP headers, robots.txt and search indexing not checked'),
        $check('jsonld','JSON-LD syntax',$jsonld->length===0?null:$invalid===0,$invalid.' invalid of '.$jsonld->length.' blocks; schema semantics not checked')
    ];
    // Hash normalized main/article text when available; never retain the original text.
    $main=$xp->query('//main|//article')->item(0)??$doc->getElementsByTagName('body')->item(0);
    $contentHash=null;
    if($main){$clone=$main->cloneNode(true);$remove=[];foreach(['script','style','noscript','nav','footer','header'] as $tag)foreach($clone->getElementsByTagName($tag) as $node)$remove[]=$node;
        foreach($remove as $node)if($node->parentNode)$node->parentNode->removeChild($node);
        $text=trim(preg_replace('/\s+/u',' ',$clone->textContent)??'');if($text!=='')$contentHash=hash('sha256',$text);}
    $technology=[];$generator=strtolower($meta('generator')->item(0)?->nodeValue??'');
    if(str_contains($generator,'wordpress')||str_contains($html,'/wp-content/'))$technology[]='WordPress marker';
    if(str_contains($html,'/_next/'))$technology[]='Next.js asset marker';
    if(str_contains($html,'/cdn/shop/'))$technology[]='Shopify asset marker';
    if(str_contains($generator,'drupal'))$technology[]='Drupal generator marker';
    $evaluated=count(array_filter($checks,fn($c)=>$c['pass']!==null));$passed=count(array_filter($checks,fn($c)=>$c['pass']===true));
    return ['checks'=>$checks,'evaluated'=>$evaluated,'passed'=>$passed,'score'=>$evaluated?round(100*$passed/$evaluated):null,'images'=>$images->length,'missingAlt'=>$missing,'contentHash'=>$contentHash,'technologyMarkers'=>$technology];
}
function intelligenceRows(array $s):array{return array_values(array_filter($s['siteAudits']??[],fn($r)=>($r['tenantId']??null)==='pilot-owner'));}
function saveHtmlAudit(array &$s,array $b,int $now):array{
    $p=owned($s['projects'],strField($b,'projectId',36));
    if(!verifiedProject($p,$now))throw new HttpError(409,'Current domain verification is required');
    if(($b['attested']??null)!==true)bad('Confirm that the snapshot is authorized');
    $path=strField($b,'path',250);
    if(!str_starts_with($path,'/')||str_starts_with($path,'//')||preg_match('/[\\\\?#\x00-\x20]/',$path))bad('Use a relative page path without query or fragment');
    $html=$b['html']??null;if(!is_string($html))bad('HTML snapshot required');
    if(count($s['siteAudits']??[])>=150)throw new HttpError(409,'Audit capacity reached; archive before importing more');
    $report=inspectHtml($html);$previous=null;
    foreach(intelligenceRows($s) as $old)if($old['projectId']===$p['id']&&$old['path']===$path&&isset($old['report']['contentHash'])&&($previous===null||$old['observedAt']>=$previous['observedAt']))$previous=$old;
    $report['contentComparison']=$previous&&$report['contentHash']!==null?['status'=>hash_equals($previous['report']['contentHash'],$report['contentHash'])?'unchanged':'changed','previousAt'=>$previous['observedAt']]:['status'=>'no comparable snapshot','previousAt'=>null];
    $r=entity(['projectId'=>$p['id'],'path'=>$path,'mode'=>'LIVE','provenance'=>'operator-supplied HTML snapshot; not fetched or independently verified','observedAt'=>gmdate(DATE_ATOM,$now),'report'=>$report]);
    $s['siteAudits'][]=$r;audit($s,'site.audit.snapshot',$r['id']);return $r;
}
