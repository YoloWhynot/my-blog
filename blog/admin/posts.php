<?php
require_once '../config/db.php';
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied');
}

$postId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editingPost = $postId > 0 ? $db->getPostById($postId) : null;
$errors = [];
$title = $editingPost['title'] ?? '';
$content = $editingPost['content'] ?? '';

if (isset($_GET['delete'])) {
    $deleteId = (int) $_GET['delete'];

    if ($deleteId > 0) {
        $db->deletePost($deleteId);
    }

    header('Location: posts.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    $editingPost = $postId > 0 ? $db->getPostById($postId) : null;
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if ($title === '' || $content === '') {
        $errors[] = 'Заполните заголовок и текст поста.';
    }

    $imagePath = $db->saveUploadedImage($_FILES['image'] ?? null);

    if (empty($errors)) {
        if ($editingPost) {
            $db->updatePost($postId, [
                'title' => $title,
                'content' => $content,
                'image' => $imagePath !== '' ? $imagePath : ($editingPost['image'] ?? ''),
            ]);
        } else {
            $db->addPost([
                'title' => $title,
                'content' => $content,
                'image' => $imagePath,
                'author_id' => (int) $_SESSION['user_id'],
            ]);
        }

        header('Location: posts.php');
        exit;
    }
}

$posts = $db->getPosts();

foreach ($posts as &$post) {
    $author = $db->getUserById((int) $post['author_id']);
    $post['author_name'] = $author['name'] ?? 'Неизвестный автор';
}
unset($post);

include '../includes/header.php';
?>

<section class="container admin-layout">
    <div class="admin-panel">
        <div class="admin-panel-header">
            <div>
                <p class="eyebrow">Админ-панель</p>
                <h1><?= $editingPost ? 'Редактирование поста' : 'Управление постами' ?></h1>
            </div>
            <?php if ($editingPost): ?>
                <a class="post-link" href="posts.php">Сбросить редактирование</a>
            <?php endif; ?>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="form-message form-message-error">
                <ul class="error-list">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="editor-form admin-form">
            <?php if ($editingPost): ?>
                <input type="hidden" name="id" value="<?= (int) $editingPost['id'] ?>">
            <?php endif; ?>
            <input type="text" name="title" placeholder="Заголовок" value="<?= htmlspecialchars($title) ?>" required>
            <textarea name="content" placeholder="Содержание" required><?= htmlspecialchars($content) ?></textarea>
            <input type="file" name="image" accept="image/*">
            <?php if ($editingPost && !empty($editingPost['image'])): ?>
                <div class="admin-image-preview">
                    <img src="../<?= htmlspecialchars($editingPost['image']) ?>" alt="<?= htmlspecialchars($editingPost['title']) ?>">
                </div>
            <?php endif; ?>
            <button type="submit"><?= $editingPost ? 'Сохранить изменения' : 'Добавить пост' ?></button>
        </form>
    </div>

    <div class="admin-table-card">
        <h2>Все посты</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Заголовок</th>
                        <th>Автор</th>
                        <th>Дата</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $post): ?>
                        <tr>
                            <td><?= (int) $post['id'] ?></td>
                            <td><?= htmlspecialchars($post['title']) ?></td>
                            <td><?= htmlspecialchars($post['author_name']) ?></td>
                            <td><?= htmlspecialchars($post['created_at']) ?></td>
                            <td class="table-actions">
                                <a href="?edit=<?= (int) $post['id'] ?>">Редактировать</a>
                                <a href="?delete=<?= (int) $post['id'] ?>" onclick="return confirm('Удалить пост?')">Удалить</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
