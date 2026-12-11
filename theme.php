<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error'=>'Method not allowed']); exit; }
require_auth();
$input = json_decode(file_get_contents('php://input'), true);
$token = is_array($input) ? ($input['csrf_token'] ?? '') : '';
if (!is_string($token) || !hash_equals(csrf_token(), $token)) { http_response_code(419); echo json_encode(['error'=>'Your session expired. Refresh the page and try again.']); exit; }
$theme = is_array($input) ? ($input['theme'] ?? '') : '';
if (!in_array($theme, ['light','dark'], true)) { http_response_code(422); echo json_encode(['error'=>'Invalid theme']); exit; }
try {
    $stmt = database()->prepare('UPDATE users SET theme_preference = :theme WHERE id = :uid');
    $stmt->execute(['theme'=>$theme,'uid'=>current_user()['id']]);
    $_SESSION['user']['theme_preference'] = $theme;
    echo json_encode(['theme'=>$theme]);
} catch (PDOException $exception) { error_log('Theme update error: ' . $exception->getMessage()); http_response_code(500); echo json_encode(['error'=>'Could not save your theme.']); }
