<?php
/**
 * CampusCare API — Cek Pengaduan Serupa (AJAX JSON)
 * Mengembalikan hingga 3 pengaduan aktif yang memiliki kategori, gedung, dan ruangan serupa.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

header('Content-Type: application/json; charset=utf-8');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized', 'items' => []]);
    exit;
}

$categoryId = (int) ($_GET['category_id'] ?? 0);
$buildingId = (int) ($_GET['building_id'] ?? 0);
$room       = trim((string) ($_GET['room'] ?? ''));

if ($categoryId <= 0 || $buildingId <= 0 || mb_strlen($room) < 2) {
    echo json_encode(['success' => true, 'items' => []]);
    exit;
}

try {
    $items = (new Complaint())->findSimilar($categoryId, $buildingId, $room);
    echo json_encode(['success' => true, 'items' => $items]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error', 'items' => []]);
}
