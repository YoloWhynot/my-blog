<?php
require_once 'config/db.php';
session_start();

$postId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$post = $postId > 0 ? $db->getPostById($postId) : null;

if (!$post) {
    http_response_code(404);
    include 'includes/header.php';
    ?>
    <section class="container">
        <div class="empty-state">
            <h1>Пост не найден</h1>
            <p>Проверьте ссылку или вернитесь на главную страницу.</p>
            <a class="post-link" href="index.php">Вернуться к ленте</a>
        </div>
    </section>
    <?php
    include 'includes/footer.php';
    exit;
}

$author = $db->getUserById((int) $post['author_id']);
$comments = $db->getCommentsByPost($postId);
$postLikes = $db->getLikesCount('post', $postId);

foreach ($comments as &$comment) {
    $commentAuthor = $db->getUserById((int) $comment['user_id']);
    $comment['author_name'] = $commentAuthor['name'] ?? 'Неизвестный пользователь';
    $comment['likes_count'] = $db->getLikesCount('comment', (int) $comment['id']);
}
unset($comment);

include 'includes/header.php';
?>

<section class="container">
    <article class="single-post">
        <div class="single-post-head">
            <div>
                <p class="eyebrow">Статья</p>
                <h1><?= htmlspecialchars($post['title']) ?></h1>
                <div class="post-meta">
                    <span><?= htmlspecialchars($author['name'] ?? 'Неизвестный автор') ?></span>
                    <span><?= htmlspecialchars($post['created_at']) ?></span>
                </div>
            </div>
            <button class="like-btn" type="button" data-type="post" data-id="<?= $postId ?>" data-liked="false">❤ <span><?= (int) $postLikes ?></span></button>
        </div>

        <?php if (!empty($post['image'])): ?>
            <div class="single-post-image">
                <img src="<?= htmlspecialchars($post['image']) ?>" alt="<?= htmlspecialchars($post['title']) ?>">
            </div>
        <?php endif; ?>

        <div class="single-post-content">
            <?= nl2br(htmlspecialchars($post['content'])) ?>
        </div>
    </article>
</section>

<section class="container comments-section">
    <div class="comments-head">
        <h2>Комментарии</h2>
        <span id="comments-count-<?= $postId ?>"><?= count($comments) ?></span>
    </div>

    <div id="comments-list" class="comments-list">
        <?php if (empty($comments)): ?>
            <p class="comments-empty" id="comments-empty">Пока нет комментариев. Будьте первым.</p>
        <?php else: ?>
            <?php foreach ($comments as $comment): ?>
                <div class="comment">
                    <div class="comment-head">
                        <strong><?= htmlspecialchars($comment['author_name']) ?></strong>
                        <span><?= htmlspecialchars($comment['created_at']) ?></span>
                    </div>
                    <p><?= nl2br(htmlspecialchars($comment['content'])) ?></p>
                    <button class="like-btn like-btn-small" type="button" data-type="comment" data-id="<?= (int) $comment['id'] ?>" data-liked="false">❤ <span><?= (int) $comment['likes_count'] ?></span></button>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if (isset($_SESSION['user_id'])): ?>
        <form id="comment-form" class="comment-form" data-post-id="<?= $postId ?>" action="add_comment.php" method="post">
            <textarea name="content" placeholder="Напишите комментарий..." required></textarea>
            <button type="submit">Отправить комментарий</button>
        </form>
        <p id="comment-feedback" class="form-message" hidden></p>
    <?php else: ?>
        <p class="form-message">Чтобы оставить комментарий, войдите.</p>
    <?php endif; ?>
</section>

<?php include 'includes/footer.php'; ?>
