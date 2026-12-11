<?php
declare(strict_types=1);

function account_balance_expression(string $accountAlias = 'a'): string
{
    return "({$accountAlias}.opening_balance + COALESCE((
        SELECT SUM((CASE
            WHEN t.account_id = {$accountAlias}.id AND t.transaction_type = 'income' THEN t.amount
            WHEN t.account_id = {$accountAlias}.id AND t.transaction_type IN ('expense','transfer') THEN -t.amount
            ELSE 0 END) + (CASE
            WHEN t.destination_account_id = {$accountAlias}.id AND t.transaction_type = 'transfer' THEN COALESCE(t.destination_amount, 0)
            ELSE 0 END))
        FROM transactions t
        WHERE t.user_id = {$accountAlias}.user_id
          AND (t.account_id = {$accountAlias}.id OR t.destination_account_id = {$accountAlias}.id)
    ), 0))";
}

function find_user_account(PDO $pdo, int $userId, int $accountId, bool $lock = false): array|false
{
    $sql = 'SELECT a.*, ' . account_balance_expression() . ' AS current_balance
            FROM accounts a WHERE a.id = :account_id AND a.user_id = :user_id';
    if ($lock) $sql .= ' FOR UPDATE';
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['account_id' => $accountId, 'user_id' => $userId]);
    return $stmt->fetch();
}

function account_not_found(): never
{
    http_response_code(404);
    exit('Account not found.');
}

function account_types(): array
{
    return ['cash' => 'Cash', 'bank' => 'Bank', 'ecocash' => 'EcoCash', 'other_mobile_money' => 'Other mobile money'];
}

function validate_account_input(array $input, bool $includeOpeningBalance): array
{
    $name = trim((string)($input['account_name'] ?? ''));
    $type = (string)($input['account_type'] ?? '');
    $currency = (string)($input['currency'] ?? '');
    $description = trim((string)($input['description'] ?? ''));
    $errors = [];
    if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Account name is required and must be 100 characters or fewer.';
    if (!array_key_exists($type, account_types())) $errors[] = 'Choose a valid account type.';
    if (!in_array($currency, ['USD', 'ZWG'], true)) $errors[] = 'Choose USD or ZWG as the currency.';
    if (mb_strlen($description) > 5000) $errors[] = 'Description must be 5,000 characters or fewer.';
    $balance = null;
    if ($includeOpeningBalance) {
        $rawBalance = trim((string)($input['opening_balance'] ?? ''));
        if (!preg_match('/^-?\d{1,13}(?:\.\d{1,2})?$/', $rawBalance)) $errors[] = 'Enter an opening balance with up to 13 whole digits and 2 decimal places.';
        else $balance = $rawBalance;
    }
    return [['account_name' => $name, 'account_type' => $type, 'currency' => $currency, 'description' => $description, 'opening_balance' => $balance], $errors];
}
