<?php
$relative=basename((string)($_GET['file']??'')); if(!preg_match('/^[a-zA-Z0-9._-]+\.png$/',$relative)){http_response_code(404);exit;}
$path=dirname(__DIR__).'/storage/generated-images/'.$relative;if(!is_file($path)){http_response_code(404);exit;}header('Content-Type: image/png');header('Cache-Control: private, max-age=3600');readfile($path);
