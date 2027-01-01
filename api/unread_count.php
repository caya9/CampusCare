<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

header('Content-Type: application/json; charset=utf-8');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false]);
    exit;
}

$userId = (int) Auth::id();
echo json_encode([
    'success' => true,
    'user'    => $userId,
    'count'   => (new Notification())->getUnreadCount($userId),
]);