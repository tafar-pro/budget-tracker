<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/bootstrap.php';
require_once APP_ROOT.'/includes/budgets.php';
require_auth();
$rawId=$_GET['id']??''; if(!is_string($rawId)||!ctype_digit($rawId)||(int)$rawId<1){http_response_code(404);exit('Budget not found.');}
$id=(int)$rawId; $uid=(int)current_user()['id']; $pdo=database();
$stmt=$pdo->prepare('SELECT * FROM budgets WHERE id=:id AND user_id=:user_id'); $stmt->execute(['id'=>$id,'user_id'=>$uid]); $existing=$stmt->fetch();
if(!$existing){http_response_code(404);exit('Budget not found.');}
$form=['budget_name'=>$existing['budget_name'],'budget_type'=>$existing['category_id']===null?'overall':'category','category_id'=>$existing['category_id']??'','amount'=>$existing['amount'],'currency'=>$existing['currency'],'budget_month'=>date('Y-m',strtotime($existing['budget_month']))]; $errors=[];
if($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf(); foreach($form as $key=>$value) if(isset($_POST[$key])&&is_scalar($_POST[$key])) $form[$key]=(string)$_POST[$key];
    try {
        $pdo->beginTransaction(); $lock=$pdo->prepare('SELECT id FROM budgets WHERE id=:id AND user_id=:user_id FOR UPDATE'); $lock->execute(['id'=>$id,'user_id'=>$uid]);
        if(!$lock->fetchColumn()){$pdo->rollBack();http_response_code(404);exit('Budget not found.');}
        [$data,$errors]=validate_budget_payload($pdo,$uid,$_POST);
        if(!$errors) {
            $monthDate=budget_month_date($data['budget_month']);
            $duplicate=$pdo->prepare('SELECT id FROM budgets WHERE user_id=:user_id AND budget_month=:budget_month AND currency=:currency AND category_id <=> :category_id AND id<>:id LIMIT 1 FOR UPDATE');
            $duplicate->execute(['user_id'=>$uid,'budget_month'=>$monthDate,'currency'=>$data['currency'],'category_id'=>$data['category_id'],'id'=>$id]);
            if($duplicate->fetchColumn())$errors[]='A budget already exists for this currency and category (or overall plan) in that month.';
        }
        if($errors)$pdo->rollBack(); else {
            $update=$pdo->prepare('UPDATE budgets SET category_id=:category_id,budget_name=:budget_name,amount=:amount,currency=:currency,budget_month=:budget_month WHERE id=:id AND user_id=:user_id');
            $update->execute(['category_id'=>$data['category_id'],'budget_name'=>$data['budget_name'],'amount'=>$data['amount'],'currency'=>$data['currency'],'budget_month'=>$monthDate,'id'=>$id,'user_id'=>$uid]);
            $pdo->commit();flash('success','Budget updated.');redirect('/budgets/show.php?id='.$id);
        }
    } catch(PDOException $exception){if($pdo->inTransaction())$pdo->rollBack();error_log('Budget update error: '.$exception->getMessage());$errors[]='The budget could not be updated. Please try again.';}
}
try{$categories=budget_categories($pdo,$uid);}catch(PDOException $exception){error_log('Budget category lookup error: '.$exception->getMessage());http_response_code(500);exit('Categories are temporarily unavailable.');}
$pageTitle='Edit budget';require APP_ROOT.'/includes/header.php';
?>
<div class="topbar"><div><div class="eyebrow"><a class="text-link" href="<?= BASE_URL ?>/budgets/">BUDGETS</a> / EDIT</div><h1>Edit budget</h1><p class="muted">Adjust the monthly limit or category.</p></div></div><?php foreach($errors as $message): ?><div class="alert error"><?= e($message) ?></div><?php endforeach; ?>
<section class="panel form-panel"><form method="post" class="form-stack budget-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Budget name<input name="budget_name" maxlength="150" required value="<?= e($form['budget_name']) ?>"></label><label>Budget type<select name="budget_type" id="budget-type"><option value="overall" <?= $form['budget_type']==='overall'?'selected':'' ?>>Overall expense budget</option><option value="category" <?= $form['budget_type']==='category'?'selected':'' ?>>Category-specific budget</option></select></label><label id="budget-category-field" <?= $form['budget_type']==='overall'?'hidden':'' ?>>Expense category<select name="category_id" id="budget-category" <?= $form['budget_type']==='category'?'required':'' ?>><option value="">Choose an expense category</option><?php foreach($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (string)$form['category_id']===(string)$category['id']?'selected':'' ?>><?= e($category['category_name']) ?></option><?php endforeach; ?></select></label><div class="form-row"><label>Monthly limit<input type="number" name="amount" min="0.01" step="0.01" required value="<?= e($form['amount']) ?>"></label><label>Currency<select name="currency" required><?php foreach(['USD','ZWG'] as $currency): ?><option value="<?= $currency ?>" <?= $form['currency']===$currency?'selected':'' ?>><?= $currency ?></option><?php endforeach; ?></select></label></div><label>Budget month<input type="month" name="budget_month" required value="<?= e($form['budget_month']) ?>"></label><p class="muted">Descriptions are not supported by the existing budgets table.</p><div class="form-actions"><a class="button secondary" href="<?= BASE_URL ?>/budgets/show.php?id=<?= $id ?>">Cancel</a><button class="button primary" type="submit">Save changes</button></div></form></section><script src="<?= BASE_URL ?>/assets/js/budgets.js" defer></script>
<?php require APP_ROOT.'/includes/footer.php'; ?>
