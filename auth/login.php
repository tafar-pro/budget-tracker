<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_guest();
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') $error = 'Enter a valid email and password.';
    else {
        try {
            $stmt = database()->prepare('SELECT id, full_name, email, password, theme_preference, default_currency, is_active FROM users WHERE email = :email LIMIT 1');
            $stmt->execute(['email'=>$email]); $user = $stmt->fetch();
            if (!$user || !password_verify($password, $user['password'])) $error = 'The email or password is incorrect.';
            elseif (!(bool)$user['is_active']) $error = 'This account is inactive. Contact support for help.';
            else {
                session_regenerate_id(true);
                unset($user['password'], $user['is_active']);
                $_SESSION['user'] = $user;
                redirect('/dashboard/');
            }
        } catch (PDOException $exception) { error_log('Login database error: ' . $exception->getMessage()); $error = 'Sign in is temporarily unavailable. Please try again.'; }
    }
}
$pageTitle = 'Sign in'; require APP_ROOT . '/includes/header.php';
?>
<section class="auth-card"><a class="brand auth-brand" href="<?= BASE_URL ?>/"><span class="brand-mark">B</span><span>Budget<span class="brand-light">Tracker</span></span></a><div class="eyebrow">WELCOME BACK</div><h1>Sign in</h1><p class="muted">Pick up where you left off.</p><?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Email address<input type="email" name="email" autocomplete="email" required value="<?= e($_POST['email'] ?? '') ?>"></label><label>Password<input type="password" name="password" autocomplete="current-password" required></label><button class="button primary full" type="submit">Sign in <span>→</span></button></form><p class="auth-switch">New to Budget Tracker? <a href="<?= BASE_URL ?>/auth/register.php">Create an account</a></p></section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
