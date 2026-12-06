<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use SocialFlow\Services\OAuthService;

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$platform = (string) ($_GET['platform'] ?? '');
$service = new OAuthService();
try {
    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    if (!$userId) throw new RuntimeException('Sign in to SocialFlow on the callback domain before connecting your account.');
    if (!isset($_GET['callback'])) {
        header('Location: ' . $service->begin($platform, $userId));
        exit;
    }
    $_SESSION['oauth_result'] = ['success' => true, 'message' => $service->callback(
        $platform, (string) ($_GET['state'] ?? ''), (string) ($_GET['code'] ?? ''), $userId
    )];
} catch (Throwable $error) {
    $_SESSION['oauth_result'] = ['success' => false, 'message' => $error->getMessage()];
}
header('Location: ./?view=accounts', true, 303);
