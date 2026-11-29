<?php
declare(strict_types=1);
namespace SocialFlow\Support;
final class Security {
 public static function csrf(): string { if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(24)); return $_SESSION['csrf']; }
 public static function verifyCsrf(): void { $sent=$_SERVER['HTTP_X_CSRF_TOKEN']??($_POST['_csrf']??''); if(!hash_equals(self::csrf(),(string)$sent)) { http_response_code(419); echo json_encode(['success'=>false,'message'=>'Session security token expired. Refresh and try again.']); exit; } }
 public static function encrypt(?string $value): ?string { if(!$value) return null; $key=Env::get('TOKEN_ENCRYPTION_KEY',''); $raw=base64_decode($key,true); if(!$raw || strlen($raw)!==32) { $app=Env::get('APP_KEY',''); $raw=hash('sha256',$app,true); } $iv=random_bytes(12); $tag=''; $cipher=openssl_encrypt($value,'aes-256-gcm',$raw,OPENSSL_RAW_DATA,$iv,$tag); return base64_encode($iv.$tag.$cipher); }
 public static function decrypt(?string $value): ?string { if(!$value) return null; $decoded=base64_decode($value,true); if(!$decoded || strlen($decoded)<28) return null; $key=Env::get('TOKEN_ENCRYPTION_KEY',''); $raw=base64_decode($key,true); if(!$raw || strlen($raw)!==32) $raw=hash('sha256',Env::get('APP_KEY',''),true); return openssl_decrypt(substr($decoded,28),'aes-256-gcm',$raw,OPENSSL_RAW_DATA,substr($decoded,0,12),substr($decoded,12,16)) ?: null; }
 public static function json($data,int $status=200): never { http_response_code($status); header('Content-Type: application/json; charset=utf-8'); echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
 public static function input(): array { $raw=file_get_contents('php://input'); $json=json_decode($raw?:'',true); return is_array($json)?$json:$_POST; }
 public static function requireAuth(): array { if(empty($_SESSION['user'])) self::json(['success'=>false,'message'=>'Please sign in to continue.'],401); return $_SESSION['user']; }
 public static function log(string $message): void { $file=dirname(__DIR__,2).'/storage/logs/app.log'; if(!is_dir(dirname($file))) mkdir(dirname($file),0775,true); error_log('['.date('c').'] '.$message."\n",3,$file); }
}
