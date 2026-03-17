<?php
header('Content-Type: text/html; charset=UTF-8');

$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$isAdminPage = strpos($requestUri, '/admin/') !== false;
$rootPrefix = $isAdminPage ? '../' : '';
$logoLink = $rootPrefix . 'index.php';
$stylePath = $rootPrefix . 'css/style.css';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Блог</title>
    <link rel="stylesheet" href="<?= htmlspecialchars($stylePath) ?>">
</head>
<body>
    <header class="site-header">
        <div class="container header-shell">
            <div class="brand-block">
                <a class="brand-link" href="<?= htmlspecialchars($logoLink) ?>">Мой блог</a>
            </div>
            <nav class="main-nav">
                <ul>
                    <li><a href="<?= htmlspecialchars($rootPrefix . 'index.php') ?>">Главная</a></li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li><a href="<?= htmlspecialchars($rootPrefix . 'create_post.php') ?>">Создать пост</a></li>
                        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                            <li><a href="<?= htmlspecialchars($rootPrefix . 'admin/posts.php') ?>">Посты</a></li>
                            <li><a href="<?= htmlspecialchars($rootPrefix . 'admin/comments.php') ?>">Комментарии</a></li>
                        <?php endif; ?>
                        <li><a href="<?= htmlspecialchars($rootPrefix . 'logout.php') ?>">Выйти</a></li>
                    <?php else: ?>
                        <li><a href="<?= htmlspecialchars($rootPrefix . 'login.php') ?>">Войти</a></li>
                        <li><a href="<?= htmlspecialchars($rootPrefix . 'register.php') ?>">Регистрация</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>
    <main class="page-content">
