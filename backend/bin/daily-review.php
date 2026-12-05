<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../src/Api.php';
try{configureRuntime();$store=new Store(runtimeStorage());echo json_encode($store->transact(fn(&$s)=>createDailyReviews($s,time())),JSON_THROW_ON_ERROR).PHP_EOL;}
catch(Throwable $e){fwrite(STDERR,'Daily review failed: '.$e->getMessage().PHP_EOL);exit(1);}
