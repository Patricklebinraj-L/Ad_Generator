<?php
require_once dirname(__DIR__).'/app/bootstrap.php';
use SocialFlow\Services\OAuthService; use SocialFlow\Support\Security;

$platform=strtolower($_GET['platform']??'');

function oauthPage(string $title, string $message, string $type='success'): void {
  $color = $type==='success' ? '#22c55e' : '#ef4444';
  $icon = $type==='success' ? 'fa-circle-check' : 'fa-circle-exclamation';
  $btn = $type==='success' ? 'Close this window' : 'Close';
  $html = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.htmlspecialchars($title).'</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css" rel="stylesheet"><style>body{background:#0f172a;color:#e2e8f0;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}.card{background:#1e293b;border:none;border-radius:16px;box-shadow:0 20px 50px rgba(0,0,0,.35);width:100%;max-width:460px;padding:36px}.icon{width:56px;height:56px;border-radius:14px;display:grid;place-items:center;font-size:24px;margin:0 auto 16px;background:rgba(34,197,94,.12);color:'.$color.'}h1{margin:0 0 8px;font-size:20px}button.close{background:transparent;border:none;color:#94a3b8;font-size:16px;cursor:pointer;margin-top:12px}button.close:hover{color:#fff}</style></head><body><div class="card"><div class="icon"><i class="fa-solid '.$icon.'"></i></div><h1>'.htmlspecialchars($title).'</h1><p class="text-muted mb-4">'.htmlspecialchars($message).'</p><button class="btn btn-'.($type==='success'?'primary':'danger').' w-100" onclick="window.close()">'.$btn.'</button><button class="close" onclick="window.close()"><i class="fa-solid fa-xmark"></i></button></div><script>try{if(window.opener&&!window.opener.closed){window.opener.dispatchEvent(new Event("sf-oauth-connected"));}}catch(e){}</script></body></html>';
  echo $html;
  exit;
}

try {
  $user=Security::requireAuth();
  if(isset($_GET['callback'])) {
    $code=$_GET['code']??'';
    $state=$_GET['state']??'';
    if(!$code) throw new \RuntimeException('OAuth authorization was cancelled or failed.');
    (new OAuthService())->callback($platform,$state,$code);
    oauthPage('Account connected','Your '.$platform.' account is now connected. You can close this window and return to SocialFlow.','success');
  }
  $url=(new OAuthService())->begin($platform,(int)$user['id']);
  header('Location: '.$url);
  exit;
} catch(Throwable $e){
  if(isset($_GET['callback'])){ oauthPage('Connection failed',$e->getMessage(),'error'); }
  header('Location: ./?oauth_error='.urlencode($e->getMessage()));exit;
}
