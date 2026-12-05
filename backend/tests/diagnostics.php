<?php
declare(strict_types=1);
require __DIR__.'/../src/Api.php';
function dcheck(bool $v):void{if(!$v)throw new RuntimeException('Diagnostic assertion failed');}
$x='<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://example.org/a</loc></url><url><loc>https://example.org/a</loc></url><url><loc>https://other.org/</loc></url></urlset>';
$r=sitemapSummary($x,'https://example.org');dcheck($r['entries']===3&&$r['duplicateLocations']===1&&$r['outsideVerifiedOrigin']===1);
try{sitemapSummary('<!DOCTYPE urlset [<!ENTITY x SYSTEM "file:///etc/passwd">]><urlset>&x;</urlset>','https://example.org');throw new LogicException('DTD allowed');}catch(HttpError $e){dcheck($e->status===422);}
$r=robotsSummary("User-agent: *\nDisallow: /\nAllow: /public\nSitemap: https://example.org/sitemap.xml");dcheck($r['rootDisallowRules']===1&&$r['allowRules']===1);
$r=linkStatusSummary([['path'=>'/gone','status'=>410],['path'=>'/ok','status'=>200],['path'=>'/retry','status'=>503]]);dcheck($r['broken']===1&&$r['otherErrors']===1);
$a=inspectHtml('<html><main>Hello<script>ignore</script></main></html>');$b=inspectHtml('<html><main>Hello<script>changed</script></main></html>');dcheck($a['contentHash']===$b['contentHash']&&$a['contentHash']!==null);
$now=time();$p=entity(['canonicalOrigin'=>'https://example.org','verificationStatus'=>'verified','verifiedAt'=>gmdate(DATE_ATOM,$now-60)]);
$s=['projects'=>[$p],'siteDiagnostics'=>[],'siteAudits'=>[],'uptimeChecks'=>[],'logs'=>[]];
$a=saveHtmlAudit($s,['projectId'=>$p['id'],'path'=>'/','attested'=>true,'html'=>'<html><main>Hello</main></html>'],$now);
$b=saveHtmlAudit($s,['projectId'=>$p['id'],'path'=>'/','attested'=>true,'html'=>'<html><main>Changed</main></html>'],$now+1);dcheck($b['report']['contentComparison']['status']==='changed');
$r=saveDiagnostic($s,['projectId'=>$p['id'],'kind'=>'robots','snapshot'=>'User-agent: *','source'=>'fixture','attested'=>true],$now);dcheck($r['summary']['userAgents']===1);
dcheck(!uptimePublicIPv4('127.0.0.1')&&!uptimePublicIPv4('169.254.169.254')&&!uptimePublicIPv4('10.0.0.1')&&!uptimePublicIPv4('100.64.0.1'));
$c=claimUptime($s,$p['id'],$now);try{claimUptime($s,$p['id'],$now+10);throw new LogicException('Rate limit failed');}catch(HttpError $e){dcheck($e->status===429);}
$r=finishUptime($s,$c['record']['id'],['statusCode'=>200,'durationMs'=>15,'outcome'=>'http-response'],$now);dcheck($r['state']==='complete'&&$r['mode']==='TEST');
authorizeRoute('viewer','GET','site-diagnostics');authorizeRoute('viewer','GET','uptime-checks');
try{authorizeRoute('editor','POST','site-diagnostics');throw new LogicException('Unauthorized write');}catch(HttpError $e){dcheck($e->status===403);}
echo "Diagnostics and uptime state tests passed (no outbound requests)\n";
