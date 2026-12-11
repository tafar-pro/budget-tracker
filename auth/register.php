<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_guest();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string)($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    if ($name === '' || mb_strlen($name) > 150) $errors[] = 'Enter your name (up to 150 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 10 || strlen($password) > 255) $errors[] = 'Password must be between 10 and 255 characters.';
    if ($password !== $confirm) $errors[] = 'The passwords do not match.';
    if (!$errors) {
        try {
            $pdo = database();
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO users (full_name, email, password) VALUES (:name, :email, :password)');
            $stmt->execute(['name' => $name, 'email' => $email, 'password' => password_hash($password, PASSWORD_DEFAULT)]);
            $uid = (int)$pdo->lastInsertId();
            $category = $pdo->prepare('INSERT INTO categories (user_id, category_name, category_type, icon) VALUES (:uid, :name, :type, :icon)');
            foreach ([['Salary','income','briefcase'],['Other income','income','plus'],['Food','expense','utensils'],['Transport','expense','car'],['Housing','expense','home'],['Utilities','expense','bolt'],['Health','expense','heart'],['Shopping','expense','bag'],['Other expense','expense','folder']] as [$categoryName,$type,$icon]) {
                $category->execute(['uid'=>$uid,'name'=>$categoryName,'type'=>$type,'icon'=>$icon]);
            }
            $pdo->commit();
            session_regenerate_id(true);
            $_SESSION['user'] = ['id'=>$uid,'full_name'=>$name,'email'=>$email,'theme_preference'=>'dark','default_currency'=>'USD'];
            redirect('/dashboard/');
        } catch (PDOException $exception) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            if ($exception->getCode() === '23000') $errors[] = 'An account with that email already exists.';
            else { error_log('Registration database error: ' . $exception->getMessage()); $errors[] = 'Registration is temporarily unavailable. Please try again.'; }
        }
    }
}
$pageTitle = 'Create account'; require APP_ROOT . '/includes/header.php';
?>
<section class="auth-card"><a class="brand auth-brand" href="<?= BASE_URL ?>/"><span class="brand-mark">B</span><span>Budget<span class="brand-light">Tracker</span></span></a><div class="eyebrow">GET STARTED</div><h1>Create your account</h1><p class="muted">Your personal finances, organized in one place.</p>
<?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Full name<input name="full_name" autocomplete="name" maxlength="150" required value="<?= e($_POST['full_name'] ?? '') ?>"></label><label>Email address<input type="email" name="email" autocomplete="email" maxlength="190" required value="<?= e($_POST['email'] ?? '') ?>"></label><label>Password<input type="password" name="password" autocomplete="new-password" minlength="10" required><small>Use at least 10 characters.</small></label><label>Confirm password<input type="password" name="confirm_password" autocomplete="new-password" required></label><button class="button primary full" type="submit">Create account <span>→</span></button></form><p class="auth-switch">Already have an account? <a href="<?= BASE_URL ?>/auth/login.php">Sign in</a></p></section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
