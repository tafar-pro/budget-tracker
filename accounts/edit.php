<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once APP_ROOT . '/includes/accounts.php';
require_auth();
$rawId = $_GET['id'] ?? '';
if (!is_string($rawId) || !ctype_digit($rawId) || (int)$rawId < 1) account_not_found();
$accountId = (int)$rawId; $uid = (int)current_user()['id']; $pdo = database();
$account = find_user_account($pdo, $uid, $accountId);
if (!$account) account_not_found();
$form = $account; $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    [$form, $errors] = validate_account_input($_POST, false);
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $locked = find_user_account($pdo, $uid, $accountId, true);
            if (!$locked) { $pdo->rollBack(); account_not_found(); }
            if ($form['currency'] !== $locked['currency']) {
                $usage = $pdo->prepare('SELECT 1 FROM transactions WHERE user_id = :user_id AND (account_id = :source_id OR destination_account_id = :destination_id) LIMIT 1');
                $usage->execute(['user_id'=>$uid, 'source_id'=>$accountId, 'destination_id'=>$accountId]);
                if ($usage->fetchColumn()) $errors[] = 'Currency cannot be changed because transactions already reference this account.';
            }
            if (!$errors) {
                $stmt = $pdo->prepare('UPDATE accounts SET account_name=:account_name, account_type=:account_type, currency=:currency, description=:description WHERE id=:account_id AND user_id=:user_id');
                $stmt->execute(['account_name'=>$form['account_name'],'account_type'=>$form['account_type'],'currency'=>$form['currency'],'description'=>$form['description'] !== '' ? $form['description'] : null,'account_id'=>$accountId,'user_id'=>$uid]);
                $pdo->commit(); flash('success', 'Account updated successfully.'); redirect('/accounts/show.php?id=' . $accountId);
            }
            $pdo->rollBack();
        } catch (PDOException $exception) { if ($pdo->inTransaction()) $pdo->rollBack(); error_log('Account update error: ' . $exception->getMessage()); $errors[] = 'The account could not be updated. Please try again.'; }
    }
}
$pageTitle = 'Edit account'; require APP_ROOT . '/includes/header.php';
?>
<div class="topbar"><div><div class="eyebrow"><a class="text-link" href="<?= BASE_URL ?>/accounts/">ACCOUNTS</a> / EDIT</div><h1>Edit account</h1><p class="muted">Update account details. The opening balance stays unchanged.</p></div></div>
<?php foreach ($errors as $message): ?><div class="alert error"><?= e($message) ?></div><?php endforeach; ?>
<section class="panel form-panel"><form method="post" class="form-stack account-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Account name<input name="account_name" maxlength="100" required value="<?= e($form['account_name']) ?>"></label><div class="form-row"><label>Account type<select name="account_type" required><?php foreach (account_types() as $value=>$label): ?><option value="<?= e($value) ?>" <?= $form['account_type']===$value?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></label><label>Currency<select name="currency" required><?php foreach (['USD','ZWG'] as $currency): ?><option value="<?= $currency ?>" <?= $form['currency']===$currency?'selected':'' ?>><?= $currency ?></option><?php endforeach; ?></select><?php if ($account['currency']): ?><small>Currency is locked after this account has transactions.</small><?php endif; ?></label></div><label>Description <span class="muted">(optional)</span><textarea name="description" rows="4" maxlength="5000"><?= e($form['description'] ?? '') ?></textarea></label><div class="form-actions"><a class="button secondary" href="<?= BASE_URL ?>/accounts/show.php?id=<?= $accountId ?>">Cancel</a><button class="button primary" type="submit">Save changes</button></div></form></section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
