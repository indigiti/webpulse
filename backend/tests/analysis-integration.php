<?php
declare(strict_types=1);
require __DIR__.'/../src/Api.php';
$sample=['views'=>100,'completed_checks'=>10,'failed_checks'=>2];
$r=privateAnalysis($sample);
if(($r['analysis']['model']??null)!=='deterministic-v1'||count($r['analysis']['recommendations']??[])!==1||$r['sample']!==$sample)throw new RuntimeException('Unexpected analysis response');
putenv('WEBPULSE_ANALYSIS_TOKEN=invalid-token-for-integration-testing-0000');
try{privateAnalysis($sample);throw new RuntimeException('Invalid service credential accepted');}catch(HttpError $e){if($e->status!==503)throw $e;}
echo "PHP-to-FastAPI integration passed\n";
