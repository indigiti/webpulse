<?php
declare(strict_types=1);
require __DIR__.'/../src/Api.php';
function expect(bool $v):void{if(!$v)throw new RuntimeException('Assertion failed');}
$b=['projectId'=>'test','sourceGroup'=>'ai-referral','device'=>'All','entryPaths'=>"/news/\n/about/",'providerFocus'=>['ChatGPT','Gemini'],'dailyVisitorGoal'=>2000,'bounceRateImprovementGoal'=>40,'averageEngagementSecondsGoal'=>120,'pageDepthGoal'=>3,'targetCountries'=>'IN,US','growthGoal'=>10,'reviewCadence'=>'monthly','targetCities'=>'Pune,London','journeyMeasurement'=>true,'smartReports'=>true,'reportIpFamily'=>'ipv6'];
$p=planData($b);expect($p['growthGoal']===10&&$p['smartReports']===true&&$p['reportIpFamily']==='ipv6'&&$p['targetCities']==='Pune,London');
foreach(['growthGoal'=>101,'reviewCadence'=>'hourly','reportIpFamily'=>'rotate','smartReports'=>'true','journeyMeasurement'=>1,'entryPaths'=>'//other.example','providerFocus'=>[['ChatGPT']]] as $k=>$v){try{planData(array_replace($b,[$k=>$v]));throw new RuntimeException('Accepted invalid '.$k);}catch(HttpError $e){expect($e->status===422);}}
$old=$b;foreach(['growthGoal','reviewCadence','targetCities','journeyMeasurement','smartReports','reportIpFamily'] as $k)unset($old[$k]);$p=planData($old);expect($p['growthGoal']===0&&$p['smartReports']===false&&$p['reportIpFamily']==='all');echo "Campaign validation passed\n";
