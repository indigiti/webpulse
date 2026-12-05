<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
$root=getenv('WEBPULSE_CODE_ROOT')?:dirname(__DIR__,2);
if(!is_file($root.'/src/Api.php')){$root=dirname(__DIR__,3).'/private_html/webpulse/app/backend';}
if(!is_file($root.'/src/Api.php')){http_response_code(503);echo json_encode(['error'=>['code'=>'UNAVAILABLE','message'=>'Application code is not configured']]);exit;}
require_once $root.'/src/Api.php';
$requestId=uuid();
try{
    $origin=getenv('WEBPULSE_APP_ORIGIN');
    if(!$origin)throw new HttpError(503,'Application origin is not configured');
    $method=$_SERVER['REQUEST_METHOD']??'GET';
    if($method!=='GET'&&($_SERVER['HTTP_ORIGIN']??'')!==$origin)throw new HttpError(403,'Origin rejected');
    ini_set('session.use_strict_mode','1');session_name('webpulse_session');
    session_set_cookie_params(['lifetime'=>0,'path'=>getenv('WEBPULSE_MOUNT')?:'/webpulse/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);session_start();
    $store=new Store(getenv('WEBPULSE_STORAGE')?:'');
    $path=trim((string)($_GET['route']??''),'/');
    $data=dispatch($store,$method,$path);
    echo json_encode(['data'=>$data,'meta'=>['mode'=>'LIVE','asOf'=>gmdate(DATE_ATOM)],'requestId'=>$requestId],JSON_THROW_ON_ERROR);
}catch(HttpError $e){http_response_code($e->status);echo json_encode(['error'=>['code'=>'REQUEST_FAILED','message'=>$e->getMessage()],'requestId'=>$requestId]);}
catch(InvalidArgumentException $e){http_response_code(422);echo json_encode(['error'=>['code'=>'VALIDATION_ERROR','message'=>$e->getMessage()],'requestId'=>$requestId]);}
catch(Throwable $e){http_response_code(503);error_log('WebPulse failure '.$requestId.' '.get_class($e));echo json_encode(['error'=>['code'=>'UNAVAILABLE','message'=>'Service unavailable'],'requestId'=>$requestId]);}
