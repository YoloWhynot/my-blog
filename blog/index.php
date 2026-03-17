<?php
require_once 'config/db.php';
session_start();

$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$perPage = 5;
$offset = ($page - 1) * $perPage;
$totalPosts = $db->countPosts();
$totalPages = max(1, (int) ceil($totalPosts / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$posts = $db->getPosts($perPage, $offset);

foreach ($posts as &$post) {
    $author = $db->getUserById((int) $post['author_id']);
    $post['author_name'] = $author['name'] ?? 'Неизвестный автор';
    $post['comments_count'] = count($db->getCommentsByPost((int) $post['id']));
    $post['likes_count'] = $db->getLikesCount('post', (int) $post['id']);
    $post['preview'] = blog_strlen($post['content']) > 200
        ? blog_substr($post['content'], 0, 200) . '...'
        : $post['content'];
}
unset($post);

include 'includes/header.php';
?>

<section class="container page-head">
    <h1>Главная</h1>
</section>

<section class="container posts-grid">
    <?php if (empty($posts)): ?>
        <div class="empty-state">
            <h2>Пока нет постов</h2>
            <p>Добавьте первую публикацию и она появится на главной странице.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($posts as $post): ?>
        <article class="post-card">
            <?php if (!empty($post['image'])): ?>
                <a class="post-card-image" href="post.php?id=<?= (int) $post['id'] ?>">
                    <img src="<?= htmlspecialchars($post['image']) ?>" alt="<?= htmlspecialchars($post['title']) ?>">
                </a>
            <?php endif; ?>
            <div class="post-card-body">
                <div class="post-meta">
                    <span><?= htmlspecialchars($post['author_name']) ?></span>
                    <span><?= htmlspecialchars($post['created_at']) ?></span>
                </div>
                <h2><a href="post.php?id=<?= (int) $post['id'] ?>"><?= htmlspecialchars($post['title']) ?></a></h2>
                <p class="post-preview"><?= nl2br(htmlspecialchars($post['preview'])) ?></p>
                <div class="post-footer">
                    <div class="post-stats">
                        <span>Комментарии: <strong id="comments-count-<?= (int) $post['id'] ?>"><?= (int) $post['comments_count'] ?></strong></span>
                        <button class="like-btn" type="button" data-type="post" data-id="<?= (int) $post['id'] ?>" data-liked="false">❤ <span><?= (int) $post['likes_count'] ?></span></button>
                    </div>
                    <a class="post-link" href="post.php?id=<?= (int) $post['id'] ?>">Читать статью</a>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</section>

<?php if ($totalPages > 1): ?>
    <nav class="container pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?= $page - 1 ?>">Предыдущая</a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?page=<?= $i ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
            <a href="?page=<?= $page + 1 ?>">Следующая</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
