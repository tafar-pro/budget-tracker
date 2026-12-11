<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once APP_ROOT . '/includes/transactions.php';
require_auth();
$pdo = database(); $uid = (int)current_user()['id']; $errors = [];
$requestedType = (string)($_GET['type'] ?? 'expense');
if (!in_array($requestedType, ['income','expense','transfer'], true)) $requestedType = 'expense';
$form = ['transaction_type'=>$requestedType,'account_id'=>'','category_id'=>'','amount'=>'','currency'=>'USD','destination_account_id'=>'','destination_amount'=>'','description'=>'','transaction_date'=>date('Y-m-d')];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf(); $form = transaction_form_values($_POST, $form);
    try {
        $pdo->beginTransaction();
        [$data, $errors] = validate_transaction_payload($pdo, $uid, $_POST, true);
        if ($errors) $pdo->rollBack();
        else {
            $stmt = $pdo->prepare('INSERT INTO transactions (user_id, account_id, category_id, transaction_type, amount, currency, destination_account_id, destination_amount, description, transaction_date) VALUES (:user_id, :account_id, :category_id, :transaction_type, :amount, :currency, :destination_account_id, :destination_amount, :description, :transaction_date)');
            $stmt->execute(['user_id'=>$uid,'account_id'=>$data['account_id'],'category_id'=>$data['category_id'],'transaction_type'=>$data['transaction_type'],'amount'=>$data['amount'],'currency'=>$data['currency'],'destination_account_id'=>$data['destination_account_id'],'destination_amount'=>$data['destination_amount'],'description'=>$data['description'] !== '' ? $data['description'] : null,'transaction_date'=>$data['transaction_date']]);
            $newId = (int)$pdo->lastInsertId(); $pdo->commit(); flash('success', 'Transaction recorded successfully.'); redirect('/transactions/show.php?id=' . $newId);
        }
    } catch (PDOException $exception) { if ($pdo->inTransaction()) $pdo->rollBack(); error_log('Transaction creation error: ' . $exception->getMessage()); $errors[] = 'The transaction could not be saved. Please try again.'; }
}
try { $accounts = transaction_accounts($pdo, $uid); $categories = transaction_categories($pdo, $uid); }
catch (PDOException $exception) { error_log('Transaction form lookup error: ' . $exception->getMessage()); http_response_code(500); exit('Transaction form is temporarily unavailable.'); }
$formMode = 'create'; $pageTitle = 'Add transaction'; require APP_ROOT . '/includes/header.php';
?>
<div class="topbar"><div><div class="eyebrow"><a class="text-link" href="<?= BASE_URL ?>/transactions/">TRANSACTIONS</a> / NEW</div><h1>Add transaction</h1><p class="muted">Record income, an expense or an internal transfer.</p></div><a class="text-link" href="<?= BASE_URL ?>/transactions/categories.php">Manage categories →</a></div>
<?php foreach ($errors as $message): ?><div class="alert error"><?= e($message) ?></div><?php endforeach; ?>
<?php if (!$accounts): ?><div class="alert error">Create an active account before recording a transaction. <a class="text-link" href="<?= BASE_URL ?>/accounts/create.php">Add an account</a></div><?php endif; ?>
<?php if (!$categories): ?><div class="alert error">Create an income or expense category before recording one. <a class="text-link" href="<?= BASE_URL ?>/transactions/categories.php">Manage categories</a></div><?php endif; ?>
<?php require APP_ROOT . '/includes/transaction_form.php'; require APP_ROOT . '/includes/footer.php'; ?>
