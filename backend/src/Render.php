<?php
declare(strict_types=1);
function renderConfig():?array{
    $token=getenv('WEBPULSE_ANALYSIS_TOKEN');$port=getenv('WEBPULSE_ANALYSIS_PORT')?:'8765';
    if(getenv('WEBPULSE_RENDER_ENABLED')!=='1'||!$token||strlen($token)<32||preg_match('/[\r\n]/',$token)||!ctype_digit($port)||(int)$port<1024||(int)$port>65535||!function_exists('curl_init'))return null;
    return ['token'=>$token,'port'=>$port];
}
function renderDirectory(bool $create=false):?string{
    $root=realpath(runtimeStorage());if(!$root)return null;
    $dir=$root.'/render-screenshots';
    if(is_link($dir))throw new RuntimeException('Unsafe screenshot directory');
    if(!is_dir($dir)){if(!$create)return null;if(!mkdir($dir,0700)&&!is_dir($dir))throw new RuntimeException('Screenshot storage unavailable');}
    if(realpath($dir)!==$dir||(fileperms($dir)&0077)!==0)throw new RuntimeException('Unsafe screenshot directory');
    return $dir;
}
function renderCapture(string $html,array $run):array{
    $config=renderConfig();if(!$config)throw new RuntimeFault('RENDER_DISABLED','Private offline Chromium renderer not configured');
    if(strlen($html)>262144||$html===''||!preg_match('//u',$html))throw new RuntimeFault('RENDER_HTML','Only bounded UTF-8 HTML snapshots can be rendered');
    $raw='';$c=curl_init('http://127.0.0.1:'.$config['port'].'/v1/render');
    if($c===false)throw new RuntimeException('Renderer connection unavailable');
    try{
        curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode(['html'=>$html,'viewport'=>$run['viewport'],'timeout_ms'=>$run['renderTimeoutMs']],JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-Service-Token: '.$config['token']],CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>25,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_WRITEFUNCTION=>function($ch,string $chunk)use(&$raw){if(strlen($raw)+strlen($chunk)>400000)return 0;$raw.=$chunk;return strlen($chunk);}]);
        $ok=curl_exec($c);$status=curl_getinfo($c,CURLINFO_RESPONSE_CODE);
    }finally{curl_close($c);}
    if($ok===false||$status!==200)throw new RuntimeFault('RENDER_UNAVAILABLE','Private offline Chromium service unavailable');
    $v=json_decode($raw,true,16,JSON_THROW_ON_ERROR);
    $size=['desktop'=>[1280,800],'tablet'=>[768,1024],'mobile'=>[390,844]][$run['viewport']];
    if(!is_array($v)||($v['engine']??null)!=='chromium-offline-snapshot'||($v['viewport']??null)!==$run['viewport']||($v['width']??null)!==$size[0]||($v['height']??null)!==$size[1]||!is_int($v['renderMs']??null)||$v['renderMs']<0||$v['renderMs']>30000||!is_string($v['screenshot']??null))throw new RuntimeException('Invalid renderer result');
    $bytes=base64_decode($v['screenshot'],true);
    if($bytes===false||strlen($bytes)>262144||!str_starts_with($bytes,"\xff\xd8\xff"))throw new RuntimeException('Invalid screenshot');
    $image=getimagesizefromstring($bytes);
    if(!$image||$image[0]!==$size[0]||$image[1]!==$size[1]||$image[2]!==IMAGETYPE_JPEG)throw new RuntimeException('Unexpected screenshot dimensions');
    $dir=renderDirectory(true);if($dir===null)throw new RuntimeException('Private screenshot storage unavailable');$id=$run['id'];
    if(!preg_match('/^[a-f0-9-]{36}$/D',$id))throw new RuntimeException('Invalid screenshot identifier');
    $tmp=tempnam($dir,'shot-');if($tmp===false)throw new RuntimeException('Screenshot write failed');
    try{if(!chmod($tmp,0600)||file_put_contents($tmp,$bytes)!==strlen($bytes)||!rename($tmp,$dir.'/'.$id.'.jpg'))throw new RuntimeException('Screenshot write failed');}finally{if(is_file($tmp))unlink($tmp);}
    $files=glob($dir.'/*.jpg')?:[];usort($files,fn($a,$b)=>filemtime($a)<=>filemtime($b));
    foreach(array_slice($files,0,max(0,count($files)-20)) as $old)if(!is_link($old))unlink($old);
    return ['renderMs'=>$v['renderMs'],'width'=>$size[0],'height'=>$size[1],'screenshotSha256'=>hash('sha256',$bytes)];
}
function renderScreenshot(Store $store,string $id):array{
    $r=$store->transact(fn($s)=>owned($s['syntheticRuns'],$id),false);
    if(!is_string($r['screenshotSha256']??null))throw new HttpError(404,'No screenshot recorded');
    $dir=renderDirectory();$path=$dir===null?'':$dir.'/'.$id.'.jpg';
    if(!$path||is_link($path)||!is_file($path)||filesize($path)>262144)throw new HttpError(404,'Screenshot expired or unavailable');
    $bytes=file_get_contents($path);
    if($bytes===false||!hash_equals($r['screenshotSha256'],hash('sha256',$bytes)))throw new HttpError(404,'Screenshot unavailable');
    return ['mime'=>'image/jpeg','base64'=>base64_encode($bytes),'runId'=>$id];
}
