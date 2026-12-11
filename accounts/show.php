<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once APP_ROOT . '/includes/accounts.php';
require_auth();
$rawId = $_GET['id'] ?? '';
if (!is_string($rawId) || !ctype_digit($rawId) || (int)$rawId < 1) account_not_found();
$uid = (int)current_user()['id'];
try { $account = find_user_account(database(), $uid, (int)$rawId); }
catch (PDOException $exception) { error_log('Account details error: ' . $exception->getMessage()); http_response_code(500); exit('Account details are temporarily unavailable.'); }
if (!$account) account_not_found();
$pageTitle = $account['account_name']; require APP_ROOT . '/includes/header.php';
$success = flash('success'); $error = flash('error');
?>
<div class="topbar"><div><div class="eyebrow"><a class="text-link" href="<?= BASE_URL ?>/accounts/">ACCOUNTS</a> / DETAILS</div><h1><?= e($account['account_name']) ?></h1><p class="muted">Account details and balance.</p></div><div class="topbar-actions"><a class="button secondary" href="<?= BASE_URL ?>/accounts/edit.php?id=<?= (int)$account['id'] ?>">Edit account</a><?php if ($account['is_active']): ?><form method="post" action="<?= BASE_URL ?>/accounts/archive.php" data-confirm="Archive this account? It will remain available for historical reporting."><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="account_id" value="<?= (int)$account['id'] ?>"><button class="button danger-outline" type="submit">Archive account</button></form><?php endif; ?></div></div>
<?php if ($success): ?><div class="alert success"><?= e($success) ?></div><?php endif; ?><?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<section class="account-detail-grid"><article class="balance-card featured detail-balance"><div class="card-label">CURRENT BALANCE <span><?= e($account['currency']) ?></span></div><div class="balance-value"><?= money($account['current_balance'], $account['currency']) ?></div><div class="balance-foot">Opening balance <?= money($account['opening_balance'] ?? 0, $account['currency']) ?></div></article><article class="panel detail-info"><div class="panel-heading"><div><h2>Account information</h2><p class="muted">Created <?= e(date('F j, Y', strtotime($account['created_at']))) ?></p></div><span class="status-pill <?= $account['is_active'] ? 'status-active' : 'status-archived' ?>"><?= $account['is_active'] ? 'Active' : 'Archived' ?></span></div><dl class="detail-list"><div><dt>Account type</dt><dd><?= e(account_types()[$account['account_type']] ?? $account['account_type']) ?></dd></div><div><dt>Currency</dt><dd><?= e($account['currency']) ?></dd></div><div><dt>Status</dt><dd><?= $account['is_active'] ? 'Active' : 'Archived' ?></dd></div><div><dt>Description</dt><dd><?= $account['description'] !== '' ? nl2br(e($account['description'])) : '<span class="muted">No description</span>' ?></dd></div></dl></article></section>
<section class="panel history-panel"><div class="panel-heading"><div><h2>Transaction history</h2><p class="muted">Transactions associated with this account will appear here.</p></div></div><div class="empty-state compact"><div class="empty-icon">↕</div><strong>Transaction history is not available yet</strong><p>This section will show account activity when the Transactions module is added.</p></div></section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
