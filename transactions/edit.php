<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once APP_ROOT . '/includes/transactions.php';
require_auth();
$rawId = $_GET['id'] ?? '';
if (!is_string($rawId) || !ctype_digit($rawId) || (int)$rawId < 1) transaction_not_found();
$id = (int)$rawId; $uid = (int)current_user()['id']; $pdo = database();
$lookup = $pdo->prepare('SELECT * FROM transactions WHERE id=:id AND user_id=:user_id'); $lookup->execute(['id'=>$id,'user_id'=>$uid]); $existing = $lookup->fetch();
if (!$existing) transaction_not_found();
$form = $existing; $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf(); $form = transaction_form_values($_POST, ['transaction_type'=>$existing['transaction_type'],'account_id'=>$existing['account_id'],'category_id'=>$existing['category_id'] ?? '', 'amount'=>$existing['amount'],'currency'=>$existing['currency'],'destination_account_id'=>$existing['destination_account_id'] ?? '', 'destination_amount'=>$existing['destination_amount'] ?? '', 'description'=>$existing['description'] ?? '', 'transaction_date'=>$existing['transaction_date']]);
    try {
        $pdo->beginTransaction();
        $lock = $pdo->prepare('SELECT id FROM transactions WHERE id=:id AND user_id=:user_id FOR UPDATE'); $lock->execute(['id'=>$id,'user_id'=>$uid]);
        if (!$lock->fetchColumn()) { $pdo->rollBack(); transaction_not_found(); }
        [$data, $errors] = validate_transaction_payload($pdo, $uid, $_POST, true);
        if ($errors) $pdo->rollBack();
        else {
            $stmt = $pdo->prepare('UPDATE transactions SET account_id=:account_id, category_id=:category_id, transaction_type=:transaction_type, amount=:amount, currency=:currency, destination_account_id=:destination_account_id, destination_amount=:destination_amount, description=:description, transaction_date=:transaction_date WHERE id=:id AND user_id=:user_id');
            $stmt->execute(['account_id'=>$data['account_id'],'category_id'=>$data['category_id'],'transaction_type'=>$data['transaction_type'],'amount'=>$data['amount'],'currency'=>$data['currency'],'destination_account_id'=>$data['destination_account_id'],'destination_amount'=>$data['destination_amount'],'description'=>$data['description'] !== '' ? $data['description'] : null,'transaction_date'=>$data['transaction_date'],'id'=>$id,'user_id'=>$uid]);
            $pdo->commit(); flash('success', 'Transaction updated successfully.'); redirect('/transactions/show.php?id=' . $id);
        }
    } catch (PDOException $exception) { if ($pdo->inTransaction()) $pdo->rollBack(); error_log('Transaction update error: ' . $exception->getMessage()); $errors[] = 'The transaction could not be updated. Please try again.'; }
}
try { $accounts = transaction_accounts($pdo, $uid); $categories = transaction_categories($pdo, $uid); }
catch (PDOException $exception) { error_log('Transaction edit lookup error: ' . $exception->getMessage()); http_response_code(500); exit('Transaction form is temporarily unavailable.'); }
$formMode = 'edit'; $pageTitle = 'Edit transaction'; require APP_ROOT . '/includes/header.php';
?>
<div class="topbar"><div><div class="eyebrow"><a class="text-link" href="<?= BASE_URL ?>/transactions/">TRANSACTIONS</a> / EDIT</div><h1>Edit transaction</h1><p class="muted">Update the record; account balances recalculate from transaction history.</p></div></div>
<?php foreach ($errors as $message): ?><div class="alert error"><?= e($message) ?></div><?php endforeach; ?>
<?php if (!$accounts): ?><div class="alert error">This transaction references an account that is currently archived. Re-activate an account before editing it.</div><?php endif; ?>
<?php require APP_ROOT . '/includes/transaction_form.php'; require APP_ROOT . '/includes/footer.php'; ?>
