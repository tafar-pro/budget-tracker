<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once APP_ROOT . '/includes/accounts.php';
require_auth();
$uid = (int)current_user()['id'];
try {
    $pdo = database();
    $sql = 'SELECT a.*, ' . account_balance_expression() . ' AS current_balance
            FROM accounts a WHERE a.user_id = :user_id
            ORDER BY a.is_active DESC, a.account_name ASC, a.id ASC';
    $stmt = $pdo->prepare($sql); $stmt->execute(['user_id' => $uid]); $accounts = $stmt->fetchAll();
    $summary = ['USD' => ['opening' => 0.0, 'current' => 0.0], 'ZWG' => ['opening' => 0.0, 'current' => 0.0]];
    foreach ($accounts as $account) if ((bool)$account['is_active']) {
        $summary[$account['currency']]['opening'] += (float)$account['opening_balance'];
        $summary[$account['currency']]['current'] += (float)$account['current_balance'];
    }
} catch (PDOException $exception) {
    error_log('Account listing error: ' . $exception->getMessage());
    http_response_code(500); exit('Accounts are temporarily unavailable. Please try again later.');
}
$pageTitle = 'Accounts'; require APP_ROOT . '/includes/header.php';
$success = flash('success'); $error = flash('error');
?>
<div class="topbar"><div><div class="eyebrow">YOUR FINANCES</div><h1>Accounts</h1><p class="muted">Manage the places where you keep your money.</p></div><a class="button primary" href="<?= BASE_URL ?>/accounts/create.php">＋ <span>Add account</span></a></div>
<?php if ($success): ?><div class="alert success"><?= e($success) ?></div><?php endif; ?><?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<section class="account-summary-grid">
<?php foreach (['USD' => 'US dollars', 'ZWG' => 'Zimbabwe gold'] as $currency => $label): ?>
<article class="account-summary-card"><div class="account-summary-top"><div><div class="eyebrow">ACTIVE <?= e($currency) ?> ACCOUNTS</div><h2><?= e($label) ?></h2></div><span class="currency-badge"><?= e($currency) ?></span></div><div class="summary-balance"><?= money($summary[$currency]['current'], $currency) ?></div><div class="muted">Current balance · opening total <?= money($summary[$currency]['opening'], $currency) ?></div></article>
<?php endforeach; ?>
</section>
<section class="panel account-table-panel"><div class="panel-heading"><div><h2>All accounts</h2><p class="muted">Balances are calculated separately for each currency.</p></div></div>
<?php if (!$accounts): ?><div class="empty-state"><div class="empty-icon">▤</div><strong>No accounts yet</strong><p>Add your first account to start tracking balances.</p><a class="button primary" href="<?= BASE_URL ?>/accounts/create.php">Add account</a></div>
<?php else: ?><div class="table-wrap"><table class="data-table"><thead><tr><th>Account</th><th>Type</th><th>Opening balance</th><th>Current balance</th><th>Status</th><th>Created</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody>
<?php foreach ($accounts as $account): ?><tr><td><a class="account-name-link" href="<?= BASE_URL ?>/accounts/show.php?id=<?= (int)$account['id'] ?>"><?= e($account['account_name']) ?></a><small class="table-subtitle"><?= e($account['currency']) ?><?= $account['description'] ? ' · ' . e($account['description']) : '' ?></small></td><td><?= e(account_types()[$account['account_type']] ?? $account['account_type']) ?></td><td><?= money($account['opening_balance'] ?? 0, $account['currency']) ?></td><td class="balance-cell"><?= money($account['current_balance'] ?? 0, $account['currency']) ?></td><td><span class="status-pill <?= $account['is_active'] ? 'status-active' : 'status-archived' ?>"><?= $account['is_active'] ? 'Active' : 'Archived' ?></span></td><td><?= e(date('M j, Y', strtotime($account['created_at']))) ?></td><td class="actions-cell"><a class="text-link" href="<?= BASE_URL ?>/accounts/edit.php?id=<?= (int)$account['id'] ?>">Edit</a><a class="text-link" href="<?= BASE_URL ?>/accounts/show.php?id=<?= (int)$account['id'] ?>">Details</a></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
