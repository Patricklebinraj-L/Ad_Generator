<?php
require_once dirname(__DIR__).'/app/bootstrap.php';
use SocialFlow\Services\OAuthService; use SocialFlow\Support\Security;
$platform=strtolower($_GET['platform']??'');
try { $user=Security::requireAuth(); if(isset($_GET['callback'])) { $code=$_GET['code']??''; $state=$_GET['state']??''; if(!$code)throw new RuntimeException('OAuth authorization was cancelled or failed.'); (new OAuthService())->callback($platform,$state,$code); header('Location: ./?connected='.urlencode($platform));exit; } $url=(new OAuthService())->begin($platform,(int)$user['id']); header('Location: '.$url);exit; } catch(Throwable $e){header('Location: ./?oauth_error='.urlencode($e->getMessage()));exit;}
