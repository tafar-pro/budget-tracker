<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/bootstrap.php';
require_once APP_ROOT.'/includes/budgets.php';
require_auth();
$pdo=database(); $userId=(int)current_user()['id']; $errors=[];
$selectedMonth=budget_input_string($_GET,'month',date('Y-m'));
if(!valid_budget_month($selectedMonth)) $selectedMonth=date('Y-m');
$form=['budget_name'=>'','budget_type'=>'overall','category_id'=>'','amount'=>'','currency'=>'USD','budget_month'=>$selectedMonth];
if($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf(); foreach($form as $key=>$value) $form[$key]=budget_input_string($_POST,$key,(string)$value);
    try {
        $pdo->beginTransaction();
        [$data,$errors]=validate_budget_payload($pdo,$userId,$_POST);
        if(!$errors) {
            $monthDate=budget_month_date($data['budget_month']);
            $duplicate=$pdo->prepare('SELECT id FROM budgets WHERE user_id=:user_id AND budget_month=:budget_month AND currency=:currency AND category_id <=> :category_id LIMIT 1 FOR UPDATE');
            $duplicate->execute(['user_id'=>$userId,'budget_month'=>$monthDate,'currency'=>$data['currency'],'category_id'=>$data['category_id']]);
            if($duplicate->fetchColumn()) $errors[]='A budget already exists for this currency and category (or overall plan) in that month.';
        }
        if($errors) $pdo->rollBack();
        else {
            $stmt=$pdo->prepare('INSERT INTO budgets (user_id,category_id,budget_name,amount,currency,budget_month) VALUES (:user_id,:category_id,:budget_name,:amount,:currency,:budget_month)');
            $stmt->execute(['user_id'=>$userId,'category_id'=>$data['category_id'],'budget_name'=>$data['budget_name'],'amount'=>$data['amount'],'currency'=>$data['currency'],'budget_month'=>$monthDate]);
            $id=(int)$pdo->lastInsertId(); $pdo->commit(); flash('success','Budget created.'); redirect('/budgets/show.php?id='.$id);
        }
    } catch(PDOException $exception) { if($pdo->inTransaction()) $pdo->rollBack(); error_log('Budget creation error: '.$exception->getMessage()); $errors[]='The budget could not be saved. Please try again.'; }
}
try {$categories=budget_categories($pdo,$userId);} catch(PDOException $exception) {error_log('Budget category lookup error: '.$exception->getMessage());http_response_code(500);exit('Categories are temporarily unavailable.');}
$pageTitle='Create budget'; require APP_ROOT.'/includes/header.php';
?>
<div class="topbar"><div><div class="eyebrow"><a class="text-link" href="<?= BASE_URL ?>/budgets/">BUDGETS</a> / NEW</div><h1>Create a budget</h1><p class="muted">Set a monthly limit for all expenses or one category.</p></div></div>
<?php foreach($errors as $message): ?><div class="alert error"><?= e($message) ?></div><?php endforeach; ?>
<section class="panel form-panel"><form method="post" class="form-stack budget-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Budget name<input name="budget_name" maxlength="150" required value="<?= e($form['budget_name']) ?>" placeholder="e.g. Monthly essentials"></label><label>Budget type<select name="budget_type" id="budget-type"><option value="overall" <?= $form['budget_type']==='overall'?'selected':'' ?>>Overall expense budget</option><option value="category" <?= $form['budget_type']==='category'?'selected':'' ?>>Category-specific budget</option></select></label><label id="budget-category-field" <?= $form['budget_type']==='overall'?'hidden':'' ?>>Expense category<select name="category_id" id="budget-category" <?= $form['budget_type']==='category'?'required':'' ?>><option value="">Choose an expense category</option><?php foreach($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (string)$form['category_id']===(string)$category['id']?'selected':'' ?>><?= e($category['category_name']) ?></option><?php endforeach; ?></select></label><?php if(!$categories): ?><p class="muted">No expense categories are available. Create one in <a class="text-link" href="<?= BASE_URL ?>/transactions/categories.php">Transaction categories</a>.</p><?php endif; ?><div class="form-row"><label>Monthly limit<input type="number" name="amount" min="0.01" step="0.01" required value="<?= e($form['amount']) ?>" placeholder="0.00"></label><label>Currency<select name="currency" required><?php foreach(['USD','ZWG'] as $currency): ?><option value="<?= $currency ?>" <?= $form['currency']===$currency?'selected':'' ?>><?= $currency ?></option><?php endforeach; ?></select></label></div><label>Budget month<input type="month" name="budget_month" required value="<?= e($form['budget_month']) ?>"></label><p class="muted">The database has no description field for budgets.</p><div class="form-actions"><a class="button secondary" href="<?= BASE_URL ?>/budgets/">Cancel</a><button class="button primary" type="submit">Create budget</button></div></form></section>
<script src="<?= BASE_URL ?>/assets/js/budgets.js" defer></script>
<?php require APP_ROOT.'/includes/footer.php'; ?>
