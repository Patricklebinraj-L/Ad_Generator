<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/bootstrap.php';
use SocialFlow\Controllers\APIController; use SocialFlow\Support\Security;
header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: DENY'); header('Referrer-Policy: strict-origin-when-cross-origin');
try { APIController::dispatch($_GET['action']??''); } catch(Throwable $e) { Security::log($e->getMessage()); Security::json(['success'=>false,'message'=>($_ENV['APP_ENV']??'local')==='local'?$e->getMessage():'An unexpected server error occurred.'],500); }
