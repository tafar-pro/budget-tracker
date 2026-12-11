<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once APP_ROOT . '/includes/accounts.php';
require_auth();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit('Method not allowed.'); }
verify_csrf();
$rawId = $_POST['account_id'] ?? '';
if (!is_string($rawId) || !ctype_digit($rawId) || (int)$rawId < 1) account_not_found();
$id = (int)$rawId;
try {
    $stmt = database()->prepare('UPDATE accounts SET is_active = 0 WHERE id = :account_id AND user_id = :user_id AND is_active = 1');
    $stmt->execute(['account_id'=>$id, 'user_id'=>(int)current_user()['id']]);
    if ($stmt->rowCount() === 0) {
        $check = database()->prepare('SELECT id FROM accounts WHERE id=:account_id AND user_id=:user_id');
        $check->execute(['account_id'=>$id, 'user_id'=>(int)current_user()['id']]);
        if (!$check->fetchColumn()) account_not_found();
        flash('error', 'This account is already archived.');
    } else flash('success', 'Account archived. Its history has been retained.');
    redirect('/accounts/show.php?id=' . $id);
} catch (PDOException $exception) { error_log('Account archive error: ' . $exception->getMessage()); flash('error', 'The account could not be archived. Please try again.'); redirect('/accounts/'); }
