<?php
declare(strict_types=1);
namespace SocialFlow\Controllers;
use SocialFlow\Database; use SocialFlow\Services\PostSchedule; use SocialFlow\Services\BufferService; use SocialFlow\Services\AIService; use SocialFlow\Support\Security;
final class APIController {
 private static function pdo(){return Database::connect();}
 public static function dispatch(string $action): void {
  $pdo=self::pdo(); $method=$_SERVER['REQUEST_METHOD']??'GET'; $input=Security::input();
  if(in_array($action,['auth.register','auth.login'])&&$method==='POST') self::auth($action,$input);
  if($action==='auth.me') self::me(); if($action==='auth.logout') {Security::verifyCsrf(); session_destroy(); Security::json(['success'=>true]);}
  $user=Security::requireAuth(); $uid=(int)$user['id']; if($method!=='GET') Security::verifyCsrf();
  switch($action){
   case 'dashboard': self::dashboard($uid); break;
   case 'posts': self::posts($uid,$method,$input); break;
   case 'ai.generate': self::generate($uid,$input); break;
   case 'posts.image': self::uploadImage(); break;
   case 'ai.image': self::image($uid,$input); break;
   case 'schedules': self::schedules($uid,$method,$input); break;
   case 'schedules.pause': case 'schedules.resume': self::scheduleToggle($uid,$action); break;
   case 'social.buffer':
    if ($method !== 'POST') Security::json(['success'=>false,'message'=>'Method not allowed'],405);
    try {
     $count = BufferService::connect($uid, trim((string) ($input['api_key'] ?? '')));
     Security::json(['success'=>true,'data'=>['count'=>$count]]);
    } catch (\RuntimeException $error) {
     Security::json(['success'=>false,'message'=>$error->getMessage()],422);
    }
    break;
   case 'social.accounts': self::socialAccounts($uid); break;
   case 'social.destinations': self::socialDestinations($uid); break;
   case 'social.disconnect': self::disconnect($uid); break;
   case 'settings': self::settings($uid,$method,$input); break;
   case 'notifications': self::notifications($uid); break;
   case 'notifications.read': self::readNotification($uid); break;
   default: Security::json(['success'=>false,'message'=>'Endpoint not found.'],404);
  }
 }
 private static function auth(string $action,array $in): never {
  $pdo=self::pdo(); if($action==='auth.register') { $name=trim($in['name']??''); $email=strtolower(trim($in['email']??'')); $password=(string)($in['password']??''); if(strlen($name)<2||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<8) Security::json(['success'=>false,'message'=>'Enter a name, valid email, and password of at least 8 characters.'],422); try{$stmt=$pdo->prepare('INSERT INTO users(name,email,password_hash) VALUES(?,?,?)');$stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);$id=(int)$pdo->lastInsertId();$pdo->prepare('INSERT INTO user_settings(user_id,settings) VALUES(?,?)')->execute([$id,json_encode(['timezone'=>date_default_timezone_get(),'theme'=>'dark','default_provider'=>'cloudflare'])]);$_SESSION['user']=['id'=>$id,'name'=>$name,'email'=>$email]; session_regenerate_id(true); Security::json(['success'=>true,'data'=>['user'=>$_SESSION['user'],'csrf'=>Security::csrf()]],201);}catch(\PDOException $e){Security::json(['success'=>false,'message'=>'This email may already be registered.'],409);}}
  $email=strtolower(trim($in['email']??''));$stmt=$pdo->prepare('SELECT id,name,email,password_hash FROM users WHERE email=?');$stmt->execute([$email]);$row=$stmt->fetch(); if(!$row||!password_verify((string)($in['password']??''),$row['password_hash'])) Security::json(['success'=>false,'message'=>'Email or password is incorrect.'],401); unset($row['password_hash']);$_SESSION['user']=$row;session_regenerate_id(true);Security::json(['success'=>true,'data'=>['user'=>$row,'csrf'=>Security::csrf()]]);
 }
 private static function me(): never {
  $result = $_SESSION['oauth_result'] ?? null;
  unset($_SESSION['oauth_result']);
  Security::json(['success'=>true,'data'=>['user'=>$_SESSION['user']??null,'csrf'=>Security::csrf(),'oauth_result'=>$result]]);
 }
 private static function dashboard(int $uid): never { $pdo=self::pdo(); $stats=[]; foreach(['connected'=>'SELECT COUNT(*) FROM social_connections WHERE user_id=? AND status="connected"','scheduled'=>'SELECT COUNT(*) FROM posts WHERE user_id=? AND status="scheduled"','published'=>'SELECT COUNT(*) FROM posts WHERE user_id=? AND status="published"','drafts'=>'SELECT COUNT(*) FROM posts WHERE user_id=? AND status="draft"','failed'=>'SELECT COUNT(*) FROM posts WHERE user_id=? AND status="failed"','total'=>'SELECT COUNT(*) FROM posts WHERE user_id=?'] as $key=>$sql){$s=$pdo->prepare($sql);$s->execute([$uid]);$stats[$key]=(int)$s->fetchColumn();} $s=$pdo->prepare('SELECT id,title,content,hashtags,cta,status,scheduled_at,timezone,image_path,image_prompt,ai_provider,ai_model,objective,tone,created_at FROM posts WHERE user_id=? ORDER BY created_at DESC LIMIT 6');$s->execute([$uid]);$stats['recent']=$s->fetchAll();$s=$pdo->prepare('SELECT id,platform,connected_name,status,token_expires_at FROM social_connections WHERE user_id=? ORDER BY id DESC');$s->execute([$uid]);$stats['accounts']=$s->fetchAll();Security::json(['success'=>true,'data'=>$stats]); }
 private static function posts(int $uid, string $method, array $in): never {
  $pdo = self::pdo();
  $id = (int) ($_GET['id'] ?? $in['id'] ?? 0);
  if ($method === 'GET') {
   if ($id) {
    $query = $pdo->prepare('SELECT * FROM posts WHERE id=? AND user_id=?');
    $query->execute([$id,$uid]);
    $post = $query->fetch();
    if (!$post) Security::json(['success'=>false,'message'=>'Post not found'],404);
    $post['destinations'] = PostSchedule::destinations($pdo,$uid,$id);
    $query = $pdo->prepare("SELECT * FROM content_schedules WHERE post_id=? AND user_id=? AND status IN ('active','paused') ORDER BY id DESC LIMIT 1");
    $query->execute([$id,$uid]);
    $post['schedule'] = $query->fetch() ?: null;
    Security::json(['success'=>true,'data'=>$post]);
   }
   $where = 'user_id=?';
   $params = [$uid];
   if (!empty($_GET['status'])) { $where .= ' AND status=?'; $params[] = $_GET['status']; }
   if (!empty($_GET['search'])) {
    $where .= ' AND (title LIKE ? OR content LIKE ?)';
    $params[] = $params[] = '%' . $_GET['search'] . '%';
   }
   $offset = (max(1, (int) ($_GET['page'] ?? 1)) - 1) * 20;
   $query = $pdo->prepare("SELECT * FROM posts WHERE $where ORDER BY created_at DESC LIMIT 20 OFFSET $offset");
   $query->execute($params);
   Security::json(['success'=>true,'data'=>$query->fetchAll()]);
  }
  try {
   if (in_array($method, ['POST','PUT'], true)) {
    if ($method === 'PUT' && !$id) throw new \InvalidArgumentException('Post id is required.');
    $saved = PostSchedule::save($pdo, $uid, $method === 'PUT' ? $id : null, $in);
    Security::json(['success'=>true,'data'=>['id'=>$saved]], $method === 'POST' ? 201 : 200);
   }
   if ($method === 'DELETE' && $id) {
    $pdo->beginTransaction();
    PostSchedule::lockUser($pdo, $uid);
    PostSchedule::editablePost($pdo, $uid, $id);
    PostSchedule::cancelPending($pdo, $uid, $id);
    $pdo->prepare('DELETE FROM post_destinations WHERE post_id=? AND user_id=?')->execute([$id,$uid]);
    $pdo->prepare('DELETE FROM posts WHERE id=? AND user_id=?')->execute([$id,$uid]);
    $pdo->commit();
    Security::json(['success'=>true]);
   }
  } catch (\InvalidArgumentException $error) {
   if ($pdo->inTransaction()) $pdo->rollBack();
   Security::json(['success'=>false,'message'=>$error->getMessage()],422);
  } catch (\Throwable $error) {
   if ($pdo->inTransaction()) $pdo->rollBack();
   throw $error;
  }
  Security::json(['success'=>false,'message'=>'Method not allowed'],405);
 }
 private static function uploadImage(): never {
  if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') Security::json(['success'=>false,'message'=>'Method not allowed'],405);
  $upload = $_FILES['image'] ?? [];
  if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || $upload['size'] > 8 * 1024 * 1024) {
   Security::json(['success'=>false,'message'=>'Choose an image no larger than 8 MB.'],422);
  }
  $image = @getimagesize($upload['tmp_name']);
  $extension = match ($image['mime'] ?? '') {
   'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', default => null,
  };
  if (!$extension || $image[0] * $image[1] > 36000000) {
   Security::json(['success'=>false,'message'=>'Choose a JPEG, PNG, or WebP image under 36 megapixels.'],422);
  }
  $relative = 'storage/generated-images/upload-' . bin2hex(random_bytes(20)) . '.' . $extension;
  $target = dirname(__DIR__, 2) . '/' . $relative;
  if (!is_dir(dirname($target)) && !mkdir(dirname($target),0775,true) && !is_dir(dirname($target))) {
   throw new \RuntimeException('Image storage is unavailable.');
  }
  if (!move_uploaded_file($upload['tmp_name'], $target)) throw new \RuntimeException('Could not save the uploaded image.');
  Security::json(['success'=>true,'data'=>['image_path'=>$relative,'url'=>'media.php?file=' . rawurlencode(basename($relative))]],201);
 }
 private static function generate(int $uid,array $in): never {@set_time_limit(180);if(session_status()===PHP_SESSION_ACTIVE)session_write_close();try{$out=(new AIService())->generate($in);Security::json(['success'=>true,'data'=>$out]);}catch(\Throwable $e){Security::json(['success'=>false,'message'=>$e->getMessage()],422);} }
 private static function image(int $uid,array $in): never {@set_time_limit(420);try{$prompt=trim($in['prompt']??'');if(!$prompt)Security::json(['success'=>false,'message'=>'Image prompt is required.'],422);$s=self::pdo()->prepare('SELECT settings FROM user_settings WHERE user_id=?');$s->execute([$uid]);$prefs=json_decode($s->fetchColumn()?:'{}',true)?:[];$priority=!empty($prefs['image_provider_priority'])?(string)$prefs['image_provider_priority']:null;if(session_status()===PHP_SESSION_ACTIVE)session_write_close();$result=(new AIService())->generateImage($prompt,$priority);$result['filename']=basename($result['image_path']);$result['url']='media.php?file='.rawurlencode($result['filename']);Security::json(['success'=>true,'data'=>$result]);}catch(\Throwable $e){Security::json(['success'=>false,'message'=>$e->getMessage(),'retry'=>true],422);} }
 private static function schedules(int $uid,string $method,array $in): never {
  $pdo = self::pdo();
  if ($method === 'GET') {
   $query = $pdo->prepare("SELECT cs.id,cs.user_id,cs.post_id,cs.name,cs.frequency,cs.timezone,cs.start_at,cs.next_run_at,cs.end_at,cs.weekdays,cs.interval_value,cs.status,cs.created_at,cs.updated_at,p.title,p.content,p.status AS post_status FROM content_schedules cs
    JOIN posts p ON p.id=cs.post_id AND p.user_id=cs.user_id WHERE cs.user_id=? AND cs.status<>'cancelled'
    UNION ALL
    SELECT pj.id,pj.user_id,pj.post_id,p.title,'once',p.timezone,pj.run_at,
      CASE WHEN pj.status IN ('pending','processing') THEN pj.run_at ELSE NULL END,NULL,NULL,1,
      CASE WHEN pj.status='pending' THEN 'queued' ELSE pj.status END,pj.created_at,pj.updated_at,p.title,p.content,p.status
    FROM publishing_jobs pj JOIN posts p ON p.id=pj.post_id AND p.user_id=pj.user_id
    WHERE pj.user_id=? AND (pj.payload IS NULL OR pj.payload NOT LIKE '%occurrence_id%') ORDER BY next_run_at");
   $query->execute([$uid,$uid]);
   Security::json(['success'=>true,'data'=>$query->fetchAll()]);
  }
  if ($method === 'POST') {
   try {
    $id = (int) ($in['post_id'] ?? 0);
    if (!$id) throw new \InvalidArgumentException('Choose or create a post first.');
    $frequency = $in['frequency'] ?? 'once';
    PostSchedule::save($pdo,$uid,$id,array_merge($in,[
     'status'=>'scheduled','scheduled_at'=>$in['start_at'] ?? '', 'frequency'=>$frequency === 'once' ? null : $frequency,
    ]));
    Security::json(['success'=>true,'message'=>'Schedule created'],201);
   } catch (\InvalidArgumentException $error) {
    Security::json(['success'=>false,'message'=>$error->getMessage()],422);
   }
  }
  Security::json(['success'=>false,'message'=>'Method not allowed'],405);
 }
 private static function scheduleToggle(int $uid,string $action): never {
  if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') Security::json(['success'=>false,'message'=>'Method not allowed'],405);
  $id = (int) ($_GET['id'] ?? Security::input()['id'] ?? 0);
  $status = $action === 'schedules.pause' ? 'paused' : 'active';
  $pdo = self::pdo();
  $pdo->beginTransaction();
  try {
   PostSchedule::lockUser($pdo,$uid);
   $query = $pdo->prepare('UPDATE content_schedules SET status=? WHERE id=? AND user_id=? AND status=? AND next_run_at IS NOT NULL');
   $query->execute([$status,$id,$uid,$status === 'active' ? 'paused' : 'active']);
   $changed = $query->rowCount();
   $pdo->commit();
  } catch (\Throwable $error) {
   $pdo->rollBack();
   throw $error;
  }
  Security::json(['success'=>(bool) $changed,'message'=>$changed ? 'Schedule ' . $status : 'Schedule cannot be changed.'], $changed ? 200 : 409);
 }
 private static function socialAccounts(int $uid): never {
  $query = self::pdo()->prepare("SELECT id,platform,connected_name,external_id,token_expires_at,scopes,
    CASE WHEN platform='linkedin' AND status='connected' AND token_expires_at<=? THEN 'expired' ELSE status END AS status,
    created_at FROM social_connections WHERE user_id=? ORDER BY created_at DESC");
  $query->execute([gmdate('Y-m-d\TH:i:s\Z'),$uid]);
  Security::json(['success'=>true,'data'=>$query->fetchAll()]);
 }
 private static function socialDestinations(int $uid): never {
  $query = self::pdo()->prepare("SELECT sa.id,sa.platform,sa.account_name,sa.username,sa.external_account_id,sa.account_type,sa.avatar_url,sa.status
   FROM social_accounts sa JOIN social_connections sc ON sc.id=sa.connection_id AND sc.user_id=sa.user_id
   WHERE sa.user_id=? AND sa.status='connected' AND sc.status='connected' AND sa.encrypted_access_token IS NOT NULL
   AND (sa.account_type<>'profile' OR sc.token_expires_at IS NULL OR sc.token_expires_at>?) ORDER BY sa.platform,sa.account_name");
  $query->execute([$uid,gmdate('Y-m-d\TH:i:s\Z')]);
  Security::json(['success'=>true,'data'=>$query->fetchAll()]);
 }
 private static function disconnect(int $uid): never {
  if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') Security::json(['success'=>false,'message'=>'Method not allowed'],405);
  $id = (int) ($_GET['id'] ?? Security::input()['id'] ?? 0);
  $pdo = self::pdo();
  $pdo->beginTransaction();
  try {
   PostSchedule::lockUser($pdo,$uid);
   $query = $pdo->prepare("SELECT pj.id FROM publishing_jobs pj
    JOIN post_destinations pd ON pd.post_id=pj.post_id AND pd.user_id=pj.user_id
    JOIN social_accounts sa ON sa.id=pd.account_id AND sa.user_id=pd.user_id
    WHERE sa.connection_id=? AND pj.user_id=? AND (pj.status='processing' OR (pj.status='pending' AND pj.locked_at IS NOT NULL))");
   $query->execute([$id,$uid]);
   if ($query->fetch()) {
    $pdo->rollBack();
    Security::json(['success'=>false,'message'=>'Wait for publishing to finish before disconnecting.'],409);
   }
   $pdo->prepare("UPDATE social_connections SET status='disconnected',access_token=NULL,refresh_token=NULL WHERE id=? AND user_id=?")->execute([$id,$uid]);
   $pdo->prepare("UPDATE social_accounts SET status='disconnected',encrypted_access_token=NULL WHERE connection_id=? AND user_id=?")->execute([$id,$uid]);
   $pdo->commit();
  } catch (\Throwable $error) {
   if ($pdo->inTransaction()) $pdo->rollBack();
   throw $error;
  }
  Security::json(['success'=>true]);
 }
 private static function settings(int $uid,string $method,array $in): never { $pdo=self::pdo();$s=$pdo->prepare('SELECT settings FROM user_settings WHERE user_id=?');$s->execute([$uid]);$settings=json_decode($s->fetchColumn()?:'{}',true)?:[];if($method==='GET'){if(empty($settings['image_provider_priority']))$settings['image_provider_priority']=\SocialFlow\Support\Env::get('IMAGE_PROVIDER_PRIORITY','cloudflare,openai,gemini');Security::json(['success'=>true,'data'=>$settings]);}$settings=array_merge($settings,$in);if(isset($settings['image_provider_priority'])){$allowed=['cloudflare','openai','gemini'];$clean=array_values(array_unique(array_filter(array_map(fn($v)=>strtolower(trim($v)),explode(',',(string)$settings['image_provider_priority'])),fn($v)=>in_array($v,$allowed,true))));$settings['image_provider_priority']=implode(',',$clean);}if(strtolower(\SocialFlow\Support\Env::get('DB_DRIVER','mysql'))==='sqlite'){  $pdo->prepare('INSERT INTO user_settings(user_id,settings) VALUES(?,?) ON CONFLICT(user_id) DO UPDATE SET settings=excluded.settings')->execute([$uid,json_encode($settings)]);}else{$pdo->prepare('INSERT INTO user_settings(user_id,settings) VALUES(?,?) ON DUPLICATE KEY UPDATE settings=VALUES(settings)')->execute([$uid,json_encode($settings)]);}Security::json(['success'=>true,'data'=>$settings]); }
 private static function notifications(int $uid): never { $s=self::pdo()->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50');$s->execute([$uid]);Security::json(['success'=>true,'data'=>$s->fetchAll()]); }
 private static function readNotification(int $uid): never { $in=Security::input();$id=(int)($_GET['id']??$in['id']??0);self::pdo()->prepare('UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?')->execute([$id,$uid]);Security::json(['success'=>true]); }
}
