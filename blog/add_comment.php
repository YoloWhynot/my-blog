<?php
require_once 'config/db.php';
session_start();

header('Content-Type: application/json; charset=UTF-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Чтобы оставить комментарий, войдите.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$postId = isset($_POST['post_id']) ? (int) $_POST['post_id'] : 0;
$content = trim($_POST['content'] ?? '');

if ($postId <= 0 || !$db->getPostById($postId)) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Пост не найден.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($content === '') {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Введите текст комментария.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$comment = $db->addComment([
    'post_id' => $postId,
    'user_id' => (int) $_SESSION['user_id'],
    'content' => $content,
]);
$user = $db->getUserById((int) $_SESSION['user_id']);

echo json_encode([
    'success' => true,
    'message' => 'Комментарий добавлен.',
    'comments_count' => count($db->getCommentsByPost($postId)),
    'comment' => [
        'id' => (int) $comment['id'],
        'name' => htmlspecialchars($user['name'] ?? 'Пользователь'),
        'content' => nl2br(htmlspecialchars($comment['content'])),
        'date' => htmlspecialchars($comment['created_at']),
    ],
], JSON_UNESCAPED_UNICODE);
