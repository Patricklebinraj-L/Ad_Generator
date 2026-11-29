<?php
declare(strict_types=1);
require_once __DIR__.'/Support/Env.php';
\SocialFlow\Support\Env::load(dirname(__DIR__).'/.env');
$tz=\SocialFlow\Support\Env::get('APP_TIMEZONE','UTC'); if($tz) date_default_timezone_set($tz);
if(session_status()===PHP_SESSION_NONE){session_name('socialflow_session');session_set_cookie_params(['httponly'=>true,'secure'=>filter_var(\SocialFlow\Support\Env::get('SESSION_SECURE','false'),FILTER_VALIDATE_BOOLEAN),'samesite'=>'Lax','path'=>'/']);session_start();}
require_once __DIR__.'/Database.php'; require_once __DIR__.'/Support/Security.php'; require_once __DIR__.'/Services/AIService.php'; require_once __DIR__.'/Services/OAuthService.php'; require_once __DIR__.'/Controllers/APIController.php';
