<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once APP_ROOT . '/includes/accounts.php';
require_auth();
$errors = [];
$form = ['account_name'=>'','account_type'=>'cash','currency'=>'USD','opening_balance'=>'0.00','description'=>''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    [$form, $errors] = validate_account_input($_POST, true);
    if (!$errors) {
        try {
            $stmt = database()->prepare('INSERT INTO accounts (user_id, account_name, account_type, currency, opening_balance, description) VALUES (:user_id, :account_name, :account_type, :currency, :opening_balance, :description)');
            $stmt->execute(['user_id'=>(int)current_user()['id'], 'account_name'=>$form['account_name'], 'account_type'=>$form['account_type'], 'currency'=>$form['currency'], 'opening_balance'=>$form['opening_balance'], 'description'=>$form['description'] !== '' ? $form['description'] : null]);
            flash('success', 'Account created successfully.'); redirect('/accounts/');
        } catch (PDOException $exception) { error_log('Account creation error: ' . $exception->getMessage()); $errors[] = 'The account could not be created. Please try again.'; }
    }
}
$pageTitle = 'Add account'; require APP_ROOT . '/includes/header.php';
?>
<div class="topbar"><div><div class="eyebrow"><a class="text-link" href="<?= BASE_URL ?>/accounts/">ACCOUNTS</a> / NEW</div><h1>Add an account</h1><p class="muted">Add a cash, bank or mobile money account.</p></div></div>
<?php foreach ($errors as $message): ?><div class="alert error"><?= e($message) ?></div><?php endforeach; ?>
<section class="panel form-panel"><form method="post" class="form-stack account-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Account name<input name="account_name" maxlength="100" required value="<?= e($form['account_name']) ?>" placeholder="e.g. Main bank account"></label><div class="form-row"><label>Account type<select name="account_type" required><?php foreach (account_types() as $value=>$label): ?><option value="<?= e($value) ?>" <?= $form['account_type']===$value?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></label><label>Currency<select name="currency" required><?php foreach (['USD','ZWG'] as $currency): ?><option value="<?= $currency ?>" <?= $form['currency']===$currency?'selected':'' ?>><?= $currency ?></option><?php endforeach; ?></select></label></div><label>Opening balance<input type="number" name="opening_balance" step="0.01" required value="<?= e($form['opening_balance']) ?>"><small>Enter the balance when you begin tracking this account. Negative balances are allowed.</small></label><label>Description <span class="muted">(optional)</span><textarea name="description" rows="4" maxlength="5000" placeholder="Add a note about this account"><?= e($form['description']) ?></textarea></label><div class="form-actions"><a class="button secondary" href="<?= BASE_URL ?>/accounts/">Cancel</a><button class="button primary" type="submit">Create account</button></div></form></section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
