<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
$requestId=bin2hex(random_bytes(16));$phase='code';
try{
    $root=getenv('WEBPULSE_CODE_ROOT')?:dirname(__DIR__,2);
    if(!is_file($root.'/src/Api.php'))$root=dirname(__DIR__,3).'/private_html/webpulse/app/backend';
    if(!is_file($root.'/src/Api.php'))throw new RuntimeException('Backend code missing');
    require_once $root.'/src/Api.php';
    $phase='configuration';configureRuntime();$origin=configuredOrigin();
    $method=$_SERVER['REQUEST_METHOD']??'GET';$path=trim((string)($_GET['route']??''),'/');
    if($method!=='GET'&&($_SERVER['HTTP_ORIGIN']??'')!==$origin)throw new HttpError(403,'Origin rejected');
    $phase='storage';$store=new Store(runtimeStorage());
    // Readiness is independent of browser sessions and confirms a usable state lock.
    if($method==='GET'&&$path==='health'){
        $phase='health';$data=dispatch($store,$method,$path);
        $data['sessionStorage']='not checked by health endpoint';
    }else{
        $phase='session';
        if($method==='GET'&&$path==='auth/me'&&!isset($_COOKIE['webpulse_session']))throw new HttpError(401,'Sign in required');
        startWorkspaceSession();
        $phase='request';$data=dispatch($store,$method,$path);
    }
    echo json_encode(['data'=>$data,'meta'=>['mode'=>'LIVE','asOf'=>gmdate(DATE_ATOM)],'requestId'=>$requestId],JSON_THROW_ON_ERROR);
}catch(HttpError $e){http_response_code($e->status);echo json_encode(['error'=>['code'=>'REQUEST_FAILED','message'=>$e->getMessage()],'requestId'=>$requestId]);}
catch(RuntimeFault $e){http_response_code(503);error_log('WebPulse '.$requestId.' '.$e->faultCode);echo json_encode(['error'=>['code'=>$e->faultCode,'message'=>$e->getMessage()],'requestId'=>$requestId]);}
catch(InvalidArgumentException $e){http_response_code(422);echo json_encode(['error'=>['code'=>'VALIDATION_ERROR','message'=>$e->getMessage()],'requestId'=>$requestId]);}
catch(Throwable $e){
    http_response_code(503);
    $messages=['code'=>'Private backend code could not be loaded. Check the deployed private payload.','configuration'=>'PHP runtime configuration failed. Contact the hosting administrator with the reference ID.','storage'=>'Private storage initialization failed. Check PHP access to the private application directory.','health'=>'Server readiness check failed. Check private storage and account configuration.','session'=>'Secure PHP session initialization failed.','request'=>'Backend request failed. Contact the hosting administrator with the reference ID.'];
    error_log('WebPulse failure '.$requestId.' phase='.$phase.' '.get_class($e));
    echo json_encode(['error'=>['code'=>'BACKEND_'.strtoupper($phase),'message'=>$messages[$phase]??'Backend unavailable.'],'requestId'=>$requestId]);
}
