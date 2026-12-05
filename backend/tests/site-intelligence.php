<?php
declare(strict_types=1);
require __DIR__.'/../src/Api.php';
function verifyAudit(bool $v):void{if(!$v)throw new RuntimeException('Audit assertion failed');}
$html='<html lang="en"><head><title>Fixture</title><meta name="description" content="sample"><meta name="viewport" content="width=device-width"><link rel="canonical" href="/"><script type="application/ld+json">{"@type":"WebPage"}</script></head><body><h1>Heading</h1><img src="https://example.org/a" alt=""><script>throw new Error("never executed")</script></body></html>';
$r=inspectHtml($html);verifyAudit($r['score']===100.0&&$r['evaluated']===9);
$r=inspectHtml('<html><head><meta name="robots" content="noindex"></head><body><img src="/a"><script type="application/ld+json">bad</script></body></html>');
$checks=array_column($r['checks'],'pass','id');verifyAudit($checks['title']===false&&$checks['robots']===false&&$checks['alt']===false&&$checks['jsonld']===false);
$now=time();$p=entity(['verificationStatus'=>'verified','verifiedAt'=>gmdate(DATE_ATOM,$now-60)]);$s=['projects'=>[$p],'siteAudits'=>[],'logs'=>[]];
$a=saveHtmlAudit($s,['projectId'=>$p['id'],'path'=>'/','attested'=>true,'html'=>$html],$now);
verifyAudit(!str_contains(json_encode($a),'never executed')&&count(intelligenceRows($s))===1);
try{saveHtmlAudit($s,['projectId'=>$p['id'],'path'=>'//example.org','attested'=>true,'html'=>$html],$now);throw new LogicException('Invalid path accepted');}catch(HttpError $e){verifyAudit($e->status===422);}
authorizeRoute('viewer','GET','site-audits');
try{authorizeRoute('editor','POST','site-audits');throw new LogicException('Non-owner audit accepted');}catch(HttpError $e){verifyAudit($e->status===403);}
echo "Offline HTML intelligence tests passed\n";
