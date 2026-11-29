<?php
require_once dirname(__DIR__).'/app/bootstrap.php';
use SocialFlow\Support\Security;
use SocialFlow\Database;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="SocialFlow AI - Request deletion of your personal data and account">
    <meta name="theme-color" content="#10151f">
    <title>Data Deletion Request | SocialFlow AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
    <style>
        .deletion-page { min-height: 100vh; background: var(--bg); display: flex; align-items: center; padding: 60px 20px; }
        .deletion-card { width: 100%; max-width: 560px; margin: 0 auto; background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); box-shadow: var(--shadow); overflow: hidden; }
        .deletion-header { padding: 40px 40px 24px; text-align: center; background: linear-gradient(180deg, var(--surface) 0%, var(--surface-2) 100%); border-bottom: 1px solid var(--line); }
        .deletion-icon { width: 72px; height: 72px; border-radius: 20px; background: linear-gradient(135deg, #ef4444, #f87171); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 20px; color: #fff; font-size: 28px; box-shadow: 0 8px 24px #ef444433; }
        .deletion-header h1 { font: 800 28px Manrope; letter-spacing: -0.5px; margin-bottom: 8px; }
        .deletion-header p { color: var(--muted); font-size: 16px; margin: 0; }
        .deletion-body { padding: 32px 40px 40px; }
        .alert-box { background: #fffbeb; border: 1px solid #fcd34d; border-radius: 12px; padding: 16px 20px; margin-bottom: 24px; display: flex; gap: 12px; align-items: flex-start; }
        .alert-box i { color: #f59e0b; font-size: 20px; margin-top: 2px; flex-shrink: 0; }
        .alert-box.danger { background: #fef2f2; border-color: #fecaca; }
        .alert-box.danger i { color: #ef4444; }
        .alert-box strong { display: block; margin-bottom: 4px; }
        .alert-box p { margin: 0; font-size: 14px; color: #78350f; }
        .alert-box.danger p { color: #991b1b; }
        .form-section { margin-bottom: 28px; }
        .form-section h3 { font: 700 16px Manrope; margin-bottom: 16px; }
        .form-label { font-weight: 500; margin-bottom: 8px; display: block; }
        .form-control { width: 100%; padding: 12px 16px; border: 1px solid var(--line); border-radius: 10px; background: var(--surface); color: var(--text); font-size: 15px; transition: border-color 0.2s, box-shadow 0.2s; }
        .form-control:focus { outline: none; border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent)22; }
        .form-control::placeholder { color: var(--muted); }
        .checkbox-group { display: flex; flex-direction: column; gap: 12px; }
        .checkbox-item { display: flex; align-items: flex-start; gap: 12px; }
        .checkbox-item input[type="checkbox"] { width: 20px; height: 20px; margin-top: 2px; accent-color: var(--accent); flex-shrink: 0; }
        .checkbox-item label { font-size: 14px; line-height: 1.6; color: var(--text); cursor: pointer; }
        .checkbox-item a { color: var(--accent); text-decoration: none; }
        .checkbox-item a:hover { text-decoration: underline; }
        .btn { padding: 14px 28px; border-radius: 10px; font-weight: 600; font-size: 15px; transition: all 0.2s; border: none; }
        .btn-primary { background: linear-gradient(135deg, var(--accent), #b28cff); color: #fff; width: 100%; }
        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 8px 24px var(--accent)33; }
        .btn-primary:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }
        .btn-secondary { background: var(--surface-2); color: var(--text); border: 1px solid var(--line); }
        .btn-secondary:hover { background: var(--line); }
        .btn-group { display: flex; gap: 12px; margin-top: 8px; }
        .btn-group .btn { flex: 1; }
        .info-list { background: var(--surface-2); border-radius: 12px; padding: 20px; margin-top: 24px; }
        .info-list h4 { font: 700 15px Manrope; margin-bottom: 16px; }
        .info-list ul { margin: 0; padding-left: 20px; }
        .info-list li { font-size: 14px; line-height: 1.8; color: var(--muted); }
        .success-state { text-align: center; padding: 20px; }
        .success-state .success-icon { width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, var(--mint), #5eead4); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 24px; color: #fff; font-size: 36px; }
        .success-state h2 { font: 800 26px Manrope; margin-bottom: 12px; }
        .success-state p { color: var(--muted); margin-bottom: 24px; }
        @media (max-width: 480px) {
            .deletion-header, .deletion-body { padding-left: 24px; padding-right: 24px; }
            .btn-group { flex-direction: column; }
        }
    </style>
</head>
<body>
    <div class="deletion-page">
        <div class="deletion-card" id="deletionCard">
            <?php
            $step = $_GET['step'] ?? 'request';
            $message = '';
            $messageType = '';

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
                Security::verifyCsrf();
                $action = $_POST['action'];

                if ($action === 'request_deletion') {
                    $email = strtolower(trim($_POST['email'] ?? ''));
                    $confirmAccount = isset($_POST['confirm_account']);
                    $confirmData = isset($_POST['confirm_data']);
                    $confirmIrreversible = isset($_POST['confirm_irreversible']);

                    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $message = 'Please enter a valid email address.';
                        $messageType = 'danger';
                    } elseif (!$confirmAccount || !$confirmData || !$confirmIrreversible) {
                        $message = 'You must confirm all three checkboxes to proceed.';
                        $messageType = 'danger';
                    } else {
                        try {
                            $pdo = Database::connect();
                            $stmt = $pdo->prepare('SELECT id, name, email FROM users WHERE email = ?');
                            $stmt->execute([$email]);
                            $user = $stmt->fetch();

                            if ($user) {
                                $token = bin2hex(random_bytes(32));
                                $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));
                                $pdo->prepare('INSERT INTO data_deletion_requests (user_id, email, token, expires_at, status) VALUES (?, ?, ?, ?, ?)')
                                    ->execute([$user['id'], $email, $token, $expires, 'pending']);

                                $confirmUrl = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/data-deletion.php?step=confirm&token=' . $token;

                                $subject = 'Confirm Your Data Deletion Request - SocialFlow AI';
                                $body = "Hi {$user['name']},\n\n" .
                                    "We received a request to delete your SocialFlow AI account and all associated data.\n\n" .
                                    "To confirm this request, please click the link below:\n" .
                                    "$confirmUrl\n\n" .
                                    "This link expires in 24 hours. If you did not request this, please ignore this email.\n\n" .
                                    "Note: This action is irreversible. All your posts, schedules, connected accounts, and settings will be permanently deleted.\n\n" .
                                    "— The SocialFlow AI Team";

                                @mail($email, $subject, $body, "From: noreply@socialflow.ai\r\nContent-Type: text/plain; charset=UTF-8");

                                $message = 'A confirmation email has been sent to ' . htmlspecialchars($email) . '. Please check your inbox (and spam folder) and click the link to confirm your deletion request.';
                                $messageType = 'success';
                                $step = 'email_sent';
                            } else {
                                $message = 'If this email is associated with an account, a confirmation email has been sent.';
                                $messageType = 'success';
                                $step = 'email_sent';
                            }
                        } catch (Throwable $e) {
                            Security::log($e->getMessage());
                            $message = 'An error occurred. Please try again later.';
                            $messageType = 'danger';
                        }
                    }
                } elseif ($action === 'confirm_deletion') {
                    $token = $_POST['token'] ?? '';
                    if ($token) {
                        try {
                            $pdo = Database::connect();
                            $stmt = $pdo->prepare('SELECT id, user_id, email, expires_at, status FROM data_deletion_requests WHERE token = ?');
                            $stmt->execute([$token]);
                            $request = $stmt->fetch();

                            if ($request && $request['status'] === 'pending' && strtotime($request['expires_at']) > time()) {
                                $pdo->beginTransaction();

                                $uid = (int)$request['user_id'];
                                $pdo->prepare('DELETE FROM post_destinations WHERE user_id = ?')->execute([$uid]);
                                $pdo->prepare('DELETE FROM publishing_jobs WHERE user_id = ?')->execute([$uid]);
                                $pdo->prepare('DELETE FROM content_schedules WHERE user_id = ?')->execute([$uid]);
                                $pdo->prepare('DELETE FROM posts WHERE user_id = ?')->execute([$uid]);
                                $pdo->prepare('DELETE FROM social_accounts WHERE user_id = ?')->execute([$uid]);
                                $pdo->prepare('DELETE FROM social_connections WHERE user_id = ?')->execute([$uid]);
                                $pdo->prepare('DELETE FROM notifications WHERE user_id = ?')->execute([$uid]);
                                $pdo->prepare('DELETE FROM user_settings WHERE user_id = ?')->execute([$uid]);
                                $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);

                                $pdo->prepare('UPDATE data_deletion_requests SET status = ?, completed_at = NOW() WHERE id = ?')
                                    ->execute(['completed', $request['id']]);

                                $pdo->commit();

                                session_destroy();
                                $step = 'completed';
                            } else {
                                $message = 'Invalid or expired confirmation link.';
                                $messageType = 'danger';
                                $step = 'request';
                            }
                        } catch (Throwable $e) {
                            Security::log($e->getMessage());
                            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
                            $message = 'An error occurred. Please try again.';
                            $messageType = 'danger';
                            $step = 'request';
                        }
                    }
                }
            } elseif ($step === 'confirm') {
                $token = $_GET['token'] ?? '';
                if ($token) {
                    try {
                        $pdo = Database::connect();
                        $stmt = $pdo->prepare('SELECT id, email, expires_at, status FROM data_deletion_requests WHERE token = ?');
                        $stmt->execute([$token]);
                        $request = $stmt->fetch();

                        if (!$request || $request['status'] !== 'pending' || strtotime($request['expires_at']) <= time()) {
                            $message = 'This confirmation link is invalid or has expired. Please submit a new request.';
                            $messageType = 'danger';
                            $step = 'request';
                        }
                    } catch (Throwable $e) {
                        Security::log($e->getMessage());
                        $message = 'An error occurred. Please try again.';
                        $messageType = 'danger';
                        $step = 'request';
                    }
                } else {
                    $step = 'request';
                }
            }
            ?>

            <?php if ($step === 'completed'): ?>
                <div class="deletion-header">
                    <div class="success-icon"><i class="fa-solid fa-check"></i></div>
                    <h1>Account Deleted</h1>
                    <p>Your account and all associated data have been permanently deleted.</p>
                </div>
                <div class="deletion-body success-state">
                    <p>We're sorry to see you go. If you change your mind, you're welcome to create a new account at any time.</p>
                    <a href="/" class="btn btn-primary" style="width: auto;">Return to Homepage</a>
                </div>

            <?php elseif ($step === 'email_sent'): ?>
                <div class="deletion-header">
                    <div class="deletion-icon"><i class="fa-solid fa-envelope"></i></div>
                    <h1>Check Your Email</h1>
                    <p>We've sent a confirmation link to complete your deletion request.</p>
                </div>
                <div class="deletion-body">
                    <div class="alert-box" style="background: #ecfdf5; border-color: #a7f3d0;">
                        <i class="fa-solid fa-circle-check" style="color: var(--mint);"></i>
                        <div>
                            <strong>Confirmation email sent</strong>
                            <p><?= htmlspecialchars($message) ?></p>
                        </div>
                    </div>
                    <p style="color: var(--muted); font-size: 14px;">The link expires in 24 hours. If you don't see the email, check your spam folder or <a href="/data-deletion.php" style="color: var(--accent);">submit a new request</a>.</p>
                    <div class="btn-group">
                        <a href="/" class="btn btn-secondary">Back to Home</a>
                    </div>
                </div>

            <?php elseif ($step === 'confirm'): ?>
                <div class="deletion-header">
                    <div class="deletion-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
                    <h1>Confirm Deletion</h1>
                    <p>This action cannot be undone. Please review carefully.</p>
                </div>
                <div class="deletion-body">
                    <?php if ($message): ?>
                        <div class="alert-box danger">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <div><strong>Error</strong><p><?= htmlspecialchars($message) ?></p></div>
                        </div>
                    <?php endif; ?>

                    <div class="alert-box danger">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <div>
                            <strong>This will permanently delete:</strong>
                            <ul style="margin: 8px 0 0 18px; font-size: 14px;">
                                <li>Your account and profile information</li>
                                <li>All posts, drafts, and scheduled content</li>
                                <li>All connected social media accounts and tokens</li>
                                <li>All settings, preferences, and usage history</li>
                                <li>All AI-generated content and images</li>
                            </ul>
                        </div>
                    </div>

                    <form method="POST" id="confirmForm">
                        <input type="hidden" name="action" value="confirm_deletion">
                        <input type="hidden" name="token" value="<?= htmlspecialchars($_GET['token'] ?? '') ?>">
                        <input type="hidden" name="csrf" value="<?= Security::csrf() ?>">

                        <div class="form-section">
                            <h3>Final Confirmation</h3>
                            <div class="checkbox-group">
                                <div class="checkbox-item">
                                    <input type="checkbox" name="final_confirm_account" id="final_confirm_account" required>
                                    <label for="final_confirm_account">I understand my <strong>account</strong> will be permanently deleted</label>
                                </div>
                                <div class="checkbox-item">
                                    <input type="checkbox" name="final_confirm_data" id="final_confirm_data" required>
                                    <label for="final_confirm_data">I understand <strong>all my data</strong> (posts, schedules, connections) will be permanently deleted</label>
                                </div>
                                <div class="checkbox-item">
                                    <input type="checkbox" name="final_confirm_irreversible" id="final_confirm_irreversible" required>
                                    <label for="final_confirm_irreversible">I understand this action is <strong>irreversible</strong> and cannot be undone</label>
                                </div>
                            </div>
                        </div>

                        <div class="btn-group">
                            <button type="submit" class="btn btn-primary" id="confirmBtn" disabled>
                                <i class="fa-solid fa-trash me-2"></i>Delete My Account Permanently
                            </button>
                            <a href="/data-deletion.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>

            <?php else: ?>
                <div class="deletion-header">
                    <div class="deletion-icon"><i class="fa-solid fa-user-minus"></i></div>
                    <h1>Request Data Deletion</h1>
                    <p>Permanently delete your SocialFlow AI account and all associated data.</p>
                </div>
                <div class="deletion-body">
                    <?php if ($message): ?>
                        <div class="alert-box <?= $messageType === 'danger' ? 'danger' : '' ?>">
                            <i class="fa-solid fa-<?= $messageType === 'danger' ? 'circle-exclamation' : 'circle-check' ?>"></i>
                            <div><strong><?= $messageType === 'danger' ? 'Error' : 'Success' ?></strong><p><?= htmlspecialchars($message) ?></p></div>
                        </div>
                    <?php endif; ?>

                    <div class="alert-box">
                        <i class="fa-solid fa-circle-info"></i>
                        <div>
                            <strong>Before you proceed:</strong>
                            <p>This will permanently delete your account, all posts, schedules, connected social accounts, settings, and AI-generated content. This action cannot be undone. If you just want to take a break, consider <a href="/login.php" style="color: var(--accent);">logging out</a> instead.</p>
                        </div>
                    </div>

                    <form method="POST" id="requestForm">
                        <input type="hidden" name="action" value="request_deletion">
                        <input type="hidden" name="csrf" value="<?= Security::csrf() ?>">

                        <div class="form-section">
                            <label class="form-label" for="email">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" placeholder="you@example.com" required autocomplete="email">
                        </div>

                        <div class="form-section">
                            <h3>Required Confirmations</h3>
                            <div class="checkbox-group">
                                <div class="checkbox-item">
                                    <input type="checkbox" name="confirm_account" id="confirm_account" required>
                                    <label for="confirm_account">I want to permanently delete my <strong>account</strong></label>
                                </div>
                                <div class="checkbox-item">
                                    <input type="checkbox" name="confirm_data" id="confirm_data" required>
                                    <label for="confirm_data">I understand <strong>all my data</strong> will be permanently deleted</label>
                                </div>
                                <div class="checkbox-item">
                                    <input type="checkbox" name="confirm_irreversible" id="confirm_irreversible" required>
                                    <label for="confirm_irreversible">I understand this action is <strong>irreversible</strong></label>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary" id="requestBtn" disabled>
                            <i class="fa-solid fa-paper-plane me-2"></i>Send Confirmation Email
                        </button>
                    </form>

                    <div class="info-list">
                        <h4>What happens next?</h4>
                        <ul>
                            <li>You'll receive a confirmation email at the address provided</li>
                            <li>Click the link in the email within 24 hours to confirm</li>
                            <li>Your account and all data will be permanently deleted</li>
                            <li>You'll receive a final confirmation when complete</li>
                        </ul>
                    </div>

                    <div class="text-center mt-4">
                        <a href="/" class="btn btn-secondary" style="width: auto;"><i class="fa-solid fa-arrow-left me-2"></i>Back to Home</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enable/disable submit buttons based on checkboxes
        function setupForm(formId, checkboxSelector, buttonId) {
            const form = document.getElementById(formId);
            const checkboxes = form.querySelectorAll(checkboxSelector);
            const btn = document.getElementById(buttonId);

            function checkAll() {
                let allChecked = true;
                checkboxes.forEach(cb => { if (!cb.checked) allChecked = false; });
                btn.disabled = !allChecked;
            }

            checkboxes.forEach(cb => cb.addEventListener('change', checkAll));
            checkAll();
        }

        if (document.getElementById('requestForm')) {
            setupForm('requestForm', 'input[type="checkbox"]', 'requestBtn');
        }
        if (document.getElementById('confirmForm')) {
            setupForm('confirmForm', 'input[type="checkbox"]', 'confirmBtn');
        }
    </script>
</body>
</html>