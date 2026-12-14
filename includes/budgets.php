<?php
declare(strict_types=1);

function budget_input_string(array $input, string $key, string $default = ''): string
{
    $value = $input[$key] ?? $default;
    return is_scalar($value) ? (string)$value : $default;
}

function valid_budget_month(string $month): bool
{
    if (!preg_match('/^(\d{4})-(\d{2})$/', $month, $parts)) return false;
    return checkdate((int)$parts[2], 1, (int)$parts[1]);
}

function budget_month_date(string $month): string
{
    return $month . '-01';
}

function budget_money(string|int|null $value, string $currency): string
{
    $amount = trim((string)($value ?? '0'));
    $negative = str_starts_with($amount, '-');
    if ($negative) $amount = substr($amount, 1);
    [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '00');
    $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole) ?? $whole;
    return $currency . ' ' . ($negative ? '-' : '') . $whole . '.' . str_pad(substr($fraction, 0, 2), 2, '0');
}

function budget_categories(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare("SELECT id, category_name FROM categories WHERE user_id=:user_id AND category_type='expense' ORDER BY category_name");
    $stmt->execute(['user_id' => $userId]);
    return $stmt->fetchAll();
}

function validate_budget_payload(PDO $pdo, int $userId, array $input): array
{
    $name = trim(budget_input_string($input, 'budget_name'));
    $type = budget_input_string($input, 'budget_type');
    $currency = budget_input_string($input, 'currency');
    $month = budget_input_string($input, 'budget_month');
    $amount = trim(budget_input_string($input, 'amount'));
    $categoryId = filter_var($input['category_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
    $errors = [];
    if ($name === '' || mb_strlen($name) > 150) $errors[] = 'Budget name is required and must be 150 characters or fewer.';
    if (!in_array($type, ['overall', 'category'], true)) $errors[] = 'Choose an overall or category budget.';
    if (!in_array($currency, ['USD', 'ZWG'], true)) $errors[] = 'Choose USD or ZWG as the currency.';
    if (!valid_budget_month($month)) $errors[] = 'Choose a valid budget month.';
    if (!preg_match('/^(?=.*[1-9])\d{1,13}(?:\.\d{1,2})?$/', $amount)) $errors[] = 'Budget amount must be greater than zero and have up to 2 decimal places.';
    if ($type === 'category') {
        if ($categoryId < 1) $errors[] = 'Choose an expense category.';
        else {
            $stmt = $pdo->prepare("SELECT id FROM categories WHERE id=:category_id AND user_id=:user_id AND category_type='expense' LIMIT 1");
            $stmt->execute(['category_id' => $categoryId, 'user_id' => $userId]);
            if (!$stmt->fetchColumn()) $errors[] = 'Choose an expense category belonging to your account.';
        }
    }
    return [['budget_name'=>$name, 'budget_type'=>$type, 'category_id'=>$type === 'category' ? $categoryId : null, 'amount'=>$amount, 'currency'=>$currency, 'budget_month'=>$month], $errors];
}

function budget_row(PDO $pdo, int $userId, int $budgetId): array|false
{
    $sql = "SELECT b.id,b.user_id,b.category_id,b.budget_name,b.amount,b.currency,b.budget_month,b.created_at,c.category_name,
                (SELECT COALESCE(SUM(t.amount),0) FROM transactions t
                 WHERE t.user_id=b.user_id AND t.transaction_type='expense' AND t.currency=b.currency
                   AND t.transaction_date>=b.budget_month AND t.transaction_date<DATE_ADD(b.budget_month,INTERVAL 1 MONTH)
                   AND (b.category_id IS NULL OR t.category_id=b.category_id)) AS spent
            FROM budgets b LEFT JOIN categories c ON c.id=b.category_id AND c.user_id=b.user_id AND c.category_type='expense'
            WHERE b.id=:budget_id AND b.user_id=:user_id";
    $stmt = $pdo->prepare($sql); $stmt->execute(['budget_id'=>$budgetId,'user_id'=>$userId]);
    $row = $stmt->fetch();
    if ($row) $row = budget_derive_status($pdo, $row);
    return $row;
}

function budget_derive_status(PDO $pdo, array $row): array
{
    $stmt = $pdo->prepare("SELECT CASE WHEN CAST(:spent_exceeded AS DECIMAL(15,2)) > CAST(:amount_exceeded AS DECIMAL(15,2)) THEN 'exceeded' WHEN CAST(:spent_warning AS DECIMAL(15,2)) >= CAST(:amount_warning AS DECIMAL(15,2)) * 0.80 THEN 'warning' ELSE 'on_track' END AS budget_status,
            CASE WHEN CAST(:amount_percent AS DECIMAL(15,2))=0 THEN 0 ELSE ROUND(CAST(:spent_percent AS DECIMAL(15,2))*100/CAST(:amount_percent_denominator AS DECIMAL(15,2)),2) END AS percentage,
            CASE WHEN CAST(:amount_progress AS DECIMAL(15,2))=0 THEN 0 ELSE LEAST(100,ROUND(CAST(:spent_progress AS DECIMAL(15,2))*100/CAST(:amount_progress_denominator AS DECIMAL(15,2)),2)) END AS progress_percent,
            CAST(:amount_remaining AS DECIMAL(15,2))-CAST(:spent_remaining AS DECIMAL(15,2)) AS remaining");
    $stmt->execute(['spent_exceeded'=>$row['spent'],'amount_exceeded'=>$row['amount'],'spent_warning'=>$row['spent'],'amount_warning'=>$row['amount'],'amount_percent'=>$row['amount'],'spent_percent'=>$row['spent'],'amount_percent_denominator'=>$row['amount'],'amount_progress'=>$row['amount'],'spent_progress'=>$row['spent'],'amount_progress_denominator'=>$row['amount'],'amount_remaining'=>$row['amount'],'spent_remaining'=>$row['spent']]);
    return array_merge($row, $stmt->fetch());
}

function budget_month_rows(PDO $pdo, int $userId, string $monthDate): array
{
    $stmt = $pdo->prepare("SELECT b.id,b.user_id,b.category_id,b.budget_name,b.amount,b.currency,b.budget_month,b.created_at,c.category_name,
                (SELECT COALESCE(SUM(t.amount),0) FROM transactions t
                 WHERE t.user_id=b.user_id AND t.transaction_type='expense' AND t.currency=b.currency
                   AND t.transaction_date>=b.budget_month AND t.transaction_date<DATE_ADD(b.budget_month,INTERVAL 1 MONTH)
                   AND (b.category_id IS NULL OR t.category_id=b.category_id)) AS spent
            FROM budgets b LEFT JOIN categories c ON c.id=b.category_id AND c.user_id=b.user_id AND c.category_type='expense'
            WHERE b.user_id=:user_id AND b.budget_month=:budget_month ORDER BY b.currency, b.category_id IS NOT NULL, b.budget_name");
    $stmt->execute(['user_id'=>$userId,'budget_month'=>$monthDate]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) $row = budget_derive_status($pdo, $row);
    unset($row);
    return $rows;
}

function budget_currency_summaries(PDO $pdo, int $userId, string $monthDate): array
{
    $nextMonth = (new DateTimeImmutable($monthDate))->modify('first day of next month')->format('Y-m-d');
    $sql = "SELECT cc.currency, COALESCE(bb.total_budget,0) AS total_budget, COALESCE(ss.total_spent,0) AS total_spent,
                   CASE WHEN COALESCE(bb.total_budget,0)=0 THEN 0 ELSE bb.total_budget-COALESCE(ss.total_spent,0) END AS remaining,
                   CASE WHEN COALESCE(bb.total_budget,0)=0 THEN 0 ELSE ROUND(COALESCE(ss.total_spent,0)*100/bb.total_budget,2) END AS percentage,
                   CASE WHEN COALESCE(bb.total_budget,0)=0 THEN 0 ELSE LEAST(100,ROUND(COALESCE(ss.total_spent,0)*100/bb.total_budget,2)) END AS progress_percent,
                   CASE WHEN COALESCE(bb.total_budget,0)=0 THEN 'on_track' WHEN COALESCE(ss.total_spent,0)>bb.total_budget THEN 'exceeded' WHEN COALESCE(ss.total_spent,0)>=bb.total_budget*0.80 THEN 'warning' ELSE 'on_track' END AS budget_status,
                   COALESCE(bb.budget_count,0) AS budget_count
            FROM (SELECT 'USD' AS currency UNION ALL SELECT 'ZWG') cc
            LEFT JOIN (SELECT currency,SUM(amount) AS total_budget,COUNT(*) AS budget_count FROM budgets WHERE user_id=:budget_user AND budget_month=:budget_month GROUP BY currency) bb ON bb.currency=cc.currency
            LEFT JOIN (SELECT currency,SUM(amount) AS total_spent FROM transactions WHERE user_id=:spend_user AND transaction_type='expense' AND transaction_date>=:spend_from AND transaction_date<:spend_to GROUP BY currency) ss ON ss.currency=cc.currency";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['budget_user'=>$userId,'budget_month'=>$monthDate,'spend_user'=>$userId,'spend_from'=>$monthDate,'spend_to'=>$nextMonth]);
    $summary = [];
    foreach ($stmt->fetchAll() as $row) $summary[$row['currency']] = $row;
    return $summary;
}
