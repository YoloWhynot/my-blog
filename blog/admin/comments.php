<?php
require_once '../config/db.php';
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied');
}

if (isset($_GET['delete'])) {
    $commentId = (int) $_GET['delete'];

    if ($commentId > 0) {
        $db->deleteComment($commentId);
    }

    header('Location: comments.php');
    exit;
}

$comments = $db->getComments();

foreach ($comments as &$comment) {
    $user = $db->getUserById((int) $comment['user_id']);
    $post = $db->getPostById((int) $comment['post_id']);
    $comment['author_name'] = $user['name'] ?? 'Неизвестный пользователь';
    $comment['post_title'] = $post['title'] ?? 'Удаленный пост';
}
unset($comment);

include '../includes/header.php';
?>

<section class="container admin-layout">
    <div class="admin-table-card full-width">
        <div class="admin-panel-header">
            <div>
                <p class="eyebrow">Админ-панель</p>
                <h1>Комментарии</h1>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Пост</th>
                        <th>Пользователь</th>
                        <th>Комментарий</th>
                        <th>Дата</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($comments)): ?>
                        <tr>
                            <td colspan="6">Комментариев пока нет.</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($comments as $comment): ?>
                        <tr>
                            <td><?= (int) $comment['id'] ?></td>
                            <td><?= htmlspecialchars($comment['post_title']) ?></td>
                            <td><?= htmlspecialchars($comment['author_name']) ?></td>
                            <td><?= htmlspecialchars($comment['content']) ?></td>
                            <td><?= htmlspecialchars($comment['created_at']) ?></td>
                            <td class="table-actions">
                                <a href="?delete=<?= (int) $comment['id'] ?>" onclick="return confirm('Удалить комментарий?')">Удалить</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
