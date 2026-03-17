<?php
require_once 'config/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$errors = [];
$title = '';
$content = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if ($title === '' || $content === '') {
        $errors[] = 'Заполните заголовок и текст поста.';
    }

    $imagePath = $db->saveUploadedImage($_FILES['image'] ?? null);

    if (empty($errors)) {
        $postId = $db->addPost([
            'title' => $title,
            'content' => $content,
            'image' => $imagePath,
            'author_id' => (int) $_SESSION['user_id'],
        ]);

        header('Location: post.php?id=' . $postId);
        exit;
    }
}

include 'includes/header.php';
?>

<section class="container editor-layout">
    <div class="editor-card">
        <p class="eyebrow">Новая публикация</p>
        <h1>Создать пост</h1>

        <?php if (!empty($errors)): ?>
            <div class="form-message form-message-error">
                <ul class="error-list">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="editor-form">
            <input type="text" name="title" placeholder="Заголовок" value="<?= htmlspecialchars($title) ?>" required>
            <textarea name="content" placeholder="Содержание" required><?= htmlspecialchars($content) ?></textarea>
            <input type="file" name="image" accept="image/*">
            <button type="submit">Опубликовать</button>
        </form>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
