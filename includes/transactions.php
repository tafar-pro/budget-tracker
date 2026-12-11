<?php
declare(strict_types=1);

function transaction_not_found(): never
{
    http_response_code(404);
    exit('Transaction not found.');
}

function transaction_input_string(array $input, string $key, string $default = ''): string
{
    $value = $input[$key] ?? $default;
    return is_scalar($value) ? (string)$value : $default;
}

function transaction_form_values(array $input, array $defaults): array
{
    foreach ($defaults as $key => $default) {
        if (array_key_exists($key, $input)) $defaults[$key] = is_scalar($input[$key]) ? (string)$input[$key] : (string)$default;
    }
    return $defaults;
}

function valid_transaction_date(string $date): bool
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts)) return false;
    return checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]);
}

function valid_transaction_amount(string $amount): bool
{
    return preg_match('/^(?=.*[1-9])\d{1,13}(?:\.\d{1,2})?$/', $amount) === 1;
}

function transaction_accounts(PDO $pdo, int $userId, array $ids, bool $lock = false): array
{
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if (!$ids || in_array(0, $ids, true)) return [];
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "SELECT id, account_name, currency, is_active FROM accounts WHERE user_id = ? AND is_active = 1 AND id IN ({$placeholders})";
    if ($lock) $sql .= ' FOR UPDATE';
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge([$userId], $ids));
    $out = [];
    foreach ($stmt->fetchAll() as $row) $out[(int)$row['id']] = $row;
    return $out;
}

function transaction_categories(PDO $pdo, int $userId, ?string $type = null): array
{
    $sql = 'SELECT id, category_name, category_type FROM categories WHERE user_id = :user_id';
    $params = ['user_id' => $userId];
    if ($type !== null) { $sql .= ' AND category_type = :category_type'; $params['category_type'] = $type; }
    $sql .= ' ORDER BY category_type, category_name';
    $stmt = $pdo->prepare($sql); $stmt->execute($params);
    return $stmt->fetchAll();
}

function validate_transaction_payload(PDO $pdo, int $userId, array $input, bool $lockAccounts = false): array
{
    $type = transaction_input_string($input, 'transaction_type');
    $accountId = filter_var($input['account_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
    $destinationId = filter_var($input['destination_account_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
    $categoryId = filter_var($input['category_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
    $amount = trim(transaction_input_string($input, 'amount'));
    $destinationAmount = trim(transaction_input_string($input, 'destination_amount'));
    $currency = transaction_input_string($input, 'currency');
    $description = trim(transaction_input_string($input, 'description'));
    $date = transaction_input_string($input, 'transaction_date');
    $errors = [];
    if (!in_array($type, ['income', 'expense', 'transfer'], true)) $errors[] = 'Choose a valid transaction type.';
    if (!valid_transaction_amount($amount)) $errors[] = 'Amount must be positive and have no more than 2 decimal places.';
    if (!in_array($currency, ['USD', 'ZWG'], true)) $errors[] = 'Choose a supported currency.';
    if (mb_strlen($description) > 255) $errors[] = 'Description must be 255 characters or fewer.';
    if (!valid_transaction_date($date)) $errors[] = 'Enter a valid transaction date.';
    if ($accountId < 1) $errors[] = 'Choose a source account.';
    if ($type === 'transfer' && $destinationId < 1) $errors[] = 'Choose a destination account.';
    if ($type === 'transfer' && $destinationId === $accountId) $errors[] = 'Source and destination accounts must be different.';

    $accounts = transaction_accounts($pdo, $userId, $type === 'transfer' ? [$accountId, $destinationId] : [$accountId], $lockAccounts);
    $source = $accounts[$accountId] ?? null;
    $destination = $accounts[$destinationId] ?? null;
    if ($accountId > 0 && !$source) $errors[] = 'The selected source account is unavailable or inactive.';
    if ($type === 'transfer' && $destinationId > 0 && !$destination) $errors[] = 'The selected destination account is unavailable or inactive.';
    if ($source && $currency !== $source['currency']) $errors[] = 'Transaction currency must match the selected account.';

    $category = null;
    if (in_array($type, ['income', 'expense'], true)) {
        if ($categoryId < 1) $errors[] = 'Choose a category.';
        else {
            $stmt = $pdo->prepare('SELECT id, category_type FROM categories WHERE id = :id AND user_id = :user_id LIMIT 1');
            $stmt->execute(['id' => $categoryId, 'user_id' => $userId]); $category = $stmt->fetch();
            if (!$category || $category['category_type'] !== $type) $errors[] = 'Choose a category owned by you with the matching type.';
        }
    }

    $rate = null;
    if ($type === 'transfer' && $destination) {
        if ($destination['currency'] === $currency) {
            $destinationAmount = $amount;
        } elseif (!valid_transaction_amount($destinationAmount)) {
            $errors[] = 'Amount received must be positive and have no more than 2 decimal places.';
        } else {
            $rate = (float)$destinationAmount / (float)$amount;
            if (!is_finite($rate) || $rate <= 0 || $rate >= 1000000000000) $errors[] = 'The implied exchange rate is outside the supported range.';
        }
    } else {
        $destinationId = 0;
        $destinationAmount = '';
    }

    return [[
        'transaction_type' => $type, 'account_id' => $accountId, 'category_id' => $type === 'transfer' ? null : $categoryId,
        'amount' => $amount, 'currency' => $currency, 'destination_account_id' => $type === 'transfer' ? $destinationId : null,
        'destination_amount' => $type === 'transfer' ? $destinationAmount : null, 'description' => $description,
        'transaction_date' => $date, 'exchange_rate' => $rate,
    ], $errors];
}

