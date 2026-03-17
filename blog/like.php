<?php
require_once 'config/db.php';
session_start();

header('Content-Type: application/json; charset=UTF-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Чтобы ставить лайки, войдите.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$type = $data['type'] ?? '';
$id = isset($data['id']) ? (int) $data['id'] : 0;

if (!in_array($type, ['post', 'comment'], true) || $id <= 0) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Некорректный запрос.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($type === 'post' && !$db->getPostById($id)) {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'message' => 'Пост не найден.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($type === 'comment' && !$db->getCommentById($id)) {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'message' => 'Комментарий не найден.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$result = $db->toggleLike((int) $_SESSION['user_id'], $type, $id);

echo json_encode([
    'success' => true,
    'likes' => $result['count'],
    'liked' => $result['liked'],
], JSON_UNESCAPED_UNICODE);
