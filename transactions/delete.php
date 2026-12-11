<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once APP_ROOT . '/includes/transactions.php';
require_auth();
if ($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405); header('Allow: POST'); exit('Method not allowed.'); }
verify_csrf();
$rawId=$_POST['transaction_id'] ?? '';
if (!is_string($rawId) || !ctype_digit($rawId) || (int)$rawId<1) transaction_not_found();
try {
    $stmt=database()->prepare('DELETE FROM transactions WHERE id=:id AND user_id=:user_id');
    $stmt->execute(['id'=>(int)$rawId,'user_id'=>(int)current_user()['id']]);
    if ($stmt->rowCount()!==1) transaction_not_found();
    flash('success','Transaction deleted. Account balances have been recalculated from the remaining history.'); redirect('/transactions/');
} catch (PDOException $exception) { error_log('Transaction deletion error: '.$exception->getMessage()); flash('error','The transaction could not be deleted. Please try again.'); redirect('/transactions/'); }
