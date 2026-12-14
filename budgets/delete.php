<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/bootstrap.php';
require_auth();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');exit('Method not allowed.');}
verify_csrf(); $rawId=$_POST['budget_id']??'';
if(!is_string($rawId)||!ctype_digit($rawId)||(int)$rawId<1){http_response_code(404);exit('Budget not found.');}
try{
    $stmt=database()->prepare('DELETE FROM budgets WHERE id=:id AND user_id=:user_id');
    $stmt->execute(['id'=>(int)$rawId,'user_id'=>(int)current_user()['id']]);
    if($stmt->rowCount()!==1){http_response_code(404);exit('Budget not found.');}
    flash('success','Budget deleted. Transactions and categories were not changed.');redirect('/budgets/');
}catch(PDOException $exception){error_log('Budget deletion error: '.$exception->getMessage());flash('error','The budget could not be deleted. Please try again.');redirect('/budgets/');}
