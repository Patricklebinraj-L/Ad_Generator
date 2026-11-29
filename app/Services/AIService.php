<?php
declare(strict_types=1);
namespace SocialFlow\Services;
use SocialFlow\Support\Env;
final class AIService {
public function generate(array $input): array {
    $provider = strtolower($input['provider'] ?? 'cloudflare');
    $topic = trim($input['topic'] ?? ''); if($topic === '') throw new \InvalidArgumentException('Please describe what this post should be about.');
    $tone = $input['tone'] ?? 'Professional'; $audience = $input['audience'] ?? 'General audience'; $brand = $input['brand'] ?? ''; $language = $input['language'] ?? 'English'; $objective = $input['objective'] ?? 'Engagement'; $style = $input['style'] ?? ''; $length = $input['length'] ?? 'Medium';
    $prompt = "You are a senior social media copywriter. Create an original social media post.\nTopic: $topic\nBrand: $brand\nAudience: $audience\nObjective: $objective\nTone: $tone\nStyle: $style\nLength: $length\nLanguage: $language\nGenerate a compelling caption, relevant hashtags, a concise call-to-action, and a visual image prompt. Return strict JSON with keys title, content, hashtags (array), cta, image_prompt. Avoid unsupported claims. Do not include markdown fences.";
    
    // Provider failover order: Cloudflare (free) -> OpenAI -> Gemini
    $priority = $this->normaliseProviderPriority($provider);
    $failures = [];
    foreach ($priority as $p) {
        try {
            $result = match($p) {
                'cloudflare' => $this->cloudflareText($prompt),
                'openai' => $this->openai($prompt),
                'gemini' => $this->gemini($prompt),
            };
            return $result;
        } catch (\Throwable $e) {
            $failures[] = ['provider' => $p, 'message' => $this->safeError($e->getMessage())];
        }
    }
    $summary = implode(' | ', array_map(fn($f) => strtoupper($f['provider']) . ': ' . $f['message'], $failures));
    throw new \RuntimeException('All configured text providers failed. ' . $summary . ' Please check your API credentials, account status, and quotas.');
}
private function normaliseProviderPriority(?string $preferred): array {
    $allowed = ['cloudflare', 'openai', 'gemini'];
    $list = array_map(fn($v) => strtolower(trim($v)), explode(',', (string)$preferred));
    $list = array_values(array_unique(array_filter($list, fn($v) => in_array($v, $allowed, true))));
    // Ensure preferred is first if valid
    if (!empty($preferred) && in_array(strtolower($preferred), $allowed, true)) {
        $list = array_merge([strtolower($preferred)], array_diff($list, [strtolower($preferred)]));
    }
    // Add remaining allowed providers
    foreach ($allowed as $v) if (!in_array($v, $list, true)) $list[] = $v;
    return $list;
}
private function cloudflareText(string $prompt): array {
    $account = Env::get('CLOUDFLARE_ACCOUNT_ID'); $token = Env::get('CLOUDFLARE_API_TOKEN');
    if (!$account || !$token) throw new \RuntimeException('Cloudflare Workers AI is not configured (missing account ID or API token).');
    $model = Env::get('CLOUDFLARE_TEXT_MODEL', '@cf/meta/llama-3.1-8b-instruct');
    $url = 'https://api.cloudflare.com/client/v4/accounts/' . rawurlencode($account) . '/ai/run/' . str_replace('%2F', '/', rawurlencode($model));
    $payload = ['messages' => [['role' => 'system', 'content' => 'Return only valid JSON.'], ['role' => 'user', 'content' => $prompt]], 'temperature' => 0.8];
    $r = $this->httpPost($url, json_encode($payload), ['Authorization: Bearer ' . $token]);
    $data = json_decode($r['body'], true);
    if (($data['success'] ?? true) === false) throw new \RuntimeException($data['errors'][0]['message'] ?? 'Cloudflare returned an unsuccessful result.');
    
    // Handle different Cloudflare response formats
    $content = '';
    if (isset($data['result']['response'])) {
        $content = is_string($data['result']['response']) ? $data['result']['response'] : json_encode($data['result']['response']);
    } elseif (isset($data['result']['content'])) {
        $content = is_string($data['result']['content']) ? $data['result']['content'] : json_encode($data['result']['content']);
    } elseif (isset($data['result']['text'])) {
        $content = is_string($data['result']['text']) ? $data['result']['text'] : json_encode($data['result']['text']);
    } elseif (is_array($data['result'])) {
        $content = json_encode($data['result']);
    }
    
    $parsed = json_decode($content, true);
    if (!$parsed) throw new \RuntimeException('Cloudflare returned an unreadable response: ' . substr($content, 0, 500));
    $parsed['provider'] = 'cloudflare'; $parsed['model'] = $model; return $parsed;
}
private function openai(string $prompt): array {
  $key=Env::get('OPENAI_API_KEY'); if(!$key) throw new \RuntimeException('OpenAI is not configured. Add OPENAI_API_KEY to your .env file.');
  $model=Env::get('OPENAI_TEXT_MODEL','gpt-4.1-mini');
  $payload=['model'=>$model,'messages'=>[['role'=>'system','content'=>'Return only valid JSON.'],['role'=>'user','content'=>$prompt]],'temperature'=>0.8,'response_format'=>['type'=>'json_object']];
  $r=$this->request('https://api.openai.com/v1/chat/completions',$payload,['Authorization: Bearer '.$key]);
  $content=$r['choices'][0]['message']['content']??''; $parsed=json_decode($content,true); if(!$parsed) throw new \RuntimeException('AI returned an unreadable response.'); $parsed['provider']='openai'; $parsed['model']=$model; return $parsed;
 }
private function gemini(string $prompt): array {
  $key=Env::get('GEMINI_API_KEY'); if(!$key) throw new \RuntimeException('Gemini is not configured. Add GEMINI_API_KEY to your .env file.');
  $model=Env::get('GEMINI_TEXT_MODEL','gemini-1.5-flash'); $url='https://generativelanguage.googleapis.com/v1beta/models/'.$model.':generateContent?key='.urlencode($key);
  $payload=['contents'=>[['parts'=>[['text'=>'Return strict JSON only. '.$prompt]]]],'generationConfig'=>['temperature'=>0.8,'responseMimeType'=>'application/json']];
  $r=$this->request($url,$payload,[]); $content=$r['candidates'][0]['content']['parts'][0]['text']??''; $parsed=json_decode($content,true); if(!$parsed) throw new \RuntimeException('Gemini returned an unreadable response.'); $parsed['provider']='gemini'; $parsed['model']=$model; return $parsed;
}
 /** Provider failover in the requested order. The order may be overridden by user settings. */
 public function generateImage(string $prompt, ?string $priorityOverride=null): array {
  $priority=$this->normalisePriority($priorityOverride ?? Env::get('IMAGE_PROVIDER_PRIORITY','cloudflare,openai,gemini'));
  $failures=[];
  foreach($priority as $provider){
   try{
    $saved=match($provider){
     'cloudflare' => $this->cloudflareImage($prompt),
     'openai' => $this->openaiImage($prompt),
     'gemini' => $this->geminiImage($prompt),
    };
    return ['image_path'=>$saved,'provider'=>$provider,'attempted'=>$priority,'fallback_used'=>count($failures)>0,'failures'=>$failures];
   }catch(\Throwable $e){$failures[]=['provider'=>$provider,'message'=>$this->safeError($e->getMessage())];}
  }
  $summary=implode(' | ',array_map(fn($f)=>strtoupper($f['provider']).': '.$f['message'],$failures));
  throw new \RuntimeException('All configured image providers failed. '.$summary.' Please check your API credentials, account status, quotas, and model configuration, then retry.');
 }
 private function normalisePriority(?string $order): array {
  $allowed=['cloudflare','openai','gemini']; $list=array_map(fn($v)=>strtolower(trim($v)),explode(',',(string)$order));
  $list=array_values(array_unique(array_filter($list,fn($v)=>in_array($v,$allowed,true))));
  foreach($allowed as $v)if(!in_array($v,$list,true))$list[]=$v;
  return $list;
 }
private function cloudflareImage(string $prompt): string {
  $account=Env::get('CLOUDFLARE_ACCOUNT_ID'); $token=Env::get('CLOUDFLARE_API_TOKEN');
  if(!$account||!$token)throw new \RuntimeException('Cloudflare Workers AI is not configured (missing account ID or API token).');
  $model=Env::get('CLOUDFLARE_IMAGE_MODEL','@cf/black-forest-labs/flux-1-schnell');
  $url='https://api.cloudflare.com/client/v4/accounts/'.rawurlencode($account).'/ai/run/'.str_replace('%2F','/',rawurlencode($model));
  // Flux models only accept 'prompt' parameter; width/height are fixed per model
  $raw=$this->httpPost($url,json_encode(['prompt'=>$prompt]),['Authorization: Bearer '.$token]);
  $contentType=$raw['content_type']; $body=$raw['body']; $data=json_decode($body,true);
  if(str_contains($contentType,'image/'))return $this->saveImage($body);
  if(is_array($data)){
    // Handle different response formats from Cloudflare image models
    $b64=null;
    if(isset($data['result']['image']) && is_string($data['result']['image'])) {
      $b64=$data['result']['image'];
    } elseif(isset($data['image']) && is_string($data['image'])) {
      $b64=$data['image'];
    } elseif(isset($data['result']['data']) && is_array($data['result']['data']) && isset($data['result']['data'][0]['b64_json'])) {
      $b64=$data['result']['data'][0]['b64_json'];
    } elseif(isset($data['result']['output']) && is_string($data['result']['output'])) {
      // Some models return base64 in output field
      $b64=$data['result']['output'];
    }
    if($b64){
      $bytes=base64_decode($b64,true);
      if($bytes!==false)return $this->saveImage($bytes);
    }
    if(($data['success']??true)===false)throw new \RuntimeException($data['errors'][0]['message']??'Cloudflare returned an unsuccessful result.');
  }
  throw new \RuntimeException('Cloudflare response did not contain image data (Content-Type: '.$contentType.').');
}
 private function openaiImage(string $prompt): string {
  $key=Env::get('OPENAI_API_KEY');if(!$key)throw new \RuntimeException('OPENAI_API_KEY is missing.');
  $model=Env::get('OPENAI_IMAGE_MODEL','gpt-image-1');$r=$this->request('https://api.openai.com/v1/images/generations',['model'=>$model,'prompt'=>$prompt,'size'=>'1024x1024'],['Authorization: Bearer '.$key]);
  $b64=$r['data'][0]['b64_json']??null;if($b64){$bytes=base64_decode($b64,true);if($bytes!==false)return $this->saveImage($bytes);}
  $imageUrl=$r['data'][0]['url']??null;if($imageUrl){$download=$this->httpGet($imageUrl);return $this->saveImage($download['body']);}
  throw new \RuntimeException('OpenAI did not return base64 image data or a downloadable image URL.');
 }
 private function geminiImage(string $prompt): string {
  $key=Env::get('GEMINI_API_KEY');if(!$key)throw new \RuntimeException('GEMINI_API_KEY is missing.');
  $model=Env::get('GEMINI_IMAGE_MODEL','gemini-1.5-flash-image');$url='https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($model).':generateContent?key='.urlencode($key);
  $payload=['contents'=>[['parts'=>[['text'=>$prompt]]]],'generationConfig'=>['responseModalities'=>['TEXT','IMAGE']]];
  $r=$this->request($url,$payload,[]);foreach(($r['candidates'][0]['content']['parts']??[]) as $part){$b64=$part['inlineData']['data']??$part['inline_data']['data']??null;if($b64){$bytes=base64_decode($b64,true);if($bytes!==false)return $this->saveImage($bytes);}}
  $text=$r['candidates'][0]['content']['parts'][0]['text']??'Gemini returned no image output.';throw new \RuntimeException($text);
 }
 private function saveImage(string $bytes): string {
    if (strlen($bytes) < 100) throw new \RuntimeException('Provider returned an empty or invalid image payload.');
    $dir = dirname(__DIR__, 2) . '/storage/generated-images';
    if (!is_dir($dir)) {
        if (!@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Could not create generated-images storage folder.');
        }
    }
    // Ensure directory is writable
    if (!is_writable($dir)) {
        @chmod($dir, 0775);
        if (!is_writable($dir)) {
            throw new \RuntimeException('Storage directory is not writable.');
        }
    }
    $name = 'social-' . bin2hex(random_bytes(12)) . '.png';
    $path = $dir . '/' . $name;
    if (file_put_contents($path, $bytes) === false) {
        throw new \RuntimeException('Could not save generated image.');
    }
    return 'storage/generated-images/' . $name;
}
 private function safeError(string $message): string {return substr(trim(strip_tags($message)),0,500);}
 private function httpGet(string $url): array {if(!function_exists('curl_init'))throw new \RuntimeException('PHP cURL extension is required for image API requests.');$ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>90]);$body=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$type=(string)curl_getinfo($ch,CURLINFO_CONTENT_TYPE);$err=curl_error($ch);curl_close($ch);if($body===false||$code<200||$code>=300)throw new \RuntimeException('Image download failed (HTTP '.$code.'): '.$err);return ['body'=>$body,'content_type'=>$type];}
 private function httpPost(string $url,string $payload,array $headers): array {if(!function_exists('curl_init'))throw new \RuntimeException('PHP cURL extension is required for image API requests.');$ch=curl_init($url);$h=array_merge(['Content-Type: application/json'],$headers);curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$payload,CURLOPT_HTTPHEADER=>$h,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>120]);$body=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$type=(string)curl_getinfo($ch,CURLINFO_CONTENT_TYPE);$err=curl_error($ch);curl_close($ch);if($body===false)throw new \RuntimeException('Provider request failed: '.$err);if($code<200||$code>=300){$data=json_decode($body,true);throw new \RuntimeException($data['errors'][0]['message']??$data['error']['message']??'Provider HTTP '.$code);}return ['body'=>$body,'content_type'=>$type];}
 private function request(string $url,array $payload,array $headers): array {$r=$this->httpPost($url,json_encode($payload),$headers);$data=json_decode($r['body'],true);if(!is_array($data))throw new \RuntimeException('AI provider returned invalid JSON.');return $data;}
}
