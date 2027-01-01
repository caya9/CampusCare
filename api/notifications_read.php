<?php
/**
 * CampusCare API — Tandai Notifikasi Dibaca (AJAX JSON)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

header('Content-Type: application/json; charset=utf-8');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$body = is_string($raw) && $raw !== '' ? (json_decode($raw, true) ?: []) : $_POST;

$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($body['csrf_token'] ?? '');
if (!Auth::verifyCsrf(is_string($token) ? $token : '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$userId = Auth::id();
$action = (string) ($body['action'] ?? '');
$notifModel = new Notification();

if ($action === 'mark_all') {
    $ok = $notifModel->markAllRead($userId);
    echo json_encode(['success' => $ok, 'unread_count' => 0]);
    exit;
}

if ($action === 'mark_one') {
    $id = (int) ($body['id'] ?? 0);
    if ($id > 0) {
        $ok = $notifModel->markRead($id, $userId);
        echo json_encode(['success' => $ok, 'unread_count' => $notifModel->getUnreadCount($userId)]);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
