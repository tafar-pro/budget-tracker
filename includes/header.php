<?php
$pageTitle = $pageTitle ?? 'Budget Tracker';
$user = current_user();
$theme = $user['theme_preference'] ?? 'dark';
$base = BASE_URL;
?>
<!doctype html>
<html lang="en" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · Budget Tracker</title>
    <link rel="stylesheet" href="<?= $base ?>/assets/css/style.css">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <script>window.APP_BASE_URL = <?= json_encode($base, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
    <script src="<?= $base ?>/assets/js/app.js" defer></script>
</head>
<body>
<?php if ($user): ?>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="<?= $base ?>/dashboard/"><span class="brand-mark">B</span><span>Budget<span class="brand-light">Tracker</span></span></a>
        <div class="nav-label">WORKSPACE</div>
        <nav class="main-nav">
            <a class="nav-link <?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/dashboard') ? 'active' : '' ?>" href="<?= $base ?>/dashboard/"><span>▦</span> Overview</a>
            <a class="nav-link <?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/accounts') ? 'active' : '' ?>" href="<?= $base ?>/accounts/"><span>▤</span> Accounts</a>
            <a class="nav-link <?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/transactions') ? 'active' : '' ?>" href="<?= $base ?>/transactions/"><span>↕</span> Transactions</a>
            <a class="nav-link <?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/budgets') ? 'active' : '' ?>" href="<?= $base ?>/budgets/"><span>◫</span> Budgets</a>
            <span class="nav-link nav-disabled"><span>◎</span> Savings goals <small>Next</small></span>
            <span class="nav-link nav-disabled"><span>▥</span> Reports <small>Next</small></span>
        </nav>
        <div class="sidebar-bottom"><div class="profile"><div class="avatar"><?= e(mb_strtoupper(mb_substr($user['full_name'], 0, 1))) ?></div><div class="profile-text"><strong><?= e($user['full_name']) ?></strong><small><?= e($user['email']) ?></small></div><form method="post" action="<?= $base ?>/auth/logout.php"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="icon-button" aria-label="Sign out" title="Sign out">↪</button></form></div></div>
    </aside>
    <main class="main-content"><header class="mobile-header"><a class="brand" href="<?= $base ?>/dashboard/"><span class="brand-mark">B</span> Budget Tracker</a><button class="icon-button" data-theme-toggle aria-label="Toggle color theme">◐</button></header>
<?php else: ?><main class="auth-layout">
<?php endif; ?>
