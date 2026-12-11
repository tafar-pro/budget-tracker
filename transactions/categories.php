<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once APP_ROOT . '/includes/transactions.php';
require_auth();
$pdo=database(); $uid=(int)current_user()['id']; $errors=[];
$name=''; $type=transaction_input_string($_POST,'category_type','expense');
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf(); $name=trim(transaction_input_string($_POST,'category_name')); $type=transaction_input_string($_POST,'category_type');
    if ($name==='' || mb_strlen($name)>100) $errors[]='Category name is required and must be 100 characters or fewer.';
    if (!in_array($type,['income','expense'],true)) $errors[]='Choose income or expense as the category type.';
    if (!$errors) try {
        $stmt=$pdo->prepare('INSERT INTO categories (user_id,category_name,category_type,icon) VALUES (:user_id,:name,:type,:icon)');
        $stmt->execute(['user_id'=>$uid,'name'=>$name,'type'=>$type,'icon'=>$type==='income'?'plus':'folder']);
        flash('success','Category created.'); redirect('/transactions/categories.php');
    } catch (PDOException $exception) { error_log('Category creation error: '.$exception->getMessage()); $errors[]='The category could not be created.'; }
}
try { $categories=transaction_categories($pdo,$uid); }
catch (PDOException $exception) { error_log('Category listing error: '.$exception->getMessage()); http_response_code(500); exit('Categories are temporarily unavailable.'); }
$pageTitle='Transaction categories'; require APP_ROOT.'/includes/header.php'; $success=flash('success');
?>
<div class="topbar"><div><div class="eyebrow"><a class="text-link" href="<?= BASE_URL ?>/transactions/">TRANSACTIONS</a> / CATEGORIES</div><h1>Categories</h1><p class="muted">Create categories for your income and expenses.</p></div></div>
<?php if($success): ?><div class="alert success"><?= e($success) ?></div><?php endif; ?><?php foreach($errors as $message): ?><div class="alert error"><?= e($message) ?></div><?php endforeach; ?>
<section class="category-layout"><article class="panel form-panel"><div class="panel-heading"><div><h2>Add a category</h2><p class="muted">Categories are private to your account.</p></div></div><form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Category name<input name="category_name" maxlength="100" required value="<?= e($name) ?>" placeholder="e.g. Freelance work"></label><label>Category type<select name="category_type"><option value="expense" <?= $type==='expense'?'selected':'' ?>>Expense</option><option value="income" <?= $type==='income'?'selected':'' ?>>Income</option></select></label><button class="button primary" type="submit">Create category</button></form></article><article class="panel"><div class="panel-heading"><div><h2>Your categories</h2><p class="muted"><?= count($categories) ?> categories</p></div></div><?php if(!$categories): ?><div class="empty-state compact"><strong>No categories</strong><p>Create a category to use it in transactions.</p></div><?php else: ?><div class="category-list"><?php foreach($categories as $category): ?><div class="category-row"><span class="category-mark <?= e($category['category_type']) ?>"><?= $category['category_type']==='income'?'↙':'↗' ?></span><strong><?= e($category['category_name']) ?></strong><span class="type-pill type-<?= e($category['category_type']) ?>"><?= e(ucfirst($category['category_type'])) ?></span></div><?php endforeach; ?></div><?php endif; ?></article></section>
<?php require APP_ROOT.'/includes/footer.php'; ?>
